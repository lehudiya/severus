<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

interface Configurable
{
    /**
     * Whether the default should be applied to the current application.
     */
    public function enabled(): bool;

    /**
     * Apply the default.
     */
    public function configure(): void;
}
