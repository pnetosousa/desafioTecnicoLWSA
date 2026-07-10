<?php

namespace Tests\Unit\Services\Reporting;

use App\Contracts\ReportGenerator;
use App\Services\Reporting\CsvReportWriter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CsvReportWriterTest extends TestCase
{
    #[Test]
    public function writes_headers_and_rows_and_returns_the_row_count(): void
    {
        $report = new class implements ReportGenerator
        {
            public function key(): string
            {
                return 'stub';
            }

            public function title(): string
            {
                return 'Stub Report';
            }

            public function filename(): string
            {
                return 'stub.csv';
            }

            public function headers(): array
            {
                return ['name', 'total'];
            }

            public function rows(): iterable
            {
                yield ['alice', 3];
                yield ['bob', 5];
            }
        };

        $path = tempnam(sys_get_temp_dir(), 'csv_').'.csv';
        $writer = new CsvReportWriter;

        $rowCount = $writer->write($report, $path);

        self::assertSame(2, $rowCount);

        $lines = array_map(fn ($line) => str_getcsv($line, ',', '"', '\\'), file($path));
        self::assertSame(['name', 'total'], $lines[0]);
        self::assertSame(['alice', '3'], $lines[1]);
        self::assertSame(['bob', '5'], $lines[2]);

        unlink($path);
    }
}
