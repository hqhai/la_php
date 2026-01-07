<?php

namespace App\Models;

use App\Models\Database\Connection;
use PDO;

/**
 * Base Model Class
 * Cung cấp các method chung cho tất cả models
 */
abstract class Model
{
    protected static function getConnection(): PDO
    {
        return Connection::connect();
    }

    /**
     * Find record by ID
     */
    public static function find($id)
    {
        $table = static::getTable();
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM {$table} WHERE id = :id LIMIT 1"
        );
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    /**
     * Get all records
     */
    public static function all($limit = null, $offset = 0)
    {
        $table = static::getTable();
        $sql = "SELECT * FROM {$table}";

        if ($limit) {
            $sql .= " LIMIT :limit OFFSET :offset";
            $stmt = self::getConnection()->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        } else {
            $stmt = self::getConnection()->prepare($sql);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Create new record
     */
    public static function create(array $data)
    {
        $table = static::getTable();
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));

        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $stmt = self::getConnection()->prepare($sql);

        foreach ($data as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }

        $stmt->execute();
        return self::getConnection()->lastInsertId();
    }

    /**
     * Update record
     */
    public static function update($id, array $data)
    {
        $table = static::getTable();
        $setClause = [];

        foreach (array_keys($data) as $key) {
            $setClause[] = "{$key} = :{$key}";
        }

        $setClause = implode(', ', $setClause);
        $sql = "UPDATE {$table} SET {$setClause} WHERE id = :id";

        $stmt = self::getConnection()->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        foreach ($data as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }

        return $stmt->execute();
    }

    /**
     * Delete record
     */
    public static function delete($id)
    {
        $table = static::getTable();
        $stmt = self::getConnection()->prepare(
            "DELETE FROM {$table} WHERE id = :id"
        );
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Delete by conditions
     */
    public static function deleteWhere(array $conditions)
    {
        $table = static::getTable();
        $where = [];
        $params = [];

        foreach ($conditions as $key => $value) {
            $where[] = "{$key} = ?";
            $params[] = $value;
        }

        $sql = "DELETE FROM {$table} WHERE " . implode(' AND ', $where);
        $stmt = self::getConnection()->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Count records
     */
    public static function count($where = null): int
    {
        $table = static::getTable();
        $sql = "SELECT COUNT(*) as count FROM {$table}";

        if ($where) {
            $sql .= " WHERE {$where}";
        }

        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_OBJ);
        return (int) $result->count;
    }

    /**
     * Get table name from static property or class name
     */
    protected static function getTable(): string
    {
        if (isset(static::$table)) {
            return static::$table;
        }

        // Derive table name from class name
        $className = basename(str_replace('\\', '/', static::class));
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $className));
    }
}
