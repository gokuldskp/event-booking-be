<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Http\Resources\ReportResource;
use App\Jobs\GenerateReport;
use App\Models\Event;
use App\Models\Report;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function store(Event $event)
    {
        Gate::authorize('isAdmin', Report::class);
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

    public function show(Event $event, Report $report)
    {
        Gate::authorize('isAdmin', Report::class);
        return ReportResource::make($report);
    }
    
    public function all()
    {
        Gate::authorize('isAdmin', Report::class);
        return ReportResource::collection(Report::all());
    }
}
