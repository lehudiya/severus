<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;

#[Description(description: 'Publish a strict PHPStan configuration file')]
#[Signature(signature: 'severus:phpstan
        {--force : Overwrite an existing configuration file without asking}
        {--backup : Back up an existing configuration file before overwriting it}')]
final class PhpstanCommand extends PublishStubCommand
{
    protected function file(): string
    {
        return 'phpstan.neon';
    }
}
