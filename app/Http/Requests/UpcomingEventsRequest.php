<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpcomingEventsRequest extends FormRequest
{
    public function rules()
    {
        return [
            'page' => 'required|integer|min:1',
            'venue' => 'sometimes|string|max:255',
            'from' => 'sometimes|date|after_or_equal:now',
            'to' => 'sometimes|date|after_or_equal:from'
        ];
    }
}