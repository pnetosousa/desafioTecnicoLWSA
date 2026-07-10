<?php

namespace App\DataTransferObjects;

use Carbon\CarbonImmutable;

final readonly class GatewayLogEntry
{
    public function __construct(
        public ?string $consumerId,
        public ?string $serviceId,
        public ?string $serviceName,
        public ?string $routeId,
        public ?string $method,
        public ?string $uri,
        public ?int $responseStatus,
        public ?int $latencyRequest,
        public ?int $latencyProxy,
        public ?int $latencyGateway,
        public ?string $clientIp,
        public CarbonImmutable $createdAt,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'consumer_id' => $this->consumerId,
            'service_id' => $this->serviceId,
            'service_name' => $this->serviceName,
            'route_id' => $this->routeId,
            'method' => $this->method,
            'uri' => $this->uri,
            'response_status' => $this->responseStatus,
            'latency_request' => $this->latencyRequest,
            'latency_proxy' => $this->latencyProxy,
            'latency_gateway' => $this->latencyGateway,
            'client_ip' => $this->clientIp,
            'created_at' => $this->createdAt,
        ];
    }
}
