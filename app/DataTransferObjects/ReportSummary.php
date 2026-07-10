<?php

namespace App\DataTransferObjects;

final readonly class ReportSummary
{
    public function __construct(
        public string $key,
        public string $title,
        public string $filename,
        public int $rowCount,
    ) {}
}
