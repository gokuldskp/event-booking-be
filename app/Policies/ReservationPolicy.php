<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function index(User $user, Event $event) {
        return $user->role === Role::Admin ||
            $user->is($event->organiser);
    }

    public function store(User $user, Event $event) {
        return $user->role === Role::Attendee
            && $event->published_at !== null;
    }

    public function update(User $user, Reservation $reservation) {
    return $user->is($reservation->attendee);
    }
}