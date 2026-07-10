<?php

namespace App\Providers;

use App\Contracts\GatewayLogRepository;
use App\Contracts\LogEntryParser;
use App\Contracts\LogIngestionService;
use App\Contracts\LogIngestionStateStore;
use App\Contracts\LogLineReader;
use App\Repositories\EloquentGatewayLogRepository;
use App\Repositories\EloquentLogIngestionStateStore;
use App\Services\LogProcessing\GatewayLogIngestionService;
use App\Services\LogProcessing\JsonGatewayLogEntryParser;
use App\Services\LogProcessing\StreamLogLineReader;
use App\Services\Reporting\CsvReportWriter;
use App\Services\Reporting\GatewayReportService;
use App\Services\Reporting\Reports\AverageLatencyByServiceReport;
use App\Services\Reporting\Reports\RequestsByConsumerReport;
use App\Services\Reporting\Reports\RequestsByServiceReport;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LogLineReader::class, StreamLogLineReader::class);

        $this->app->bind(LogEntryParser::class, function ($app) {
            return new JsonGatewayLogEntryParser(
                timezone: (string) config('app.timezone', 'UTC'),
            );
        });

        $this->app->bind(GatewayLogRepository::class, EloquentGatewayLogRepository::class);
        $this->app->bind(LogIngestionStateStore::class, EloquentLogIngestionStateStore::class);

        $this->app->bind(LogIngestionService::class, function ($app) {
            return new GatewayLogIngestionService(
                reader: $app->make(LogLineReader::class),
                parser: $app->make(LogEntryParser::class),
                repository: $app->make(GatewayLogRepository::class),
                stateStore: $app->make(LogIngestionStateStore::class),
                chunkSize: (int) config('gateway_logs.ingestion_chunk_size', 1000),
            );
        });

        $this->app->tag([
            RequestsByConsumerReport::class,
            RequestsByServiceReport::class,
            AverageLatencyByServiceReport::class,
        ], 'report.generators');

        $this->app->singleton(GatewayReportService::class, function ($app) {
            return new GatewayReportService(
                reports: $app->tagged('report.generators'),
                writer: $app->make(CsvReportWriter::class),
                relativeDirectory: (string) config('gateway_logs.reports_path', 'reports'),
            );
        });
    }

    public function boot(): void
    {
        //
    }
}
