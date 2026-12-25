<?php

declare(strict_types=1);

namespace Lehudiya\Severus\Configurables;

use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Lehudiya\Severus\Contracts\Configurable;
use Throwable;

final class StrictModels implements Configurable
{
    /** @var array<string, true> */
    private array $reported = [];

    public function enabled(): bool
    {
        return Config::boolean('severus.strict_models');
    }

    public function configure(): void
    {
        Model::shouldBeStrict();

        if (App::isProduction()) {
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
     * Report each violation once per process, because the same one often repeats for every model in a loop.
     */
    private function reportOnce(string $violation, Throwable $exception): void
    {
        if (isset($this->reported[$violation])) {
            return;
        }

        $this->reported[$violation] = true;

        report($exception);
    }
}
