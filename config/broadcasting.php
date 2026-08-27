<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Broadcaster
    |--------------------------------------------------------------------------
    */

    'default' => env('BROADCAST_CONNECTION', 'reverb'),

    /*
    |--------------------------------------------------------------------------
    | Broadcast Connections
    |--------------------------------------------------------------------------
    */

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY', 'taskpulse-reverb-key'),
            'secret' => env('REVERB_APP_SECRET', 'taskpulse-reverb-secret'),
            'app_id' => env('REVERB_APP_ID', 'taskpulse-crm'),
            'options' => [
                'host' => env('REVERB_HOST', 'crm.example.com'),
                'port' => (int) env('REVERB_PORT', 8080),
                'scheme' => env('REVERB_SCHEME', 'https'),
                'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
            ],
            'client_options' => [
                'verify' => false,
            ],
        ],

        'pusher' => [
            'driver' => 'pusher',
            'key' => env('PUSHER_APP_KEY', 'taskpulse-pusher-key'),
            'secret' => env('PUSHER_APP_SECRET', 'taskpulse-pusher-secret'),
            'app_id' => env('PUSHER_APP_ID', 'taskpulse-crm'),
            'options' => [
                'cluster' => env('PUSHER_APP_CLUSTER', 'mt1'),
                'host' => env('PUSHER_HOST', 'crm.example.com'),
                'port' => (int) env('PUSHER_PORT', 8080),
                'scheme' => env('PUSHER_SCHEME', 'https'),
                'encrypted' => true,
                'useTLS' => env('PUSHER_SCHEME', 'https') === 'https',
            ],
            'client_options' => [
                'verify' => false,
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
