<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Tests\Unit;

use AbdurRahaman\IndexNow\Exceptions\ConfigurationException;
use AbdurRahaman\IndexNow\Services\KeyFileManager;
use AbdurRahaman\IndexNow\Tests\TestCase;
use Illuminate\Support\Facades\File;

class KeyFileManagerTest extends TestCase
{
    public function test_generate_key_returns_string_of_expected_length(): void
    {
        $key = KeyFileManager::generateKey(32);

        $this->assertIsString($key);
        $this->assertSame(32, strlen($key));
    }

    public function test_ensure_verification_file_creates_file(): void
    {
        $apiKey = 'testkey1234567890';
        $manager = new KeyFileManager($apiKey);

        $path = $manager->ensureVerificationFile();

        $this->assertFileExists($path);
        $this->assertSame($apiKey, trim(File::get($path)));

        // Cleanup
        File::delete($path);
    }

    public function test_ensure_verification_file_throws_when_api_key_missing(): void
    {
        $manager = new KeyFileManager('');

        $this->expectException(ConfigurationException::class);

        $manager->ensureVerificationFile();
    }

    public function test_verification_file_exists_returns_true_when_correct(): void
    {
        $apiKey = 'existingkey987654321';
        $manager = new KeyFileManager($apiKey);

        $path = $manager->ensureVerificationFile();

        $this->assertTrue($manager->verificationFileExists());

        File::delete($path);
    }

    public function test_resolve_key_location_returns_null_when_not_set(): void
    {
        $manager = new KeyFileManager('somekey');

        $this->assertNull($manager->resolveKeyLocation());
    }

    public function test_resolve_key_location_returns_valid_url(): void
    {
        $location = 'https://example.com/my-key.txt';
        $manager = new KeyFileManager('somekey', $location);

        $this->assertSame($location, $manager->resolveKeyLocation());
    }

    public function test_resolve_key_location_throws_for_invalid_url(): void
    {
        $manager = new KeyFileManager('somekey', 'not-a-url');

        $this->expectException(ConfigurationException::class);

        $manager->resolveKeyLocation();
    }
}
