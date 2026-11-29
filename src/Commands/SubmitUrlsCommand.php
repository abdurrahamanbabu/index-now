<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Commands;

use AbdurRahaman\IndexNow\IndexNowManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SubmitUrlsCommand extends Command
{
    protected $signature = 'index-now:submit
                            {file : Path to a text file containing one URL per line}
                            {--action=add : Action to perform (add, update, or remove)}';

    protected $description = 'Submit URLs listed in a text file to the IndexNow API';

    public function handle(IndexNowManager $indexNow): int
    {
        $file = $this->argument('file');
        $action = strtolower((string) $this->option('action'));

        if (! in_array($action, ['add', 'update', 'remove'], true)) {
            $this->error('Invalid action. Allowed values: add, update, remove.');

            return self::FAILURE;
        }

        if (! File::exists($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $lines = File::lines($file)
            ->map(fn (string $line) => trim($line))
            ->filter(fn (string $line) => $line !== '' && ! str_starts_with($line, '#'))
            ->values()
            ->all();

        if (empty($lines)) {
            $this->warn('No URLs found in the file.');

            return self::SUCCESS;
        }

        $this->info(sprintf('Submitting %d URL(s) with action [%s]...', count($lines), $action));

        $result = match ($action) {
            'update' => $indexNow->updateUrl($lines),
            'remove' => $indexNow->removeUrl($lines),
            default => $indexNow->addUrl($lines),
        };

        if ($result->successful()) {
            $this->info($result->message());
            $this->line('Status: '.$result->status());
            $this->line('Submitted: '.count($result->submittedUrls()).' URL(s)');

            return self::SUCCESS;
        }

        $this->error($result->message());
        $this->line('Status: '.$result->status());

        foreach ($result->errors() as $error) {
            $this->line('  - '.$error);
        }

        return self::FAILURE;
    }
}
