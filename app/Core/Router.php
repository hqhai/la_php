<?php

namespace App\Core;

/**
 * Simple Router
 * Xử lý routing cho ứng dụng
 */
class Router
{
    private $routes = [];
    private $currentRoute = [];
    private $params = [];

    /**
     * Load routes from file
     */
    public function loadRoutes($routesFile)
    {
        $this->routes = require $routesFile;
    }

    /**
     * Match request to route
     */
    public function match($method, $uri)
    {
        // Remove query string
        $uri = parse_url($uri, PHP_URL_PATH);

        // Remove trailing slash
        $uri = rtrim($uri, '/');

        foreach ($this->routes as $route) {
            [$routeMethod, $routePattern, $handler] = $route;

            if ($routeMethod !== $method) {
                continue;
            }

            // Convert route pattern to regex
            $pattern = $this->convertToRegex($routePattern);

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches); // Remove full match
                $this->params = $matches;
                $this->currentRoute = $handler;
                return true;
            }
        }

        return false;
    }

    /**
     * Convert route pattern to regex
     */
    private function convertToRegex($pattern)
    {
        // Escape forward slashes
        $pattern = preg_replace('/\//', '\\/', $pattern);

        // Convert {param} to named capture groups
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $pattern);

        return '/^' . $pattern . '$/';
    }

    /**
     * Dispatch the route
     */
    public function dispatch()
    {
        if (empty($this->currentRoute)) {
            $this->notFound();
        }

        [$controller, $method] = $this->currentRoute;

        if (!class_exists($controller)) {
            throw new \Exception("Controller {$controller} not found");
        }

        $controllerInstance = new $controller();

        if (!method_exists($controllerInstance, $method)) {
            throw new \Exception("Method {$method} not found in {$controller}");
        }

        // Call controller method with params
        call_user_func_array([$controllerInstance, $method], $this->params);
    }

    /**
     * Handle 404
     */
    private function notFound()
    {
        http_response_code(404);
        echo '<h1>404 - Page Not Found</h1>';
        echo '<p>The page you are looking for does not exist.</p>';
        exit;
    }

    /**
     * Get current URI
     */
    public static function getUri()
    {
        $uri = $_SERVER['REQUEST_URI'];

        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        return rtrim($uri, '/');
    }
}
