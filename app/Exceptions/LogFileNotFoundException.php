<?php

namespace App\Exceptions;

use RuntimeException;

final class LogFileNotFoundException extends RuntimeException
{
    public static function forPath(string $path): self
    {
        return new self(sprintf('Arquivo de log não encontrado ou ilegível: "%s".', $path));
    }
}
