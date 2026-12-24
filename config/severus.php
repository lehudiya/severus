<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Immutable Dates
    |--------------------------------------------------------------------------
    |
    | When enabled, now(), today(), the Date facade, and Eloquent date casts
    | return CarbonImmutable instances. Methods such as addDay() then return
    | a new date and leave the original date unchanged.
    |
    */

    'immutable_dates' => true,

    /*
    |--------------------------------------------------------------------------
    | Automatic Eager Loading
    |--------------------------------------------------------------------------
    |
    | When enabled, accessing a relationship on one model of an Eloquent
    | collection loads it for every model in that collection. This avoids
    | most N+1 queries without calling with() or load().
    |
    */

    'automatic_eager_loading' => true,

    /*
    |--------------------------------------------------------------------------
    | Unguard Models
    |--------------------------------------------------------------------------
    |
    | When enabled, mass assignment protection is off for every Eloquent model,
    | including models that define $fillable or $guarded. Only enable this if
    | you never pass unvalidated input to methods such as create().
    |
    */

    'unguard_models' => false,

    /*
    |--------------------------------------------------------------------------
    | Prevent Stray Requests
    |--------------------------------------------------------------------------
    |
    | When enabled, requests made with the Http facade while running tests
    | throw an exception unless they are faked. Requests made outside the
    | testing environment are never affected.
    |
    */

    'prevent_stray_requests' => true,

    /*
    |--------------------------------------------------------------------------
    | Fake Sleep
    |--------------------------------------------------------------------------
    |
    | When enabled, Laravel's Sleep class records sleeps while running tests
    | instead of pausing. Outside the testing environment, sleeping always
    | works as usual.
    |
    */

    'fake_sleep' => true,

];
