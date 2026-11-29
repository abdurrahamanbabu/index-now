# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-11-29

### Changed

- Added support for Laravel 13 (`illuminate/*` ^13.0).
- Expanded Orchestra Testbench and PHPUnit constraints for Laravel 13.
- Updated CI matrix for Laravel 12/13 and PHP 8.3/8.4.

## [1.0.0] - 2024-11-29

### Added

- Initial release of `abdur-rahaman/index-now`.
- Submit single or multiple URLs to the IndexNow API.
- `addUrl()`, `updateUrl()`, and `removeUrl()` methods (all use the IndexNow notification protocol).
- Automatic URL validation and host matching.
- Duplicate URL removal before submission.
- Bulk submission with automatic batching (max 10,000 URLs per request).
- Configurable API endpoint, timeouts, SSL verification, and exception behaviour.
- Optional `keyLocation` support.
- Laravel Facade (`IndexNow`) and dependency injection support.
- Artisan commands:
  - `index-now:generate-key` — generate API key and public verification file.
  - `index-now:submit` — submit URLs from a text file.
- Structured `IndexNowResponse` with `successful()`, `failed()`, `status()`, `message()`, `submittedUrls()`, `errors()`, and `toArray()`.
- Meaningful exceptions for configuration, validation, and API errors.
- Configurable `throw` option (return structured failures vs. throw exceptions).
- Comprehensive PHPUnit test suite with HTTP faking.
- Full documentation (README, CONTRIBUTING, LICENSE).
