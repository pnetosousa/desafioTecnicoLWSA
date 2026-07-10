<?php

namespace App\Services\Reporting\Reports;

use App\Contracts\ReportGenerator;
use App\Models\GatewayLog;
use Illuminate\Support\Facades\DB;

final class AverageLatencyByServiceReport implements ReportGenerator
{
    public function key(): string
    {
        return 'latency_avg_by_service';
    }

    public function title(): string
    {
        return 'Latência média por serviço (ms)';
    }

    public function filename(): string
    {
        return 'latency_avg_by_service.csv';
    }

    public function headers(): array
    {
        return ['service_name', 'avg_latency_request_ms', 'avg_latency_proxy_ms', 'avg_latency_gateway_ms'];
    }

    public function rows(): iterable
    {
        return GatewayLog::query()
            ->select(
                'service_name',
                DB::raw('AVG(latency_request) as avg_latency_request'),
                DB::raw('AVG(latency_proxy) as avg_latency_proxy'),
                DB::raw('AVG(latency_gateway) as avg_latency_gateway'),
            )
            ->groupBy('service_name')
            ->orderBy('service_name')
            ->cursor()
            ->map(fn ($row) => [
                $row->service_name ?? 'unknown',
                // Formatado em PHP (e não via ROUND() do SQL) para garantir a mesma
                // representação de 2 casas decimais independentemente do driver de banco
                // (ex: MySQL retorna DECIMAL "200.00", SQLite retorna FLOAT 200.0 -> "200").
                $this->formatAverage($row->avg_latency_request),
                $this->formatAverage($row->avg_latency_proxy),
                $this->formatAverage($row->avg_latency_gateway),
            ]);
    }

    private function formatAverage(mixed $value): ?string
    {
        return $value === null ? null : number_format((float) $value, 2, '.', '');
    }
}
