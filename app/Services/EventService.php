<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\EventData;
use App\Models\Event;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

class EventService
{
    public function create(User $user, EventData $data): Event
    {
        return Event::create([
            ...$data->toArray(),
            'organiser_id' => $user->id,
        ]);
    }

    /** @return LengthAwarePaginator<int, Event> */
    public function indexForUser(User $user)
    {
        return Event::forUser($user)
            ->with('organiser')
            ->orderBy('date')
            ->paginate(15);
    }

    public function update(Event $event, EventData $data): Event
    {
        $event->update($data->toArray());

        return $event;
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

    public function uploadPoster(Event $event, UploadedFile $upload)
    {
        $path = $upload->store('uploads', 'local');
        if ($path === false) {
            abort(500, 'Something went wrong');
        }
        $event->poster_key = $path;
        $event->save();
    }

    public function publish(Event $event): Event
    {
        if ($event->published_at) {
            abort(422, 'Event already published');
        }
        $event->published_at = now();
        $event->save();

        return $event;
    }
}
