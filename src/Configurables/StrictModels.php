<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Lehudiya\Severus\Contracts\Configurable;

final class StrictModels implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.strict_models') && ! App::isProduction();
    }

    public function configure(): void
    {
        Model::shouldBeStrict();
    }
}
