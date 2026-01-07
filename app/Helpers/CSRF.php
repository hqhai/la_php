<?php

namespace App\Helpers;

/**
 * CSRF Protection Helper
 * Bảo vệ ứng dụng khỏi CSRF attacks
 */
class CSRF
{
    /**
     * Generate CSRF token
     */
    public static function generate()
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /**
     * Get CSRF token
     */
    public static function getToken()
    {
        if (!isset($_SESSION['csrf_token'])) {
            self::generate();
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify CSRF token
     */
    public static function verify($token)
    {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Get CSRF token input field HTML
     */
    public static function field()
    {
        $token = self::getToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    /**
     * Validate request from POST data
     */
    public static function validate()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!self::verify($token)) {
                http_response_code(403);
                die('CSRF token validation failed. Please refresh the page and try again.');
            }
        }
    }

    /**
     * Regenerate CSRF token
     */
    public static function regenerate()
    {
        unset($_SESSION['csrf_token']);
        self::generate();
    }
}
