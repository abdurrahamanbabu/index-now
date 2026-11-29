<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Exceptions;

class InvalidUrlException extends IndexNowException
{
    public static function invalid(string $url): self
    {
        return new self("The URL [{$url}] is not a valid absolute URL.");
    }

    public static function hostMismatch(string $url, string $expectedHost): self
    {
        return new self(
            "The URL [{$url}] does not belong to the configured host [{$expectedHost}]."
        );
    }

    public static function emptyUrlList(): self
    {
        return new self('At least one URL must be provided for submission.');
    }
}
