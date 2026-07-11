<?php

namespace Tests\Feature;

use App\Contracts\LogIngestionService;
use App\Models\GatewayLog;
use App\Models\LogIngestionState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GatewayLogIngestionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Conforme decisão do time: a suíte usa o arquivo de logs real e completo
     * (100.000 linhas / ~118MB) em vez de uma amostra reduzida, tanto para validar
     * a ingestão ponta a ponta quanto o comportamento realmente incremental.
     */
    private function realLogsPath(): ?string
    {
        $path = base_path('logs.txt/logs.txt');

        return is_file($path) ? $path : null;
    }

    #[Test]
    public function command_fails_gracefully_when_the_file_does_not_exist(): void
    {
        $exitCode = Artisan::call('logs:process', ['path' => '/does/not/exist.txt']);

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('não encontrado', Artisan::output());
        self::assertSame(0, GatewayLog::query()->count());
    }

    #[Test]
    public function processes_the_full_real_log_file_and_persists_every_valid_line(): void
    {
        $path = $this->realLogsPath();

        if ($path === null) {
            self::markTestSkipped('logs.txt não encontrado neste ambiente — coloque o arquivo em logs.txt/logs.txt para rodar este teste.');
        }

        $exitCode = Artisan::call('logs:process', ['path' => $path]);

        self::assertSame(0, $exitCode);
        self::assertSame(100000, GatewayLog::query()->count());

        $state = LogIngestionState::query()->where('file_path', realpath($path))->first();
        self::assertNotNull($state);
        self::assertSame(100000, $state->lines_processed);
        self::assertSame(0, $state->lines_skipped);

        $sample = GatewayLog::query()->first();
        self::assertMatchesRegularExpression(
            '/^[0-9a-f-]{36}$/',
            $sample->consumer_id,
        );
        self::assertNotNull($sample->created_at);
        self::assertNotNull($sample->processed_at);
        self::assertTrue($sample->processed_at->greaterThan($sample->created_at));
    }

    #[Test]
    public function reprocessing_the_same_unchanged_file_does_not_duplicate_records(): void
    {
        $path = $this->realLogsPath();

        if ($path === null) {
            self::markTestSkipped('logs.txt não encontrado neste ambiente.');
        }

        Artisan::call('logs:process', ['path' => $path]);
        self::assertSame(100000, GatewayLog::query()->count());

        Artisan::call('logs:process', ['path' => $path]);

        self::assertSame(100000, GatewayLog::query()->count());
        self::assertStringContainsString('Nenhuma linha nova', Artisan::output());
    }

    #[Test]
    public function resumes_incrementally_when_new_lines_are_appended_to_the_file(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'gwlog_incremental_');
        file_put_contents($tempFile, $this->validLine(1600000000)."\n".$this->validLine(1600000001)."\n");

        try {
            $service = $this->app->make(LogIngestionService::class);

            $first = $service->process($tempFile);
            self::assertSame(2, $first->linesInsertedThisRun);
            self::assertSame(2, GatewayLog::query()->count());

            // Nada mudou: uma nova execução não deve reler nada.
            $second = $service->process($tempFile);
            self::assertSame(0, $second->linesReadThisRun);
            self::assertSame(2, GatewayLog::query()->count());

            // Simula o gateway anexando novas requisições ao arquivo (uma válida, uma corrompida).
            file_put_contents(
                $tempFile,
                $this->validLine(1600000002)."\nnot-json-at-all\n",
                FILE_APPEND,
            );

            $third = $service->process($tempFile);
            self::assertSame(2, $third->linesReadThisRun);
            self::assertSame(1, $third->linesInsertedThisRun);
            self::assertSame(1, $third->linesSkippedThisRun);
            self::assertSame(3, GatewayLog::query()->count());
        } finally {
            @unlink($tempFile);
        }
    }

    #[Test]
    public function restarts_processing_when_the_file_is_replaced_by_a_smaller_one(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'gwlog_truncated_');
        file_put_contents($tempFile, implode("\n", [
            $this->validLine(1600000000),
            $this->validLine(1600000001),
            $this->validLine(1600000002),
        ])."\n");

        try {
            $service = $this->app->make(LogIngestionService::class);

            $service->process($tempFile);
            self::assertSame(3, GatewayLog::query()->count());

            // Arquivo é "rotacionado": substituído por um menor.
            file_put_contents($tempFile, $this->validLine(1700000000)."\n");

            $result = $service->process($tempFile);
            self::assertSame(1, $result->linesReadThisRun);
            self::assertSame(4, GatewayLog::query()->count());
        } finally {
            @unlink($tempFile);
        }
    }

    private function validLine(int $startedAt): string
    {
        return json_encode([
            'started_at' => $startedAt,
            'authenticated_entity' => ['consumer_id' => ['uuid' => '72b34d31-4c14-3bae-9cc6-516a0939c9d6']],
            'service' => ['id' => 'c3e86413-648a-3552-90c3-b13491ee07d6', 'name' => 'ritchie'],
            'route' => ['id' => '0636a119-b7ee-3828-ae83-5f7ebbb99831'],
            'request' => ['method' => 'GET', 'uri' => '/'],
            'response' => ['status' => 200],
            'latencies' => ['proxy' => 100, 'gateway' => 5, 'request' => 120],
            'client_ip' => '127.0.0.1',
        ]);
    }
}
