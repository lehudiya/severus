<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Console\Commands;

use ErrorException;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

abstract class PublishStubCommand extends Command
{
    final public function handle(Filesystem $files): int
    {
        $file = $this->file();
        $path = $this->laravel->basePath($file);

        if ($files->exists($path)) {
            if (! $this->option('force') && ! $this->components->confirm("The [{$file}] file already exists. Do you want to overwrite it?")) {
                $this->components->warn("The existing [{$file}] file was not changed.");

                return self::FAILURE;
            }

            if ($this->option('backup') && ! $this->backUp($files, $path)) {
                $this->components->error("Unable to back up [{$file}]. The existing file was not changed.");

                return self::FAILURE;
            }
        }

        if (! $this->copy($files, dirname(__DIR__, 3).'/stubs/'.$file, $path)) {
            $this->components->error("Unable to publish [{$file}].");

            return self::FAILURE;
        }

        $this->components->info("Published [{$file}].");

        $this->warnWhenIgnored($files);

        return self::SUCCESS;
    }

    /**
     * The name of the file in the stubs directory and in the application's root directory.
     */
    abstract protected function file(): string;

    /**
     * Warn when the tool reads another file instead of the published one.
     */
    protected function warnWhenIgnored(Filesystem $files): void
    {
        // Most tools only read the file that is published.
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

        $this->components->info('Backed up ['.$this->file().'] to ['.basename($backup).'].');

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
