<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

it('prevents requests that are not faked', function (): void {
    Http::fake(['faked.test' => Http::response('faked')]);

    expect(Http::get('https://faked.test')->body())->toBe('faked')
        ->and(fn () => Http::get('https://stray.test'))->toThrow(StrayRequestException::class);
});

it('prevents requests when nothing is faked', function (): void {
    Http::get('https://stray.test');
})->throws(StrayRequestException::class);

it('lets a test allow stray requests', function (): void {
    Http::allowStrayRequests();

    expect(Http::preventingStrayRequests())->toBeFalse();
});

it('keeps http client events fakeable', function (): void {
    Event::fake();
    Http::fake();

    Http::get('https://faked.test');

    Event::assertDispatched(RequestSending::class);
});

it('prevents requests when the http client was resolved first', function (): void {
    $this->refreshApplicationUsing(function (Application $app): void {
        $app->make(Factory::class);
    });

    Http::get('https://stray.test');
})->throws(StrayRequestException::class);

it('allows stray requests when disabled', function (): void {
    $this->refreshApplicationUsing(function (Application $app): void {
        $app->make('config')->set('severus.prevent_stray_requests', value: false);
    });

    expect(app()->runningUnitTests())->toBeTrue()
        ->and(Http::preventingStrayRequests())->toBeFalse();
});

it('allows stray requests outside the testing environment', function (): void {
    $this->refreshApplicationUsing(function (Application $app): void {
        $app->detectEnvironment(fn (): string => 'production');
    });

    expect(config('severus.prevent_stray_requests'))->toBeTrue()
        ->and(app()->isProduction())->toBeTrue()
        ->and(Http::preventingStrayRequests())->toBeFalse();
});
