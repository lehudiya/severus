<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Support;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;

final class Environment
{
    private const array DEVELOPMENT = ['local', 'testing'];

    /**
     * Whether the application is being developed or tested. Any other environment may hold real data.
     */
    public static function isDevelopment(): bool
    {
        // The --env option of Artisan changes the environment, but not the configured one.
        return App::environment(self::DEVELOPMENT)
            && in_array(Config::get('app.env'), self::DEVELOPMENT, strict: true);
    }
}
