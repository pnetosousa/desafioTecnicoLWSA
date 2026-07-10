<?php

namespace App\Services\Reporting\Reports;

use App\Contracts\ReportGenerator;
use App\Models\GatewayLog;
use Illuminate\Support\Facades\DB;

final class RequestsByServiceReport implements ReportGenerator
{
    public function key(): string
    {
        return 'requests_by_service';
    }

    public function title(): string
    {
        return 'Total de requisições por serviço';
    }

    public function filename(): string
    {
        return 'requests_by_service.csv';
    }

    public function headers(): array
    {
        return ['service_name', 'total_requests'];
    }

    public function rows(): iterable
    {
        return GatewayLog::query()
            ->select('service_name', DB::raw('COUNT(*) as total_requests'))
            ->groupBy('service_name')
            ->orderByDesc('total_requests')
            ->cursor()
            ->map(fn ($row) => [$row->service_name ?? 'unknown', $row->total_requests]);
    }
}
