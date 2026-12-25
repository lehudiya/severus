<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->directory = sys_get_temp_dir().'/severus-'.Str::random(16);

    File::makeDirectory($this->directory);

    $this->app->setBasePath($this->directory);

    $this->config = base_path('pint.json');
    $this->stub = File::get(dirname(__DIR__, 4).'/stubs/pint.json');
});

afterEach(function (): void {
    File::deleteDirectory($this->directory);
});

it('publishes a strict pint configuration', function (): void {
    $this->artisan('severus:pint')
        ->expectsOutputToContain('Published [pint.json].')
        ->assertSuccessful();

    expect(File::json($this->config))
        ->preset->toBe('laravel')
        ->exclude->toBe(['tmp'])
        ->rules->toMatchArray([
            'declare_strict_types' => true,
            'final_class'          => true,
            'strict_comparison'    => true,
        ]);
});

it('overwrites an existing configuration once confirmed', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:pint')
        ->expectsConfirmation('The [pint.json] file already exists. Do you want to overwrite it?', 'yes')
        ->expectsOutputToContain('Published [pint.json].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::files($this->directory))->toHaveCount(1);
});

it('keeps an existing configuration when declined', function (array $options): void {
    File::put($this->config, 'original');

    $this->artisan('severus:pint', $options)
        ->expectsConfirmation('The [pint.json] file already exists. Do you want to overwrite it?', 'no')
        ->expectsOutputToContain('The existing [pint.json] file was not changed.')
        ->assertFailed();

    expect(File::get($this->config))->toBe('original')
        ->and(File::files($this->directory))->toHaveCount(1);
})->with([
    'no options' => [[]],
    'backup'     => [['--backup' => true]],
]);

it('keeps an existing configuration when it cannot ask', function (): void {
    File::put($this->config, 'original');

    $exitCode = $this->withoutMockingConsoleOutput()
        ->artisan('severus:pint', ['--no-interaction' => true]);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(Artisan::output())->toContain('The existing [pint.json] file was not changed.')
        ->and(File::get($this->config))->toBe('original');
});

it('overwrites an existing configuration without a backup when forced', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:pint', ['--force' => true])->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::files($this->directory))->toHaveCount(1);
});

it('backs up an existing configuration once confirmed', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:pint', ['--backup' => true])
        ->expectsConfirmation('The [pint.json] file already exists. Do you want to overwrite it?', 'yes')
        ->expectsOutputToContain('Backed up [pint.json] to [pint.json.backup].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::get($this->config.'.backup'))->toBe('original');
});

it('backs up an existing configuration without asking when forced', function (): void {
    File::put($this->config, 'original');

    $this->artisan('severus:pint', ['--backup' => true, '--force' => true])
        ->expectsOutputToContain('Backed up [pint.json] to [pint.json.backup].')
        ->assertSuccessful();

    expect(File::get($this->config))->toBe($this->stub)
        ->and(File::get($this->config.'.backup'))->toBe('original');
});

it('never overwrites an earlier backup', function (): void {
    foreach (['first', 'second', 'third'] as $contents) {
        File::put($this->config, $contents);

        $this->artisan('severus:pint', ['--backup' => true, '--force' => true])->assertSuccessful();
    }

    expect(File::get($this->config.'.backup'))->toBe('first')
        ->and(File::get($this->config.'.backup.1'))->toBe('second')
        ->and(File::get($this->config.'.backup.2'))->toBe('third');
});

it('does not create a backup when there is nothing to back up', function (): void {
    $this->artisan('severus:pint', ['--backup' => true])->assertSuccessful();

    expect(File::files($this->directory))->toHaveCount(1);
});

it('stops before overwriting when the backup fails', function (): void {
    File::makeDirectory($this->config);

    $this->artisan('severus:pint', ['--backup' => true, '--force' => true])
        ->expectsOutputToContain('Unable to back up [pint.json].')
        ->doesntExpectOutputToContain('Unable to publish [pint.json].')
        ->assertFailed();
});

it('fails when the configuration cannot be written', function (): void {
    $this->app->setBasePath($this->directory.'/missing');

    $this->artisan('severus:pint')
        ->expectsOutputToContain('Unable to publish [pint.json].')
        ->assertFailed();
});
