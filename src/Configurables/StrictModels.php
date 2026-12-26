<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Lehudiya\Severus\Contracts\Configurable;
use Lehudiya\Severus\Support\Environment;
use Throwable;

final class StrictModels implements Configurable
{
    private const int SECONDS_BETWEEN_REPORTS = 3600;

    /** @var array<string, int> */
    private array $reportedAt = [];

    public function enabled(): bool
    {
        return Config::boolean('severus.strict_models');
    }

    public function configure(): void
    {
        Model::shouldBeStrict();

        if (! Environment::isDevelopment()) {
            $this->reportViolations();
        }
    }

    /**
     * Report violations instead of throwing them, so that they do not become error pages.
     */
    private function reportViolations(): void
    {
        Model::handleMissingAttributeViolationUsing(function (Model $model, string $key, MissingAttributeException $exception): void {
            $this->reportOnce($exception->getMessage(), $exception);
        });

        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation, LazyLoadingViolationException $exception): void {
            $this->reportOnce($exception->getMessage(), $exception);
        });

        Model::handleDiscardedAttributeViolationUsing(function (Model $model, array $keys, MassAssignmentException $exception): void {
            // Laravel always throws for models without any fillable attributes, even when they are not strict.
            throw_if($model->totallyGuarded(), $exception);

            // The keys can come from user input, so only the class identifies the violation.
            $this->reportOnce($model::class, $exception);
        });
    }

    /**
     * Report each violation once per hour, because the same one often repeats for every model and request.
     */
    private function reportOnce(string $violation, Throwable $exception): void
    {
        $now = Date::now()->getTimestamp();

        // Queue workers and Octane keep this object for much longer than one request.
        if (isset($this->reportedAt[$violation]) && $now - $this->reportedAt[$violation] < self::SECONDS_BETWEEN_REPORTS) {
            return;
        }

        $this->reportedAt[$violation] = $now;

        if ($this->reportedRecently($violation)) {
            return;
        }

        report($exception);
    }

    private function reportedRecently(string $violation): bool
    {
        $key = 'severus:violation:'.hash('xxh128', $violation);

        // Report the violation anyway when the cache is unavailable or does not store anything.
        return rescue(
            fn (): bool => ! Cache::add($key, value: true, ttl: self::SECONDS_BETWEEN_REPORTS) && Cache::has($key),
            rescue: false,
            report: false,
        );
    }
}
