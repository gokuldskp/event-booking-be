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
}
