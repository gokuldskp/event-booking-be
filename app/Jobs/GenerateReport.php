<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Report;
use App\Services\ReportService;
use App\Services\ReservationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateReport implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private Report $report,
        private string $path) {}

    public function handle(
        ReportService $service,
        ReservationService $reservationService)
    {
        return $service->start(
            $reservationService,
            $this->report);
    }
}
