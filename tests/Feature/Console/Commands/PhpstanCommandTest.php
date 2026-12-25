<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->directory = sys_get_temp_dir().'/severus-'.Str::random(16);

    File::makeDirectory($this->directory);

    $this->app->setBasePath($this->directory);

    $this->config = base_path('phpstan.neon');
    $this->stub = File::get(dirname(__DIR__, 4).'/stubs/phpstan.neon');
});

afterEach(function (): void {
    File::deleteDirectory($this->directory);
});

it('publishes a strict phpstan configuration', function (): void {
    $this->artisan('severus:phpstan')
        ->expectsOutputToContain('Published [phpstan.neon].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub);
});

it('overwrites an existing configuration once confirmed', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:phpstan')
        ->expectsConfirmation('The [phpstan.neon] file already exists. Do you want to overwrite it?', 'yes')
        ->expectsOutputToContain('Published [phpstan.neon].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::files($this->directory))->toHaveCount(1);
});

it('keeps an existing configuration when declined', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:phpstan')
        ->expectsConfirmation('The [phpstan.neon] file already exists. Do you want to overwrite it?', 'no')
        ->expectsOutputToContain('The existing [phpstan.neon] file was not changed.')
        ->assertFailed();

    expect(File::get($this->config))->toBe('original')
        ->and(File::files($this->directory))->toHaveCount(1);
});

it('overwrites an existing configuration without a backup when forced', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:phpstan', ['--force' => true])->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::files($this->directory))->toHaveCount(1);
});

it('backs up an existing configuration without asking when forced', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:phpstan', ['--backup' => true, '--force' => true])
        ->expectsOutputToContain('Backed up [phpstan.neon] to [phpstan.neon.backup].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::get($this->config.'.backup'))->toBe('original');
});
