<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->directory = sys_get_temp_dir().'/severus-'.Str::random(16);

    File::makeDirectory($this->directory);

    $this->app->setBasePath($this->directory);

    $this->config = base_path('rector.php');
    $this->stub = File::get(dirname(__DIR__, 4).'/stubs/rector.php');
});

afterEach(function (): void {
    File::deleteDirectory($this->directory);
});

it('publishes a strict rector configuration', function (): void {
    $this->artisan('severus:rector')
        ->expectsOutputToContain('Published [rector.php].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub);
});

it('overwrites an existing configuration once confirmed', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:rector')
        ->expectsConfirmation('The [rector.php] file already exists. Do you want to overwrite it?', 'yes')
        ->expectsOutputToContain('Published [rector.php].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::files($this->directory))->toHaveCount(1);
});

it('keeps an existing configuration when declined', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:rector')
        ->expectsConfirmation('The [rector.php] file already exists. Do you want to overwrite it?', 'no')
        ->expectsOutputToContain('The existing [rector.php] file was not changed.')
        ->assertFailed();

    expect(File::get($this->config))->toBe('original')
        ->and(File::files($this->directory))->toHaveCount(1);
});

it('overwrites an existing configuration without a backup when forced', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:rector', ['--force' => true])->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::files($this->directory))->toHaveCount(1);
});

it('backs up an existing configuration without asking when forced', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:rector', ['--backup' => true, '--force' => true])
        ->expectsOutputToContain('Backed up [rector.php] to [rector.php.backup].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::get($this->config.'.backup'))->toBe('original');
});
