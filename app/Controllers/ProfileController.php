<?php

namespace App\Controllers;

use App\Models\User;
use App\Models\Tweet;
use App\Models\Follow;
use App\Helpers\Session;
use App\Helpers\CSRF;
use App\Services\ImageService;

/**
 * Profile Controller
 * Xử lý profile và account settings
 */
class ProfileController
{
    /**
     * Show profile page
     */
    public function show($username)
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        $current_user_id = User::currentId();
        $profile_id = User::getIdByUsername($username);

        if (!$profile_id) {
            Session::setFlash('errors', ['User not found']);
            $this->redirect('/');
        }

        $user = User::getData($profile_id);
        $tweets = Tweet::getUserTweets($profile_id);
        $whoToFollow = Follow::whoToFollow($current_user_id);

        // Check follow status
        $isFollowing = Follow::isUserFollowing($current_user_id, $profile_id);
        $followsYou = Follow::followsYou($profile_id, $current_user_id);

        // Get tweet types
        $likedTweets = Tweet::getLikedTweets($profile_id);
        $mediaTweets = Tweet::getMediaTweets($profile_id);

        require_once BASE_PATH . '/resources/views/profile.php';
    }

    /**
     * Show account settings
     */
    public function settings()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        $user_id = User::currentId();
        $user = User::getData($user_id);

        require_once BASE_PATH . '/resources/views/account.php';
    }

    /**
     * Update profile
     */
    public function update()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        CSRF::validate();

        $user_id = User::currentId();
        $name = User::checkInput($_POST['name'] ?? '');
        $username = User::checkInput($_POST['username'] ?? '');
        $email = User::checkInput($_POST['email'] ?? '');
        $bio = User::checkInput($_POST['bio'] ?? '');
        $location = User::checkInput($_POST['location'] ?? '');
        $website = User::checkInput($_POST['website'] ?? '');

        $errors = [];

        // Validation
        if (empty($name)) {
            $errors[] = 'Name is required';
        }

        if (empty($username)) {
            $errors[] = 'Username is required';
        }

        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }

        // Check if email/username is taken by another user
        $currentUser = User::getData($user_id);
        if ($email !== $currentUser->email && User::checkEmail($email)) {
            $errors[] = 'Email already exists';
        }

        if ($username !== $currentUser->username && User::checkUserName($username)) {
            $errors[] = 'Username already exists';
        }

        // Handle profile image upload
        $imageName = $currentUser->img;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image = new ImageService($_FILES['image'], false);

            if (!$image->hasError()) {
                // Delete old image
                if ($imageName) {
                    ImageService::delete($imageName, 'user');
                }

                if ($image->upload()) {
                    $imageName = $image->new_name;
                }
            } else {
                $errors[] = $image->getError();
            }
        }

        // Handle cover image upload
        $coverName = $currentUser->imgCover ?? null;
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $cover = new ImageService($_FILES['cover_image'], false);

            if (!$cover->hasError()) {
                // Delete old cover
                if ($coverName) {
                    ImageService::delete($coverName, 'user');
                }

                if ($cover->upload()) {
                    $coverName = $cover->new_name;
                }
            } else {
                $errors[] = $cover->getError();
            }
        }

        if (empty($errors)) {
            $data = [
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'bio' => $bio,
                'location' => $location,
                'website' => $website,
                'img' => $imageName
            ];

            if ($coverName) {
                $data['imgCover'] = $coverName;
            }

            if (User::updateUserData($user_id, $data)) {
                Session::setFlash('success', 'Profile updated successfully!');
                $this->redirect('/account');
            } else {
                $errors[] = 'Failed to update profile';
            }
        }

        Session::setFlash('errors', $errors);
        $this->redirect('/account');
    }

    /**
     * Update password
     */
    public function updatePassword()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        CSRF::validate();

        $user_id = User::currentId();
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $errors = [];

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $errors[] = 'All password fields are required';
        }

        if (strlen($newPassword) < 6) {
            $errors[] = 'New password must be at least 6 characters';
        }

        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match';
        }

        // Verify current password
        $currentUser = User::getData($user_id);
        if (!password_verify($currentPassword, $currentUser->password)) {
            $errors[] = 'Current password is incorrect';
        }

        if (empty($errors)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            if (User::updateUserData($user_id, ['password' => $hashedPassword])) {
                Session::setFlash('success', 'Password updated successfully!');
                $this->redirect('/account');
            } else {
                $errors[] = 'Failed to update password';
            }
        }

        Session::setFlash('errors', $errors);
        $this->redirect('/account');
    }

    /**
     * Delete account
     */
    public function delete()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }

        CSRF::validate();

        $user_id = User::currentId();
        $password = $_POST['password'] ?? '';

        $errors = [];

        if (empty($password)) {
            $errors[] = 'Password is required';
        }

        // Verify password
        $currentUser = User::getData($user_id);
        if (!password_verify($password, $currentUser->password)) {
            $errors[] = 'Incorrect password';
        }

        if (empty($errors)) {
            // Delete user data (cascade will handle related records)
            User::delete($user_id);

            // Logout and redirect
            Session::destroy();
            Session::setFlash('success', 'Account deleted successfully.');
            $this->redirect('/login');
        }

        Session::setFlash('errors', $errors);
        $this->redirect('/account');
    }

    /**
     * Delete cover image
     */
    public function deleteCover()
    {
        if (!User::checkLogIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        CSRF::validate();

        $user_id = User::currentId();
        $user = User::getData($user_id);

        if ($user->imgCover) {
            ImageService::delete($user->imgCover, 'user');
            User::updateUserData($user_id, ['imgCover' => null]);
        }

        Session::setFlash('success', 'Cover image removed.');
        $this->redirect('/account');
    }

    /**
     * Follow/Unfollow user
     */
    public function follow()
    {
        if (!User::checkLogIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $follower_id = User::currentId();
        $following_id = $_POST['user_id'] ?? null;

        if (!$following_id) {
            http_response_code(400);
            echo json_encode(['error' => 'User ID required']);
            exit;
        }

        if (Follow::isUserFollowing($follower_id, $following_id)) {
            Follow::unfollowUser($follower_id, $following_id);
        } else {
            Follow::followUser($follower_id, $following_id);
        }

        $followers = Follow::countFollowers($following_id);
        echo $followers;
        exit;
    }

    /**
     * Search for users
     */
    public function search()
    {
        if (!User::checkLogIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $query = User::checkInput($_GET['query'] ?? '');

        if (strlen($query) < 2) {
            echo json_encode([]);
            exit;
        }

        $users = User::search($query);
        echo json_encode($users);
        exit;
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
