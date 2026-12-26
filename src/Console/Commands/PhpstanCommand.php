<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Filesystem\Filesystem;

#[Description(description: 'Publish a strict PHPStan configuration file')]
#[Signature(signature: 'severus:phpstan
        {--force : Overwrite an existing configuration file without asking}
        {--backup : Back up an existing configuration file before overwriting it}')]
final class PhpstanCommand extends PublishStubCommand
{
    /**
     * The files that PHPStan looks for before the published one, in its own order.
     */
    private const array PREFERRED_FILES = [
        '.phpstan.neon',
        'phpstan.neon',
        '.phpstan.neon.dist',
        'phpstan.neon.dist',
        '.phpstan.dist.neon',
    ];

    protected function file(): string
    {
        return 'phpstan.dist.neon';
    }

    protected function warnWhenIgnored(Filesystem $files): void
    {
        foreach (self::PREFERRED_FILES as $preferred) {
            $path = $this->laravel->basePath($preferred);

            if (! $files->exists($path)) {
                continue;
            }

            if (! str_contains($files->get($path), $this->file())) {
                $this->components->warn("PHPStan uses [{$preferred}] instead of [{$this->file()}]. Remove it, or include [{$this->file()}] in it.");
            }

            // PHPStan only reads the first file it finds.
            return;
        }
    }
}
