# Severus

Severus provides stricter defaults for your Laravel applications.

## Requirements

- PHP 8.5+
- Laravel 13

## Installation

```bash
composer require lehudiya/severus
```

## Usage

### Immutable dates

Severus makes Laravel create `CarbonImmutable` dates. This applies to `now()`,
`today()`, the `Date` facade, and Eloquent date casts. Methods such as `addDay()`
return a new date instead of changing the original, so assign the result:

```php
$date = now();

$date->addDay(); // $date is unchanged

$date = $date->addDay();
```

Before adding Severus to an existing application, look for code that relies on
dates changing in place, and for `Illuminate\Support\Carbon` or `Carbon\Carbon`
type declarations. `Carbon\CarbonInterface` accepts both mutable and immutable
dates. Dates created directly from a class, such as `Carbon::now()`, are not
affected.

To keep Laravel's default dates, publish the configuration file and set
`immutable_dates` to `false` in `config/severus.php`:

```bash
php artisan vendor:publish --tag=severus-config
```

### Pint configuration

Publish a strict [Laravel Pint](https://laravel.com/docs/pint) configuration to
`pint.json` in your application's root directory:

```bash
php artisan severus:pint
```

If `pint.json` already exists, the command asks before overwriting it. If you
decline, or it runs with `--no-interaction`, the file is left unchanged and the
command exits with a non-zero status.

| Option     | Behavior                                                              |
| ---------- | --------------------------------------------------------------------- |
| `--force`  | Overwrites the existing file without asking.                          |
| `--backup` | Copies the existing file to `pint.json.backup` before overwriting it. |

Combine both options to back up and overwrite without a prompt.

Earlier backups are never overwritten; later ones are numbered, such as
`pint.json.backup.1`.

Some rules can change how your code behaves, such as `declare_strict_types`,
`final_class`, and `date_time_immutable`. Preview the changes with
`vendor/bin/pint --test` and run your tests after applying them.
