<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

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

    'account_details' => [
        'driver' => env('ACCOUNT_DETAILS_DRIVER', 'sandbox'),

        /*
         * The institution's own details for in-house issuing. The routing number
         * is the one assigned to the bank by the ABA; it cannot be generated.
         */
        'in_house' => [
            'bank_name' => env('BANK_NAME'),
            'bank_address' => env('BANK_ADDRESS'),
            'routing_number' => env('BANK_ROUTING_NUMBER'),
            'wire_routing_number' => env('BANK_WIRE_ROUTING_NUMBER'),
            'swift_code' => env('BANK_SWIFT_CODE'),
            'account_number_prefix' => env('ACCOUNT_NUMBER_PREFIX', ''),
            'account_number_length' => env('ACCOUNT_NUMBER_LENGTH', 10),
        ],
    ],

    'lead_bank' => [
        'key' => env('LEAD_BANK_API_KEY'),
        'url' => env('LEAD_BANK_API_URL'),
    ],

    'tawk' => [
        'property_id' => env('TAWK_PROPERTY_ID'),
        'widget_id' => env('TAWK_WIDGET_ID', 'default'),
    ],

];
