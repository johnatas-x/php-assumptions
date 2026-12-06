# PHP Assumptions

[![CI](https://github.com/johnatas-x/php-assumptions/actions/workflows/ci.yml/badge.svg)](https://github.com/johnatas-x/php-assumptions/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/johnatas-x/php-assumptions)](https://packagist.org/packages/johnatas-x/php-assumptions)
[![License](https://img.shields.io/packagist/l/johnatas-x/php-assumptions)](LICENSE)

> [!NOTE]
> This is the maintained fork of [rskuipers/php-assumptions](https://github.com/rskuipers/php-assumptions), created by
> [Rick Kuipers](https://github.com/rskuipers). It is a drop-in replacement: same namespace, same `phpa` binary, and it
> replaces `rskuipers/php-assumptions` in Composer.

## Installation

```sh
composer require --dev johnatas-x/php-assumptions
```

Requires PHP 8.1+.

## Introduction
PHP Assumptions is the result of a proof of concept inspired by the "[From assumptions to assertions](http://rskuipers.com/entry/from-assumptions-to-assertions)" blog post.
It's a static code analysis tool doing checks for weak assumptions.

This is an example of an **assumption**:

```php
if ($user !== null) {
    $user->logout();
}
```

Running `bin/phpa` on this file would yield the following output:

```
----------------------------------------------
| file        | line | message               |
==============================================
| example.php | 3    | if ($user !== null) { |
----------------------------------------------

1 out of 1 boolean expressions are assumptions (100%)
```

This is an example of an **assertion**:

```php
if ($user instanceof User) {
    $user->logout();
}
```

## Usage

```sh
vendor/bin/phpa [options] <path>
```

| Option                   | Description                                                                  | Default    |
|--------------------------|------------------------------------------------------------------------------|------------|
| `-e`, `--exclude`        | Files or directories to exclude, separated by `,` (missing ones are ignored) |            |
| `-x`, `--extensions`     | File extensions to analyse, separated by `,`                                 | `php`      |
| `-f`, `--format`         | Output format: `pretty` or `xml`                                             | `pretty`   |
| `-o`, `--output`         | Output file (`xml` format)                                                   | `phpa.xml` |
| `--version`              | Show the version                                                             |            |

The exit code is `110` when assumptions are found, `100` on usage errors, `0` otherwise.

Drupal example:

```sh
vendor/bin/phpa --extensions=php,module,inc,install,theme web/modules/custom
```

With [GrumPHP](https://github.com/phpro/grumphp), use [grumphp-phpa](https://github.com/johnatas-x/grumphp-phpa).

## Migrating from rskuipers/php-assumptions

```sh
composer remove --dev rskuipers/php-assumptions
composer require --dev johnatas-x/php-assumptions
```

Nothing else changes: same namespace (`PhpAssumptions`), same binary (`vendor/bin/phpa`).

## Tests

This project is tested with [PHPUnit](https://github.com/sebastianbergmann/phpunit) and [Prophecy](https://github.com/phpspec/prophecy-phpunit):

```sh
composer install
vendor/bin/phpunit
```

## License

MIT, see [LICENSE](LICENSE).
