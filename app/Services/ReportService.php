<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

class ReportService
{
    public function start(
        ReservationService $reservationService,
        Report $report)
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('reports');
        $file = fopen($disk->path($report->file_path), 'w');

        fputcsv($file, ['Name', 'Amount']);
        $reservationService->process(
            $report->event_id,
            function (Collection $reservations) use ($file) {
                foreach ($reservations as $reservation) {
                    fputcsv($file, [$reservation->attendee->name, $reservation->event->price]);
                }
            }
        );

        $report->status = ReportStatus::Completed;
        $report->save();
    }
}
