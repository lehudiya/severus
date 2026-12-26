<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Support\Sleep;

it('fakes sleep while running tests', function (): void {
    Sleep::for(10)->milliseconds();

    Sleep::assertSequence([
        Sleep::for(10)->milliseconds(),
    ]);
});

it('fakes the sleep between retries', function (): void {
    $result = retry(3, fn (int $attempt): int => $attempt < 3 ? throw new RuntimeException() : $attempt, 10);

    expect($result)->toBe(3);

    Sleep::assertSleptTimes(2);
});

it('lets a test sleep for real', function (): void {
    Sleep::fake(value: false);

    Sleep::for(1)->millisecond();

    Sleep::assertSleptTimes(0);
});

it('sleeps for real when disabled', function (): void {
    // The fake is static, so it outlives the application that enabled it.
    Sleep::fake(value: false);

    $this->refreshApplicationUsing(function (Application $app): void {
        $app->make('config')->set('severus.fake_sleep', value: false);
    });

    Sleep::for(1)->millisecond();

    expect(app()->runningUnitTests())->toBeTrue();

    Sleep::assertSleptTimes(0);
});

it('sleeps for real outside the testing environment', function (): void {
    Sleep::fake(value: false);

    $this->refreshApplicationUsing(function (Application $app): void {
        $app->detectEnvironment(fn (): string => 'production');
    });

    Sleep::for(1)->millisecond();

    expect(config('severus.fake_sleep'))->toBeTrue()
        ->and(app()->isProduction())->toBeTrue();

    Sleep::assertSleptTimes(0);
});
