<?php

namespace App\Repositories;

use App\Contracts\GatewayLogRepository;
use App\Models\GatewayLog;
use Carbon\CarbonImmutable;

final class EloquentGatewayLogRepository implements GatewayLogRepository
{
    public function insertMany(array $entries, CarbonImmutable $processedAt): int
    {
        if ($entries === []) {
            return 0;
        }

        $rows = array_map(
            fn ($entry) => [
                ...$entry->toArray(),
                'processed_at' => $processedAt,
            ],
            $entries,
        );

        GatewayLog::query()->insert($rows);

        return count($rows);
    }
}
