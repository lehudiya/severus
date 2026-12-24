<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Lehudiya\Severus\Contracts\Configurable;

final class ForceHttps implements Configurable
{
    public function enabled(): bool
    {
        // Local servers and tests often use plain HTTP, so their URLs keep the scheme of the request.
        return Config::boolean('severus.force_https') && ! App::isLocal() && ! App::runningUnitTests();
    }

    public function configure(): void
    {
        URL::forceHttps();
    }
}
