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

### Automatic eager loading

Severus turns on Laravel's
[automatic eager loading](https://laravel.com/docs/eloquent-relationships#automatic-eager-loading).
When you access a relationship on one model of a collection, Laravel loads it for
every model in that collection, so you avoid most N+1 queries without calling
`with()`:

```php
$books = Book::all();

foreach ($books as $book) {
    $book->author->name; // Two queries in total, not one per book
}
```

Relationships listed in a model's `$with` property are still loaded with the
model, as usual. Calling the relationship method, such as `$book->author()->first()`,
still runs a query each time.

To turn it off, publish the configuration file as shown above and set
`automatic_eager_loading` to `false` in `config/severus.php`.

### Strict models

Outside production, Severus makes Eloquent throw an exception for mistakes it
would otherwise ignore:

| Mistake                                          | Exception                       |
| ------------------------------------------------ | ------------------------------- |
| Reading an attribute that was not loaded         | `MissingAttributeException`     |
| Mass assigning an attribute that is not fillable | `MassAssignmentException`       |
| Lazy loading a relationship on a collection      | `LazyLoadingViolationException` |

In production, Laravel keeps its default behavior, so a missed case does not
become an error page.

Lazy loading is rarely blocked by default, because automatic eager loading loads
the relationship for the whole collection instead. To block it, set
`automatic_eager_loading` to `false` and load relationships with `with()` or
`load()`.

Setting an attribute directly, such as `$user->typo = 'value'`, does not throw.
If you turn on `unguard_models`, every attribute is fillable, so mass assignment
does not throw either.

To turn it off, publish the configuration file as shown above and set
`strict_models` to `false` in `config/severus.php`.

### Unguarded models

Severus can turn off Laravel's
[mass assignment protection](https://laravel.com/docs/eloquent#mass-assignment)
for every model, so you do not have to define `$fillable`. This is off by
default. To turn it on, publish the configuration file as shown above and set
`unguard_models` to `true` in `config/severus.php`.

Laravel then also ignores any `$fillable` and `$guarded` your models define, so
only pass validated input to methods such as `create()`, `fill()`, and `update()`:

```php
User::create($request->validated()); // Not $request->all()
```

Use the same value in every environment. If you turn it on only locally, a missing
`$fillable` goes unnoticed until the code runs in production.

### HTTPS URLs

Severus makes Laravel generate `https://` URLs with helpers such as `url()`,
`route()`, and `asset()`. In the `local` and `testing` environments, URLs keep the
scheme of the current request, so `php artisan serve` still works.

This only changes the URLs Laravel generates. It does not redirect incoming HTTP
requests, so also set up an HTTP to HTTPS redirect on your web server or load
balancer.

If a proxy or load balancer handles HTTPS for your application, configure
[trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies).
Otherwise, Laravel sees the requests as HTTP and rejects signed URLs.

If an environment such as staging does not support HTTPS, publish the
configuration file as shown above and set `force_https` to `false` in
`config/severus.php`.

### Password rules

In production, Severus changes Laravel's default
[password rules](https://laravel.com/docs/validation#validating-passwords) to
require at least 12 characters and reject passwords found in known data leaks.
Other environments keep Laravel's default of 8 characters.

The rules only apply where your validation uses `Password::defaults()`:

```php
use Illuminate\Validation\Rules\Password;

$request->validate([
    'password' => ['required', 'confirmed', Password::defaults()],
]);
```

They do not affect existing passwords until users change them.

To check for leaks, Laravel sends the first five characters of the password's
SHA-1 hash to [Have I Been Pwned](https://haveibeenpwned.com/Passwords). If the
service cannot be reached, the password is accepted and the error is reported.

To use your own rules, call `Password::defaults()` in the `boot` method of your
`AppServiceProvider`. To keep Laravel's rules, publish the configuration file as
shown above and set `strict_passwords` to `false` in `config/severus.php`.

### Destructive commands

When `APP_ENV` is `production`, Severus stops these Artisan commands from running,
even with `--force`:

- `db:wipe`
- `migrate:fresh`
- `migrate:refresh`
- `migrate:reset`
- `migrate:rollback`

`migrate` still works, so you can deploy as usual. If a deployment goes wrong, fix
it with a new migration, because `migrate:rollback` is not available.

This does not cover other ways to lose data, such as `queue:clear`, your own
commands, a migration that drops a table, or queries run in `tinker`, so keep
backups.

To turn it off, publish the configuration file as shown above and set
`prohibit_destructive_commands` to `false` in `config/severus.php`.

### Vite asset prefetching

Severus turns on Laravel's aggressive
[asset prefetching](https://laravel.com/docs/vite#asset-prefetching). Once the
first page has loaded, the browser downloads all your code-split Vite assets in
the background, so later pages open faster. It does not speed up the first page,
and it has no effect on assets that are not loaded with a dynamic `import()`.

Visitors also download assets for pages they may never open. If your application
has many or large assets, load a few at a time instead by calling this in the
`boot` method of your `AppServiceProvider`:

```php
Vite::prefetch(concurrency: 3);
```

Prefetching adds an inline script to the page. If you use a Content Security
Policy, call `Vite::useCspNonce()` so that the browser allows it.

To turn it off, publish the configuration file as shown above and set
`aggressive_prefetching` to `false` in `config/severus.php`.

### Stray HTTP requests

While your tests run, Severus makes Laravel's `Http` facade throw an
`Illuminate\Http\Client\StrayRequestException` for any request that is not faked,
so a test cannot call a real service by accident. Fake the requests a test needs:

```php
Http::fake([
    'api.example.com/*' => Http::response(['status' => 'ok']),
]);
```

To let a test reach specific URLs, allow them:

```php
Http::allowStrayRequests(['http://localhost:9200/*']);
```

This only applies when `APP_ENV` is `testing`; other environments are never
affected. It covers Laravel's HTTP client, not requests made directly with Guzzle
or cURL. In an existing application, tests that make real requests will start to
fail.

To turn it off, publish the configuration file as shown above and set
`prevent_stray_requests` to `false` in `config/severus.php`.

### Faked sleep

While your tests run, Severus fakes Laravel's `Sleep` class, so code that sleeps
does not slow them down. This includes Laravel features that use `Sleep`, such as
`retry()`. You can assert on sleeps without calling `Sleep::fake()` first:

```php
Sleep::for(5)->seconds();

Sleep::assertSleptTimes(1);
```

To sleep for real in a test, call `Sleep::fake(false)`.

Code that sleeps in a loop until some time has passed, such as waiting for a held
lock with `Cache::lock(...)->block(10)`, repeats without pausing and can run out
of memory. In those tests, make each sleep move Laravel's clock forward:

```php
Sleep::fake(syncWithCarbon: true);
```

This only applies when `APP_ENV` is `testing`. It does not cover PHP's own
`sleep()` and `usleep()` functions.

To turn it off, publish the configuration file as shown above and set
`fake_sleep` to `false` in `config/severus.php`.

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

### Rector configuration

Publish a strict [Rector](https://getrector.com/documentation) configuration to
`rector.php` in your application's root directory:

```bash
php artisan severus:rector
```

The configuration requires Rector 2.9.4 or later, which Severus does not install:

```bash
composer require rector/rector --dev
```

Rector's cache is stored in `tmp/rector`, so add `/tmp` to your application's
`.gitignore`.

If `rector.php` already exists, the command asks before overwriting it. If you
decline, or it runs with `--no-interaction`, the file is left unchanged and the
command exits with a non-zero status.

| Option     | Behavior                                                               |
| ---------- | ---------------------------------------------------------------------- |
| `--force`  | Overwrites the existing file without asking.                           |
| `--backup` | Copies the existing file to `rector.php.backup` before overwriting it. |

Combine both options to back up and overwrite without a prompt.

Earlier backups are never overwritten; later ones are numbered, such as
`rector.php.backup.1`.

Rector rewrites your code, and some rules can change how it behaves. Preview the
changes with `vendor/bin/rector --dry-run` and run your tests after applying
them.
