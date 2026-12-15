<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Support\Facades\Cache;

class EventService
{
    public function updateStats(Event $event)
    {
        return Cache::put(
            'event:' .$event->id. ':stats',
            [
                'bookings' => $event->total_seats,
                'amount' => ($event->total_seats) * ($event->price)
            ]
        );
    }
}