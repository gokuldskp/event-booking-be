<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Http\Controllers\EventController;
use App\Http\Requests\ReservationRequest;
use App\Jobs\NotifyWaitlisted;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function __construct(private EventService $eventService) {}

    public function reserve(User $user, string $eventId)
    {
        $reservation = DB::transaction(function () use ($user, $eventId) {
            $event = Event::whereKey($eventId)->lockForUpdate()->first();
            if (! $event || $event->total_seats <= 0) {
                abort(429, 'Already full');
            }

            $event->decrement('total_seats', 1);
            $this->eventService->updateStats($event);
            return Reservation::create([
                'user_id' => $user->id,
                'event_id' => $eventId,
                'status' => ReservationStatus::PaymentPending,
                'payment_ref' => bin2hex(random_bytes(16)),
            ]);
        });

        return $reservation->payment_ref;
    }

    public function confirm(string $paymentRef)
    {
        DB::transaction(function () use ($paymentRef) {
            $reservation = Reservation::where('payment_ref', $paymentRef)
                ->lockForUpdate()
                ->first();
            if ($reservation->status === ReservationStatus::PaymentPending) {
                $reservation->status = ReservationStatus::Completed;
                $reservation->save();
            }
        });
    }

    public function reject(string $paymentRef)
    {
        DB::transaction(function () use ($paymentRef) {
            $reservation = Reservation::where('payment_ref', $paymentRef)
                ->lockForUpdate()
                ->first();
            $event = Event::whereKey($reservation->event_id)
                ->lockForUpdate()
                ->first();

            $reservation->status = ReservationStatus::Cancelled;
            $reservation->save();
            $event->increment('total_seats', 1);
            $this->eventService->updateStats($event);
        });
    }

    public function expire(Reservation $reservation)
    {
        $event = DB::transaction(function () use ($reservation) {
            $reservation = Reservation::whereKey($reservation->id)
                ->lockForUpdate()
                ->first();
            $event = Event::whereKey($reservation->event_id)
                ->lockForUpdate()
                ->first();

            $reservation->status = ReservationStatus::Cancelled;
            $reservation->save();
            $event->increment('total_seats', 1);
            $this->eventService->updateStats($event);

            return $event;
        });
        NotifyWaitlisted::dispatch($event)->onQueue('notify_waitlist');
    }

    public function expired()
    {
        return Reservation::expired()->get();
    }

    public function update(Reservation $reservation, ReservationRequest $request)
    {
        if ($request->enum('status', ReservationStatus::class) ===
            ReservationStatus::Cancelled) {
            $this->expire($reservation);
        }
    }

    public function process(string $eventId, Closure $func)
    {
        Reservation::where('event_id', $eventId)
            ->with('attendee')
            ->with('event')
            ->chunkById(10, $func);
    }
}
