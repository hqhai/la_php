<?php

/**
 * Application Entry Point
 * Single entry point for all HTTP requests
 */

// Load bootstrap
require_once __DIR__ . '/../bootstrap/app.php';

// Load Router
use App\Core\Router;

$router = new Router();
$router->loadRoutes(BASE_PATH . '/routes/web.php');

// Get request method and URI
$method = $_SERVER['REQUEST_METHOD'];
$uri = Router::getUri();

// Match and dispatch route
if ($router->match($method, $uri)) {
    $router->dispatch();
} else {
    // No route found - 404
    http_response_code(404);
    if (file_exists(BASE_PATH . '/resources/views/errors/404.php')) {
        require_once BASE_PATH . '/resources/views/errors/404.php';
    } else {
        echo '<h1>404 - Page Not Found</h1>';
    }
}
