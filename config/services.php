<?php

return [

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'fuseki' => [
    'base_url' => env(
        'FUSEKI_BASE_URL',
        'http://localhost:3030'
    ),

    'dataset' => env('FUSEKI_DATASET', 'airports'),

    'query_path' => env('FUSEKI_QUERY_PATH', '/query'),
    ],

    /*
    | AirLabs (https://airlabs.co): jadwal penerbangan real-time.
    | Paket gratis: ±1.000 request/bulan dan maksimal 50 baris per request,
    | jadi hasil disimpan ke database dan API hanya dipanggil bila data sudah basi.
    */
    'airlabs' => [
        'key' => env('AIRLABS_API_KEY'),
        'base_url' => env('AIRLABS_BASE_URL', 'https://airlabs.co/api/v9'),
        'timeout' => (int) env('AIRLABS_TIMEOUT', 15),
        'verify_ssl' => (bool) env('AIRLABS_VERIFY_SSL', true),
        'limit' => (int) env('AIRLABS_LIMIT', 50),
        'pages' => (int) env('AIRLABS_PAGES', 2),
        'monthly_limit' => (int) env('AIRLABS_MONTHLY_LIMIT', 900),
        'refresh_minutes' => (int) env('AIRLABS_REFRESH_MINUTES', 30),
        'projection_days' => (int) env('AIRLABS_PROJECTION_DAYS', 7),
        'sync_cron' => env('AIRLABS_SYNC_CRON', '0 */12 * * *'),
        'sync_airports' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('AIRLABS_SYNC_AIRPORTS', 'CGK,DPS,SIN,KUL'))
        ))),
    ],

];