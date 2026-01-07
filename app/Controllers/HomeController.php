<?php

namespace App\Controllers;

use App\Models\User;
use App\Models\Tweet;
use App\Models\Follow;
use App\Helpers\Session;
use App\Helpers\CSRF;
use App\Services\ImageService;

/**
 * Home Controller
 * Xử lý home page và tweet operations
 */
class HomeController
{
    /**
     * Show home page
     */
    public function index()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        $user_id = User::currentId();
        $user = User::getData($user_id);
        $tweets = Tweet::getHomeTimeline($user_id);
        $userTweets = Tweet::getUserTweets($user_id);

        // Get who to follow suggestions
        $whoToFollow = Follow::whoToFollow($user_id);

        // Get trends (if any)
        $trends = [];

        require_once BASE_PATH . '/resources/views/home.php';
    }

    /**
     * Show home timeline
     */
    public function home()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        $user_id = User::currentId();
        $user = User::getData($user_id);
        $tweets = Tweet::getHomeTimeline($user_id);

        require_once BASE_PATH . '/resources/views/home_timeline.php';
    }

    /**
     * Show profile
     */
    public function profile($username = null)
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        $current_user_id = User::currentId();

        // If no username provided, show current user's profile
        if ($username === null) {
            $profile_id = $current_user_id;
        } else {
            $profile_id = User::getIdByUsername($username);
            if (!$profile_id) {
                Session::setFlash('errors', ['User not found']);
                $this->redirect('/');
            }
        }

        $user = User::getData($profile_id);
        $tweets = Tweet::getUserTweets($profile_id);
        $whoToFollow = Follow::whoToFollow($current_user_id);

        // Check if current user follows this profile
        $isFollowing = Follow::isUserFollowing($current_user_id, $profile_id);

        require_once BASE_PATH . '/resources/views/profile.php';
    }

    /**
     * Create a new tweet
     */
    public function createTweet()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        CSRF::validate();

        $user_id = User::currentId();
        $content = User::checkInput($_POST['status'] ?? '');

        $errors = [];

        if (empty($content)) {
            $errors[] = 'Tweet content is required';
        } elseif (strlen($content) > 140) {
            $errors[] = 'Tweet must be 140 characters or less';
        }

        // Handle image upload if present
        $imageName = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image = new ImageService($_FILES['image'], true);

            if (!$image->hasError()) {
                if ($image->upload()) {
                    $imageName = $image->new_name;
                }
            } else {
                $errors[] = $image->getError();
            }
        }

        if (empty($errors)) {
            $post_id = Tweet::createTweet($user_id, $content, $imageName);

            if ($post_id) {
                Session::setFlash('success', 'Tweet posted successfully!');
            } else {
                $errors[] = 'Failed to post tweet';
            }
        }

        if (!empty($errors)) {
            Session::setFlash('errors', $errors);
            Session::setOldInput(['status' => $content]);
        }

        $this->redirect('/');
    }

    /**
     * Like/unlike a tweet
     */
    public function likeTweet()
    {
        if (!User::checkLogIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $user_id = User::currentId();
        $tweet_id = $_POST['tweet_id'] ?? null;

        if (!$tweet_id) {
            http_response_code(400);
            echo json_encode(['error' => 'Tweet ID required']);
            exit;
        }

        if (Tweet::userLiked($user_id, $tweet_id)) {
            Tweet::unlike($user_id, $tweet_id);
        } else {
            Tweet::like($user_id, $tweet_id);
        }

        $likes = Tweet::countLikes($tweet_id);
        echo $likes;
        exit;
    }

    /**
     * Retweet/unretweet
     */
    public function retweet()
    {
        if (!User::checkLogIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $user_id = User::currentId();
        $tweet_id = $_POST['tweet_id'] ?? null;

        if (!$tweet_id) {
            http_response_code(400);
            echo json_encode(['error' => 'Tweet ID required']);
            exit;
        }

        if (Tweet::userRetweeted($user_id, $tweet_id)) {
            $post_id = Tweet::retweetRealId($tweet_id, $user_id);
            Tweet::undoRetweet($user_id, $post_id);
        } else {
            Tweet::createRetweet($user_id, $tweet_id);
        }

        $retweets = Tweet::countRetweets($tweet_id);
        echo $retweets ? $retweets : 0;
        exit;
    }

    /**
     * Add comment to tweet
     */
    public function addComment()
    {
        if (!User::checkLogIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $user_id = User::currentId();
        $tweet_id = $_POST['tweet_id'] ?? null;
        $comment = User::checkInput($_POST['comment'] ?? '');

        if (!$tweet_id || empty($comment)) {
            http_response_code(400);
            echo json_encode(['error' => 'Tweet ID and comment required']);
            exit;
        }

        $comment_id = Tweet::addComment($user_id, $tweet_id, $comment);

        if ($comment_id) {
            $comments = Tweet::getComments($tweet_id);
            require_once BASE_PATH . '/resources/views/partials/comments.php';
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to add comment']);
        }
        exit;
    }

    /**
     * Show notifications
     */
    public function notifications()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        $user_id = User::currentId();
        $notifications = User::notifications($user_id);
        $user = User::getData($user_id);

        // Mark notifications as read
        User::updateNotifications($user_id);

        require_once BASE_PATH . '/resources/views/notifications.php';
    }

    /**
     * Show about page
     */
    public function about()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        $user_id = User::currentId();
        $user = User::getData($user_id);

        require_once BASE_PATH . '/resources/views/about.php';
    }

    /**
     * Show terms page
     */
    public function terms()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        $user_id = User::currentId();
        $user = User::getData($user_id);

        require_once BASE_PATH . '/resources/views/terms.php';
    }

    /**
     * Show privacy page
     */
    public function privacy()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        $user_id = User::currentId();
        $user = User::getData($user_id);

        require_once BASE_PATH . '/resources/views/privacy.php';
    }

    /**
     * Redirect helper
     */
    private function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}
