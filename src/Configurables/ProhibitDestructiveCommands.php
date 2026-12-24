<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Lehudiya\Severus\Contracts\Configurable;

final class ProhibitDestructiveCommands implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.prohibit_destructive_commands') && App::isProduction();
    }

    public function configure(): void
    {
        DB::prohibitDestructiveCommands();
    }
}
