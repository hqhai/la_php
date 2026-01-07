<?php

namespace App\Models\Database;

use PDO;
use PDOException;

/**
 * Database Connection Class
 * Single connection pattern with PDO
 */
class Connection
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        $config = $GLOBALS['config']['database']['connections']['mysql'];

        $dsn = sprintf(
            '%s:host=%s;port=%s;dbname=%s;charset=%s',
            $config['driver'],
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            $this->pdo = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options']
            );
        } catch (PDOException $e) {
            if ($GLOBALS['config']['app']['debug']) {
                throw new PDOException('Connection failed: ' . $e->getMessage());
            }
            throw new PDOException('Database connection failed');
        }
    }

    /**
     * Get singleton instance
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get PDO connection
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /**
     * Static helper for backward compatibility
     */
    public static function connect(): PDO
    {
        return self::getInstance()->getConnection();
    }

    /**
     * Prevent cloning
     */
    private function __clone() {}

    /**
     * Prevent unserialization
     */
    public function __wakeup()
    {
        throw new \Exception('Cannot unserialize singleton');
    }
}
