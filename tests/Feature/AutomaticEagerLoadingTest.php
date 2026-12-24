<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Lehudiya\Severus\Tests\Fixtures\Category;

/**
 * Count the queries needed to read the parent of three categories.
 */
function countParentQueries(): int
{
    config()->set('database.default', 'testing');

    Schema::create('categories', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('parent_id')->nullable();
    });

    foreach (range(1, 3) as $ignored) {
        Category::query()->create(['parent_id' => Category::query()->create()->getKey()]);
    }

    DB::enableQueryLog();

    foreach (Category::query()->whereNotNull('parent_id')->get() as $category) {
        expect($category->parent)->toBeInstanceOf(Category::class);
    }

    return count(DB::getQueryLog());
}

it('eager loads a relationship for the whole collection when it is accessed', function (): void {
    expect(countParentQueries())->toBe(2);
});

it('loads relationships one by one when disabled', function (): void {
    // These settings are static, so they outlive the application that enabled them.
    Model::automaticallyEagerLoadRelationships(value: false);
    Model::shouldBeStrict(shouldBeStrict: false);

    $this->refreshApplicationUsing(function (Application $app): void {
        $app->make('config')->set('severus.automatic_eager_loading', value: false);
        $app->make('config')->set('severus.strict_models', value: false);
    });

    expect(countParentQueries())->toBe(4);
});
