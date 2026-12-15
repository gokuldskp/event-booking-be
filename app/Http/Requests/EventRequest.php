<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EventRequest extends FormRequest
{

    public function rules(): array
    {
        return [
            'title' => 'required',
            'date' => 'required|date',
            'total_seats' => 'required|integer|min:1',
            'price' => 'required|decimal:0,2',
            'venue' => 'required'
        ];
    }

}