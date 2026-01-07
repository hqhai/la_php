<?php

namespace App\Models;

use App\Models\Model;
use App\Models\User;
use PDO;

/**
 * Tweet Model
 * Xử lý tất cả operations liên quan đến tweets/posts
 */
class Tweet extends Model
{
    protected static $table = 'posts';

    /**
     * Get tweets for home timeline (user's tweets + followed users' tweets)
     */
    public static function getHomeTimeline($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM posts
             WHERE user_id = :user_id
                OR user_id IN (SELECT following_id FROM follow WHERE follower_id = :user_id)
             ORDER BY post_on DESC"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Get user's tweets
     */
    public static function getUserTweets($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM posts
             WHERE user_id = :user_id
             ORDER BY post_on DESC"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Get tweets liked by user
     */
    public static function getLikedTweets($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM posts
             WHERE id IN (SELECT post_id FROM likes WHERE user_id = :user_id)
             ORDER BY post_on DESC"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Get user's tweets with media
     */
    public static function getMediaTweets($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM posts
             WHERE id IN (SELECT post_id FROM tweets WHERE user_id = :user_id AND img IS NOT NULL)
             ORDER BY post_on DESC"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Get comments for a tweet
     */
    public static function getComments($tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM comments
             WHERE post_id = :tweet_id
             ORDER BY time ASC"
        );
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Get replies for a comment
     */
    public static function getReplies($comment_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM replies
             WHERE comment_id = :comment_id
             ORDER BY time ASC"
        );
        $stmt->bindParam(':comment_id', $comment_id, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Check if post is a tweet
     */
    public static function isTweet($tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM tweets WHERE post_id = :tweet_id"
        );
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Check if post is a retweet
     */
    public static function isRetweet($tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM retweets WHERE post_id = :tweet_id"
        );
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Format timestamp to "time ago" format
     */
    public static function getTimeAgo($timestamp)
    {
        date_default_timezone_set('Africa/Cairo');

        $time_ago = strtotime($timestamp);
        $current_time = strtotime(date('Y-m-d H:i:s'));
        $time_difference = $current_time - $time_ago;
        $seconds = $time_difference;

        $minutes = round($seconds / 60);
        $hours = round($seconds / 3600);
        $days = round($seconds / 86400);
        $weeks = round($seconds / 604800);
        $months = round($seconds / 2629440);
        $years = round($seconds / 31553280);

        if ($seconds <= 60) {
            return 'just now';
        } elseif ($minutes <= 60) {
            return $minutes == 1 ? 'one minute ago' : "$minutes minutes ago";
        } elseif ($hours <= 24) {
            return $hours == 1 ? 'an hour ago' : "$hours hrs ago";
        } elseif ($days <= 7) {
            return $days == 1 ? 'yesterday' : "$days days ago";
        } elseif ($weeks <= 4.3) {
            return $weeks == 1 ? 'a week ago' : "$weeks weeks ago";
        } elseif ($months <= 12) {
            return $months == 1 ? 'a month ago' : "$months months ago";
        } else {
            return $years == 1 ? 'one year ago' : "$years years ago";
        }
    }

    /**
     * Get trends by hashtag
     */
    public static function getTrendByHash($hashtag)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM trends WHERE hashtag LIKE :hashtag LIMIT 5"
        );
        $pattern = $hashtag . '%';
        $stmt->bindValue(':hashtag', $pattern);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Get user mentions
     */
    public static function getMention($mention)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT id, username, name, img FROM users
             WHERE username LIKE :mention OR name LIKE :mention LIMIT 5"
        );
        $pattern = $mention . '%';
        $stmt->bindValue('mention', $pattern);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Check if hashtag exists
     */
    public static function hashtagExists($hash)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM trends WHERE hashtag = :hashtag"
        );
        $stmt->bindParam(':hashtag', $hash, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Add trend from tweet
     */
    public static function addTrend($hashtag)
    {
        preg_match_all("/#+([a-zA-Z0-9_]+)/i", $hashtag, $matches);
        if ($matches) {
            $result = array_values($matches[1]);
        }

        $sql = "INSERT INTO trends (hashtag, created_on) VALUES (:hashtag, CURRENT_TIMESTAMP)";
        foreach ($result as $trend) {
            if (!self::hashtagExists($trend)) {
                $stmt = self::getConnection()->prepare($sql);
                $stmt->execute([':hashtag' => $trend]);
            }
        }
    }

    /**
     * Get tweet with links and hashtags formatted
     */
    public static function getTweetLinks($tweet)
    {
        $tweet = preg_replace("/(https?:\/\/)([\w]+.)([\w\.]+)/", "<a href='$0' target='_blank'>$0</a>", $tweet);
        $tweet = preg_replace("/#([\w]+)/", "<a class='hash-tweet' href='#'>$0</a>", $tweet);
        $tweet = preg_replace("/@([\w]+)/", "<a class='hash-tweet' href='http://localhost/twitter/$1'>$0</a>", $tweet);
        return $tweet;
    }

    /**
     * Format hashtags and mentions in tweet
     */
    public static function formatHashtagsAndMentions($tweet)
    {
        $tweet = preg_replace("/(https?:\/\/)([\w]+.)([\w\.]+)/", "<a href='$0' target='_blank'>$0</a>", $tweet);
        $tweet = preg_replace("/#([\w]+)/", "<a class='hash-tweet' href='#'>$0</a>", $tweet);
        $tweet = preg_replace("/@([\w]+)/", "<a class='hash-tweet' href='#'>$0</a>", $tweet);
        return $tweet;
    }

    /**
     * Count likes for a post
     */
    public static function countLikes($post_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT COUNT(post_id) as count FROM likes WHERE post_id = :post_id"
        );
        $stmt->bindParam(':post_id', $post_id, PDO::PARAM_STR);
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_OBJ);
        return $count->count;
    }

    /**
     * Count tweets for a user
     */
    public static function countTweets($user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT COUNT(user_id) as count FROM posts WHERE user_id = :user_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_OBJ);
        return $count->count;
    }

    /**
     * Count comments for a post
     */
    public static function countComments($post_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT COUNT(post_id) as count FROM comments WHERE post_id = :post_id"
        );
        $stmt->bindParam(':post_id', $post_id, PDO::PARAM_STR);
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_OBJ);
        return $count->count;
    }

    /**
     * Count replies for a comment
     */
    public static function countReplies($comment_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT COUNT(comment_id) as count FROM replies WHERE comment_id = :comment_id"
        );
        $stmt->bindParam(':comment_id', $comment_id, PDO::PARAM_STR);
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_OBJ);
        return $count->count;
    }

    /**
     * Count retweets
     */
    public static function countRetweets($tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT COUNT(*) as count FROM retweets
             WHERE (tweet_id = :tweet_id OR retweet_id = :tweet_id) AND retweet_msg IS NULL
             GROUP BY tweet_id, retweet_id"
        );
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $count = $stmt->fetch(PDO::FETCH_OBJ);
            return $count->count;
        }
        return false;
    }

    /**
     * Unlike a tweet
     */
    public static function unlike($user_id, $tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "DELETE FROM likes WHERE user_id = :user_id AND post_id = :tweet_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Check if user liked tweet
     */
    public static function userLiked($user_id, $tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT post_id, user_id FROM likes
             WHERE user_id = :user_id AND post_id = :tweet_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Get users who liked tweet
     */
    public static function getUsersLiked($tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT post_id, user_id FROM likes WHERE post_id = :tweet_id"
        );
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Check if user retweeted
     */
    public static function userRetweeted($user_id, $tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT id, user_id FROM posts JOIN retweets ON id = post_id
             WHERE user_id = :user_id AND (tweet_id = :tweet_id OR retweet_id = :tweet_id)
             AND retweet_msg IS NULL"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Get users who retweeted
     */
    public static function getUsersRetweeted($tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT id, user_id FROM posts JOIN retweets ON id = post_id
             WHERE (tweet_id = :tweet_id OR retweet_id = :tweet_id) AND retweet_msg IS NULL"
        );
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Check retweet status
     */
    public static function checkRetweet($user_id, $tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT id, user_id FROM posts JOIN retweets ON id = post_id
             WHERE user_id = :user_id AND post_id = :tweet_id AND retweet_msg IS NULL"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Undo retweet
     */
    public static function undoRetweet($user_id, $tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "DELETE FROM posts WHERE user_id = :user_id AND id = :tweet_id"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Get retweet real ID
     */
    public static function retweetRealId($tweet_id, $user_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT post_id FROM retweets JOIN posts ON id = post_id
             WHERE (tweet_id = :tweet_id OR retweet_id = :tweet_id) AND user_id = :user_id"
        );
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_STR);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
        $stmt->execute();
        $id = $stmt->fetch(PDO::FETCH_OBJ);
        return $id->post_id ?? null;
    }

    /**
     * Get tweet data
     */
    public static function getTweet($tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM tweets JOIN posts ON posts.id = tweets.post_id
             WHERE post_id = :tweet_id"
        );
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    /**
     * Get comment data
     */
    public static function getComment($comment_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM comments WHERE id = :comment_id"
        );
        $stmt->bindParam(':comment_id', $comment_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    /**
     * Get retweet data
     */
    public static function getRetweet($tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM retweets JOIN posts ON id = post_id WHERE post_id = :tweet_id"
        );
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    /**
     * Get post data by ID
     */
    public static function getData($id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM posts WHERE id = :id"
        );
        $stmt->bindParam(':id', $id, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    /**
     * Create new tweet/post
     */
    public static function createTweet($user_id, $content, $image = null)
    {
        $pdo = self::getConnection();

        // Insert into posts table
        $stmt = $pdo->prepare(
            "INSERT INTO posts (user_id, content, img, post_on) VALUES (:user_id, :content, :img, NOW())"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':content', $content, PDO::PARAM_STR);
        $stmt->bindParam(':img', $image, PDO::PARAM_STR);
        $stmt->execute();

        $post_id = $pdo->lastInsertId();

        // Insert into tweets table
        $stmt = $pdo->prepare(
            "INSERT INTO tweets (post_id, user_id, img) VALUES (:post_id, :user_id, :img)"
        );
        $stmt->bindParam(':post_id', $post_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':img', $image, PDO::PARAM_STR);
        $stmt->execute();

        // Process hashtags
        self::addTrend($content);

        return $post_id;
    }

    /**
     * Add comment to tweet
     */
    public static function addComment($user_id, $tweet_id, $comment)
    {
        $stmt = self::getConnection()->prepare(
            "INSERT INTO comments (user_id, post_id, comment, time) VALUES (:user_id, :tweet_id, :comment, NOW())"
        );
        $stmt->execute([$user_id, $tweet_id, $comment]);
        return self::getConnection()->lastInsertId();
    }

    /**
     * Like a tweet
     */
    public static function like($user_id, $tweet_id)
    {
        $stmt = self::getConnection()->prepare(
            "INSERT INTO likes (user_id, post_id, like_on) VALUES (:user_id, :post_id, NOW())"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':post_id', $tweet_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Create retweet
     */
    public static function createRetweet($user_id, $tweet_id, $comment = null)
    {
        $pdo = self::getConnection();

        $stmt = $pdo->prepare(
            "INSERT INTO posts (user_id, retweet_id, post_on) VALUES (:user_id, :retweet_id, NOW())"
        );
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':retweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->execute();

        $post_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            "INSERT INTO retweets (post_id, user_id, tweet_id, retweet_msg, retweet_on)
             VALUES (:post_id, :user_id, :tweet_id, :retweet_msg, NOW())"
        );
        $stmt->bindParam(':post_id', $post_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':tweet_id', $tweet_id, PDO::PARAM_INT);
        $stmt->bindParam(':retweet_msg', $comment, PDO::PARAM_STR);
        $stmt->execute();

        return $post_id;
    }
}
