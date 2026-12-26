# Severus

[![tests](https://github.com/lehudiya/severus/actions/workflows/tests.yml/badge.svg)](https://github.com/lehudiya/severus/actions/workflows/tests.yml)

Severus gives your Laravel application stricter defaults, so you find mistakes
while developing and testing. It also publishes strict
[PHPStan](https://phpstan.org), [Pint](https://laravel.com/docs/pint), and
[Rector](https://getrector.com) configurations.

## Requirements

- PHP 8.5+
- Laravel 13

## Installation

```bash
composer require lehudiya/severus
```

Severus changes how Laravel behaves as soon as it is installed. In an existing
application, read the [defaults](#defaults) first and run your tests before you
deploy.

## Defaults

| Default                                             | Applies in                | Option                          | Enabled |
| --------------------------------------------------- | ------------------------- | ------------------------------- | ------- |
| [Immutable dates](#immutable-dates)                 | Everywhere                | `immutable_dates`               | No      |
| [Automatic eager loading](#automatic-eager-loading) | Everywhere                | `automatic_eager_loading`       | Yes     |
| [Strict models](#strict-models)                     | Everywhere                | `strict_models`                 | Yes     |
| [Unguarded models](#unguarded-models)               | Everywhere                | `unguard_models`                | No      |
| [HTTPS URLs](#https-urls)                           | All but local and testing | `force_https`                   | Yes     |
| [Strict passwords](#strict-passwords)               | All but local and testing | `strict_passwords`              | Yes     |
| [Destructive commands](#destructive-commands)       | All but local and testing | `prohibit_destructive_commands` | Yes     |
| [Asset prefetching](#asset-prefetching)             | Everywhere                | `aggressive_prefetching`        | Yes     |
| [Stray HTTP requests](#stray-http-requests)         | Testing                   | `prevent_stray_requests`        | Yes     |
| [Faked sleep](#faked-sleep)                         | Testing                   | `fake_sleep`                    | Yes     |

Environments are based on `APP_ENV`. Severus treats every environment except `local`
and `testing` like production, including `staging` and names such as `prod` or `dev`.

### Configuration

To turn a default on or off, publish the configuration file and change its option
in `config/severus.php`:

```bash
php artisan vendor:publish --tag=severus-config
```

An option can also depend on the environment. For example, to allow destructive
commands in staging:

```php
'prohibit_destructive_commands' => env('APP_ENV') !== 'staging',
```

### Immutable dates

This is off by default. When turned on, `now()`, `today()`, the `Date` facade, and
Eloquent date casts return `CarbonImmutable` dates. Methods such as `addDay()` return
a new date instead of changing the original:

```php
$date = now();

$tomorrow = $date->addDay(); // $date is unchanged
```

It is a good choice for a new application. **In an existing application, it can break
code, including in production.** Before you turn it on, look for:

- Code that relies on dates changing in place, such as `$date->addDay();` on its own
  line. With recent versions of Carbon, PHP 8.5 raises a warning when the new date is
  not used, and Laravel turns that warning into an exception. Write
  `$date = $date->addDay();` instead.
- `Illuminate\Support\Carbon` or `Carbon\Carbon` type declarations, which reject
  immutable dates. `Carbon\CarbonInterface` accepts both kinds of dates.

Dates created directly from a class, such as `Carbon::now()`, are not affected.

### Automatic eager loading

When you access a relationship on one model of a collection, Laravel
[loads it for every model](https://laravel.com/docs/eloquent-relationships#automatic-eager-loading)
in that collection. This avoids most N+1 queries without calling `with()`:

```php
$books = Book::all();

foreach ($books as $book) {
    $book->author->name; // Two queries in total, not one per book
}
```

Calling the relationship method, such as `$book->author()->first()`, still runs a
query each time.

### Strict models

Eloquent throws an exception for mistakes it would otherwise ignore:

| Mistake                                          | Exception                       |
| ------------------------------------------------ | ------------------------------- |
| Reading an attribute that was not loaded         | `MissingAttributeException`     |
| Mass assigning an attribute that is not fillable | `MassAssignmentException`       |
| Lazy loading a relationship on a collection      | `LazyLoadingViolationException` |

Outside the `local` and `testing` environments, Severus reports these exceptions to
your application's exception handler instead of throwing them. Visitors do not see an
error page, and you still find out about the mistake. To avoid flooding your logs, a
mistake that repeats is reported at most once an hour. For mass assignment, that means
once per model class. Severus uses your default cache store to remember what it has
reported. Without a working cache, a mistake can be reported on every request.

As usual in Laravel, mass assigning a model without any fillable attributes throws
in every environment.

- Lazy loading is rarely blocked, because automatic eager loading loads the
  relationship first. To block it, set `automatic_eager_loading` to `false`.
- Setting an attribute directly, such as `$user->typo = 'value'`, is not checked.
- With `unguard_models` turned on, mass assignment is not checked.

To handle the exceptions differently, call methods such as
`Model::handleMissingAttributeViolationUsing()` in the `boot` method of your
`AppServiceProvider`.

### Unguarded models

This is off by default. When turned on, it disables
[mass assignment protection](https://laravel.com/docs/eloquent#mass-assignment)
for every model, including models that define `$fillable` or `$guarded`. Only pass
validated input to methods such as `create()`, `fill()`, and `update()`:

```php
User::create($request->validated()); // Not $request->all()
```

Use the same value in every environment. If you turn it on only locally, a missing
`$fillable` goes unnoticed until the code runs in production.

### HTTPS URLs

Helpers such as `url()`, `route()`, and `asset()` generate `https://` URLs. In the
`local` and `testing` environments, URLs keep the scheme of the current request,
so `php artisan serve` still works.

- This does not redirect incoming HTTP requests. Set up a redirect on your web
  server or load balancer.
- If a proxy or load balancer handles HTTPS, configure
  [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies).
  Otherwise, Laravel rejects signed URLs.
- If an environment such as staging does not support HTTPS, turn this off there.

### Strict passwords

Outside the `local` and `testing` environments, Laravel's default
[password rules](https://laravel.com/docs/validation#validating-passwords) require
at least 12 characters and reject passwords found in known data leaks. They apply
where your validation uses `Password::defaults()`:

```php
use Illuminate\Validation\Rules\Password;

$request->validate([
    'password' => ['required', 'confirmed', Password::defaults()],
]);
```

To check for leaks, Laravel sends the first five characters of the password's
SHA-1 hash to [Have I Been Pwned](https://haveibeenpwned.com/Passwords). If the
service cannot be reached, the password is accepted and the error is reported. If the
service does not respond, this can take up to 30 seconds.

To use your own rules, call `Password::defaults()` in the `boot` method of your
`AppServiceProvider`.

### Destructive commands

`db:wipe`, `migrate:fresh`, `migrate:refresh`, `migrate:reset`, and `migrate:rollback`
only run in the `local` and `testing` environments. Adding `--force` or `--env=local`
does not change that. `migrate` still works everywhere. If a deployment goes wrong, fix
it with a new migration.

This does not cover other ways to lose data, such as `queue:clear`, your own
commands, or a migration that drops a table, so keep backups.

### Asset prefetching

Once the first page has loaded, the browser
[downloads all your code-split Vite assets](https://laravel.com/docs/vite#asset-prefetching)
in the background, so later pages open faster. This only affects assets loaded
with a dynamic `import()`.

- Visitors also download assets for pages they may never open. If your assets are
  large, load a few at a time by calling `Vite::prefetch(concurrency: 3)` in the
  `boot` method of your `AppServiceProvider`.
- This adds an inline script to the page. If you use a Content Security Policy,
  call `Vite::useCspNonce()`.

### Stray HTTP requests

In tests, the `Http` facade throws a `StrayRequestException` for any request that
is not faked, so a test cannot call a real service by accident:

```php
Http::fake([
    'api.example.com/*' => Http::response(['status' => 'ok']),
]);
```

To let a test reach specific URLs, allow them:

```php
Http::allowStrayRequests(['http://localhost:9200/*']);
```

Requests made directly with Guzzle or cURL are not covered.

### Faked sleep

In tests, Laravel's `Sleep` class records sleeps instead of pausing. This includes
Laravel features that use it, such as `retry()`:

```php
Sleep::for(5)->seconds();

Sleep::assertSleptTimes(1);
```

To sleep for real in a test, call `Sleep::fake(false)`. PHP's own `sleep()` and
`usleep()` functions are not covered.

Code that sleeps in a loop until some time has passed, such as waiting for a held
lock with `Cache::lock(...)->block(10)`, repeats without pausing and can run out
of memory. In those tests, make each sleep move Laravel's clock forward:

```php
Sleep::fake(syncWithCarbon: true);
```

## Commands

| Command                       | Publishes           |
| ----------------------------- | ------------------- |
| `php artisan severus:phpstan` | `phpstan.dist.neon` |
| `php artisan severus:pint`    | `pint.json`         |
| `php artisan severus:rector`  | `rector.php`        |

If the file already exists, the command asks before overwriting it. If you decline,
or it runs with `--no-interaction`, the file is left unchanged and the command
exits with a non-zero status. All commands accept the same options:

- `--force` overwrites the existing file without asking.
- `--backup` first copies the existing file, for example to `pint.json.backup`.
  Earlier backups are never overwritten; later ones are numbered.

PHPStan and Rector store their caches in `tmp`, so add `/tmp` to your application's
`.gitignore`. The published Pint configuration already skips that directory.

### PHPStan

The configuration runs PHPStan at its strictest level and requires
[Larastan](https://github.com/larastan/larastan) 3, which Severus does not
install:

```bash
composer require larastan/larastan --dev
vendor/bin/phpstan analyse
```

An existing application may have many errors at first. To accept them for now and
only see new ones, create a baseline:

```bash
vendor/bin/phpstan analyse --generate-baseline
```

Then add it to `phpstan.dist.neon`:

```neon
includes:
    - phpstan-baseline.neon
    - vendor/larastan/larastan/extension.neon
```

- If you use `phpstan/extension-installer`, remove the Larastan line. PHPStan does
  not run when an extension is included twice.
- Commit `phpstan.dist.neon`. To change settings only on your computer, add
  `/phpstan.neon` to `.gitignore` and create that file:

  ```neon
  includes:
      - phpstan.dist.neon

  parameters:
      parallel:
          maximumNumberOfProcesses: 2
  ```

- PHPStan uses `phpstan.neon` or `phpstan.neon.dist` instead of `phpstan.dist.neon`
  if either exists. The command warns you when such a file does not include the
  published one.

### Pint

Some rules can change how your code behaves, such as `declare_strict_types`,
`final_class`, `date_time_immutable`, `mb_str_functions`, and `strict_comparison`.
For example, `strict_comparison` turns `==` into `===`, so `'1' == 1` is no longer
true, and `mb_str_functions` turns `strlen()` into `mb_strlen()`, which counts
characters instead of bytes. Preview the changes with `vendor/bin/pint --test` and
run your tests after applying them.

Instead of publishing the file, you can extend it and receive changes when you
update Severus:

```json
{
    "extend": "vendor/lehudiya/severus/stubs/pint.json",
    "rules": {
        "final_class": false
    }
}
```

If you add your own `exclude` list, include `tmp` in it, because your list replaces
the one from Severus.

### Rector

The configuration requires Rector 2.9.4 or later, which Severus does not install:

```bash
composer require rector/rector --dev
```

Some rules can change how your code behaves. Preview the changes with
`vendor/bin/rector --dry-run` and run your tests after applying them.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## Security

Please report vulnerabilities privately, as described in [SECURITY.md](SECURITY.md).

## License

Severus is open-source software licensed under the [MIT license](LICENSE.md).
