<?php

use App\Core\Router;
use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\RankingController;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\GuestMiddleware;
use App\Middlewares\RateLimitMiddleware;

// Trang chủ
Router::get('/', [HomeController::class, 'index']);

// Bảng xếp hạng
Router::get('/ranking', [RankingController::class, 'index']);

// Xác thực tài khoản
Router::get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
Router::post('/login', [AuthController::class, 'login'], [GuestMiddleware::class, RateLimitMiddleware::login()]);

Router::get('/register', [AuthController::class, 'showRegister'], [GuestMiddleware::class]);
Router::post('/register', [AuthController::class, 'register'], [GuestMiddleware::class, RateLimitMiddleware::register()]);

Router::get('/forgot-password', [AuthController::class, 'showForgotPassword'], [GuestMiddleware::class]);
Router::post('/forgot-password', [AuthController::class, 'forgotPassword'], [GuestMiddleware::class, RateLimitMiddleware::forgotPassword()]);
Router::get('/reset-password', [AuthController::class, 'showResetPassword'], [GuestMiddleware::class]);
Router::post('/reset-password', [AuthController::class, 'resetPassword'], [GuestMiddleware::class, RateLimitMiddleware::sensitive()]);

Router::post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);

// Hồ sơ tài khoản
Router::group(['prefix' => '/account', 'middleware' => AuthMiddleware::class], function () {
    Router::get('/', [AccountController::class, 'index']);
    Router::post('/activate', [AccountController::class, 'activate'], [RateLimitMiddleware::sensitive()]);
    Router::post('/password', [AccountController::class, 'changePassword'], [RateLimitMiddleware::sensitive()]);
    Router::post('/email', [AccountController::class, 'updateEmail'], [RateLimitMiddleware::sensitive()]);
});
