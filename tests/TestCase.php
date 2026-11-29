<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Tests;

use AbdurRahaman\IndexNow\IndexNowServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            IndexNowServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'IndexNow' => \AbdurRahaman\IndexNow\Facades\IndexNow::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('index-now.api_key', 'test-api-key-1234567890abcdef');
        $app['config']->set('index-now.host', 'example.com');
        $app['config']->set('index-now.endpoint', 'https://api.indexnow.org/indexnow');
        $app['config']->set('index-now.key_location', null);
        $app['config']->set('index-now.timeout', 10);
        $app['config']->set('index-now.connect_timeout', 5);
        $app['config']->set('index-now.verify_ssl', true);
        $app['config']->set('index-now.throw', false);
    }
}
