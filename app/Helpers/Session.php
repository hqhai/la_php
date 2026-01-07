<?php

namespace App\Helpers;

/**
 * Session Helper
 * Quản lý session với security enhancements
 */
class Session
{
    /**
     * Start session with security settings
     */
    public static function start()
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Strict');

            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                ini_set('session.cookie_secure', 1);
            }

            session_start();
        }
    }

    /**
     * Set session value
     */
    public static function set($key, $value)
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Get session value
     */
    public static function get($key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Check if session key exists
     */
    public static function has($key)
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Remove session value
     */
    public static function remove($key)
    {
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }

    /**
     * Get and remove session value (flash)
     */
    public static function flash($key, $default = null)
    {
        $value = $_SESSION[$key] ?? $default;
        self::remove($key);
        return $value;
    }

    /**
     * Set flash message
     */
    public static function setFlash($key, $value)
    {
        $_SESSION['_flash'][$key] = $value;
    }

    /**
     * Get flash message
     */
    public static function getFlash($key, $default = null)
    {
        $value = $_SESSION['_flash'][$key] ?? $default;
        if (isset($_SESSION['_flash'][$key])) {
            unset($_SESSION['_flash'][$key]);
        }
        return $value;
    }

    /**
     * Check if flash message exists
     */
    public static function hasFlash($key)
    {
        return isset($_SESSION['_flash'][$key]);
    }

    /**
     * Regenerate session ID
     */
    public static function regenerate()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Destroy session
     */
    public static function destroy()
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Get all session data
     */
    public static function all()
    {
        return $_SESSION;
    }

    /**
     * Clear all session data
     */
    public static function clear()
    {
        $_SESSION = [];
    }

    /**
     * Set old input for form repopulation
     */
    public static function setOldInput(array $input)
    {
        $_SESSION['_old_input'] = $input;
    }

    /**
     * Get old input
     */
    public static function getOldInput($key = null, $default = null)
    {
        if ($key === null) {
            $oldInput = $_SESSION['_old_input'] ?? [];
            unset($_SESSION['_old_input']);
            return $oldInput;
        }

        $value = $_SESSION['_old_input'][$key] ?? $default;
        if (isset($_SESSION['_old_input'][$key])) {
            unset($_SESSION['_old_input'][$key]);
        }
        return $value;
    }

    /**
     * Check if old input exists
     */
    public static function hasOldInput($key = null)
    {
        if ($key === null) {
            return isset($_SESSION['_old_input']);
        }
        return isset($_SESSION['_old_input'][$key]);
    }
}
