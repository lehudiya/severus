<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;

it('generates https urls', function (string $environment): void {
    $this->refreshApplicationUsing(function (Application $app) use ($environment): void {
        $app->detectEnvironment(fn (): string => $environment);
    });

    Route::get('users', fn (): string => 'users')->name('users');
    Route::getRoutes()->refreshNameLookups();

    expect(url('users'))->toStartWith('https://')
        ->and(route('users'))->toStartWith('https://')
        ->and(asset('app.css'))->toStartWith('https://');
})->with(['production', 'prod', 'staging']);

it('keeps the scheme of the request in local and testing environments', function (string $environment): void {
    $this->refreshApplicationUsing(function (Application $app) use ($environment): void {
        $app->detectEnvironment(fn (): string => $environment);
    });

    expect(config('severus.force_https'))->toBeTrue()
        ->and(url('users'))->toStartWith('http://');
})->with(['local', 'testing']);

it('keeps the scheme of the request when disabled', function (): void {
    $this->refreshApplicationUsing(function (Application $app): void {
        $app->detectEnvironment(fn (): string => 'production');
        $app->make('config')->set('severus.force_https', value: false);
    });

    expect(url('users'))->toStartWith('http://');
});
