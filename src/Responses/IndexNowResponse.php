<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Responses;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use JsonSerializable;

class IndexNowResponse implements Arrayable, Jsonable, JsonSerializable
{
    /**
     * @param  array<int, string>  $submittedUrls
     * @param  array<int, string>  $errors
     * @param  array<int, self>  $batches
     */
    public function __construct(
        protected bool $success,
        protected int $status,
        protected string $message,
        protected array $submittedUrls = [],
        protected array $errors = [],
        protected array $batches = [],
        protected mixed $raw = null,
    ) {
    }

    public static function success(
        int $status,
        string $message,
        array $submittedUrls = [],
        mixed $raw = null
    ): self {
        return new self(
            success: true,
            status: $status,
            message: $message,
            submittedUrls: $submittedUrls,
            raw: $raw
        );
    }

    public static function failure(
        int $status,
        string $message,
        array $errors = [],
        array $submittedUrls = [],
        mixed $raw = null
    ): self {
        return new self(
            success: false,
            status: $status,
            message: $message,
            submittedUrls: $submittedUrls,
            errors: $errors,
            raw: $raw
        );
    }

    public static function fromBatches(array $batches): self
    {
        $allSuccessful = true;
        $allUrls = [];
        $allErrors = [];
        $messages = [];

        foreach ($batches as $batch) {
            if (! $batch->successful()) {
                $allSuccessful = false;
            }

            $allUrls = array_merge($allUrls, $batch->submittedUrls());
            $allErrors = array_merge($allErrors, $batch->errors());
            $messages[] = $batch->message();
        }

        return new self(
            success: $allSuccessful,
            status: $allSuccessful ? 200 : 207,
            message: $allSuccessful
                ? 'All batches submitted successfully.'
                : 'One or more batches failed. See batch results for details.',
            submittedUrls: $allUrls,
            errors: $allErrors,
            batches: $batches
        );
    }

    public function successful(): bool
    {
        return $this->success;
    }

    public function failed(): bool
    {
        return ! $this->success;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function message(): string
    {
        return $this->message;
    }

    /**
     * @return array<int, string>
     */
    public function submittedUrls(): array
    {
        return $this->submittedUrls;
    }

    /**
     * @return array<int, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<int, self>
     */
    public function batches(): array
    {
        return $this->batches;
    }

    public function raw(): mixed
    {
        return $this->raw;
    }

    public function toArray(): array
    {
        $data = [
            'success' => $this->success,
            'status' => $this->status,
            'message' => $this->message,
            'submitted_urls' => $this->submittedUrls,
            'errors' => $this->errors,
        ];

        if (! empty($this->batches)) {
            $data['batches'] = array_map(
                static fn (self $batch) => $batch->toArray(),
                $this->batches
            );
        }

        return $data;
    }

    public function toJson($options = 0): string
    {
        return json_encode($this->jsonSerialize(), $options) ?: '{}';
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
