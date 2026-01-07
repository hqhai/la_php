<?php

namespace App\Controllers;

use App\Models\User;
use App\Helpers\Session;
use App\Helpers\CSRF;
use App\Services\ImageService;

/**
 * Authentication Controller
 * Xử lý login, register, logout
 */
class AuthController
{
    /**
     * Show login form
     */
    public function showLogin()
    {
        if (User::checkLogIn()) {
            $this->redirect('/');
        }

        require_once BASE_PATH . '/resources/views/auth/login.php';
    }

    /**
     * Handle login request
     */
    public function login()
    {
        CSRF::validate();

        $email = User::checkInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $errors = [];

        if (empty($email)) {
            $errors[] = 'Email is required';
        }

        if (empty($password)) {
            $errors[] = 'Password is required';
        }

        if (empty($errors)) {
            if (User::login($email, $password)) {
                Session::setFlash('success', 'Login successful!');
                $this->redirect('/');
            } else {
                $errors[] = 'Invalid email or password';
            }
        }

        Session::setFlash('errors', $errors);
        Session::setOldInput(['email' => $email]);
        $this->redirect('/login');
    }

    /**
     * Show registration form
     */
    public function showRegister()
    {
        if (User::checkLogIn()) {
            $this->redirect('/');
        }

        require_once BASE_PATH . '/resources/views/auth/register.php';
    }

    /**
     * Handle registration request
     */
    public function register()
    {
        CSRF::validate();

        $email = User::checkInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $name = User::checkInput($_POST['name'] ?? '');
        $username = User::checkInput($_POST['username'] ?? '');

        $errors = [];

        // Validation
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        } elseif (User::checkEmail($email)) {
            $errors[] = 'Email already exists';
        }

        if (empty($password)) {
            $errors[] = 'Password is required';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters';
        }

        if (empty($name)) {
            $errors[] = 'Name is required';
        }

        if (empty($username)) {
            $errors[] = 'Username is required';
        } elseif (User::checkUserName($username)) {
            $errors[] = 'Username already exists';
        }

        // Handle image upload if present
        $imageName = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image = new ImageService($_FILES['image'], false);

            if (!$image->hasError()) {
                if ($image->upload()) {
                    $imageName = $image->new_name;
                }
            } else {
                $errors[] = $image->getError();
            }
        }

        if (empty($errors)) {
            try {
                $user_id = User::register($email, $password, $name, $username);

                // Update user image if uploaded
                if ($imageName) {
                    User::updateUserData($user_id, ['img' => $imageName]);
                }

                Session::setFlash('success', 'Registration successful! Welcome to Twitter Clone!');
                Session::set('welcome', 'welcome');
                $this->redirect('/');
            } catch (\Exception $e) {
                $errors[] = 'Registration failed. Please try again.';
            }
        }

        Session::setFlash('errors', $errors);
        Session::setOldInput([
            'email' => $email,
            'name' => $name,
            'username' => $username
        ]);
        $this->redirect('/register');
    }

    /**
     * Handle logout
     */
    public function logout()
    {
        User::logout();
        Session::setFlash('success', 'You have been logged out successfully.');
        $this->redirect('/login');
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
