<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Vite;
use Lehudiya\Severus\Contracts\Configurable;

final class AggressivePrefetching implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.aggressive_prefetching');
    }

    public function configure(): void
    {
        Vite::useAggressivePrefetching();
    }
}
