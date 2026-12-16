<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Report;
use App\Services\ReportService;
use App\Services\ReservationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateReport implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 4;
    public array $backoff = [10, 30, 60];

    public function __construct(
        private Report $report) {}

    public function handle(
        ReportService $service,
        ReservationService $reservationService)
    {
        return $service->start(
            $reservationService,
            $this->report);
    }

    public function uniqueId(): string
    {
        return (string) $this->report->event_id;
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to generate report');
    }
    
}
