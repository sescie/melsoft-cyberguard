<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Ingest API Token
    |--------------------------------------------------------------------------
    |
    | This token is used by enterprise systems to authenticate when sending
    | security events to the centralized monitoring platform.
    |
    */
    'ingest_token' => env('CYBERGUARD_INGEST_TOKEN', 'change-this-to-a-secure-random-token'),

    /*
    |--------------------------------------------------------------------------
    | Detection Rule Thresholds
    |--------------------------------------------------------------------------
    */
    'rules' => [
        'brute_force_threshold'   => env('BRUTE_FORCE_THRESHOLD', 5),
        'lockout_threshold'       => env('LOCKOUT_THRESHOLD', 3),
        'suspicious_ip_threshold' => env('SUSPICIOUS_IP_THRESHOLD', 10),
    ],
];
