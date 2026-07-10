<?php

namespace Tests\Unit\Services\LogProcessing;

use App\Exceptions\InvalidLogLineException;
use App\Services\LogProcessing\JsonGatewayLogEntryParser;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class JsonGatewayLogEntryParserTest extends TestCase
{
    private JsonGatewayLogEntryParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new JsonGatewayLogEntryParser(timezone: 'America/Sao_Paulo');
    }

    #[Test]
    public function parses_a_real_gateway_log_line_with_object_shaped_consumer_id_and_seconds_timestamp(): void
    {
        // Linha real extraída de logs.txt: consumer_id vem como {"uuid": "..."} e started_at em segundos (10 dígitos).
        $line = '{"request":{"method":"GET","uri":"\/","url":"http:\/\/yost.com","size":174,"querystring":[],"headers":{"accept":"*\/*","host":"yost.com","user-agent":"curl\/7.37.1"}},"upstream_uri":"\/","response":{"status":500,"size":878,"headers":{"Content-Length":"197","via":"gateway\/1.3.0","Connection":"close","access-control-allow-credentials":"true","Content-Type":"application\/json","server":"nginx","access-control-allow-origin":"*"}},"authenticated_entity":{"consumer_id":{"uuid":"72b34d31-4c14-3bae-9cc6-516a0939c9d6"}},"route":{"created_at":1564823899,"hosts":"miller.com","id":"0636a119-b7ee-3828-ae83-5f7ebbb99831","methods":["GET","POST","PUT","DELETE","PATCH","OPTIONS","HEAD"],"paths":["\/"],"preserve_host":false,"protocols":["http","https"],"regex_priority":0,"service":{"id":"c3e86413-648a-3552-90c3-b13491ee07d6"},"strip_path":true,"updated_at":1564823899},"service":{"connect_timeout":60000,"created_at":1563589483,"host":"ritchie.com","id":"c3e86413-648a-3552-90c3-b13491ee07d6","name":"ritchie","path":"\/","port":80,"protocol":"http","read_timeout":60000,"retries":5,"updated_at":1563589483,"write_timeout":60000},"latencies":{"proxy":1836,"gateway":8,"request":1058},"client_ip":"75.241.168.121","started_at":1566660387}';

        $entry = $this->parser->parse($line);

        self::assertSame('72b34d31-4c14-3bae-9cc6-516a0939c9d6', $entry->consumerId);
        self::assertSame('c3e86413-648a-3552-90c3-b13491ee07d6', $entry->serviceId);
        self::assertSame('ritchie', $entry->serviceName);
        self::assertSame('0636a119-b7ee-3828-ae83-5f7ebbb99831', $entry->routeId);
        self::assertSame('GET', $entry->method);
        self::assertSame('/', $entry->uri);
        self::assertSame(500, $entry->responseStatus);
        self::assertSame(1058, $entry->latencyRequest);
        self::assertSame(1836, $entry->latencyProxy);
        self::assertSame(8, $entry->latencyGateway);
        self::assertSame('75.241.168.121', $entry->clientIp);
        self::assertSame(1566660387, $entry->createdAt->getTimestamp());
    }

    #[Test]
    public function parses_the_readme_sample_payload_with_plain_string_consumer_id_and_millisecond_timestamp(): void
    {
        $line = json_encode([
            'request' => ['method' => 'GET', 'uri' => '/get'],
            'response' => ['status' => 200],
            'authenticated_entity' => ['consumer_id' => '80f74eef-31b8-45d5-c525-ae532297ea8e'],
            'route' => ['id' => '75818c5f-202d-4b82-a553-6a46e7c9a19e'],
            'service' => ['id' => '0590139e-7481-466c-bcdf-929adcaaf804', 'name' => 'myservice'],
            'latencies' => ['proxy' => 1430, 'gateway' => 9, 'request' => 1921],
            'client_ip' => '127.0.0.1',
            'started_at' => 1433209822425, // milissegundos
        ]);

        $entry = $this->parser->parse($line);

        self::assertSame('80f74eef-31b8-45d5-c525-ae532297ea8e', $entry->consumerId);
        self::assertSame(1433209822, $entry->createdAt->getTimestamp());
    }

    #[Test]
    public function throws_for_malformed_json(): void
    {
        $this->expectException(InvalidLogLineException::class);

        $this->parser->parse('{not-valid-json');
    }

    #[Test]
    public function throws_when_started_at_is_missing(): void
    {
        $this->expectException(InvalidLogLineException::class);

        $this->parser->parse(json_encode(['request' => ['method' => 'GET']]));
    }

    #[Test]
    public function returns_null_fields_when_optional_data_is_absent(): void
    {
        $entry = $this->parser->parse(json_encode(['started_at' => 1600000000]));

        self::assertNull($entry->consumerId);
        self::assertNull($entry->serviceName);
        self::assertNull($entry->responseStatus);
    }

    #[Test]
    public function converts_started_at_to_the_configured_timezone(): void
    {
        // 1566660387 = 2019-08-24 15:26:27 UTC = 2019-08-24 12:26:27 America/Sao_Paulo (UTC-3).
        $entry = $this->parser->parse(json_encode(['started_at' => 1566660387]));

        self::assertSame('2019-08-24 12:26:27', $entry->createdAt->format('Y-m-d H:i:s'));
        self::assertSame('America/Sao_Paulo', $entry->createdAt->timezoneName);
        // O instante (epoch) é o mesmo independentemente do timezone de exibição.
        self::assertSame(1566660387, $entry->createdAt->getTimestamp());
    }

    #[Test]
    public function truncates_uris_longer_than_the_column_limit(): void
    {
        $longUri = '/'.str_repeat('a', 3000);

        $entry = $this->parser->parse(json_encode([
            'started_at' => 1600000000,
            'request' => ['uri' => $longUri],
        ]));

        self::assertSame(2048, mb_strlen($entry->uri));
    }
}
