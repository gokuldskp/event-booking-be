<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'payment_ref' => ['required', Rule::exists('reservations', 'payment_ref')],
            'status' => ['required', Rule::enum(PaymentStatus::class)],
        ];
    }
}
