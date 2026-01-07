<?php

/**
 * Web Routes
 * Định nghĩa tất cả routes cho ứng dụng
 */

use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\ProfileController;

return [
    // Auth routes
    ['GET', '/login', [AuthController::class, 'showLogin']],
    ['POST', '/login', [AuthController::class, 'login']],
    ['GET', '/register', [AuthController::class, 'showRegister']],
    ['POST', '/register', [AuthController::class, 'register']],
    ['GET', '/logout', [AuthController::class, 'logout']],

    // Home routes
    ['GET', '/', [HomeController::class, 'index']],
    ['GET', '/home', [HomeController::class, 'home']],
    ['POST', '/tweet/create', [HomeController::class, 'createTweet']],
    ['GET', '/notifications', [HomeController::class, 'notifications']],

    // AJAX routes
    ['POST', '/ajax/like', [HomeController::class, 'likeTweet']],
    ['POST', '/ajax/retweet', [HomeController::class, 'retweet']],
    ['POST', '/ajax/comment', [HomeController::class, 'addComment']],

    // Profile routes
    ['GET', '/profile', [ProfileController::class, 'profile']],
    ['GET', '/profile/{username}', [ProfileController::class, 'show']],
    ['GET', '/account', [ProfileController::class, 'settings']],
    ['POST', '/account/update', [ProfileController::class, 'update']],
    ['POST', '/account/password', [ProfileController::class, 'updatePassword']],
    ['POST', '/account/delete', [ProfileController::class, 'delete']],
    ['POST', '/account/delete-cover', [ProfileController::class, 'deleteCover']],
    ['POST', '/follow', [ProfileController::class, 'follow']],
    ['GET', '/search', [ProfileController::class, 'search']],

    // Static pages
    ['GET', '/about', [HomeController::class, 'about']],
    ['GET', '/terms', [HomeController::class, 'terms']],
    ['GET', '/privacy', [HomeController::class, 'privacy']],
];
