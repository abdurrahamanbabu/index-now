<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Services;

use AbdurRahaman\IndexNow\Exceptions\ApiException;
use AbdurRahaman\IndexNow\Responses\IndexNowResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class IndexNowClient
{
    public function __construct(
        protected string $endpoint,
        protected string $host,
        protected string $apiKey,
        protected ?string $keyLocation = null,
        protected int $timeout = 10,
        protected int $connectTimeout = 5,
        protected bool $verifySsl = true,
    ) {
    }

    /**
     * Submit a list of URLs to the IndexNow API.
     *
     * @param  array<int, string>  $urls
     */
    public function submit(array $urls): IndexNowResponse
    {
        $payload = $this->buildPayload($urls);

        try {
            $response = Http::timeout($this->timeout)
                ->connectTimeout($this->connectTimeout)
                ->withOptions(['verify' => $this->verifySsl])
                ->acceptJson()
                ->asJson()
                ->post($this->endpoint, $payload);
        } catch (ConnectionException $e) {
            throw ApiException::connectionFailed($e->getMessage(), $e);
        } catch (RequestException $e) {
            throw ApiException::requestFailed(
                $e->response?->status() ?? 0,
                $e->getMessage()
            );
        }

        return $this->mapResponse($response->status(), $urls, $response->json() ?? $response->body());
    }

    /**
     * @param  array<int, string>  $urls
     * @return array<string, mixed>
     */
    protected function buildPayload(array $urls): array
    {
        $payload = [
            'host' => $this->host,
            'key' => $this->apiKey,
            'urlList' => array_values($urls),
        ];

        if ($this->keyLocation !== null && $this->keyLocation !== '') {
            $payload['keyLocation'] = $this->keyLocation;
        }

        return $payload;
    }

    /**
     * Map HTTP status codes to a structured response according to the IndexNow specification.
     *
     * @param  array<int, string>  $urls
     */
    protected function mapResponse(int $status, array $urls, mixed $raw): IndexNowResponse
    {
        return match ($status) {
            200 => IndexNowResponse::success(
                200,
                'URLs submitted successfully.',
                $urls,
                $raw
            ),
            202 => IndexNowResponse::success(
                202,
                'URLs received. Key validation is pending.',
                $urls,
                $raw
            ),
            400 => IndexNowResponse::failure(
                400,
                'Invalid request. The payload was rejected by the IndexNow API.',
                ['Invalid request body or parameters.'],
                $urls,
                $raw
            ),
            403 => IndexNowResponse::failure(
                403,
                'Key validation failed. Ensure the verification file is publicly accessible and contains the correct API key.',
                ['API key validation failed.'],
                $urls,
                $raw
            ),
            422 => IndexNowResponse::failure(
                422,
                'One or more URLs do not belong to the configured host.',
                ['URL host mismatch.'],
                $urls,
                $raw
            ),
            429 => IndexNowResponse::failure(
                429,
                'Too many requests. Please slow down and try again later.',
                ['Rate limit exceeded.'],
                $urls,
                $raw
            ),
            default => IndexNowResponse::failure(
                $status,
                "Unexpected response from IndexNow API (HTTP {$status}).",
                ["Unexpected status code: {$status}"],
                $urls,
                $raw
            ),
        };
    }
}
