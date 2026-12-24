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
