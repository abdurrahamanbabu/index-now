<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Services;

use AbdurRahaman\IndexNow\Exceptions\InvalidUrlException;

class UrlValidator
{
    public function __construct(
        protected string $host
    ) {
    }

    /**
     * Normalize, validate, deduplicate and filter URLs that belong to the configured host.
     *
     * @param  array<int, string>|string  $urls
     * @return array<int, string>
     *
     * @throws InvalidUrlException
     */
    public function validate(array|string $urls): array
    {
        $urls = is_string($urls) ? [$urls] : $urls;

        if (empty($urls)) {
            throw InvalidUrlException::emptyUrlList();
        }

        $validated = [];

        foreach ($urls as $url) {
            if (! is_string($url) || trim($url) === '') {
                throw InvalidUrlException::invalid((string) $url);
            }

            $url = trim($url);

            if (! $this->isValidAbsoluteUrl($url)) {
                throw InvalidUrlException::invalid($url);
            }

            if (! $this->belongsToHost($url)) {
                throw InvalidUrlException::hostMismatch($url, $this->host);
            }

            $validated[] = $url;
        }

        return array_values(array_unique($validated));
    }

    public function isValidAbsoluteUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return in_array(strtolower((string) $scheme), ['http', 'https'], true);
    }

    public function belongsToHost(string $url): bool
    {
        $urlHost = parse_url($url, PHP_URL_HOST);

        if ($urlHost === null || $urlHost === false) {
            return false;
        }

        $normalizedUrlHost = strtolower(preg_replace('/^www\./', '', $urlHost) ?? $urlHost);
        $normalizedConfigHost = strtolower(preg_replace('/^www\./', '', $this->host) ?? $this->host);

        return $normalizedUrlHost === $normalizedConfigHost;
    }

    public function getHost(): string
    {
        return $this->host;
    }
}
