# Severus

This repository is a Laravel package. Keep the package focused, idiomatic, and easy for Laravel developers to install, test, and maintain.

## Package Conventions

- Use Laravel-native package APIs and the existing service provider shape before adding abstractions.
- Keep package names, namespaces, Composer metadata, publish tags, documentation, and examples aligned with `lehudiya/severus`.
- Add only the files and dependencies needed for the package behavior being implemented.
- Prefer explicit Laravel package code over helper abstractions unless the extension point is real.
- Keep tests focused on observable package behavior through public APIs, service provider wiring, commands, routes, published resources, and documentation promises.

## Quick Commands

- Full validation: `composer test`
- Formatting check: `composer run test:lint`
- Static analysis: `composer run test:types`
- Pest tests: `composer run test:suite`

## Project Rules

- Support PHP 8.5+ and Laravel 13 only. This is intentional; do not widen it.
- Other people use this package. Treat config keys, command names and options, publish tags, and default behavior as public API, and keep `README.md` and `CONTRIBUTING.md` accurate.
- Publish files with `severus:*` Artisan commands that copy from `stubs/`, by extending `src/Console/Commands/PublishStubCommand.php`.
- Package configuration is the exception: it lives in `config/severus.php` and is published with `vendor:publish --tag=severus-config`.
- Give each configurable default its own class in `src/Configurables/` that implements `src/Contracts/Configurable.php`, and list it in `SeverusServiceProvider::configurables()`.
- `stubs/pint.json` is also this package's own formatting config, because `pint.json` extends it. Changing the stub changes both.
- Depend on `laravel/framework`, not on separate `illuminate/*` packages, because `src/` uses classes from `Illuminate\Foundation`. Ask before changing dependencies.
- Before finishing, run `composer fix`, then `composer test`.
- Never tag, push, or publish without explicit approval.
