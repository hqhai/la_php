<?php

namespace App\Models;

use App\Models\Model;
use App\Helpers\Session;
use PDO;

/**
 * User Model
 * Xử lý tất cả operations liên quan đến user
 */
class User extends Model
{
    protected static $table = 'users';

    /**
     * Find user by email
     */
    public static function findByEmail($email)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM users WHERE email = :email LIMIT 1"
        );
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Find user by username
     */
    public static function findByUsername($username)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM users WHERE username = :username LIMIT 1"
        );
        $stmt->execute(['username' => $username]);
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    /**
     * Get user by ID
     */
    public static function getData($id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM users WHERE id = :id"
        );
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    /**
     * Sanitize input
     */
    public static function checkInput($input)
    {
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        $input = trim($input);
        $input = stripslashes($input);
        return $input;
    }

    /**
     * Authenticate user
     */
    public static function login($email, $password)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT id, password FROM users WHERE email = :email"
        );
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_OBJ);

        if ($user && password_verify($password, $user->password)) {
            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_email'] = $email;

            // Regenerate session for security
            Session::regenerate();

            return true;
        }

        return false;
    }

    /**
     * Register new user
     */
    public static function register($email, $password, $name, $username)
    {
        $pdo = self::getConnection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (email, password, name, username)
                 VALUES (:email, :password, :name, :username)"
            );

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            $stmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
            $stmt->bindParam(':name', $name, PDO::PARAM_STR);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);

            if (!$stmt->execute()) {
                throw new \Exception('Unable to insert data');
            }

            $user_id = $pdo->lastInsertId();
            $pdo->commit();

            $_SESSION['user_id'] = $user_id;
            Session::regenerate();

            // Auto-follow admin and create notification
            self::afterRegister($user_id);

            return $user_id;
        } catch (\Exception $e) {
            $pdo->rollback();
            throw $e;
        }
    }

    /**
     * Post-registration tasks
     */
    private static function afterRegister($user_id)
    {
        // Follow admin by default
        $data = [
            'follower_id' => $user_id,
            'following_id' => 2,
            'time' => date('Y-m-d H:i:s')
        ];
        self::createGeneric('follow', $data);

        // Create notification
        $data_notify = [
            'notify_for' => 2,
            'notify_from' => $user_id,
            'target' => 0,
            'type' => 'follow',
            'time' => date('Y-m-d H:i:s'),
            'count' => '0',
            'status' => '0'
        ];
        self::createGeneric('notifications', $data_notify);

        $_SESSION['welcome'] = 'welcome';
    }

    /**
     * Generic create method for any table
     */
    public static function createGeneric($table, array $fields)
    {
        $columns = implode(', ', array_keys($fields));
        $placeholders = ':' . implode(', :', array_keys($fields));

        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $pdo = self::getConnection();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare($sql);
        foreach ($fields as $key => $data) {
            $stmt->bindValue(':' . $key, $data);
        }

        if ($stmt->execute() === false) {
            $pdo->rollback();
            return false;
        }

        $insertId = $pdo->lastInsertId();
        $pdo->commit();
        return $insertId;
    }

    /**
     * Update user data
     */
    public static function updateUserData($user_id, array $fields)
    {
        $set = [];
        foreach ($fields as $key => $value) {
            $set[] = "`{$key}` = :{$key}";
        }
        $setClause = implode(', ', $set);

        $sql = "UPDATE users SET {$setClause} WHERE id = :id";
        $stmt = self::getConnection()->prepare($sql);
        $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);

        foreach ($fields as $key => $data) {
            $stmt->bindValue(':' . $key, $data);
        }

        return $stmt->execute();
    }

    /**
     * Check if email exists
     */
    public static function checkEmail($email)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT email FROM users WHERE email = :email"
        );
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Check if username exists
     */
    public static function checkUserName($username)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT username FROM users WHERE username = :username"
        );
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Check if user is logged in
     */
    public static function checkLogIn()
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * Get user ID by username
     */
    public static function getIdByUsername($username)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT id FROM users WHERE username = :username"
        );
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_OBJ);
        return $user->id ?? null;
    }

    /**
     * Get username by ID
     */
    public static function getUserNameById($id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT username FROM users WHERE id = :id"
        );
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_OBJ);
        return $user->username ?? null;
    }

    /**
     * Search users
     */
    public static function search($search)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT id, username, name, img, imgCover
             FROM users
             WHERE username LIKE :search1 OR name LIKE :search2"
        );
        $searchPattern = $search . '%';
        $stmt->bindParam(':search1', $searchPattern, PDO::PARAM_STR);
        $stmt->bindParam(':search2', $searchPattern, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Count unread notifications
     */
    public static function countNotifications($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT COUNT(notify_for) as count
             FROM notifications
             WHERE notify_for = :user_id AND count = 0"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_OBJ);
        return (int) $result->count;
    }

    /**
     * Get user notifications
     */
    public static function notifications($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM notifications
             WHERE notify_for = :user_id
             ORDER BY time DESC"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Mark notifications as read
     */
    public static function updateNotifications($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "UPDATE notifications SET count = 1
             WHERE notify_for = :user_id AND count = 0"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Logout
     */
    public static function logout()
    {
        Session::destroy();
    }

    /**
     * Delete record (legacy support)
     */
    public static function deleteRecord($table, array $conditions)
    {
        $sql = "DELETE FROM " . $table;
        $where = " WHERE ";
        $params = [];

        foreach ($conditions as $key => $value) {
            $sql .= $where . $key . " = ?";
            $where = " AND ";
            $params[] = $value;
        }

        $stmt = self::getConnection()->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Get current user ID from session
     */
    public static function currentId()
    {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Check if current user is the specified user
     */
    public static function isCurrentUser($userId)
    {
        return self::currentId() == $userId;
    }
}
