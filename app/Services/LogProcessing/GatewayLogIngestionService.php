<?php

namespace App\Services\LogProcessing;

use App\Contracts\GatewayLogRepository;
use App\Contracts\LogEntryParser;
use App\Contracts\LogIngestionService;
use App\Contracts\LogIngestionStateStore;
use App\Contracts\LogLineReader;
use App\DataTransferObjects\GatewayLogEntry;
use App\DataTransferObjects\IngestionCheckpoint;
use App\DataTransferObjects\IngestionResult;
use App\Exceptions\InvalidLogLineException;
use App\Exceptions\LogFileNotFoundException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Orquestra a leitura, o parsing e a persistência incremental de um arquivo de log.
 *
 * Incrementalidade: o offset de bytes/linhas já processados de cada arquivo fica
 * registrado em `log_ingestion_states`. Rodar o comando novamente sobre o mesmo
 * arquivo processa apenas o conteúdo adicionado desde a última execução.
 */
final class GatewayLogIngestionService implements LogIngestionService
{
    public function __construct(
        private readonly LogLineReader $reader,
        private readonly LogEntryParser $parser,
        private readonly GatewayLogRepository $repository,
        private readonly LogIngestionStateStore $stateStore,
        private readonly int $chunkSize = 1000,
    ) {}

    public function process(string $path): IngestionResult
    {
        $realPath = realpath($path);

        if ($realPath === false || ! is_readable($realPath)) {
            throw LogFileNotFoundException::forPath($path);
        }

        $fileSize = filesize($realPath);
        $checkpoint = $this->stateStore->getCheckpoint($realPath);

        if ($checkpoint->bytesProcessed > $fileSize) {
            // Arquivo foi truncado ou substituído por um menor: reinicia o processamento.
            $this->stateStore->reset($realPath);
            $checkpoint = new IngestionCheckpoint;
        }

        if ($checkpoint->bytesProcessed === $fileSize) {
            return new IngestionResult($realPath, 0, 0, 0, $checkpoint->linesProcessed, $checkpoint->bytesProcessed);
        }

        $processedAt = CarbonImmutable::now();

        $linesReadThisRun = 0;
        $linesInsertedThisRun = 0;
        $linesSkippedThisRun = 0;

        $bytesProcessed = $checkpoint->bytesProcessed;
        $linesProcessed = $checkpoint->linesProcessed;
        $linesSkipped = $checkpoint->linesSkipped;

        /** @var GatewayLogEntry[] $buffer */
        $buffer = [];

        foreach ($this->reader->read($realPath, $checkpoint->bytesProcessed, $checkpoint->linesProcessed) as $rawLine) {
            $linesReadThisRun++;

            try {
                $buffer[] = $this->parser->parse($rawLine->content);
            } catch (InvalidLogLineException $exception) {
                $linesSkipped++;
                $linesSkippedThisRun++;
                Log::warning('Linha de log inválida ignorada.', [
                    'file' => $realPath,
                    'line' => $rawLine->lineNumber,
                    'reason' => $exception->getMessage(),
                ]);
            }

            $linesProcessed = $rawLine->lineNumber;
            $bytesProcessed = $rawLine->endByteOffset;

            if (count($buffer) >= $this->chunkSize) {
                $linesInsertedThisRun += $this->repository->insertMany($buffer, $processedAt);
                $buffer = [];

                $this->stateStore->saveCheckpoint(
                    $realPath,
                    new IngestionCheckpoint($bytesProcessed, $linesProcessed, $linesSkipped),
                );
            }
        }

        if ($buffer !== []) {
            $linesInsertedThisRun += $this->repository->insertMany($buffer, $processedAt);
        }

        $this->stateStore->saveCheckpoint(
            $realPath,
            new IngestionCheckpoint($bytesProcessed, $linesProcessed, $linesSkipped),
        );

        return new IngestionResult(
            filePath: $realPath,
            linesReadThisRun: $linesReadThisRun,
            linesInsertedThisRun: $linesInsertedThisRun,
            linesSkippedThisRun: $linesSkippedThisRun,
            totalLinesProcessed: $linesProcessed,
            totalBytesProcessed: $bytesProcessed,
        );
    }
}
