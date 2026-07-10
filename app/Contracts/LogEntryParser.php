<?php

namespace App\Contracts;

use App\DataTransferObjects\GatewayLogEntry;
use App\Exceptions\InvalidLogLineException;

interface LogEntryParser
{
    /**
     * @throws InvalidLogLineException quando a linha não pode ser interpretada.
     */
    public function parse(string $rawJsonLine): GatewayLogEntry;
}
