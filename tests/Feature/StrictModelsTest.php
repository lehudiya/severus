<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Schema;
use Lehudiya\Severus\Tests\Fixtures\Category;

/**
 * Create two categories that share a parent.
 */
function createSiblingCategories(): void
{
    config()->set('database.default', 'testing');

    Schema::create('categories', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('parent_id')->nullable();
    });

    $parent = Category::query()->create();

    Category::query()->create(['parent_id' => $parent->getKey()]);
    Category::query()->create(['parent_id' => $parent->getKey()]);
}

function modelWithFillableName(): Model
{
    return new #[Fillable(['name'])]
    class extends Model {};
}

it('throws when a missing attribute is read', function (): void {
    createSiblingCategories();

    Category::query()->select('id')->firstOrFail()->getAttribute('parent_id');
})->throws(MissingAttributeException::class);

it('throws when an attribute that is not fillable is mass assigned', function (): void {
    modelWithFillableName()->fill(['name' => 'Severus', 'typo' => true]);
})->throws(MassAssignmentException::class);

it('throws on lazy loading when automatic eager loading is disabled', function (): void {
    // The setting is static, so it outlives the application that enabled it.
    Model::automaticallyEagerLoadRelationships(value: false);

    $this->refreshApplicationUsing(function (Application $app): void {
        $app->make('config')->set('severus.automatic_eager_loading', value: false);
    });

    createSiblingCategories();

    Category::query()->whereNotNull('parent_id')->get()->firstOrFail()->getRelationValue('parent');
})->throws(LazyLoadingViolationException::class);

it('keeps the default model behavior', function (string $environment, bool $strict): void {
    // The setting is static, so it outlives the application that enabled it.
    Model::shouldBeStrict(shouldBeStrict: false);

    $this->refreshApplicationUsing(function (Application $app) use ($environment, $strict): void {
        $app->detectEnvironment(fn (): string => $environment);
        $app->make('config')->set('severus.strict_models', $strict);
    });

    createSiblingCategories();

    expect(Category::query()->select('id')->firstOrFail()->getAttribute('parent_id'))->toBeNull()
        ->and(modelWithFillableName()->fill(['name' => 'Severus', 'typo' => true])->getAttributes())->toBe(['name' => 'Severus'])
        ->and(Model::preventsLazyLoading())->toBeFalse();
})->with([
    'in production' => ['production', true],
    'when disabled' => ['testing', false],
]);
