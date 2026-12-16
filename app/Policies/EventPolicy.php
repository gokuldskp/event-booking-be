<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function create(User $user): bool
    {
        return $user->role === Role::Organiser;
    }

    public function update(User $user, Event $event): bool
    {
        return $user->is($event->organiser);
    }

    public function viewStats(User $user)
    {
        return $user->role === Role::Admin;
    }

    public function waitlist(User $user, Event $event)
    {
        return $user->role === Role::Attendee
            && $event->published_at
            && $event->total_seats === 0;
    }
}
