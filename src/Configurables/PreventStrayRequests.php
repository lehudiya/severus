<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Lehudiya\Severus\Contracts\Configurable;

final class PreventStrayRequests implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.prevent_stray_requests') && App::runningUnitTests();
    }

    public function configure(): void
    {
        // Wait until the client is resolved so that Event::fake() can still capture its events.
        Http::resolved(function (Factory $http): void {
            $http->preventStrayRequests();
        });
    }
}
