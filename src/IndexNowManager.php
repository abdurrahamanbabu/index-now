<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow;

use AbdurRahaman\IndexNow\Exceptions\ApiException;
use AbdurRahaman\IndexNow\Exceptions\ConfigurationException;
use AbdurRahaman\IndexNow\Exceptions\IndexNowException;
use AbdurRahaman\IndexNow\Exceptions\InvalidUrlException;
use AbdurRahaman\IndexNow\Responses\IndexNowResponse;
use AbdurRahaman\IndexNow\Services\IndexNowClient;
use AbdurRahaman\IndexNow\Services\KeyFileManager;
use AbdurRahaman\IndexNow\Services\UrlValidator;

class IndexNowManager
{
    public const MAX_URLS_PER_REQUEST = 10000;

    public function __construct(
        protected array $config,
        protected ?UrlValidator $urlValidator = null,
        protected ?KeyFileManager $keyFileManager = null,
        protected ?IndexNowClient $client = null,
    ) {
        $this->urlValidator ??= new UrlValidator((string) ($this->config['host'] ?? ''));
        $this->keyFileManager ??= new KeyFileManager(
            (string) ($this->config['api_key'] ?? ''),
            $this->config['key_location'] ?? null
        );
        $this->client ??= new IndexNowClient(
            endpoint: (string) ($this->config['endpoint'] ?? 'https://api.indexnow.org/indexnow'),
            host: (string) ($this->config['host'] ?? ''),
            apiKey: (string) ($this->config['api_key'] ?? ''),
            keyLocation: $this->keyFileManager->resolveKeyLocation(),
            timeout: (int) ($this->config['timeout'] ?? 10),
            connectTimeout: (int) ($this->config['connect_timeout'] ?? 5),
            verifySsl: (bool) ($this->config['verify_ssl'] ?? true),
        );
    }

    /**
     * Notify search engines that the given URL(s) have been added / published.
     *
     * @param  array<int, string>|string  $urls
     */
    public function addUrl(array|string $urls): IndexNowResponse
    {
        return $this->submit($urls);
    }

    /**
     * Notify search engines that the given URL(s) have been updated.
     *
     * @param  array<int, string>|string  $urls
     */
    public function updateUrl(array|string $urls): IndexNowResponse
    {
        return $this->submit($urls);
    }

    /**
     * Notify search engines that the given URL(s) have been removed.
     *
     * @param  array<int, string>|string  $urls
     */
    public function removeUrl(array|string $urls): IndexNowResponse
    {
        return $this->submit($urls);
    }

    /**
     * Core submission logic shared by add / update / remove.
     *
     * @param  array<int, string>|string  $urls
     */
    public function submit(array|string $urls): IndexNowResponse
    {
        try {
            $this->guardConfiguration();

            $validated = $this->urlValidator->validate($urls);

            if (count($validated) > self::MAX_URLS_PER_REQUEST) {
                return $this->submitInBatches($validated);
            }

            return $this->client->submit($validated);
        } catch (IndexNowException $e) {
            if ($this->shouldThrow()) {
                throw $e;
            }

            return IndexNowResponse::failure(
                $e->getCode() ?: 0,
                $e->getMessage(),
                [$e->getMessage()]
            );
        } catch (\Throwable $e) {
            if ($this->shouldThrow()) {
                throw new ApiException(
                    'Unexpected error while submitting URLs to IndexNow: '.$e->getMessage(),
                    0,
                    null,
                    $e
                );
            }

            return IndexNowResponse::failure(
                0,
                $e->getMessage(),
                [$e->getMessage()]
            );
        }
    }

    /**
     * Split large URL lists into batches of MAX_URLS_PER_REQUEST and submit each.
     *
     * @param  array<int, string>  $urls
     */
    protected function submitInBatches(array $urls): IndexNowResponse
    {
        $batches = array_chunk($urls, self::MAX_URLS_PER_REQUEST);
        $results = [];

        foreach ($batches as $batch) {
            try {
                $results[] = $this->client->submit($batch);
            } catch (IndexNowException $e) {
                if ($this->shouldThrow()) {
                    throw $e;
                }

                $results[] = IndexNowResponse::failure(
                    $e->getCode() ?: 0,
                    $e->getMessage(),
                    [$e->getMessage()],
                    $batch
                );
            }
        }

        return IndexNowResponse::fromBatches($results);
    }

    /**
     * Ensure required configuration is present.
     *
     * @throws ConfigurationException
     */
    protected function guardConfiguration(): void
    {
        $apiKey = (string) ($this->config['api_key'] ?? '');
        $host = (string) ($this->config['host'] ?? '');

        if ($apiKey === '') {
            throw ConfigurationException::missingApiKey();
        }

        if ($host === '') {
            throw ConfigurationException::missingHost();
        }
    }

    protected function shouldThrow(): bool
    {
        return (bool) ($this->config['throw'] ?? false);
    }

    public function getUrlValidator(): UrlValidator
    {
        return $this->urlValidator;
    }

    public function getKeyFileManager(): KeyFileManager
    {
        return $this->keyFileManager;
    }

    public function getClient(): IndexNowClient
    {
        return $this->client;
    }

    public function getConfig(): array
    {
        return $this->config;
    }
}
