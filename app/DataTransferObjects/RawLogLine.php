<?php

namespace App\DataTransferObjects;

final readonly class RawLogLine
{
    public function __construct(
        public string $content,
        public int $lineNumber,
        public int $endByteOffset,
    ) {}
}
