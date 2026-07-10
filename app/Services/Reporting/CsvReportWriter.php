<?php

namespace App\Services\Reporting;

use App\Contracts\ReportGenerator;
use RuntimeException;

/**
 * Escreve um ReportGenerator em disco como CSV via streaming (fputcsv),
 * sem materializar o resultado inteiro em memória.
 */
final class CsvReportWriter
{
    private const string SEPARATOR = ',';

    private const string ENCLOSURE = '"';

    private const string ESCAPE = '\\';

    public function write(ReportGenerator $report, string $absolutePath): int
    {
        $handle = fopen($absolutePath, 'wb');

        if ($handle === false) {
            throw new RuntimeException("Não foi possível criar o arquivo de relatório: {$absolutePath}");
        }

        $rowCount = 0;

        try {
            fputcsv($handle, $report->headers(), self::SEPARATOR, self::ENCLOSURE, self::ESCAPE);

            foreach ($report->rows() as $row) {
                fputcsv($handle, $row, self::SEPARATOR, self::ENCLOSURE, self::ESCAPE);
                $rowCount++;
            }
        } finally {
            fclose($handle);
        }

        return $rowCount;
    }
}
