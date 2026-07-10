<?php

namespace App\Services\Reporting\Reports;

use App\Contracts\ReportGenerator;
use App\Models\GatewayLog;
use Illuminate\Support\Facades\DB;

final class RequestsByConsumerReport implements ReportGenerator
{
    public function key(): string
    {
        return 'requests_by_consumer';
    }

    public function title(): string
    {
        return 'Total de requisições por consumidor';
    }

    public function filename(): string
    {
        return 'requests_by_consumer.csv';
    }

    public function headers(): array
    {
        return ['consumer_id', 'total_requests'];
    }

    public function rows(): iterable
    {
        return GatewayLog::query()
            ->select('consumer_id', DB::raw('COUNT(*) as total_requests'))
            ->groupBy('consumer_id')
            ->orderByDesc('total_requests')
            ->cursor()
            ->map(fn ($row) => [$row->consumer_id ?? 'unknown', $row->total_requests]);
    }
}
