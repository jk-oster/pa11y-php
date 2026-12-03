# pa11y-php

Run [pa11y](https://pa11y.org/) and `pa11y-ci` from PHP and get typed result objects back. The package wraps the CLIs, so the audits are the same ones you get in a terminal, with counts, filters, sitemap runs, and JSON export available in application code.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/jk-oster/pa11y-php.svg?style=flat-square)](https://packagist.org/packages/jk-oster/pa11y-php)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/jk-oster/pa11y-php/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/jk-oster/pa11y-php/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/jk-oster/pa11y-php/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/jk-oster/pa11y-php/actions?query=workflow%3A%22Fix+PHP+code+style+issues%22+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/jk-oster/pa11y-php.svg?style=flat-square)](https://packagist.org/packages/jk-oster/pa11y-php)

## What it does

- `Pa11y::fromUrl()` audits one page and returns a `Pa11yResult`.
- `Pa11yCi::fromUrls()` audits a list of pages and returns a `Pa11yCiResult`.
- `Pa11yCi::fromSitemap()` audits every URL in a sitemap, including sitemap indexes.

Both classes return issues as `Pa11yIssue` objects with rule code, type, message, selector, and context. You can count, filter, group, and export them without touching the raw JSON.

## Requirements

- PHP 8.1 or 8.2, as constrained by `composer.json` (`^8.1||^8.2`)
- laravel 10 or 11, as constrained by `illuminate/support` (`^10||^11`)
- Node `^22.13.0 || >=24`
- Chrome or Chromium for Puppeteer
- The `jk-oster/pa11y-ci` fork. The package sends its config as inline JSON, which upstream `pa11y-ci` does not accept.

## Installation

```bash
composer require jk-oster/pa11y-php
```

Install the CLI tools globally:

```bash
npm install -g pa11y github:jk-oster/pa11y-ci
```

The repository also ships Composer scripts for the same steps:

```bash
composer install:pa11y-globally
composer install:pa11y-ci-globally
composer install:pa11y-linux-requirements
```

`install:pa11y-linux-requirements` installs the Chrome libraries and Chromium on Debian and Ubuntu with `apt-get`. If Puppeteer cannot find a browser, install one explicitly:

```bash
npx puppeteer browsers install chrome
```

## Quick start

Audit one page:

```php
use JkOster\Pa11y\Pa11y;

$result = Pa11y::fromUrl('https://example.com')->run();

echo $result->getErrorsCount().' errors'.PHP_EOL;
echo $result->getWarningsCount().' warnings'.PHP_EOL;
echo $result->getNoticesCount().' notices'.PHP_EOL;
```

Audit a list of pages:

```php
use JkOster\Pa11y\Pa11yCi;

$result = Pa11yCi::fromUrls([
    'https://example.com',
    'https://example.org',
])->run();

foreach ($result->getUrls() as $url) {
    $page = $result->getResultsOfUrl($url);
    echo $url.': '.$page->getErrorsCount().' errors'.PHP_EOL;
}
```

Audit a sitemap:

```php
use JkOster\Pa11y\Pa11yCi;

$result = Pa11yCi::fromSitemap('https://example.com/sitemap.xml')->run();
```

## Configuration

`Pa11y` and `Pa11yCi` are fluent. Set options before `run()`:

```php
use JkOster\Pa11y\Pa11yCi;

$result = Pa11yCi::fromUrls(['https://example.com'])
    ->standard('WCAG2AA')
    ->viewport(320, 480)
    ->includeNotices(false)
    ->concurrency(2)
    ->run();
```

`Pa11y` passes options to the `pa11y` CLI and reads `pa11y.config.json` from the package root, which is the process working directory. The bundled file enables `--no-sandbox`, sets a 320 by 480 viewport, and includes warnings and notices:

```json
{
    "chromeLaunchConfig": {
        "args": ["--no-sandbox"]
    },
    "timeout": 10000,
    "viewport": {
        "width": 320,
        "height": 480
    },
    "includeWarnings": true,
    "includeNotices": true
}
```

`Pa11yCi` does not read that file. It merges its own `DEFAULT_CONFIG` with the options you set and passes the result to `pa11y-ci` as inline JSON. The defaults are a 1280 by 1024 viewport, `--no-sandbox`, headless Chrome, warnings, notices, `concurrency` 1, and an effectively unlimited threshold.

Results expose `json()` and `saveJson($path)`. `Pa11yCi` can also write the CLI output to a file with `saveToFile()`.

## Documentation

- [Getting started](docs/README.md)
- [Usage guide](docs/usage.md)
- [API reference](docs/reference.md)

The VuePress site builds with:

```bash
npm run docs:build
```

## Working on the package

```bash
git clone https://github.com/jk-oster/pa11y-php.git
cd pa11y-php
ddev start
ddev composer install
ddev npm install
ddev npm install -g pa11y github:jk-oster/pa11y-ci
ddev composer install:pa11y-linux-requirements
```

The DDEV config uses PHP 8.2 and Node 24. The Node version matters because `pa11y` 10 rejects Node older than 22.13.

## Testing

```bash
composer test
```

The suite calls live URLs and needs the global `pa11y` and `pa11y-ci` binaries plus a working Chrome. Inside DDEV, run the same command with `ddev composer test`.

Useful commands:

```bash
composer test              # Pest
composer analyse           # PHPStan
composer format            # Pint
```

## License

The MIT License. See [LICENSE.md](LICENSE.md).
