<?php

namespace App\Services\LogProcessing;

use App\Contracts\LogEntryParser;
use App\DataTransferObjects\GatewayLogEntry;
use App\Exceptions\InvalidLogLineException;
use Carbon\CarbonImmutable;

/**
 * Interpreta uma linha NDJSON do API Gateway (formato Kong-like) em um GatewayLogEntry.
 *
 * Lida com duas variações observadas nos dados reais em relação ao exemplo do enunciado:
 *   - `authenticated_entity.consumer_id` pode vir como string simples OU como objeto {"uuid": "..."};
 *   - `started_at` pode vir em segundos (10 dígitos) OU em milissegundos (13 dígitos) desde a época.
 */
final class JsonGatewayLogEntryParser implements LogEntryParser
{
    private const int URI_MAX_LENGTH = 2048;

    /**
     * Epoch em milissegundos sempre resulta em um número >= 1e11 para datas do século 21+,
     * enquanto epoch em segundos só ultrapassa esse valor no ano 5138. Limiar seguro para distinguir os dois.
     */
    private const float MILLISECONDS_THRESHOLD = 1e11;

    public function __construct(
        private readonly string $timezone = 'UTC',
    ) {}

    public function parse(string $rawJsonLine): GatewayLogEntry
    {
        $data = json_decode($rawJsonLine, true);

        if (! is_array($data)) {
            throw InvalidLogLineException::malformedJson();
        }

        $startedAt = $data['started_at'] ?? null;

        if ($startedAt === null || ! is_numeric($startedAt)) {
            throw InvalidLogLineException::missingField('started_at');
        }

        return new GatewayLogEntry(
            consumerId: $this->extractConsumerId($data),
            serviceId: $this->stringOrNull($data['service']['id'] ?? null),
            serviceName: $this->stringOrNull($data['service']['name'] ?? null),
            routeId: $this->stringOrNull($data['route']['id'] ?? null),
            method: $this->stringOrNull($data['request']['method'] ?? null),
            uri: $this->extractUri($data),
            responseStatus: $this->intOrNull($data['response']['status'] ?? null),
            latencyRequest: $this->intOrNull($data['latencies']['request'] ?? null),
            latencyProxy: $this->intOrNull($data['latencies']['proxy'] ?? null),
            latencyGateway: $this->intOrNull($data['latencies']['gateway'] ?? null),
            clientIp: $this->stringOrNull($data['client_ip'] ?? null),
            createdAt: $this->toCarbon((float) $startedAt),
        );
    }

    private function extractConsumerId(array $data): ?string
    {
        $consumerId = $data['authenticated_entity']['consumer_id'] ?? null;

        if (is_array($consumerId)) {
            return $this->stringOrNull($consumerId['uuid'] ?? null);
        }

        return $this->stringOrNull($consumerId);
    }

    private function extractUri(array $data): ?string
    {
        $uri = $this->stringOrNull($data['request']['uri'] ?? null);

        if ($uri === null) {
            return null;
        }

        return mb_substr($uri, 0, self::URI_MAX_LENGTH);
    }

    private function toCarbon(float $startedAt): CarbonImmutable
    {
        $seconds = $startedAt >= self::MILLISECONDS_THRESHOLD
            ? $startedAt / 1000
            : $startedAt;

        return CarbonImmutable::createFromTimestamp((int) $seconds, $this->timezone);
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = (string) $value;

        return $value === '' ? null : $value;
    }

    private function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
