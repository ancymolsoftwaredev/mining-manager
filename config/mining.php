<?php

return [

    /*
    | Requests per minute. Kept in config so ops can tune them per environment
    | without touching code.
    */
    'rate_limits' => [
        'pool_update' => (int) env('RATE_LIMIT_POOL_UPDATE', 10),
        'miner_create' => (int) env('RATE_LIMIT_MINER_CREATE', 20),
        'avatar_upload' => (int) env('RATE_LIMIT_AVATAR_UPLOAD', 5),
        'login' => (int) env('RATE_LIMIT_LOGIN', 5),
        'two_factor' => (int) env('RATE_LIMIT_TWO_FACTOR', 5),
    ],

    'avatar' => [
        'max_kilobytes' => 2048,
        'max_source_dimension' => 4000,
        // Everything is resized to fit in this box and saved as JPEG.
        'output_size' => 256,
    ],

    /*
    | Public demo (e.g. on Render). When set, this account's login is shown
    | on the sign-in page and it can't change its password or turn on 2FA,
    | so one visitor can't lock everyone else out of the shared account.
    */
    'demo_email' => env('DEMO_ACCOUNT_EMAIL'),

    // How long a password-verified login may wait for its TOTP code.
    'two_factor_challenge_minutes' => 5,

];
