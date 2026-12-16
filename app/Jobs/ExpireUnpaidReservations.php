<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\ReservationService;

class ExpireUnpaidReservations
{
    public function __invoke(ReservationService $service)
    {
        foreach ($service->expired() as $expired) {
            $service->expire($expired);
        }
    }
}
