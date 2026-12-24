<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->directory = sys_get_temp_dir().'/severus-'.Str::random(16);

    File::makeDirectory($this->directory.'/build', recursive: true);

    File::put($this->directory.'/build/manifest.json', json_encode([
        'app.js' => [
            'src'            => 'app.js',
            'file'           => 'assets/app.js',
            'dynamicImports' => ['first.js', 'second.js'],
        ],
        'first.js'  => ['src' => 'first.js', 'file' => 'assets/first.js'],
        'second.js' => ['src' => 'second.js', 'file' => 'assets/second.js'],
    ], JSON_THROW_ON_ERROR));

    $this->app->usePublicPath($this->directory);
});

afterEach(function (): void {
    File::deleteDirectory($this->directory);
});

it('prefetches all code split assets at once', function (): void {
    expect(Blade::render("@vite('app.js')"))
        ->toContain('prefetch', 'first.js', 'second.js')
        ->not->toContain('loadNext');
});

it('lets the application choose another prefetching strategy', function (): void {
    Vite::prefetch(concurrency: 3);

    expect(Blade::render("@vite('app.js')"))->toContain('prefetch', 'loadNext');
});

it('does not prefetch assets when disabled', function (): void {
    $this->refreshApplicationUsing(function (Application $app): void {
        $app->usePublicPath($this->directory);
        $app->make('config')->set('severus.aggressive_prefetching', value: false);
    });

    expect(Blade::render("@vite('app.js')"))
        ->toContain('app.js')
        ->not->toContain('prefetch');
});
