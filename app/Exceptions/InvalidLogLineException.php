<?php

namespace App\Exceptions;

use RuntimeException;

final class InvalidLogLineException extends RuntimeException
{
    public static function malformedJson(): self
    {
        return new self('Linha de log não é um JSON válido.');
    }

    public static function missingField(string $field): self
    {
        return new self(sprintf('Campo obrigatório "%s" ausente ou inválido na linha de log.', $field));
    }
}
