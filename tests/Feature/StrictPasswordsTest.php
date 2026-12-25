<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

beforeEach(function (): void {
    // The rules are static, so they outlive the application that set them.
    Password::defaults(fn (): null => null);
});

/**
 * Check a password against the default rules, with one password known to be leaked.
 */
function passwordIsAccepted(string $password): bool
{
    Http::fake([
        'api.pwnedpasswords.com/*' => Http::response(mb_substr(mb_strtoupper(sha1('leaked-password')), 5).':1'),
    ]);

    return Validator::make(['password' => $password], ['password' => Password::defaults()])->passes();
}

it('requires long passwords that are not leaked', function (string $environment, string $password, bool $accepted): void {
    $this->refreshApplicationUsing(function (Application $app) use ($environment): void {
        $app->detectEnvironment(fn (): string => $environment);
    });

    expect(passwordIsAccepted($password))->toBe($accepted);
})->with(['production', 'prod', 'staging'])->with([
    '11 characters' => ['elevenchars', false],
    '12 characters' => ['twelve-chars', true],
    'leaked'        => ['leaked-password', false],
]);

it('keeps the default rules', function (string $environment, bool $strict): void {
    $this->refreshApplicationUsing(function (Application $app) use ($environment, $strict): void {
        $app->detectEnvironment(fn (): string => $environment);
        $app->make('config')->set('severus.strict_passwords', $strict);
    });

    expect(passwordIsAccepted('password'))->toBeTrue()
        ->and(passwordIsAccepted('short'))->toBeFalse();

    Http::assertNothingSent();
})->with([
    'in local'      => ['local', true],
    'in testing'    => ['testing', true],
    'when disabled' => ['production', false],
]);
