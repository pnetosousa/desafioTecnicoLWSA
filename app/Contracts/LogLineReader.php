<?php

namespace App\Contracts;

use App\DataTransferObjects\RawLogLine;

interface LogLineReader
{
    /**
     * Lê o arquivo em modo streaming a partir de um offset de bytes, linha a linha.
     *
     * @return iterable<RawLogLine>
     */
    public function read(string $filePath, int $fromByteOffset = 0, int $fromLineNumber = 0): iterable;
}
