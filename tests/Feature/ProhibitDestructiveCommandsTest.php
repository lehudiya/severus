<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    // The setting is static, so it outlives the application that enabled it.
    DB::prohibitDestructiveCommands(prohibit: false);
});

/**
 * Create a table that destructive commands would drop.
 */
function createUsersTable(): void
{
    config()->set('database.default', 'testing');

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
    });
}

it('prohibits destructive commands in production', function (string $command): void {
    $this->refreshApplicationUsing(function (Application $app): void {
        $app->detectEnvironment(fn (): string => 'production');
    });

    createUsersTable();

    $this->artisan($command, ['--force' => true])
        ->expectsOutputToContain('This command is prohibited from running in this environment.')
        ->assertFailed();

    expect(Schema::hasTable('users'))->toBeTrue();
})->with(['db:wipe', 'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback']);

it('allows destructive commands outside production', function (string $environment): void {
    $this->refreshApplicationUsing(function (Application $app) use ($environment): void {
        $app->detectEnvironment(fn (): string => $environment);
    });

    createUsersTable();

    $this->artisan('db:wipe', ['--force' => true])->assertSuccessful();

    expect(config('severus.prohibit_destructive_commands'))->toBeTrue()
        ->and(Schema::hasTable('users'))->toBeFalse();
})->with(['local', 'staging', 'testing']);

it('allows destructive commands in production when disabled', function (): void {
    $this->refreshApplicationUsing(function (Application $app): void {
        $app->detectEnvironment(fn (): string => 'production');
        $app->make('config')->set('severus.prohibit_destructive_commands', value: false);
    });

    createUsersTable();

    $this->artisan('db:wipe', ['--force' => true])->assertSuccessful();

    expect(Schema::hasTable('users'))->toBeFalse();
});
