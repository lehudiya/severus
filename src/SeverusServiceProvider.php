<?php

declare(strict_types=1);

namespace Lehudiya\Severus;

use Illuminate\Support\ServiceProvider;
use Lehudiya\Severus\Console\Commands\PintCommand;

final class SeverusServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                PintCommand::class,
            ]);
        }
    }
}
