<?php

namespace App\Repositories;

use App\Contracts\LogIngestionStateStore;
use App\DataTransferObjects\IngestionCheckpoint;
use App\Models\LogIngestionState;
use Carbon\CarbonImmutable;

final class EloquentLogIngestionStateStore implements LogIngestionStateStore
{
    public function getCheckpoint(string $filePath): IngestionCheckpoint
    {
        $state = LogIngestionState::query()->where('file_path', $filePath)->first();

        if ($state === null) {
            return new IngestionCheckpoint;
        }

        return new IngestionCheckpoint(
            bytesProcessed: $state->bytes_processed,
            linesProcessed: $state->lines_processed,
            linesSkipped: $state->lines_skipped,
        );
    }

    public function saveCheckpoint(string $filePath, IngestionCheckpoint $checkpoint): void
    {
        LogIngestionState::query()->updateOrCreate(
            ['file_path' => $filePath],
            [
                'bytes_processed' => $checkpoint->bytesProcessed,
                'lines_processed' => $checkpoint->linesProcessed,
                'lines_skipped' => $checkpoint->linesSkipped,
                'last_processed_at' => CarbonImmutable::now(),
            ],
        );
    }

    public function reset(string $filePath): void
    {
        LogIngestionState::query()->where('file_path', $filePath)->delete();
    }
}
