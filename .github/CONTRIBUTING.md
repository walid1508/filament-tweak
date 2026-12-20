# Contributing

Contributions are **welcome** and will be fully **credited**.

Please read and understand this contributing guide before creating an issue or pull request.

## Procedure

Before filing an issue:

- Check existing issues and discussions to ensure the bug or feature has not already been reported.
- Provide clear reproduction steps along with your PHP, Laravel, Filament, and browser versions.

Before submitting a pull request:

- Keep each pull request focused on a single bug fix or feature.
- Add or update Pest tests covering your changes.
- Update documentation if public APIs or behavior change.

## Local Development & Quality Checks

Install dependencies:

```bash
composer install
```

Before opening a pull request, make sure all checks pass:

```bash
# Run Pest tests
composer test

# Run PHPStan static analysis
composer analyse

# Check & fix code style with Laravel Pint
composer lint
composer test:lint

# Check Rector rules
composer test:refactor
```

## Versioning

This package follows [SemVer v2.0.0](https://semver.org/).

**Happy coding!**
