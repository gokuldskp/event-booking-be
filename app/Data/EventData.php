<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class EventData
{
    public function __construct(
        public string $title,
        public CarbonImmutable $date,
        public int $totalSeats,
        public string $price,
        public string $venue
    ) {}

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'date' => $this->date,
            'total_seats' => $this->totalSeats,
            'price' => $this->price,
            'venue' => $this->venue,
        ];
    }
}
