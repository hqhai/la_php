<?php

namespace App\Models;

use App\Models\Model;
use PDO;

/**
 * Follow Model
 * Xử lý tất cả operations liên quan đến follow relationships
 */
class Follow extends Model
{
    protected static $table = 'follow';

    /**
     * Count followers
     */
    public static function countFollowers($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT COUNT(following_id) as count FROM follow WHERE following_id = :user_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_OBJ);
        return $count->count;
    }

    /**
     * Count following
     */
    public static function countFollowing($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT COUNT(follower_id) as count FROM follow WHERE follower_id = :user_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_OBJ);
        return $count->count;
    }

    /**
     * Check if user follows another user
     */
    public static function isUserFollowing($user_id, $profile_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT follower_id, following_id FROM follow
             WHERE follower_id = :user_id AND following_id = :profile_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':profile_id', $profile_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Get list of users that user is following
     */
    public static function getUsersFollowing($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT following_id as user_id FROM follow WHERE follower_id = :user_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Get list of followers
     */
    public static function getFollowers($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT follower_id as user_id FROM follow WHERE following_id = :user_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Get suggestions for who to follow
     */
    public static function whoToFollow($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM users
             WHERE id != :user_id
                AND id NOT IN (SELECT following_id FROM follow WHERE follower_id = :user_id)
             ORDER BY RAND()
             LIMIT 3"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Check if profile follows back
     */
    public static function followsYou($profile_id, $user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM follow
             WHERE follower_id = :profile_id AND following_id = :user_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':profile_id', $profile_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Follow a user
     */
    public static function followUser($follower_id, $following_id)
    {
        $stmt = self::getConnection()->prepare(
            "INSERT INTO follow (follower_id, following_id, time) VALUES (:follower_id, :following_id, NOW())"
        );
        $stmt->bindParam(':follower_id', $follower_id, PDO::PARAM_INT);
        $stmt->bindParam(':following_id', $following_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            // Create notification
            self::createFollowNotification($follower_id, $following_id);
            return true;
        }
        return false;
    }

    /**
     * Unfollow a user
     */
    public static function unfollowUser($follower_id, $following_id)
    {
        $stmt = self::getConnection()->prepare(
            "DELETE FROM follow WHERE follower_id = :follower_id AND following_id = :following_id"
        );
        $stmt->bindParam(':follower_id', $follower_id, PDO::PARAM_INT);
        $stmt->bindParam(':following_id', $following_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Create follow notification
     */
    private static function createFollowNotification($from_id, $to_id)
    {
        $stmt = self::getConnection()->prepare(
            "INSERT INTO notifications (notify_for, notify_from, target, type, time, count, status)
             VALUES (:notify_for, :notify_from, 0, 'follow', NOW(), 0, 0)"
        );
        $stmt->bindParam(':notify_for', $to_id, PDO::PARAM_INT);
        $stmt->bindParam(':notify_from', $from_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
