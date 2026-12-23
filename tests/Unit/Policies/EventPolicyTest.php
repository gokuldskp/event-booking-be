<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\Event;
use App\Models\User;
use App\Policies\EventPolicy;

test('only organisers may create events', function (Role $role, bool $allowed) {
    $user = User::factory()->make(['id' => 1, 'role' => $role]);

    expect((new EventPolicy)->create($user))->toBe($allowed);
})->with([
    'admin' => [Role::Admin, false],
    'organiser' => [Role::Organiser, true],
    'attendee' => [Role::Attendee, false],
]);

test('only the event organiser may update the event', function (string $actor, bool $allowed) {
    $owner = User::factory()->organiser()->make(['id' => 1]);
    $users = [
        'owner' => $owner,
        'other organiser' => User::factory()->organiser()->make(['id' => 2]),
        'admin' => User::factory()->admin()->make(['id' => 3]),
    ];
    $event = Event::factory()->make(['organiser_id' => $owner->id])->setRelation('organiser', $owner);

    expect((new EventPolicy)->update($users[$actor], $event))->toBe($allowed);
})->with([
    'owner' => ['owner', true],
    'other organiser' => ['other organiser', false],
    'admin' => ['admin', false],
]);

test('only admins may view event stats', function (Role $role, bool $allowed) {
    $user = User::factory()->make(['id' => 1, 'role' => $role]);
    $event = Event::factory()->make(['organiser_id' => 2]);

    expect((new EventPolicy)->viewStats($user, $event))->toBe($allowed);
})->with([
    'admin' => [Role::Admin, true],
    'organiser' => [Role::Organiser, false],
    'attendee' => [Role::Attendee, false],
]);

test('an attendee may join the waitlist of a published, sold-out event', function () {
    $attendee = User::factory()->attendee()->make(['id' => 1]);
    $event = Event::factory()->published()->make(['organiser_id' => 2, 'total_seats' => 0]);

    expect((new EventPolicy)->waitlist($attendee, $event))->toBeTrue();
});

test('the waitlist is refused when a condition is not met', function (Role $role, bool $isPublished, int $seatsLeft) {
    $user = User::factory()->make(['id' => 1, 'role' => $role]);
    $event = Event::factory()->make([
        'organiser_id' => 2,
        'total_seats' => $seatsLeft,
        'published_at' => $isPublished ? '2027-01-01 00:00:00' : null,
    ]);

    expect((new EventPolicy)->waitlist($user, $event))->toBeFalse();
})->with([
    'organiser' => [Role::Organiser, true, 0],
    'admin' => [Role::Admin, true, 0],
    'unpublished event' => [Role::Attendee, false, 0],
    'seats still available' => [Role::Attendee, true, 5],
]);
