<?php

declare(strict_types=1);

namespace Lehudiya\Severus;

use Illuminate\Support\Facades\Config;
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
        // Unlike mergeConfigFrom(), also add options that are missing from a cached configuration. A cache
        // from before an option existed would otherwise break every request and command, even config:clear.
        $options = Config::array('severus', []);

        Config::set('severus', require __DIR__.'/../config/severus.php');
        Config::set('severus', array_merge(Config::array('severus'), $options));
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
