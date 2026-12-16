<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\EventData;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class EventService
{
    public function create(User $user, EventData $data)
    {
        Event::create([
            ...$data->toArray(),
            'organiser_id' => $user->id,
        ]);
    }

    public function updateStats(Event $event)
    {
        return Cache::put(
            'event:'.$event->id.':stats',
            [
                'bookings' => $event->total_seats,
                'amount' => ($event->total_seats) * ($event->price),
            ]
        );
    }
}
