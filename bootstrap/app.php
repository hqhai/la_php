<?php

/**
 * Application Bootstrap
 * Khởi tạo ứng dụng với architecture mới
 */

// Define base paths
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('STORAGE_PATH', BASE_PATH . '/storage');

// Load configurations
$appConfig = require CONFIG_PATH . '/app.php';
$dbConfig = require CONFIG_PATH . '/database.php';

// Set timezone
date_default_timezone_set($appConfig['timezone']);

// Error reporting based on environment
if ($appConfig['env'] === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Autoloader for classes
spl_autoload_register(function ($class) {
    // Remove leading backslash
    $class = ltrim($class, '\\');

    // Convert namespace to file path
    $namespacePrefix = 'App\\';
    if (strpos($class, $namespacePrefix) === 0) {
        $relativePath = substr($class, strlen($namespacePrefix));
        $file = APP_PATH . '/' . str_replace('\\', '/', $relativePath) . '.php';

        if (file_exists($file)) {
            require $file;
            return true;
        }
    }

    // Legacy support for old classes (without namespace)
    $legacyMap = [
        'Connect' => '/app/Models/Database/Connection.php',
        'User' => '/app/Models/User.php',
        'Tweet' => '/app/Models/Tweet.php',
        'Follow' => '/app/Models/Follow.php',
        'CSRF' => '/app/Helpers/CSRF.php',
        'Session' => '/app/Helpers/Session.php',
        'Image' => '/app/Services/ImageService.php',
    ];

    if (isset($legacyMap[$class])) {
        $file = BASE_PATH . $legacyMap[$class];
        if (file_exists($file)) {
            require $file;
            return true;
        }
    }

    return false;
});

// Start session with security
require_once APP_PATH . '/Helpers/Session.php';
Session::start();

// Initialize CSRF
require_once APP_PATH . '/Helpers/CSRF.php';
CSRF::generate();

// Load database connection
require_once APP_PATH . '/Models/Database/Connection.php';

// Make config available globally
$GLOBALS['config'] = [
    'app' => $appConfig,
    'database' => $dbConfig,
];
