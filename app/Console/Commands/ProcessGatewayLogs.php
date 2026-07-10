<?php

namespace App\Console\Commands;

use App\Contracts\LogIngestionService;
use App\Exceptions\LogFileNotFoundException;
use Illuminate\Console\Command;

class ProcessGatewayLogs extends Command
{
    protected $signature = 'logs:process
        {path : Caminho para o arquivo de logs NDJSON do API Gateway}';

    protected $description = 'Processa incrementalmente um arquivo de logs do API Gateway e persiste os registros no banco.';

    public function handle(LogIngestionService $service): int
    {
        $path = $this->argument('path');

        $this->info("Processando: {$path}");

        $start = microtime(true);

        try {
            $result = $service->process($path);
        } catch (LogFileNotFoundException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $elapsed = round(microtime(true) - $start, 2);

        if ($result->linesReadThisRun === 0) {
            $this->info('Nenhuma linha nova encontrada — arquivo já estava totalmente processado.');
        }

        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Linhas lidas nesta execução', $result->linesReadThisRun],
                ['Registros inseridos nesta execução', $result->linesInsertedThisRun],
                ['Linhas inválidas puladas nesta execução', $result->linesSkippedThisRun],
                ['Total de linhas já processadas (acumulado)', $result->totalLinesProcessed],
                ['Tempo de execução (s)', $elapsed],
            ],
        );

        return self::SUCCESS;
    }
}
