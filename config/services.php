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
     | Fase 10 (D083): chatbot acotado de Google Chat.
     | NUNCA exponer estos valores en QR, logs ni respuestas públicas.
     */
    // Fase 10 (D088): verificación de peticiones de Google Chat.
    'google_chat' => [
        // google = bearer firmado por Google (oficial); bearer = token compartido de un relay propio.
        'auth_mode' => env('CHAT_GOOGLE_AUTH_MODE', 'google'),
        // Número de proyecto de Google Cloud (JWT de chat@system) o URL del endpoint (ID token OIDC).
        'audience' => env('CHAT_GOOGLE_AUDIENCE'),
        // Email esperado en el ID token (por defecto chat@system.gserviceaccount.com).
        'issuer_email' => env('CHAT_GOOGLE_ISSUER_EMAIL'),
        // Sólo modo bearer: valor en claro o `sha256:<hex>`.
        'token' => env('CHAT_GOOGLE_BOT_TOKEN'),
    ],

];
