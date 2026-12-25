# Contributing

Bug reports and pull requests are welcome. For a new default or command, please
[open an issue](https://github.com/lehudiya/severus/issues) first, so that we can
agree on it before you write the code.

## Scope

Severus supports PHP 8.5+ and Laravel 13 only. A new default should make Laravel
stricter or safer, work in most applications, and be easy to turn off.

## Setup

```bash
git clone https://github.com/lehudiya/severus.git
cd severus
composer install
```

## Before you open a pull request

1. Add tests for the behavior you change.
2. Update the README if users will notice the change.
3. Run `composer fix` to apply Rector and Pint.
4. Run `composer test`. It checks refactoring, formatting, static analysis, type
   coverage, and the test suite.

## Adding a default

1. Add a class to `src/Configurables` that implements
   `Lehudiya\Severus\Contracts\Configurable`.
2. List it in `SeverusServiceProvider::configurables()`.
3. Add its option to `config/severus.php`.
4. Test it on, off, and in each environment where it behaves differently.
5. Add it to the table in the README and describe its side effects.
