<?php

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