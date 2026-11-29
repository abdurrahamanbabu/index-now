<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Exceptions;

class ConfigurationException extends IndexNowException
{
    public static function missingApiKey(): self
    {
        return new self(
            'IndexNow API key is not configured. Set APP_INDEXNOW_API_KEY in your .env file or publish the config and set the api_key value.'
        );
    }

    public static function missingHost(): self
    {
        return new self(
            'IndexNow host is not configured. Set APP_INDEXNOW_HOST in your .env file (e.g. example.com).'
        );
    }

    public static function missingVerificationFile(string $expectedPath): self
    {
        return new self(
            "IndexNow verification file was not found at [{$expectedPath}]. Run `php artisan index-now:generate-key` or create the file manually with your API key as its content."
        );
    }

    public static function invalidKeyLocation(string $location): self
    {
        return new self(
            "The configured key location [{$location}] is not a valid URL."
        );
    }
}
