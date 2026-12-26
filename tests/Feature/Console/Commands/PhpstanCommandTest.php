<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->directory = sys_get_temp_dir().'/severus-'.Str::random(16);

    File::makeDirectory($this->directory);

    $this->app->setBasePath($this->directory);

    $this->config = base_path('phpstan.dist.neon');
    $this->stub = File::get(dirname(__DIR__, 4).'/stubs/phpstan.dist.neon');
});

afterEach(function (): void {
    File::deleteDirectory($this->directory);
});

it('publishes a strict phpstan configuration', function (): void {
    $this->artisan('severus:phpstan')
        ->expectsOutputToContain('Published [phpstan.dist.neon].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub);
});

it('overwrites an existing configuration once confirmed', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:phpstan')
        ->expectsConfirmation('The [phpstan.dist.neon] file already exists. Do you want to overwrite it?', 'yes')
        ->expectsOutputToContain('Published [phpstan.dist.neon].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::files($this->directory))->toHaveCount(1);
});

it('keeps an existing configuration when declined', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:phpstan')
        ->expectsConfirmation('The [phpstan.dist.neon] file already exists. Do you want to overwrite it?', 'no')
        ->expectsOutputToContain('The existing [phpstan.dist.neon] file was not changed.')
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
        ->expectsOutputToContain('Backed up [phpstan.dist.neon] to [phpstan.dist.neon.backup].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::get($this->config.'.backup'))->toBe('original');
});

it('warns when phpstan uses another configuration', function (string $file): void {
    File::put(base_path($file), 'parameters:');

    $this->artisan('severus:phpstan')
        ->expectsOutputToContain("PHPStan uses [{$file}] instead of [phpstan.dist.neon].")
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::get(base_path($file)))->toBe('parameters:');
})->with([
    '.phpstan.neon',
    'phpstan.neon',
    '.phpstan.neon.dist',
    'phpstan.neon.dist',
    '.phpstan.dist.neon',
]);

it('does not warn when the local configuration includes the published one', function (): void {
    File::put(base_path('phpstan.neon'), "includes:\n    - phpstan.dist.neon\n");
    File::put(base_path('phpstan.neon.dist'), 'parameters:');

    $this->artisan('severus:phpstan')
        ->doesntExpectOutputToContain('PHPStan uses')
        ->assertSuccessful();
});

it('ignores a directory that is named like a configuration file', function (): void {
    File::makeDirectory(base_path('phpstan.neon'));

    $this->artisan('severus:phpstan')
        ->doesntExpectOutputToContain('PHPStan uses')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub);
});
