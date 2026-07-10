<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Registro imutável de uma requisição do API Gateway já ingerida.
 *
 * `created_at` reflete quando a requisição ocorreu no Gateway (extraído do log),
 * e não o instante do insert — por isso os timestamps automáticos do Eloquent
 * ficam desligados e ambos os campos são sempre definidos explicitamente pelo pipeline de ingestão.
 */
class GatewayLog extends Model
{
    public $timestamps = false;

    protected $table = 'gateway_logs';

    protected $fillable = [
        'consumer_id',
        'service_id',
        'service_name',
        'route_id',
        'method',
        'uri',
        'response_status',
        'latency_request',
        'latency_proxy',
        'latency_gateway',
        'client_ip',
        'created_at',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'processed_at' => 'datetime',
            'response_status' => 'integer',
            'latency_request' => 'integer',
            'latency_proxy' => 'integer',
            'latency_gateway' => 'integer',
        ];
    }
}
