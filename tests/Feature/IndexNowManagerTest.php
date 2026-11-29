<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Tests\Feature;

use AbdurRahaman\IndexNow\Exceptions\ConfigurationException;
use AbdurRahaman\IndexNow\Facades\IndexNow;
use AbdurRahaman\IndexNow\IndexNowManager;
use AbdurRahaman\IndexNow\Tests\TestCase;
use Illuminate\Support\Facades\Http;

class IndexNowManagerTest extends TestCase
{
    public function test_service_provider_registers_manager(): void
    {
        $manager = $this->app->make(IndexNowManager::class);

        $this->assertInstanceOf(IndexNowManager::class, $manager);
    }

    public function test_facade_resolves_correctly(): void
    {
        $this->assertInstanceOf(IndexNowManager::class, IndexNow::getFacadeRoot());
    }

    public function test_configuration_is_loaded(): void
    {
        $manager = $this->app->make(IndexNowManager::class);
        $config = $manager->getConfig();

        $this->assertSame('test-api-key-1234567890abcdef', $config['api_key']);
        $this->assertSame('example.com', $config['host']);
    }

    public function test_add_url_single_string_success(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 200),
        ]);

        $result = IndexNow::addUrl('https://example.com/blog/post-one');

        $this->assertTrue($result->successful());
        $this->assertSame(200, $result->status());
        $this->assertSame(['https://example.com/blog/post-one'], $result->submittedUrls());

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://api.indexnow.org/indexnow'
                && $data['host'] === 'example.com'
                && $data['key'] === 'test-api-key-1234567890abcdef'
                && $data['urlList'] === ['https://example.com/blog/post-one']
                && ! array_key_exists('keyLocation', $data);
        });
    }

    public function test_add_url_array_success(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 200),
        ]);

        $urls = [
            'https://example.com/one',
            'https://example.com/two',
        ];

        $result = IndexNow::addUrl($urls);

        $this->assertTrue($result->successful());
        $this->assertSame($urls, $result->submittedUrls());
    }

    public function test_update_url_and_remove_url_use_same_protocol(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 200),
        ]);

        $updateResult = IndexNow::updateUrl('https://example.com/updated');
        $removeResult = IndexNow::removeUrl('https://example.com/deleted');

        $this->assertTrue($updateResult->successful());
        $this->assertTrue($removeResult->successful());

        Http::assertSentCount(2);
    }

    public function test_duplicate_urls_are_removed(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 200),
        ]);

        $result = IndexNow::addUrl([
            'https://example.com/page',
            'https://example.com/page',
        ]);

        $this->assertTrue($result->successful());
        $this->assertCount(1, $result->submittedUrls());
    }

    public function test_http_202_accepted(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 202),
        ]);

        $result = IndexNow::addUrl('https://example.com/page');

        $this->assertTrue($result->successful());
        $this->assertSame(202, $result->status());
        $this->assertStringContainsString('pending', strtolower($result->message()));
    }

    public function test_http_400_bad_request(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(['error' => 'bad'], 400),
        ]);

        $result = IndexNow::addUrl('https://example.com/page');

        $this->assertTrue($result->failed());
        $this->assertSame(400, $result->status());
    }

    public function test_http_403_key_validation_failed(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 403),
        ]);

        $result = IndexNow::addUrl('https://example.com/page');

        $this->assertTrue($result->failed());
        $this->assertSame(403, $result->status());
        $this->assertStringContainsString('Key validation failed', $result->message());
    }

    public function test_http_422_host_mismatch(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 422),
        ]);

        $result = IndexNow::addUrl('https://example.com/page');

        $this->assertTrue($result->failed());
        $this->assertSame(422, $result->status());
    }

    public function test_http_429_rate_limited(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 429),
        ]);

        $result = IndexNow::addUrl('https://example.com/page');

        $this->assertTrue($result->failed());
        $this->assertSame(429, $result->status());
        $this->assertStringContainsString('Too many requests', $result->message());
    }

    public function test_missing_api_key_returns_failure_when_throw_false(): void
    {
        config(['index-now.api_key' => '']);
        // Re-bind so the manager picks up the new config
        $this->app->forgetInstance(IndexNowManager::class);

        $result = IndexNow::addUrl('https://example.com/page');

        $this->assertTrue($result->failed());
        $this->assertStringContainsString('API key', $result->message());
    }

    public function test_missing_api_key_throws_when_throw_true(): void
    {
        config([
            'index-now.api_key' => '',
            'index-now.throw' => true,
        ]);
        $this->app->forgetInstance(IndexNowManager::class);

        $this->expectException(ConfigurationException::class);

        IndexNow::addUrl('https://example.com/page');
    }

    public function test_missing_host_returns_failure(): void
    {
        config(['index-now.host' => '']);
        $this->app->forgetInstance(IndexNowManager::class);

        $result = IndexNow::addUrl('https://example.com/page');

        $this->assertTrue($result->failed());
        $this->assertStringContainsString('host', strtolower($result->message()));
    }

    public function test_invalid_url_returns_failure(): void
    {
        $result = IndexNow::addUrl('not-a-valid-url');

        $this->assertTrue($result->failed());
        $this->assertStringContainsString('valid', strtolower($result->message()));
    }

    public function test_host_mismatch_returns_failure(): void
    {
        $result = IndexNow::addUrl('https://other-domain.com/page');

        $this->assertTrue($result->failed());
        $this->assertStringContainsString('does not belong', $result->message());
    }

    public function test_key_location_is_included_when_configured(): void
    {
        config(['index-now.key_location' => 'https://example.com/custom-key.txt']);
        $this->app->forgetInstance(IndexNowManager::class);

        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 200),
        ]);

        IndexNow::addUrl('https://example.com/page');

        Http::assertSent(function ($request) {
            $data = $request->data();

            return isset($data['keyLocation'])
                && $data['keyLocation'] === 'https://example.com/custom-key.txt';
        });
    }

    public function test_bulk_submission_splits_over_10000_urls(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 200),
        ]);

        $urls = [];
        for ($i = 0; $i < 10005; $i++) {
            $urls[] = "https://example.com/page-{$i}";
        }

        $result = IndexNow::addUrl($urls);

        $this->assertTrue($result->successful());
        $this->assertCount(10005, $result->submittedUrls());
        $this->assertCount(2, $result->batches());

        Http::assertSentCount(2);
    }

    public function test_connection_failure_is_handled(): void
    {
        Http::fake([
            'api.indexnow.org/*' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection timed out');
            },
        ]);

        $result = IndexNow::addUrl('https://example.com/page');

        $this->assertTrue($result->failed());
        $this->assertStringContainsString('connect', strtolower($result->message()));
    }
}
