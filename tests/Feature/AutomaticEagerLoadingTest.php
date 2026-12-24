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
    // The setting is static, so it outlives the application that enabled it.
    Model::automaticallyEagerLoadRelationships(value: false);

    $this->refreshApplicationUsing(function (Application $app): void {
        $app->make('config')->set('severus.automatic_eager_loading', value: false);
    });

    expect(countParentQueries())->toBe(4);
});
