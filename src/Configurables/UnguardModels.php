<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Lehudiya\Severus\Contracts\Configurable;

final class UnguardModels implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.unguard_models');
    }

    public function configure(): void
    {
        Model::unguard();
    }
}
