<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\EventData;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;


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
        $this->invalidateEventsCache();
        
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
        $this->invalidateEventsCache();
        return $event;
    }

    public function upcoming(
        int $page = 1,
        ?string $venue = null,
        ?CarbonImmutable $from = null,
        ?CarbonImmutable $to = null)
    {
        $cacheKey = Cache::get('events:upcoming:key', 'start');
        $key = 'events:upcoming:'.$cacheKey.":".md5(serialize([
            $page,
            $venue,
            $from?->toDateString(),
            $to?->toDateString()
        ]));

        return Cache::remember(
            $key,
            now()->addMinutes(3),
            fn () => Event::upcoming()
                ->published()
                ->with('organiser')
                ->when($venue, fn (Builder $q, string $v) => $q->where('venue', $v))
                ->when($from, fn (Builder $q, CarbonImmutable $f) => $q->where('date', '>=', $f->startOfDay()))
                ->when($to, fn (Builder $q, CarbonImmutable $t) => $q->where('date', '<=', $t->endOfDay()))
                ->orderBy('date')
                ->paginate(10, page: $page));
    }

    private function invalidateEventsCache()
    {
        return Cache::forever('events:upcoming:key', Str::random(15));
    }
}
