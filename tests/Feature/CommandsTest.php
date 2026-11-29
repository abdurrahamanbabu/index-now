<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Tests\Feature;

use AbdurRahaman\IndexNow\Tests\TestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class CommandsTest extends TestCase
{
    public function test_generate_key_command_creates_file_with_configured_key(): void
    {
        $apiKey = config('index-now.api_key');
        $path = public_path($apiKey.'.txt');

        if (File::exists($path)) {
            File::delete($path);
        }

        $this->artisan('index-now:generate-key')
            ->assertSuccessful();

        $this->assertFileExists($path);
        $this->assertSame($apiKey, trim(File::get($path)));

        File::delete($path);
    }

    public function test_generate_key_command_is_idempotent_when_file_correct(): void
    {
        $apiKey = config('index-now.api_key');
        $path = public_path($apiKey.'.txt');

        File::put($path, $apiKey);

        $this->artisan('index-now:generate-key')
            ->assertSuccessful()
            ->expectsOutputToContain('already exists');

        File::delete($path);
    }

    public function test_submit_urls_command_reads_file_and_submits(): void
    {
        Http::fake([
            'api.indexnow.org/*' => Http::response(null, 200),
        ]);

        $file = sys_get_temp_dir().'/indexnow-urls-'.uniqid().'.txt';
        File::put($file, "https://example.com/one\nhttps://example.com/two\n# comment\n\n");

        $this->artisan('index-now:submit', ['file' => $file])
            ->assertSuccessful();

        Http::assertSentCount(1);

        File::delete($file);
    }

    public function test_submit_urls_command_fails_for_missing_file(): void
    {
        $this->artisan('index-now:submit', ['file' => '/nonexistent/path.txt'])
            ->assertFailed();
    }

    public function test_submit_urls_command_rejects_invalid_action(): void
    {
        $file = sys_get_temp_dir().'/indexnow-urls-'.uniqid().'.txt';
        File::put($file, "https://example.com/one\n");

        $this->artisan('index-now:submit', [
            'file' => $file,
            '--action' => 'invalid',
        ])->assertFailed();

        File::delete($file);
    }
}
