<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Lehudiya\Severus\Contracts\Configurable;
use Lehudiya\Severus\Support\Environment;

final class ProhibitDestructiveCommands implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.prohibit_destructive_commands') && ! Environment::isDevelopment();
    }

    public function configure(): void
    {
        DB::prohibitDestructiveCommands();
    }
}
