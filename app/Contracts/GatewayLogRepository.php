<?php

namespace App\Contracts;

use App\DataTransferObjects\GatewayLogEntry;
use Carbon\CarbonImmutable;

interface GatewayLogRepository
{
    /**
     * Insere um lote de registros já processados, marcando todos com o mesmo `processed_at`.
     *
     * @param  GatewayLogEntry[]  $entries
     * @return int quantidade de registros inseridos
     */
    public function insertMany(array $entries, CarbonImmutable $processedAt): int;
}
