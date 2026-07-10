<?php

return [
    /*
     * Quantidade de linhas parseadas acumuladas em memória antes de cada
     * insert em lote no banco. Também é o intervalo em que o checkpoint
     * de processamento incremental é salvo (resiliência a interrupções).
     */
    'ingestion_chunk_size' => (int) env('GATEWAY_LOGS_CHUNK_SIZE', 1000),

    /*
     * Diretório (dentro do disco "local") onde os relatórios CSV são gerados.
     */
    'reports_path' => env('GATEWAY_LOGS_REPORTS_PATH', 'reports'),
];
