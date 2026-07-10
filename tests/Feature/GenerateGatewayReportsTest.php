<?php

namespace Tests\Feature;

use App\Models\GatewayLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GenerateGatewayReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seedKnownGatewayLogs();
    }

    #[Test]
    public function generates_the_three_expected_csv_files(): void
    {
        $exitCode = Artisan::call('reports:generate');

        self::assertSame(0, $exitCode);

        Storage::disk('local')->assertExists('reports/requests_by_consumer.csv');
        Storage::disk('local')->assertExists('reports/requests_by_service.csv');
        Storage::disk('local')->assertExists('reports/latency_avg_by_service.csv');
    }

    #[Test]
    public function requests_by_consumer_report_totals_are_correct(): void
    {
        Artisan::call('reports:generate');

        $rows = $this->readCsv('reports/requests_by_consumer.csv');

        self::assertSame(['consumer_id', 'total_requests'], $rows[0]);
        self::assertContains(['consumer-a', '3'], $rows);
        self::assertContains(['consumer-b', '2'], $rows);
    }

    #[Test]
    public function requests_by_service_report_totals_are_correct(): void
    {
        Artisan::call('reports:generate');

        $rows = $this->readCsv('reports/requests_by_service.csv');

        self::assertSame(['service_name', 'total_requests'], $rows[0]);
        self::assertContains(['service-x', '3'], $rows);
        self::assertContains(['service-y', '2'], $rows);
    }

    #[Test]
    public function average_latency_by_service_report_computes_correct_averages(): void
    {
        Artisan::call('reports:generate');

        $rows = $this->readCsv('reports/latency_avg_by_service.csv');

        self::assertSame(
            ['service_name', 'avg_latency_request_ms', 'avg_latency_proxy_ms', 'avg_latency_gateway_ms'],
            $rows[0],
        );

        // service-x: latencies de requisição 100, 200, 300 -> média 200
        $serviceX = collect($rows)->first(fn ($row) => $row[0] === 'service-x');
        self::assertSame('200.00', $serviceX[1]);

        // service-y: latencies de requisição 50, 150 -> média 100
        $serviceY = collect($rows)->first(fn ($row) => $row[0] === 'service-y');
        self::assertSame('100.00', $serviceY[1]);
    }

    private function seedKnownGatewayLogs(): void
    {
        $now = CarbonImmutable::now();

        $rows = [
            ['consumer_id' => 'consumer-a', 'service_name' => 'service-x', 'latency_request' => 100, 'latency_proxy' => 90, 'latency_gateway' => 5],
            ['consumer_id' => 'consumer-a', 'service_name' => 'service-x', 'latency_request' => 200, 'latency_proxy' => 190, 'latency_gateway' => 5],
            ['consumer_id' => 'consumer-a', 'service_name' => 'service-x', 'latency_request' => 300, 'latency_proxy' => 290, 'latency_gateway' => 5],
            ['consumer_id' => 'consumer-b', 'service_name' => 'service-y', 'latency_request' => 50, 'latency_proxy' => 40, 'latency_gateway' => 5],
            ['consumer_id' => 'consumer-b', 'service_name' => 'service-y', 'latency_request' => 150, 'latency_proxy' => 140, 'latency_gateway' => 5],
        ];

        foreach ($rows as $row) {
            GatewayLog::query()->create([
                ...$row,
                'created_at' => $now->subDay(),
                'processed_at' => $now,
            ]);
        }
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readCsv(string $relativePath): array
    {
        $absolutePath = Storage::disk('local')->path($relativePath);

        return array_map(fn ($line) => str_getcsv($line, ',', '"', '\\'), file($absolutePath));
    }
}
