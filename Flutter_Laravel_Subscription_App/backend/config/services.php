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

    /*
    |--------------------------------------------------------------------------
    | Fast2SMS (OTP / SMS)
    |--------------------------------------------------------------------------
    | Set FAST2SMS_API_KEY in your .env to enable real SMS delivery.
    | Without it the app logs the OTP locally (development fallback).
    | Get credentials: https://www.fast2sms.com
    */
    'fast2sms' => [
        'api_key'   => env('FAST2SMS_API_KEY'),
        'sender_id' => env('FAST2SMS_SENDER_ID', 'FSTSMS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Razorpay (Payment Gateway)
    |--------------------------------------------------------------------------
    | Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in your .env.
    | Get credentials: https://dashboard.razorpay.com/app/keys
    */
    'razorpay' => [
        'key_id'         => env('RAZORPAY_KEY_ID'),
        'key_secret'     => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

];
