<?php

namespace App\Services\Reporting;

use App\Contracts\ReportGenerator;
use App\DataTransferObjects\ReportSummary;
use Illuminate\Support\Facades\Storage;

/**
 * Orquestra a geração de todos os relatórios registrados.
 *
 * Aberto para extensão (novo relatório = nova classe ReportGenerator registrada
 * na tag "report.generators" em AppServiceProvider) sem precisar alterar esta classe.
 */
final class GatewayReportService
{
    /**
     * @param  iterable<ReportGenerator>  $reports
     */
    public function __construct(
        private readonly iterable $reports,
        private readonly CsvReportWriter $writer,
        private readonly string $relativeDirectory,
    ) {}

    /**
     * @return ReportSummary[]
     */
    public function generateAll(): array
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory($this->relativeDirectory);

        $summaries = [];

        foreach ($this->reports as $report) {
            $absolutePath = $disk->path($this->relativePath($report->filename()));
            $rowCount = $this->writer->write($report, $absolutePath);

            $summaries[] = new ReportSummary($report->key(), $report->title(), $report->filename(), $rowCount);
        }

        return $summaries;
    }

    public function relativePath(string $filename): string
    {
        return trim($this->relativeDirectory, '/').'/'.$filename;
    }

    public function absolutePath(string $filename): string
    {
        return Storage::disk('local')->path($this->relativePath($filename));
    }

    public function exists(string $filename): bool
    {
        return Storage::disk('local')->exists($this->relativePath($filename));
    }

    public function lastModified(string $filename): ?int
    {
        return $this->exists($filename)
            ? Storage::disk('local')->lastModified($this->relativePath($filename))
            : null;
    }

    /**
     * @return ReportGenerator[]
     */
    public function definitions(): array
    {
        return $this->reports instanceof \Traversable
            ? iterator_to_array($this->reports)
            : (array) $this->reports;
    }
}
