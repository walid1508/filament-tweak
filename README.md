# Live UI & layout customizer for Filament v5

[![Latest Version on Packagist](https://img.shields.io/packagist/v/walid1508/filament-tweak.svg?style=flat-square)](https://packagist.org/packages/walid1508/filament-tweak)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/walid1508/filament-tweak/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/walid1508/filament-tweak/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/walid1508/filament-tweak/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/walid1508/filament-tweak/actions?query=workflow%3A"Fix+PHP+code+styling"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/walid1508/filament-tweak.svg?style=flat-square)](https://packagist.org/packages/walid1508/filament-tweak)



This is where your description should go. Limit it to a paragraph or two. Consider adding a small example.

## Installation

You can install the package via composer:

```bash
composer require walid1508/filament-tweak
```

> [!IMPORTANT]
> If you have not set up a custom theme and are using Filament Panels follow the instructions in the [Filament Docs](https://filamentphp.com/docs/4.x/styling/overview#creating-a-custom-theme) first.

After setting up a custom theme add the plugin's views to your theme css file or your app's css file if using the standalone packages.

```css
@source '../../../../vendor/walid1508/filament-tweak/resources/**/*.blade.php';
```

You can publish and run the migrations with:

```bash
php artisan vendor:publish --tag="filament-tweak-migrations"
php artisan migrate
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag="filament-tweak-config"
```

Optionally, you can publish the views using

```bash
php artisan vendor:publish --tag="filament-tweak-views"
```

This is the contents of the published config file:

```php
return [
];
```

## Usage

```php
$filamentTweak = new Walid1508\FilamentTweak();
echo $filamentTweak->echoPhrase('Hello, Walid1508!');
```

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Walid DK](https://github.com/walid1508)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
