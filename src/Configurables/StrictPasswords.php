<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rules\Password;
use Lehudiya\Severus\Contracts\Configurable;

final class StrictPasswords implements Configurable
{
    public function enabled(): bool
    {
        return Config::boolean('severus.strict_passwords') && App::isProduction();
    }

    public function configure(): void
    {
        Password::defaults(fn (): Password => Password::min(12)->uncompromised());
    }
}
