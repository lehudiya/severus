<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Sleep;

final class FakeSleep implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.fake_sleep') && App::runningUnitTests();
    }

    public function configure(): void
    {
        Sleep::fake();
    }
}
