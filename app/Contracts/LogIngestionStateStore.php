<?php

namespace App\Contracts;

use App\DataTransferObjects\IngestionCheckpoint;

interface LogIngestionStateStore
{
    public function getCheckpoint(string $filePath): IngestionCheckpoint;

    public function saveCheckpoint(string $filePath, IngestionCheckpoint $checkpoint): void;

    public function reset(string $filePath): void;
}
