<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Lehudiya\Severus\Contracts\Configurable;

final class AutomaticEagerLoading implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.automatic_eager_loading');
    }

    public function configure(): void
    {
        Model::automaticallyEagerLoadRelationships();
    }
}
