<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Commands;

use AbdurRahaman\IndexNow\Services\KeyFileManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateKeyCommand extends Command
{
    protected $signature = 'index-now:generate-key
                            {--force : Overwrite an existing verification file}
                            {--length=32 : Length of the generated API key}';

    protected $description = 'Generate an IndexNow API key and create the public verification file';

    public function handle(): int
    {
        $configKey = (string) config('index-now.api_key', '');
        $length = (int) $this->option('length');

        if ($configKey !== '') {
            $apiKey = $configKey;
            $this->info('Using the API key already configured in your environment.');
        } else {
            $apiKey = KeyFileManager::generateKey(max(16, $length));
            $this->info('Generated a new IndexNow API key.');
            $this->line('');
            $this->warn('Add the following line to your .env file:');
            $this->line("APP_INDEXNOW_API_KEY=\"{$apiKey}\"");
            $this->line('');
        }

        $path = public_path($apiKey.'.txt');

        if (File::exists($path) && ! $this->option('force')) {
            $existing = trim((string) File::get($path));

            if ($existing === $apiKey) {
                $this->info("Verification file already exists and is correct: {$path}");

                return self::SUCCESS;
            }

            $this->error("A file already exists at [{$path}] with different content.");
            $this->line('Use --force to overwrite it, or resolve the conflict manually.');

            return self::FAILURE;
        }

        $directory = dirname($path);

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        File::put($path, $apiKey);

        $this->info("Verification file created at: {$path}");
        $this->line('');
        $this->comment('Make sure this file is publicly reachable at:');
        $this->line('  https://'.config('index-now.host', 'your-host').'/'.$apiKey.'.txt');
        $this->line('');
        $this->comment('Also ensure APP_INDEXNOW_HOST is set to your domain (without protocol).');

        return self::SUCCESS;
    }
}
