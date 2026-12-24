<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Console\Commands;

use ErrorException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

#[Description(description: 'Publish a strict Laravel Pint configuration file')]
#[Signature(signature: 'severus:pint
        {--force : Overwrite an existing configuration file without asking}
        {--backup : Back up an existing configuration file before overwriting it}')]
final class PintCommand extends Command
{
    public function handle(Filesystem $files): int
    {
        $path = $this->laravel->basePath('pint.json');

        if ($files->exists($path)) {
            if (! $this->option('force') && ! $this->components->confirm('The [pint.json] file already exists. Do you want to overwrite it?')) {
                $this->components->warn('The existing [pint.json] file was not changed.');

                return self::FAILURE;
            }

            if ($this->option('backup') && ! $this->backUp($files, $path)) {
                $this->components->error('Unable to back up [pint.json]. The existing file was not changed.');

                return self::FAILURE;
            }
        }

        if (! $this->copy($files, dirname(__DIR__, 3).'/stubs/pint.json', $path)) {
            $this->components->error('Unable to publish [pint.json].');

            return self::FAILURE;
        }

        $this->components->info('Published [pint.json].');

        return self::SUCCESS;
    }

    private function backUp(Filesystem $files, string $path): bool
    {
        $backup = $path.'.backup';

        for ($number = 1; $files->exists($backup); $number++) {
            $backup = $path.'.backup.'.$number;
        }

        if (! $this->copy($files, $path, $backup)) {
            return false;
        }

        $this->components->info('Backed up [pint.json] to ['.basename($backup).'].');

        return true;
    }

    private function copy(Filesystem $files, string $from, string $to): bool
    {
        try {
            return $files->copy($from, $to);
        } catch (ErrorException) {
            // Laravel converts the warning from a failed copy into an exception.
            return false;
        }
    }
}
