<?php

declare(strict_types=1);

use App\Models\Event;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;
use function Pest\Laravel\travelTo;

/**
 * @return array{title: string, date: string, total_seats: int, price: string, venue: string}
 */
function validEventPayload(): array
{
    return [
        'title' => 'Laravel Meetup',
        'date' => '2027-02-01 18:00:00',
        'total_seats' => 50,
        'price' => '19.99',
        'venue' => 'Kochi',
    ];
}

describe('store', function () {
    it('returns 401 when the request is unauthenticated', function () {
        postJson('/api/v1/events', validEventPayload())->assertUnauthorized();

        assertDatabaseCount('events', 0);
    });

    it('returns 422 with a message for each missing field', function () {
        actingAs(User::factory()->organiser()->create());

        postJson('/api/v1/events', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'title' => 'The title field is required.',
                'date' => 'The date field is required.',
                'total_seats' => 'The total seats field is required.',
                'price' => 'The price field is required.',
                'venue' => 'The venue field is required.',
            ]);

        assertDatabaseCount('events', 0);
    });

    it('returns 422 when total seats is below one', function () {
        actingAs(User::factory()->organiser()->create());

        postJson('/api/v1/events', [...validEventPayload(), 'total_seats' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['total_seats' => 'The total seats field must be at least 1.']);
    });

    it('returns 403 when the user is not an organiser', function () {
        actingAs(User::factory()->attendee()->create());

        postJson('/api/v1/events', validEventPayload())->assertForbidden();

        assertDatabaseCount('events', 0);
    });

    it('creates an unpublished event owned by the organiser', function () {
        $organiser = User::factory()->organiser()->create();
        actingAs($organiser);

        postJson('/api/v1/events', validEventPayload())
            ->assertOk()
            ->assertExactJson(['message' => 'Event created']);

        assertDatabaseHas('events', [
            'title' => 'Laravel Meetup',
            'date' => '2027-02-01 18:00:00',
            'total_seats' => 50,
            'price' => 19.99,
            'venue' => 'Kochi',
            'organiser_id' => $organiser->id,
            'published_at' => null,
        ]);
    });
});

describe('update', function () {
    it('returns 403 when the user does not own the event', function () {
        $event = Event::factory()->create(['title' => 'Original']);
        actingAs(User::factory()->organiser()->create());

        putJson("/api/v1/events/{$event->id}", validEventPayload())->assertForbidden();

        expect($event->fresh()->title)->toBe('Original');
    });

    it('updates the event for its organiser', function () {
        $event = Event::factory()->create(['title' => 'Original']);
        actingAs($event->organiser);

        putJson("/api/v1/events/{$event->id}", validEventPayload())
            ->assertOk()
            ->assertExactJson(['message' => 'Event updated']);

        assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Laravel Meetup',
            'venue' => 'Kochi',
            'total_seats' => 50,
        ]);
    });

    it('returns 404 when the event does not exist', function () {
        actingAs(User::factory()->organiser()->create());

        putJson('/api/v1/events/999', validEventPayload())->assertNotFound();
    });
});

describe('publish', function () {
    it('returns 403 when the user does not own the event', function () {
        $event = Event::factory()->create();
        actingAs(User::factory()->organiser()->create());

        postJson("/api/v1/events/{$event->id}/publish")->assertForbidden();

        expect($event->fresh()->published_at)->toBeNull();
    });

    it('publishes the event for its organiser', function () {
        travelTo('2027-01-01 12:00:00');
        $event = Event::factory()->create();
        actingAs($event->organiser);

        postJson("/api/v1/events/{$event->id}/publish")
            ->assertOk()
            ->assertExactJson(['message' => 'Event published successfully']);

        expect($event->fresh()->published_at->toDateTimeString())->toBe('2027-01-01 12:00:00');
    });

    it('returns 422 when the event is already published', function () {
        $event = Event::factory()->published()->create();
        actingAs($event->organiser);

        postJson("/api/v1/events/{$event->id}/publish")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Event already published');
    });
});

describe('index', function () {
    it('returns 401 when the request is unauthenticated', function () {
        getJson('/api/v1/events')->assertUnauthorized();
    });

    it('lists published events and hides other organisers\' drafts', function () {
        $published = Event::factory()->published()->create();
        Event::factory()->create();
        actingAs(User::factory()->attendee()->create());

        $response = getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id)
            ->assertJsonPath('data.0.poster_url', null)
            ->assertJsonMissingPath('data.0.poster_key');
    });
});

describe('upcoming', function () {
    it('lists published upcoming events without authentication', function () {
        travelTo('2027-01-01 00:00:00');
        $upcoming = Event::factory()->published()->create(['date' => '2027-02-01 10:00:00']);
        Event::factory()->published()->past()->create();
        Event::factory()->create(['date' => '2027-02-01 10:00:00']);

        $response = getJson('/api/v1/events/upcoming');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $upcoming->id);
    });

    it('filters by the venue in the query string', function () {
        travelTo('2027-01-01 00:00:00');
        $kochi = Event::factory()->published()->create(['venue' => 'Kochi']);
        Event::factory()->published()->create(['venue' => 'Chennai']);

        $response = getJson('/api/v1/events/upcoming?venue=Kochi');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $kochi->id);
    });

    it('returns 422 when the to date is before the from date', function () {
        getJson('/api/v1/events/upcoming?from=2027-02-10&to=2027-02-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to' => 'The to field must be a date after or equal to from.']);
    });
});
