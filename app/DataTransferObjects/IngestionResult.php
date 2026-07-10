<?php

namespace App\DataTransferObjects;

final readonly class IngestionResult
{
    public function __construct(
        public string $filePath,
        public int $linesReadThisRun,
        public int $linesInsertedThisRun,
        public int $linesSkippedThisRun,
        public int $totalLinesProcessed,
        public int $totalBytesProcessed,
    ) {}
}
