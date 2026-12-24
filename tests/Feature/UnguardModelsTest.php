<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;

afterEach(function (): void {
    // The setting is static, and Laravel does not reset it between tests.
    Model::reguard();
});

it('keeps mass assignment protection by default', function (): void {
    $model = new class extends Model {};

    $model->fill(['name' => 'Severus']);
})->throws(MassAssignmentException::class);

it('disables mass assignment protection when enabled', function (): void {
    $this->refreshApplicationUsing(function (Application $app): void {
        $app->make('config')->set('severus.unguard_models', value: true);
    });

    $model = new #[Fillable(['name'])]
    class extends Model {};

    $model->fill(['name' => 'Severus', 'is_admin' => true]);

    expect($model->getAttributes())->toBe(['name' => 'Severus', 'is_admin' => true]);
});
