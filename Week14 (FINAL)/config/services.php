<?php

return [

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'payment' => [
        'base_url' => env('PAYMENT_API_BASE', 'https://barapay.my.id/api/pg/v1'),
        'api_key' => env('PAYMENT_API_KEY', ''),
        'callback_secret' => env('PAYMENT_CALLBACK_SECRET', ''),
        'mode' => env('PAYMENT_MODE', 'bara'),
    ],

];
