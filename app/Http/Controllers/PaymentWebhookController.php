<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Http\Requests\PaymentWebhookRequest;
use App\Services\ReservationService;

class PaymentWebhookController extends Controller
{
    public function __invoke(
        PaymentWebhookRequest $request,
        ReservationService $service)
    {
        if ($request->enum('status', PaymentStatus::class) === PaymentStatus::Paid) {
            $service->confirm($request->payment_ref);

            return;
        }

        $service->reject($request->payment_ref);
    }
}
