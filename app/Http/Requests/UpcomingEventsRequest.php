<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpcomingEventsRequest extends FormRequest
{
    public function rules()
    {
        return [
            'page' => 'sometimes|integer|min:1',
            'venue' => 'sometimes|string|max:255',
            'from' => 'sometimes|date',
            'to' => 'sometimes|date|after_or_equal:from'
        ];
    }
}