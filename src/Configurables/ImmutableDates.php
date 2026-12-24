<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Lehudiya\Severus\Contracts\Configurable;

final class ImmutableDates implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.immutable_dates');
    }

    public function configure(): void
    {
        Date::use(CarbonImmutable::class);
    }
}
