<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Tests\Unit;

use AbdurRahaman\IndexNow\Exceptions\InvalidUrlException;
use AbdurRahaman\IndexNow\Services\UrlValidator;
use AbdurRahaman\IndexNow\Tests\TestCase;

class UrlValidatorTest extends TestCase
{
    protected UrlValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new UrlValidator('example.com');
    }

    public function test_it_validates_a_single_valid_url(): void
    {
        $result = $this->validator->validate('https://example.com/page');

        $this->assertSame(['https://example.com/page'], $result);
    }

    public function test_it_validates_an_array_of_urls(): void
    {
        $urls = [
            'https://example.com/one',
            'https://example.com/two',
        ];

        $result = $this->validator->validate($urls);

        $this->assertSame($urls, $result);
    }

    public function test_it_removes_duplicate_urls(): void
    {
        $urls = [
            'https://example.com/page',
            'https://example.com/page',
            'https://example.com/other',
        ];

        $result = $this->validator->validate($urls);

        $this->assertSame([
            'https://example.com/page',
            'https://example.com/other',
        ], $result);
    }

    public function test_it_rejects_invalid_urls(): void
    {
        $this->expectException(InvalidUrlException::class);

        $this->validator->validate('not-a-url');
    }

    public function test_it_rejects_urls_with_wrong_host(): void
    {
        $this->expectException(InvalidUrlException::class);
        $this->expectExceptionMessage('does not belong to the configured host');

        $this->validator->validate('https://other.com/page');
    }

    public function test_it_accepts_www_variant_of_host(): void
    {
        $result = $this->validator->validate('https://www.example.com/page');

        $this->assertSame(['https://www.example.com/page'], $result);
    }

    public function test_it_rejects_empty_url_list(): void
    {
        $this->expectException(InvalidUrlException::class);

        $this->validator->validate([]);
    }

    public function test_it_rejects_non_http_schemes(): void
    {
        $this->expectException(InvalidUrlException::class);

        $this->validator->validate('ftp://example.com/file');
    }

    public function test_is_valid_absolute_url(): void
    {
        $this->assertTrue($this->validator->isValidAbsoluteUrl('https://example.com'));
        $this->assertFalse($this->validator->isValidAbsoluteUrl('/relative'));
        $this->assertFalse($this->validator->isValidAbsoluteUrl('example.com'));
    }
}
