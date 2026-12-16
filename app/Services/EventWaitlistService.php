<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Event;
use App\Models\EventWaitlist;
use App\Models\User;

class EventWaitlistService
{
    public function __construct(public EventService $service) {}

    public function add(User $user, Event $event): void
    {
        EventWaitlist::upsert(
            [
                'user_id' => $user->id,
                'event_id' => $event->id,
            ],
            ['user_id', 'event_id'],
        );
    }

    public function getNotifyCandidate(Event $event): ?EventWaitlist
    {
        return EventWaitlist::where('event_id', $event->id)
            ->with('attendee')
            ->orderBy('created_at')
            ->first();
    }

    public function delete(EventWaitlist $waitlist): void
    {
        $waitlist->delete();
    }
}
