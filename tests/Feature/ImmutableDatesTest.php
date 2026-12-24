<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;
use Lehudiya\Severus\SeverusServiceProvider;

afterEach(function (): void {
    Date::useDefault();
});

it('creates immutable dates by default', function (Closure $create): void {
    $date = $create();
    $original = $date->toIso8601String();

    expect($date)->toBeInstanceOf(CarbonImmutable::class)
        ->and($date->addDay()->toIso8601String())->not->toBe($original)
        ->and($date->toIso8601String())->toBe($original);
})->with([
    'now helper'   => [fn (): CarbonInterface => now()],
    'today helper' => [fn (): CarbonInterface => today()],
    'date facade'  => [fn (): CarbonInterface => Date::parse('2026-01-31 12:00:00')],
]);

it('casts eloquent dates to immutable dates', function (): void {
    $model = new class extends Model
    {
        protected function casts(): array
        {
            return ['published_at' => 'datetime'];
        }
    };

    $model->setRawAttributes(['published_at' => '2026-01-31 12:00:00']);

    expect($model->getAttribute('published_at'))
        ->toBeInstanceOf(CarbonImmutable::class)
        ->toDateTimeString()->toBe('2026-01-31 12:00:00');
});

it('leaves dates mutable when disabled', function (): void {
    Date::useDefault();

    config()->set('severus.immutable_dates', value: false);

    $this->app->register(SeverusServiceProvider::class, force: true);

    expect(now())->toBeInstanceOf(Carbon::class);
});

it('offers its configuration for publishing', function (): void {
    $paths = ServiceProvider::pathsToPublish(SeverusServiceProvider::class, 'severus-config');

    expect($paths)->toHaveCount(1)
        ->and(array_key_first($paths))->toBeFile()
        ->and(array_first($paths))->toBe(config_path('severus.php'));
});
