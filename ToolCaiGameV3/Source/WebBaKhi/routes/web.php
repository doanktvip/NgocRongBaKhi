<?php

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\GuestMiddleware;
use App\Middlewares\RateLimitMiddleware;

// Trang chủ & kiểm tra kết nối DB
Router::get('/', [HomeController::class, 'index']);
// Xác thực tài khoản
Router::get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
Router::post('/login', [AuthController::class, 'login'], [GuestMiddleware::class, RateLimitMiddleware::login()]);
Router::post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);