<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Http\Requests\ReservationRequest;
use App\Jobs\NotifyWaitlisted;
use App\Jobs\SendEmail;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\BookingConfirmed;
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
        $reservation = DB::transaction(function () use ($paymentRef) {
            $reservation = Reservation::where('payment_ref', $paymentRef)
                ->lockForUpdate()
                ->first();
            if ($reservation->status !== ReservationStatus::PaymentPending) {
                return;
            }
            $reservation->status = ReservationStatus::Completed;
            $reservation->save();

            return $reservation;
        });
        if ($reservation) {
            SendEmail::dispatch(new BookingConfirmed, $reservation->attendee)
                ->onQueue('send_mail');
        }
    }

    public function reject(string $paymentRef)
    {
        $reservation = Reservation::where('payment_ref', $paymentRef)->first();
        $this->cancel($reservation, ReservationStatus::Failed);
    }

    public function expire(Reservation $reservation)
    {
        $this->cancel($reservation, ReservationStatus::Failed);
    }

    public function cancel(Reservation $reservation, ReservationStatus $status)
    {
        $event = DB::transaction(function () use ($reservation, $status) {
            $reservation = Reservation::whereKey($reservation->id)
                ->lockForUpdate()
                ->first();
            $event = Event::whereKey($reservation->event_id)
                ->lockForUpdate()
                ->first();

            if ($status === ReservationStatus::Cancelled && $reservation->status === ReservationStatus::Completed) {
                if ($event->date->getTimeStamp() - now()->getTimestamp() < 86400) {
                    abort(400, 'Cancellation not allowed');
                }
            } elseif ($status !== ReservationStatus::Failed
                || $reservation->status !== ReservationStatus::PaymentPending) {
                abort(400, 'Status update not allowed');
            }

            $reservation->status = $status;
            $reservation->save();
            $event->increment('total_seats', 1);
            $this->eventService->updateStats($event);

            return $event;
        });
        if ($event) {
            NotifyWaitlisted::dispatch($event)->onQueue('notify_waitlist');
        }
    }

    public function expired()
    {
        return Reservation::expired()->get();
    }

    public function update(Reservation $reservation, ReservationRequest $request)
    {
        if ($request->enum('status', ReservationStatus::class) ===
            ReservationStatus::Cancelled) {
            $this->cancel($reservation, ReservationStatus::Cancelled);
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
