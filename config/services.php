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

    'sheets' => [
        'webapp_url' => env('https://script.google.com/macros/s/AKfycbwb-ccdK_-1u5sMJy588K1cDxG_rp08u1u1XMRZ-G0R_MY8dwYJu4xxdYfZwMgHg0wtuA/exec'),
        'api_key' => env('rahasia123'),
    ],

];