# Contributing

Thank you for considering contributing to **abdur-rahaman/index-now**!

## How to Contribute

1. Fork the repository.
2. Create a feature branch (`git checkout -b feature/my-improvement`).
3. Make your changes.
4. Add or update tests as needed.
5. Ensure the test suite passes (`composer test`).
6. Commit with a clear message.
7. Push to your fork and open a Pull Request.

## Coding Standards

- Follow **PSR-12**.
- Use strict types (`declare(strict_types=1);`).
- Provide proper return types and PHPDoc where helpful.
- Prefer Laravel's HTTP client over introducing new HTTP libraries.
- Do not hardcode credentials or hostnames.
- Keep the public API simple and consistent with existing methods.

## Testing

All new features and bug fixes must include tests.

```bash
composer install
composer test
```

Tests must not make real network requests. Use `Http::fake()`.

## Pull Request Guidelines

- Describe the change and the motivation.
- Reference any related issues.
- Keep PRs focused; avoid mixing unrelated changes.
- Update the README or CHANGELOG when behaviour changes.

## Reporting Issues

Please include:

- Laravel version
- PHP version
- Package version
- Steps to reproduce
- Expected vs actual behaviour
- Relevant configuration (without exposing your real API key)

## Code of Conduct

Be respectful and constructive. Harassment or discrimination of any kind will not be tolerated.
