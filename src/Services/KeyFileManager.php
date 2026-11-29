<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Services;

use AbdurRahaman\IndexNow\Exceptions\ConfigurationException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class KeyFileManager
{
    public function __construct(
        protected string $apiKey,
        protected ?string $keyLocation = null
    ) {
    }

    /**
     * Generate a cryptographically secure API key.
     */
    public static function generateKey(int $length = 32): string
    {
        return Str::random($length);
    }

    /**
     * Path where the verification file should live inside the public directory.
     */
    public function expectedPublicPath(): string
    {
        return public_path($this->apiKey.'.txt');
    }

    /**
     * Create the verification file in the public directory.
     * Does not overwrite an existing file that already contains the correct key.
     *
     * @return string The absolute path of the created/verified file
     *
     * @throws ConfigurationException
     */
    public function ensureVerificationFile(): string
    {
        if ($this->apiKey === '') {
            throw ConfigurationException::missingApiKey();
        }

        $path = $this->expectedPublicPath();

        if (File::exists($path)) {
            $content = trim((string) File::get($path));

            if ($content === $this->apiKey) {
                return $path;
            }

            // File exists but content does not match – do not overwrite blindly
            throw new ConfigurationException(
                "A file already exists at [{$path}] but its content does not match the configured API key. Please resolve the conflict manually."
            );
        }

        $directory = dirname($path);

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        File::put($path, $this->apiKey);

        return $path;
    }

    /**
     * Check whether a verification file exists and contains the correct key.
     */
    public function verificationFileExists(): bool
    {
        if ($this->apiKey === '') {
            return false;
        }

        $path = $this->expectedPublicPath();

        if (! File::exists($path)) {
            return false;
        }

        return trim((string) File::get($path)) === $this->apiKey;
    }

    /**
     * Resolve the keyLocation value to send to the IndexNow API.
     * Returns null when the package should let IndexNow use the default root location.
     */
    public function resolveKeyLocation(): ?string
    {
        if ($this->keyLocation === null || $this->keyLocation === '') {
            return null;
        }

        if (filter_var($this->keyLocation, FILTER_VALIDATE_URL) === false) {
            throw ConfigurationException::invalidKeyLocation($this->keyLocation);
        }

        return $this->keyLocation;
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }
}
