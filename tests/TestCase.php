<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Tests;

use Closure;
use Illuminate\Foundation\Application;
use Lehudiya\Severus\SeverusServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /** @var (Closure(Application): void)|null */
    private ?Closure $configureApplication = null;

    /**
     * Replace the application with a new one, configured before its service providers are booted.
     *
     * @param  Closure(Application): void  $configure
     */
    final public function refreshApplicationUsing(Closure $configure): void
    {
        $this->configureApplication = $configure;

        $this->refreshApplication();
    }

    protected function defineEnvironment($app): void
    {
        if ($this->configureApplication instanceof Closure) {
            ($this->configureApplication)($app);
        }
    }

    protected function getPackageProviders($app): array
    {
        return [
            SeverusServiceProvider::class,
        ];
    }
}
