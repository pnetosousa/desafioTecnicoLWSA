<?php

namespace App\DataTransferObjects;

final readonly class IngestionCheckpoint
{
    public function __construct(
        public int $bytesProcessed = 0,
        public int $linesProcessed = 0,
        public int $linesSkipped = 0,
    ) {}
}
