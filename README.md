<p align="center">
    <a href="https://spiral.dev"><img alt="Spiral Framework" src="https://github.com/spiral/.github/raw/main/logo.svg" style="display: block"></a>
</p>

<p align="center">Colorful variable dumper for Spiral Framework and RoadRunner</p>

<div align="center">

[![Documentation](https://img.shields.io/badge/Documentation-blue?style=for-the-badge&logo=gitbook&logoColor=white)](https://spiral.dev/docs/basics-debug#spiral-dumper)
[![Sponsor](https://img.shields.io/static/v1?style=for-the-badge&label=&message=Sponsor&logo=githubsponsors&logoColor=white&color=%23EA4AAA)](https://github.com/sponsors/spiral)

[![Psalm Level](https://shepherd.dev/github/spiral/dumper/level.svg)](https://shepherd.dev/github/spiral/dumper)
[![Type Coverage](https://shepherd.dev/github/spiral/dumper/coverage.svg)](https://shepherd.dev/github/spiral/dumper)
[![Codecov](https://codecov.io/gh/spiral/dumper/branch/3.0/graph/badge.svg)](https://app.codecov.io/gh/spiral/dumper/tree/3.0)

</div>

<br />

This package wraps [`symfony/var-dumper`](https://symfony.com/doc/current/components/var_dumper.html) for Spiral
applications: inside HTTP workers `dump()` writes HTML into the response, in other environments it writes colored
output to `STDERR`. It also adds `\rr\dd()` for RoadRunner and an integration with [Buggregator](https://github.com/buggregator).

## Get Started

### Installation

```bash
composer require spiral/dumper
```

[![PHP](https://img.shields.io/packagist/php-v/spiral/dumper.svg?style=flat-square&logo=php)](https://packagist.org/packages/spiral/dumper)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/spiral/dumper.svg?style=flat-square&logo=packagist)](https://packagist.org/packages/spiral/dumper)
[![License](https://img.shields.io/packagist/l/spiral/dumper.svg?style=flat-square)](LICENSE)
[![Total Downloads](https://img.shields.io/packagist/dt/spiral/dumper.svg?style=flat-square)](https://packagist.org/packages/spiral/dumper/stats)

Add `Spiral\Debug\Bootloader\DumperBootloader` to the bootloaders of your application. It installs the dump handler
unless the `VAR_DUMPER_FORMAT` environment variable is set, in which case Symfony's own handling applies.

### Symfony VarDumper

In your code:

```php
dump($variable);
```

When an output buffer is active, as in an HTTP worker, the dump goes there as HTML; otherwise it goes to `STDERR`.
Labels are kept in both formats: with `symfony/var-dumper` 6.3+ named arguments become labels, e.g. `dump(user: $user)`.

### `\rr\dd()` with RoadRunner

In an application using **RoadRunner**, you cannot use the `dd()` function. The package provides an alternative
`\rr\dd()` function: it dumps the given variables as HTML and throws `Spiral\Debug\Exception\DumpException`.
To turn the exception into a response, add `Spiral\Debug\Middleware\DumperMiddleware` to the application after
`ErrorHandlerMiddleware`:

```php
use Spiral\Bootloader\Http\RoutesBootloader as BaseRoutesBootloader;
use Spiral\Debug\Middleware\DumperMiddleware;
use Spiral\Http\Middleware\ErrorHandlerMiddleware;

final class RoutesBootloader extends BaseRoutesBootloader
{
    protected function globalMiddleware(): array
    {
        return [
            ErrorHandlerMiddleware::class,
            DumperMiddleware::class,
            // ...
        ];
    }

    // ...
}
```

The middleware needs implementations of `psr/http-server-middleware` and `psr/http-factory` in the application.

### Buggregator

The package provides a built-in integration with the [Buggregator](https://github.com/buggregator) service via
the [Trap](https://github.com/buggregator/trap) library.

1. Run a Buggregator server:
    - Full server using Docker:
      ```bash
      docker run --rm --pull always -p 127.0.0.1:8000:8000 -p 127.0.0.1:1025:1025 -p 127.0.0.1:9912:9912 -p 127.0.0.1:9913:9913 ghcr.io/buggregator/server:latest
      ```
    - Mini server using PHP:
      ```bash
      ./vendor/bin/trap
      ```
2. Use the `trap()` function instead of `dump()` to send dumps to the Buggregator server:
    ```php
    trap($variable);
    ```
