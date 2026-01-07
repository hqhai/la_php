<?php

/**
 * Application Configuration
 * Cấu hình chung cho ứng dụng
 */

return [
    'name' => 'Twitter Clone',
    'env' => $_ENV['APP_ENV'] ?? 'development',
    'debug' => $_ENV['APP_DEBUG'] ?? true,
    'url' => $_ENV['APP_URL'] ?? 'http://localhost/twitter',

    // Timezone
    'timezone' => 'Africa/Cairo',

    // Session
    'session' => [
        'name' => 'twitter_session',
        'lifetime' => 1800, // 30 minutes
        'cookie_httponly' => true,
        'cookie_secure' => false, // Set true if using HTTPS
        'use_strict_mode' => true,
        'cookie_samesite' => 'Lax',
    ],

    // Security
    'security' => [
        'csrf_token_name' => 'csrf_token',
        'password_algo' => PASSWORD_DEFAULT,
    ],

    // Upload
    'upload' => [
        'max_size' => 5 * 1024 * 1024, // 5MB
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'allowed_mime_types' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp'
        ],
        'max_width' => 4096,
        'max_height' => 4096,
    ],

    // Pagination
    'pagination' => [
        'tweets_per_page' => 20,
        'users_per_page' => 20,
        'notifications_per_page' => 15,
    ],
];
