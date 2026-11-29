<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | IndexNow API Key
    |--------------------------------------------------------------------------
    |
    | Your unique IndexNow API key. This key must also be published as a
    | verification file at the root of your website (or at the configured
    | key location) so search engines can validate ownership.
    |
    | Generate one with: php artisan index-now:generate-key
    |
    */
    'api_key' => env('APP_INDEXNOW_API_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Host
    |--------------------------------------------------------------------------
    |
    | The hostname of your website (without protocol or trailing slash).
    | All submitted URLs must belong to this host.
    |
    | Example: abdurrahaman.com
    |
    */
    'host' => env('APP_INDEXNOW_HOST', ''),

    /*
    |--------------------------------------------------------------------------
    | IndexNow Endpoint
    |--------------------------------------------------------------------------
    |
    | The official IndexNow API endpoint. You may change this if you need
    | to target a specific search engine's IndexNow endpoint.
    |
    */
    'endpoint' => env('APP_INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow'),

    /*
    |--------------------------------------------------------------------------
    | Key Location
    |--------------------------------------------------------------------------
    |
    | Optional. The absolute URL where your API key verification file is
    | hosted. If null, IndexNow will look for the key file at the root
    | of the host (https://your-host/{api_key}.txt).
    |
    | Example: https://abdurrahaman.com/my-key-location.txt
    |
    */
    'key_location' => env('APP_INDEXNOW_KEY_LOCATION', null),

    /*
    |--------------------------------------------------------------------------
    | HTTP Timeouts
    |--------------------------------------------------------------------------
    |
    | Request and connection timeouts in seconds for the IndexNow API calls.
    |
    */
    'timeout' => (int) env('APP_INDEXNOW_TIMEOUT', 10),

    'connect_timeout' => (int) env('APP_INDEXNOW_CONNECT_TIMEOUT', 5),

    /*
    |--------------------------------------------------------------------------
    | SSL Verification
    |--------------------------------------------------------------------------
    |
    | Whether to verify the SSL certificate of the IndexNow endpoint.
    | Keep this enabled in production.
    |
    */
    'verify_ssl' => (bool) env('APP_INDEXNOW_VERIFY_SSL', true),

    /*
    |--------------------------------------------------------------------------
    | Exception Throwing
    |--------------------------------------------------------------------------
    |
    | When true, the package will throw exceptions on configuration errors
    | and failed API requests. When false, failures are returned as
    | structured IndexNowResponse objects instead.
    |
    */
    'throw' => (bool) env('APP_INDEXNOW_THROW', false),

];
