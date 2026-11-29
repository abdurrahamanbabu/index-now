<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Tests\Unit;

use AbdurRahaman\IndexNow\Responses\IndexNowResponse;
use AbdurRahaman\IndexNow\Tests\TestCase;

class IndexNowResponseTest extends TestCase
{
    public function test_successful_response(): void
    {
        $response = IndexNowResponse::success(200, 'OK', ['https://example.com']);

        $this->assertTrue($response->successful());
        $this->assertFalse($response->failed());
        $this->assertSame(200, $response->status());
        $this->assertSame('OK', $response->message());
        $this->assertSame(['https://example.com'], $response->submittedUrls());
        $this->assertEmpty($response->errors());
    }

    public function test_failure_response(): void
    {
        $response = IndexNowResponse::failure(400, 'Bad request', ['Invalid payload']);

        $this->assertFalse($response->successful());
        $this->assertTrue($response->failed());
        $this->assertSame(400, $response->status());
        $this->assertSame(['Invalid payload'], $response->errors());
    }

    public function test_to_array(): void
    {
        $response = IndexNowResponse::success(202, 'Accepted', ['https://example.com/a']);

        $array = $response->toArray();

        $this->assertTrue($array['success']);
        $this->assertSame(202, $array['status']);
        $this->assertSame('Accepted', $array['message']);
        $this->assertSame(['https://example.com/a'], $array['submitted_urls']);
    }

    public function test_from_batches_all_success(): void
    {
        $batch1 = IndexNowResponse::success(200, 'OK', ['https://example.com/1']);
        $batch2 = IndexNowResponse::success(200, 'OK', ['https://example.com/2']);

        $combined = IndexNowResponse::fromBatches([$batch1, $batch2]);

        $this->assertTrue($combined->successful());
        $this->assertSame(200, $combined->status());
        $this->assertCount(2, $combined->submittedUrls());
        $this->assertCount(2, $combined->batches());
    }

    public function test_from_batches_partial_failure(): void
    {
        $batch1 = IndexNowResponse::success(200, 'OK', ['https://example.com/1']);
        $batch2 = IndexNowResponse::failure(429, 'Rate limited', ['Too many requests']);

        $combined = IndexNowResponse::fromBatches([$batch1, $batch2]);

        $this->assertFalse($combined->successful());
        $this->assertSame(207, $combined->status());
        $this->assertNotEmpty($combined->errors());
    }

    public function test_json_serialization(): void
    {
        $response = IndexNowResponse::success(200, 'OK', ['https://example.com']);

        $json = $response->toJson();
        $decoded = json_decode($json, true);

        $this->assertTrue($decoded['success']);
        $this->assertSame(200, $decoded['status']);
    }
}
