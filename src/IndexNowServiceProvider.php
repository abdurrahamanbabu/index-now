<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow;

use AbdurRahaman\IndexNow\Commands\GenerateKeyCommand;
use AbdurRahaman\IndexNow\Commands\SubmitUrlsCommand;
use AbdurRahaman\IndexNow\Services\IndexNowClient;
use AbdurRahaman\IndexNow\Services\KeyFileManager;
use AbdurRahaman\IndexNow\Services\UrlValidator;
use Illuminate\Support\ServiceProvider;

class IndexNowServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/index-now.php',
            'index-now'
        );

        $this->app->singleton(IndexNowManager::class, function ($app) {
            $config = $app['config']->get('index-now', []);

            $urlValidator = new UrlValidator((string) ($config['host'] ?? ''));

            $keyFileManager = new KeyFileManager(
                (string) ($config['api_key'] ?? ''),
                $config['key_location'] ?? null
            );

            $client = new IndexNowClient(
                endpoint: (string) ($config['endpoint'] ?? 'https://api.indexnow.org/indexnow'),
                host: (string) ($config['host'] ?? ''),
                apiKey: (string) ($config['api_key'] ?? ''),
                keyLocation: $keyFileManager->resolveKeyLocation(),
                timeout: (int) ($config['timeout'] ?? 10),
                connectTimeout: (int) ($config['connect_timeout'] ?? 5),
                verifySsl: (bool) ($config['verify_ssl'] ?? true),
            );

            return new IndexNowManager($config, $urlValidator, $keyFileManager, $client);
        });

        $this->app->alias(IndexNowManager::class, 'index-now');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/index-now.php' => config_path('index-now.php'),
            ], 'index-now-config');

            $this->commands([
                GenerateKeyCommand::class,
                SubmitUrlsCommand::class,
            ]);
        }
    }
}
