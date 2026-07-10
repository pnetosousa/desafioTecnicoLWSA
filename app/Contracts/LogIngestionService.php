<?php

namespace App\Contracts;

use App\DataTransferObjects\IngestionResult;
use App\Exceptions\LogFileNotFoundException;

interface LogIngestionService
{
    /**
     * Processa incrementalmente o arquivo de log informado, persistindo apenas o que
     * ainda não havia sido processado em execuções anteriores.
     *
     * @throws LogFileNotFoundException
     */
    public function process(string $path): IngestionResult;
}
