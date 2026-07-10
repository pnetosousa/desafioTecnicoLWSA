<?php

namespace App\Http\Controllers;

use App\Models\GatewayLog;
use App\Models\LogIngestionState;
use App\Services\Reporting\GatewayReportService;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function index(GatewayReportService $reportService): View
    {
        $summary = [
            'total_logs' => GatewayLog::query()->count(),
            'distinct_consumers' => GatewayLog::query()->distinct()->count('consumer_id'),
            'distinct_services' => GatewayLog::query()->distinct()->count('service_name'),
            'last_processed_at' => LogIngestionState::query()->max('last_processed_at'),
        ];

        $reports = array_map(function ($report) use ($reportService) {
            $filename = $report->filename();
            $exists = $reportService->exists($filename);
            $lastModified = $exists ? $reportService->lastModified($filename) : null;

            return [
                'key' => $report->key(),
                'title' => $report->title(),
                'filename' => $filename,
                'exists' => $exists,
                'generated_at' => $lastModified ? date('Y-m-d H:i:s', $lastModified) : null,
                'size' => $exists ? Storage::disk('local')->size($reportService->relativePath($filename)) : null,
            ];
        }, $reportService->definitions());

        return view('reports.index', [
            'summary' => $summary,
            'reports' => $reports,
        ]);
    }

    public function download(GatewayReportService $reportService, string $filename)
    {
        $allowedFilenames = array_map(fn ($report) => $report->filename(), $reportService->definitions());

        abort_unless(
            in_array($filename, $allowedFilenames, true) && $reportService->exists($filename),
            404,
        );

        return response()->download($reportService->absolutePath($filename));
    }
}
