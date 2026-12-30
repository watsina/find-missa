<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'posthog' => [
        'enabled' => env('POSTHOG_ENABLED', false),
        'key' => env('POSTHOG_KEY'),
        'host' => env('POSTHOG_HOST', 'https://us.i.posthog.com'),
    ],

    /*
     * The Google calendar with the public holidays of each country. Check that
     * a calendar is complete before you add a country.
     */
    'public_holidays' => [
        'calendars' => [
            'Kenya' => 'en.ke#holiday@group.v.calendar.google.com',
            'Uganda' => 'en.ug#holiday@group.v.calendar.google.com',
        ],
    ],
];
