<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'date' => fake()->dateTimeBetween(now()->addWeek(), now()->addMonths(3)),
            'total_seats' => fake()->numberBetween(10, 500),
            'price' => fake()->randomFloat(2, 0, 200),
            'venue' => fake()->city(),
            'organiser_id' => User::factory()->organiser(),
            'published_at' => null,
        ];
    }

    /**
     * Indicate that the event has been published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the event has already taken place.
     */
    public function past(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => fake()->dateTimeBetween(now()->subMonths(3), now()->subDay()),
        ]);
    }
}
