<?php

namespace Tests\Unit\Services\LogProcessing;

use App\Services\LogProcessing\StreamLogLineReader;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class StreamLogLineReaderTest extends TestCase
{
    private string $tempFile;

    private StreamLogLineReader $reader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempFile = tempnam(sys_get_temp_dir(), 'gwlog_');
        $this->reader = new StreamLogLineReader;
    }

    protected function tearDown(): void
    {
        @unlink($this->tempFile);

        parent::tearDown();
    }

    #[Test]
    public function reads_all_lines_from_the_beginning_and_skips_blank_lines(): void
    {
        file_put_contents($this->tempFile, "line-1\n\nline-2\nline-3\n");

        $lines = iterator_to_array($this->reader->read($this->tempFile));

        self::assertCount(3, $lines);
        self::assertSame(['line-1', 'line-2', 'line-3'], array_map(fn ($l) => $l->content, $lines));
        // Números de linha contam a linha em branco, mesmo que ela seja pulada do conteúdo retornado.
        self::assertSame([1, 3, 4], array_map(fn ($l) => $l->lineNumber, $lines));
    }

    #[Test]
    public function resumes_reading_from_a_given_byte_offset(): void
    {
        file_put_contents($this->tempFile, "line-1\nline-2\nline-3\n");

        $firstPass = iterator_to_array($this->reader->read($this->tempFile));
        $afterFirstLine = $firstPass[0]->endByteOffset;

        $resumed = iterator_to_array($this->reader->read($this->tempFile, $afterFirstLine, 1));

        self::assertSame(['line-2', 'line-3'], array_map(fn ($l) => $l->content, $resumed));
        self::assertSame([2, 3], array_map(fn ($l) => $l->lineNumber, $resumed));
    }

    #[Test]
    public function returns_no_lines_when_offset_is_already_at_end_of_file(): void
    {
        file_put_contents($this->tempFile, "line-1\n");
        $fileSize = filesize($this->tempFile);

        $lines = iterator_to_array($this->reader->read($this->tempFile, $fileSize));

        self::assertCount(0, $lines);
    }
}
