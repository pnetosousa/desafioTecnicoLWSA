<?php

namespace Tests\Feature;

use App\Models\GatewayLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReportsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    #[Test]
    public function index_shows_pending_status_when_no_report_was_generated_yet(): void
    {
        $response = $this->get('/reports');

        $response->assertOk();
        $response->assertSee('pendente');
        $response->assertSee('requests_by_consumer.csv');
    }

    #[Test]
    public function index_shows_summary_counts_and_generated_reports(): void
    {
        GatewayLog::query()->create([
            'consumer_id' => 'consumer-a',
            'service_name' => 'service-x',
            'latency_request' => 100,
            'latency_proxy' => 90,
            'latency_gateway' => 5,
            'created_at' => CarbonImmutable::now()->subDay(),
            'processed_at' => CarbonImmutable::now(),
        ]);

        Artisan::call('reports:generate');

        $response = $this->get('/reports');

        $response->assertOk();
        $response->assertSee('gerado');
        $response->assertViewHas('summary.total_logs', 1);
    }

    #[Test]
    public function download_returns_404_for_an_unknown_filename(): void
    {
        $response = $this->get('/reports/download/../../.env');

        $response->assertNotFound();
    }

    #[Test]
    public function download_returns_the_generated_file(): void
    {
        Artisan::call('reports:generate');

        $response = $this->get('/reports/download/requests_by_consumer.csv');

        $response->assertOk();
        $response->assertDownload('requests_by_consumer.csv');
    }
}
