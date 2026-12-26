<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Lehudiya\Severus\Tests\Fixtures\Category;

beforeEach(function (): void {
    // Model settings are static, so they outlive the application that set them.
    Model::handleMissingAttributeViolationUsing(callback: null);
    Model::handleLazyLoadingViolationUsing(callback: null);
    Model::handleDiscardedAttributeViolationUsing(callback: null);
});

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
    Model::automaticallyEagerLoadRelationships(value: false);

    $this->refreshApplicationUsing(function (Application $app): void {
        $app->make('config')->set('severus.automatic_eager_loading', value: false);
    });

    createSiblingCategories();

    Category::query()->whereNotNull('parent_id')->get()->firstOrFail()->getRelationValue('parent');
})->throws(LazyLoadingViolationException::class);

it('reports violations once instead of throwing', function (string $environment): void {
    Model::automaticallyEagerLoadRelationships(value: false);

    $this->refreshApplicationUsing(function (Application $app) use ($environment): void {
        $app->detectEnvironment(fn (): string => $environment);
        $app->make('config')->set('severus.automatic_eager_loading', value: false);
    });

    Exceptions::fake();

    createSiblingCategories();

    foreach (Category::query()->select('id')->get() as $category) {
        expect($category->getAttribute('parent_id'))->toBeNull();
    }

    foreach (Category::query()->whereNotNull('parent_id')->get() as $category) {
        expect($category->getRelationValue('parent'))->toBeInstanceOf(Category::class);
    }

    foreach (['typo', 'other'] as $key) {
        expect(modelWithFillableName()->fill(['name' => 'Severus', $key => true])->getAttributes())->toBe(['name' => 'Severus']);
    }

    Exceptions::assertReportedCount(3);
    Exceptions::assertReported(MissingAttributeException::class);
    Exceptions::assertReported(LazyLoadingViolationException::class);
    Exceptions::assertReported(MassAssignmentException::class);
})->with(['production', 'prod', 'staging']);

it('reports a violation again only after an hour', function (): void {
    $directory = sys_get_temp_dir().'/severus-'.Str::random(16);

    // Each request in production starts with a new application, but shares the cache.
    $reportsInNewRequest = function () use ($directory): int {
        $this->refreshApplicationUsing(function (Application $app) use ($directory): void {
            $app->detectEnvironment(fn (): string => 'production');
            $app->make('config')->set(['cache.default' => 'file', 'cache.stores.file.path' => $directory]);
        });

        $exceptions = Exceptions::fake();

        modelWithFillableName()->fill(['name' => 'Severus', 'typo' => true]);

        return count($exceptions->reported());
    };

    try {
        expect($reportsInNewRequest())->toBe(1)
            ->and($reportsInNewRequest())->toBe(0);

        $this->travel(61)->minutes();

        expect($reportsInNewRequest())->toBe(1);
    } finally {
        File::deleteDirectory($directory);
    }
});

it('reports a violation again after an hour in a process that keeps running', function (string $store): void {
    // Queue workers and Octane handle many jobs or requests with the same application.
    $this->refreshApplicationUsing(function (Application $app) use ($store): void {
        $app->detectEnvironment(fn (): string => 'production');
        $app->make('config')->set(['cache.default' => $store, 'cache.stores.nothing' => ['driver' => 'null']]);
    });

    Exceptions::fake();

    $violate = fn (): Model => modelWithFillableName()->fill(['name' => 'Severus', 'typo' => true]);

    $violate();
    $this->travel(59)->minutes();
    $violate();

    Exceptions::assertReportedCount(1);

    $this->travel(2)->minutes();
    $violate();

    Exceptions::assertReportedCount(2);
})->with(['array', 'nothing']);

it('still reports violations when the cache cannot be used', function (string $store): void {
    $this->refreshApplicationUsing(function (Application $app) use ($store): void {
        $app->detectEnvironment(fn (): string => 'production');
        $app->make('config')->set(['cache.default' => $store, 'cache.stores.nothing' => ['driver' => 'null']]);
    });

    Exceptions::fake();

    modelWithFillableName()->fill(['name' => 'Severus', 'typo' => true]);

    Exceptions::assertReportedCount(1);
    Exceptions::assertReported(MassAssignmentException::class);
})->with(['missing', 'nothing']);

it('still throws in production when a model has no fillable attributes', function (): void {
    $this->refreshApplicationUsing(function (Application $app): void {
        $app->detectEnvironment(fn (): string => 'production');
    });

    $model = new class extends Model {};

    $model->fill(['name' => 'Severus']);
})->throws(MassAssignmentException::class);

it('keeps the default model behavior when disabled', function (): void {
    Model::shouldBeStrict(shouldBeStrict: false);

    $this->refreshApplicationUsing(function (Application $app): void {
        $app->make('config')->set('severus.strict_models', value: false);
    });

    createSiblingCategories();

    expect(Category::query()->select('id')->firstOrFail()->getAttribute('parent_id'))->toBeNull()
        ->and(modelWithFillableName()->fill(['name' => 'Severus', 'typo' => true])->getAttributes())->toBe(['name' => 'Severus'])
        ->and(Model::preventsLazyLoading())->toBeFalse();
});
