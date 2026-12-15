<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Http\Resources\ReportResource;
use App\Jobs\GenerateReport;
use App\Models\Event;
use App\Models\Report;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function store(Event $event) {
        $path = 'reports/'.Str::random(10).'.csv';

        $report = Report::create([
            'event_id' => $event->id,
            'file_path' => $path,
            'status' => ReportStatus::InProgress,
        ]);
        GenerateReport::dispatch($report, $path)->onQueue('generate_report');
        return response()->json([
            'report' => $report,
        ]);
    }

    public function index()
    {
        return ReportResource::collection(Report::all());
    }
}