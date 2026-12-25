<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;
use Lehudiya\Severus\SeverusServiceProvider;

beforeEach(function (): void {
    // The date class is static, so it outlives the application that set it.
    Date::useDefault();
});

afterEach(function (): void {
    Date::useDefault();
});

function enableImmutableDates(Application $app): void
{
    $app->make('config')->set('severus.immutable_dates', value: true);
}

it('creates immutable dates when enabled', function (Closure $create): void {
    $this->refreshApplicationUsing(enableImmutableDates(...));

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

it('casts eloquent dates to immutable dates when enabled', function (): void {
    $this->refreshApplicationUsing(enableImmutableDates(...));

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

it('leaves dates mutable by default', function (): void {
    $this->refreshApplication();

    expect(now())->toBeInstanceOf(Carbon::class);
});

it('offers its configuration for publishing', function (): void {
    $paths = ServiceProvider::pathsToPublish(SeverusServiceProvider::class, 'severus-config');

    expect($paths)->toHaveCount(1)
        ->and(array_key_first($paths))->toBeFile()
        ->and(array_first($paths))->toBe(config_path('severus.php'));
});
