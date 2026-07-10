<?php

namespace App\Console\Commands;

use App\Services\Reporting\GatewayReportService;
use Illuminate\Console\Command;

class GenerateGatewayReports extends Command
{
    protected $signature = 'reports:generate';

    protected $description = 'Gera os relatórios CSV de requisições e latência do API Gateway.';

    public function handle(GatewayReportService $reportService): int
    {
        $this->info('Gerando relatórios...');

        $summaries = $reportService->generateAll();

        $this->table(
            ['Relatório', 'Arquivo', 'Linhas'],
            array_map(
                fn ($summary) => [$summary->title, $summary->filename, $summary->rowCount],
                $summaries,
            ),
        );

        return self::SUCCESS;
    }
}
