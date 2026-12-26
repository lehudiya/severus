<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Lehudiya\Severus\SeverusServiceProvider;

it('uses the defaults for options that are missing from the cached configuration', function (array $cached): void {
    $this->refreshApplicationUsing(function (Application $app) use ($cached): void {
        $app->instance('config_loaded_from_cache', instance: true);
        $app->make('config')->set('severus', $cached);

        // Testbench has already registered the provider with the complete configuration.
        new SeverusServiceProvider($app)->register();
    });

    $defaults = require dirname(__DIR__, 2).'/config/severus.php';

    expect(app()->configurationIsCached())->toBeTrue()
        ->and(config('severus'))->toBe([...$defaults, ...$cached]);
})->with([
    'cached before Severus was installed' => [[]],
    'cached before an option was added'   => [['aggressive_prefetching' => false]],
]);
