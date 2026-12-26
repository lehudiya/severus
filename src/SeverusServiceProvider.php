<?php

declare(strict_types=1);

namespace Lehudiya\Severus;

use Illuminate\Support\ServiceProvider;
use Lehudiya\Severus\Configurables\AggressivePrefetching;
use Lehudiya\Severus\Configurables\AutomaticEagerLoading;
use Lehudiya\Severus\Configurables\FakeSleep;
use Lehudiya\Severus\Configurables\ForceHttps;
use Lehudiya\Severus\Configurables\ImmutableDates;
use Lehudiya\Severus\Configurables\PreventStrayRequests;
use Lehudiya\Severus\Configurables\ProhibitDestructiveCommands;
use Lehudiya\Severus\Configurables\StrictModels;
use Lehudiya\Severus\Configurables\StrictPasswords;
use Lehudiya\Severus\Configurables\UnguardModels;
use Lehudiya\Severus\Console\Commands\PhpstanCommand;
use Lehudiya\Severus\Console\Commands\PintCommand;
use Lehudiya\Severus\Console\Commands\RectorCommand;
use Lehudiya\Severus\Contracts\Configurable;

final class SeverusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/severus.php', 'severus');
    }

    public function boot(): void
    {
        foreach ($this->configurables() as $configurable) {
            if ($configurable->enabled()) {
                $configurable->configure();
            }
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/severus.php' => $this->app->configPath('severus.php'),
            ], 'severus-config');

            $this->commands([
                PhpstanCommand::class,
                PintCommand::class,
                RectorCommand::class,
            ]);
        }
    }

    /**
     * @return list<Configurable>
     */
    private function configurables(): array
    {
        return [
            new AggressivePrefetching(),
            new AutomaticEagerLoading(),
            new FakeSleep(),
            new ForceHttps(),
            new ImmutableDates(),
            new PreventStrayRequests(),
            new ProhibitDestructiveCommands(),
            new StrictModels(),
            new StrictPasswords(),
            new UnguardModels(),
        ];
    }
}
