<?php

namespace App\Services\LogProcessing;

use App\Contracts\LogLineReader;
use App\DataTransferObjects\RawLogLine;
use Generator;
use RuntimeException;

/**
 * Lê o arquivo linha a linha via streaming (fopen/fgets), sem nunca carregar
 * o conteúdo inteiro em memória — essencial para arquivos de dezenas/centenas de MB.
 */
final class StreamLogLineReader implements LogLineReader
{
    public function read(string $filePath, int $fromByteOffset = 0, int $fromLineNumber = 0): iterable
    {
        return $this->stream($filePath, $fromByteOffset, $fromLineNumber);
    }

    /**
     * @return Generator<RawLogLine>
     */
    private function stream(string $filePath, int $fromByteOffset, int $fromLineNumber): Generator
    {
        $handle = fopen($filePath, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Não foi possível abrir o arquivo: {$filePath}");
        }

        try {
            if ($fromByteOffset > 0) {
                fseek($handle, $fromByteOffset);
            }

            $lineNumber = $fromLineNumber;

            while (($line = fgets($handle)) !== false) {
                $lineNumber++;
                $endOffset = ftell($handle);
                $content = trim($line);

                if ($content === '') {
                    continue;
                }

                yield new RawLogLine($content, $lineNumber, $endOffset);
            }
        } finally {
            fclose($handle);
        }
    }
}
