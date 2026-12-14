<?php

namespace App\Http\Services;

use App\Enums\ReservationStatus;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReservationService
{

    public function reserve(User $user, string $eventId)
    {
        return DB::transaction(function () use ($user, $eventId) {
            $event = Event::whereKey($eventId)->lockForUpdate()->first();
            if (!$event || $event->total_seats <= 0) {
                abort(429, "Already full");
            }

            $event->decrement('total_seats', 1);
            return Reservation::create([
                'user_id' => $user->id,
                'event_id' => $eventId,
                'status' => ReservationStatus::PaymentPending,
            ]);
        });
    }


}