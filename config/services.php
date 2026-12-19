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

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'httpsms' => [
        'key' => env('HTTPSMS_KEY', env('HTTPSMS_API_KEY')),
        'from' => env('HTTPSMS_FROM', '+258862134230'),
    ],

    'sync' => [
        'cloud_url' => env('CLOUD_SYNC_URL', 'https://zbizplus.online/api/sync/ingest'),
        // Sem valor por omissão (C9.1): sem CLOUD_SYNC_TOKEN/SYNC_TOKEN o token mestre fica desactivado.
        'token'     => env('CLOUD_SYNC_TOKEN', env('SYNC_TOKEN')),
        'mode'      => env('SYNC_MODE', 'auto'),
        // C9.3: destinos de saída. O host de cloud_url é sempre permitido; outros só por lista do operador.
        'allowed_hosts'         => env('SYNC_ALLOWED_HOSTS', ''),
        'insecure_http_hosts'   => env('SYNC_INSECURE_HTTP_HOSTS', ''),
        'allow_private_targets' => (bool) env('SYNC_ALLOW_PRIVATE_TARGETS', false),
        'max_response_bytes'    => (int) env('SYNC_MAX_RESPONSE_BYTES', 1048576),
    ],

    'mpesa' => [
        'env'                   => env('MPESA_ENV', 'sandbox'),
        'api_key'               => env('MPESA_API_KEY'),
        'public_key'            => env('MPESA_PUBLIC_KEY'),
        'service_provider_code' => env('MPESA_SERVICE_PROVIDER_CODE', '171717'),
        'webhook_secret'        => env('MPESA_WEBHOOK_SECRET'),
        'allowed_ips'           => array_values(array_filter(array_map('trim', explode(',', (string) env('MPESA_WEBHOOK_ALLOWED_IPS', ''))))),
    ],

    'health' => [
        'token' => env('HEALTH_CHECK_TOKEN'),
    ],

];
