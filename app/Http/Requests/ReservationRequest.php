<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ReservationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required',
                Rule::enum(ReservationStatus::class)->except(ReservationStatus::Completed)],
        ];
    }
}
