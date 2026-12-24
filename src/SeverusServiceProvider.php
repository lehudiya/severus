<?php

declare(strict_types=1);

namespace Lehudiya\Severus;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;
use Lehudiya\Severus\Console\Commands\PintCommand;
use Lehudiya\Severus\Console\Commands\RectorCommand;

final class SeverusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/severus.php', 'severus');
    }

    public function boot(): void
    {
        if (Config::boolean('severus.immutable_dates')) {
            Date::use(CarbonImmutable::class);
        }

        if (Config::boolean('severus.prevent_stray_requests') && $this->app->runningUnitTests()) {
            // Wait until the client is resolved so that Event::fake() can still capture its events.
            $this->callAfterResolving(Factory::class, function (Factory $http): void {
                $http->preventStrayRequests();
            });
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/severus.php' => $this->app->configPath('severus.php'),
            ], 'severus-config');

            $this->commands([
                PintCommand::class,
                RectorCommand::class,
            ]);
        }
    }
}
