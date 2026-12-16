<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\EventData;
use Illuminate\Foundation\Http\FormRequest;

class EventRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|string',
            'date' => 'required|date',
            'total_seats' => 'required|integer|min:1',
            'price' => 'required|decimal:0,2',
            'venue' => 'required|string',
        ];
    }

    public function toData(): EventData
    {
        return new EventData(
            title: $this->validated('title'),
            date: $this->date('date')->toImmutable(),
            totalSeats: $this->integer('total_seats'),
            price: $this->string('price')->value(),
            venue: $this->validated('venue'),
        );
    }
}
