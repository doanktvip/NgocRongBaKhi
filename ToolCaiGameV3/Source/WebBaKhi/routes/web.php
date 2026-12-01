<?php

use App\Core\Router;
use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\GuestMiddleware;
use App\Middlewares\RateLimitMiddleware;

// Trang chủ
Router::get('/', [HomeController::class, 'index']);

// Xác thực tài khoản
Router::get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
Router::post('/login', [AuthController::class, 'login'], [GuestMiddleware::class, RateLimitMiddleware::login()]);

Router::get('/register', [AuthController::class, 'showRegister'], [GuestMiddleware::class]);
Router::post('/register', [AuthController::class, 'register'], [GuestMiddleware::class, RateLimitMiddleware::register()]);

Router::post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);

// Hồ sơ tài khoản
Router::group(['prefix' => '/account', 'middleware' => AuthMiddleware::class], function () {
    Router::get('/', [AccountController::class, 'index']);
    Router::post('/password', [AccountController::class, 'changePassword'], [RateLimitMiddleware::sensitive()]);
    Router::post('/email', [AccountController::class, 'updateEmail'], [RateLimitMiddleware::sensitive()]);
});