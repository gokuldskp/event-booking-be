<?php

declare(strict_types=1);

use App\Data\EventData;
use App\Models\Event;
use App\Models\User;
use App\Services\EventService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\travelTo;

describe('create', function () {
    it('creates an event owned by the given user', function () {
        $organiser = User::factory()->organiser()->create();
        $data = new EventData(
            title: 'Laravel Meetup',
            date: CarbonImmutable::parse('2027-02-01 18:00:00'),
            totalSeats: 50,
            price: '19.99',
            venue: 'Kochi',
        );

        $event = app(EventService::class)->create($organiser, $data);

        assertModelExists($event);
        expect($event->fresh())
            ->title->toBe('Laravel Meetup')
            ->date->toDateTimeString()->toBe('2027-02-01 18:00:00')
            ->total_seats->toBe(50)
            ->price->toEqual(19.99)
            ->venue->toBe('Kochi')
            ->organiser_id->toBe($organiser->id)
            ->published_at->toBeNull();
    });
});

describe('indexForUser', function () {
    it('returns every event to an admin, including unpublished ones', function () {
        $admin = User::factory()->admin()->create();
        $published = Event::factory()->published()->create();
        $draft = Event::factory()->create();

        $events = app(EventService::class)->indexForUser($admin);

        expect($events->pluck('id')->all())->toEqualCanonicalizing([$published->id, $draft->id]);
    });

    it('returns published events and the organiser\'s own drafts, but not other drafts', function () {
        $organiser = User::factory()->organiser()->create();
        $published = Event::factory()->published()->create();
        $ownDraft = Event::factory()->for($organiser, 'organiser')->create();
        Event::factory()->create();

        $events = app(EventService::class)->indexForUser($organiser);

        expect($events->pluck('id')->all())->toEqualCanonicalizing([$published->id, $ownDraft->id]);
    });

    it('orders events by date and paginates 15 per page', function () {
        $admin = User::factory()->admin()->create();
        $later = Event::factory()->create(['date' => '2027-03-01 10:00:00']);
        $sooner = Event::factory()->create(['date' => '2027-01-01 10:00:00']);
        Event::factory()->count(14)->create(['date' => '2027-06-01 10:00:00']);

        $events = app(EventService::class)->indexForUser($admin);

        expect($events->total())->toBe(16)
            ->and($events->count())->toBe(15)
            ->and($events->pluck('id')->take(2)->all())->toBe([$sooner->id, $later->id]);
    });
});

describe('update', function () {
    it('updates the event attributes', function () {
        $event = Event::factory()->create();
        $data = new EventData(
            title: 'Renamed',
            date: CarbonImmutable::parse('2027-05-05 09:30:00'),
            totalSeats: 75,
            price: '10.50',
            venue: 'Bengaluru',
        );

        app(EventService::class)->update($event, $data);

        expect($event->fresh())
            ->title->toBe('Renamed')
            ->date->toDateTimeString()->toBe('2027-05-05 09:30:00')
            ->total_seats->toBe(75)
            ->price->toEqual(10.5)
            ->venue->toBe('Bengaluru');
    });

    it('invalidates the cached upcoming events', function () {
        travelTo('2027-01-01 00:00:00');
        $event = Event::factory()->published()->create(['title' => 'Old title', 'date' => '2027-02-01 10:00:00']);
        $service = app(EventService::class);
        $service->upcoming();
        $data = new EventData(
            title: 'New title',
            date: CarbonImmutable::parse('2027-02-01 10:00:00'),
            totalSeats: 10,
            price: '5.00',
            venue: 'Kochi',
        );

        $service->update($event, $data);

        expect($service->upcoming()->pluck('title')->all())->toBe(['New title']);
    });
});

describe('updateStats', function () {
    it('caches the booking count and total amount for the event', function () {
        $event = Event::factory()->create(['total_seats' => 40, 'price' => 25.5]);

        app(EventService::class)->updateStats($event);

        expect(Cache::get("event:{$event->id}:stats"))->toBe([
            'bookings' => 40,
            'amount' => 1020.0,
        ]);
    });
});

describe('uploadPoster', function () {
    it('stores the poster on the local disk and saves its path on the event', function () {
        Storage::fake('local');
        $event = Event::factory()->create();

        app(EventService::class)->uploadPoster($event, UploadedFile::fake()->create('poster.png', 100, 'image/png'));

        $posterKey = $event->fresh()->poster_key;
        expect($posterKey)->toStartWith('uploads/');
        Storage::disk('local')->assertExists($posterKey);
    });
});

describe('publish', function () {
    it('sets the published timestamp to now', function () {
        travelTo('2027-01-01 12:00:00');
        $event = Event::factory()->create();

        app(EventService::class)->publish($event);

        expect($event->fresh()->published_at->toDateTimeString())->toBe('2027-01-01 12:00:00');
    });

    it('rejects an already published event with 422', function () {
        travelTo('2027-01-01 12:00:00');
        $event = Event::factory()->create(['published_at' => '2026-12-01 08:00:00']);

        expect(fn () => app(EventService::class)->publish($event))
            ->toThrow(fn (HttpException $exception) => expect($exception)
                ->getStatusCode()->toBe(422)
                ->getMessage()->toBe('Event already published'));

        expect($event->fresh()->published_at->toDateTimeString())->toBe('2026-12-01 08:00:00');
    });

    it('invalidates the cached upcoming events', function () {
        travelTo('2027-01-01 00:00:00');
        $event = Event::factory()->create(['date' => '2027-02-01 10:00:00']);
        $service = app(EventService::class);
        $service->upcoming();

        $service->publish($event);

        expect($service->upcoming()->pluck('id')->all())->toBe([$event->id]);
    });
});

describe('upcoming', function () {
    it('returns only published events in the future, ordered by date', function () {
        travelTo('2027-01-01 00:00:00');
        $later = Event::factory()->published()->create(['date' => '2027-03-01 10:00:00']);
        $sooner = Event::factory()->published()->create(['date' => '2027-02-01 10:00:00']);
        Event::factory()->create(['date' => '2027-02-15 10:00:00']);
        Event::factory()->published()->create(['date' => '2026-12-01 10:00:00']);

        $events = app(EventService::class)->upcoming();

        expect($events->pluck('id')->all())->toBe([$sooner->id, $later->id]);
    });

    it('filters by venue', function () {
        travelTo('2027-01-01 00:00:00');
        $kochi = Event::factory()->published()->create(['venue' => 'Kochi']);
        Event::factory()->published()->create(['venue' => 'Chennai']);

        $events = app(EventService::class)->upcoming(venue: 'Kochi');

        expect($events->pluck('id')->all())->toBe([$kochi->id]);
    });

    it('includes events on the whole of the from and to days', function () {
        travelTo('2027-01-01 00:00:00');
        Event::factory()->published()->create(['date' => '2027-01-31 23:59:00']);
        $startOfRange = Event::factory()->published()->create(['date' => '2027-02-01 00:00:00']);
        $endOfRange = Event::factory()->published()->create(['date' => '2027-02-10 23:59:59']);
        Event::factory()->published()->create(['date' => '2027-02-11 00:00:00']);

        $events = app(EventService::class)->upcoming(
            from: CarbonImmutable::parse('2027-02-01 15:00:00'),
            to: CarbonImmutable::parse('2027-02-10 08:00:00'),
        );

        expect($events->pluck('id')->all())->toBe([$startOfRange->id, $endOfRange->id]);
    });

    it('paginates 10 events per page', function () {
        travelTo('2027-01-01 00:00:00');
        Event::factory()->published()->count(11)->create();

        $events = app(EventService::class)->upcoming(page: 2);

        expect($events->currentPage())->toBe(2)
            ->and($events->total())->toBe(11)
            ->and($events->count())->toBe(1);
    });

    it('serves repeated queries from the cache', function () {
        travelTo('2027-01-01 00:00:00');
        $cached = Event::factory()->published()->create();
        $service = app(EventService::class);
        $service->upcoming();
        Event::factory()->published()->create();

        $events = $service->upcoming();

        expect($events->pluck('id')->all())->toBe([$cached->id]);
    });
});
