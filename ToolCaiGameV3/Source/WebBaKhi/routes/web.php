<?php

use App\Core\Router;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\AdminMiddleware;
use App\Middlewares\CsrfMiddleware;

use App\Controllers\HomeController;
use App\Controllers\ForumController;
use App\Controllers\RankingController;
use App\Controllers\AuthController;
use App\Controllers\AccountController;
use App\Controllers\PaymentController;
use App\Controllers\ApiController;

use App\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Controllers\Admin\PostController as AdminPostController;
use App\Controllers\Admin\RevokeController as AdminRevokeController;
use App\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Controllers\Admin\CheckDataController as AdminCheckDataController;

/*
|--------------------------------------------------------------------------
| Web Routes - Ngọc Rồng Ba Khí (Pure PHP 8.1+ MVC)
|--------------------------------------------------------------------------
*/

// ======================== PORTAL & CỘNG ĐỒNG ========================
Router::get('/', [HomeController::class, 'index']);
Router::get('/gioi-thieu', [HomeController::class, 'guide']);

// Diễn đàn
Router::get('/forum', [ForumController::class, 'index']);
Router::get('/forum/{id}', [ForumController::class, 'show']);
Router::post('/forum/{id}/comment', [ForumController::class, 'comment'], [AuthMiddleware::class, CsrfMiddleware::class]);

// Bảng xếp hạng
Router::get('/bang-xep-hang', [RankingController::class, 'index']);

// Mã quà tặng (Giftcode công khai)
Router::get('/giftcode', [AccountController::class, 'giftcode']);

// ======================== XÁC THỰC & ĐĂNG NHẬP ========================
Router::get('/login', [AuthController::class, 'showLogin']);
Router::post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);

Router::get('/register', [AuthController::class, 'showRegister']);
Router::post('/register', [AuthController::class, 'register'], [CsrfMiddleware::class]);

Router::get('/forgot-password', [AuthController::class, 'showForgot']);
Router::post('/forgot-password', [AuthController::class, 'forgot'], [CsrfMiddleware::class]);

Router::get('/logout', [AuthController::class, 'logout']);

// ======================== TÀI KHOẢN & TIỆN ÍCH NGƯỜI CHƠI ========================
Router::get('/account/profile', [AccountController::class, 'profile'], [AuthMiddleware::class]);
Router::get('/account/change-password', [AccountController::class, 'showChangePassword'], [AuthMiddleware::class]);
Router::post('/account/change-password', [AccountController::class, 'changePassword'], [AuthMiddleware::class, CsrfMiddleware::class]);

Router::get('/account/active', [AccountController::class, 'showActive'], [AuthMiddleware::class]);
Router::post('/account/activate', [AccountController::class, 'activate'], [AuthMiddleware::class, CsrfMiddleware::class]);

Router::get('/account/exchange', [AccountController::class, 'showExchange'], [AuthMiddleware::class]);
Router::post('/account/exchange', [AccountController::class, 'exchange'], [AuthMiddleware::class, CsrfMiddleware::class]);

Router::get('/account/invite', [AccountController::class, 'invite'], [AuthMiddleware::class]);
Router::post('/account/kick', [AccountController::class, 'kick'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ======================== NẠP TIỀN & THANH TOÁN ========================
Router::get('/payment', [PaymentController::class, 'index'], [AuthMiddleware::class]);
Router::post('/payment/card', [PaymentController::class, 'card'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ======================== APIS & WEBHOOKS (Miễn trừ CSRF) ========================
Router::post('/api/callback/card', [ApiController::class, 'cardCallback']);
Router::post('/api/webhook/sepay', [ApiController::class, 'sepayWebhook']);
Router::get('/api/info-game', [ApiController::class, 'infoGame']);

// ======================== QUẢN TRỊ ADMIN (AdminMiddleware) ========================
Router::get('/admin', [AdminDashboardController::class, 'index'], [AdminMiddleware::class]);
Router::post('/admin/ban', [AdminDashboardController::class, 'ban'], [AdminMiddleware::class, CsrfMiddleware::class]);
Router::post('/admin/adjust-balance', [AdminDashboardController::class, 'adjustBalance'], [AdminMiddleware::class, CsrfMiddleware::class]);
Router::post('/admin/ban-clones', [AdminDashboardController::class, 'banClones'], [AdminMiddleware::class, CsrfMiddleware::class]);

// Quản lý bài viết Admin
Router::get('/admin/posts', [AdminPostController::class, 'index'], [AdminMiddleware::class]);
Router::post('/admin/posts', [AdminPostController::class, 'store'], [AdminMiddleware::class, CsrfMiddleware::class]);
Router::post('/admin/posts/pin/{id}', [AdminPostController::class, 'togglePin'], [AdminMiddleware::class, CsrfMiddleware::class]);
Router::post('/admin/posts/delete/{id}', [AdminPostController::class, 'delete'], [AdminMiddleware::class, CsrfMiddleware::class]);

// Quét & thu hồi vật phẩm
Router::get('/admin/revoke', [AdminRevokeController::class, 'index'], [AdminMiddleware::class]);
Router::post('/admin/revoke/player', [AdminRevokeController::class, 'revokePlayer'], [AdminMiddleware::class, CsrfMiddleware::class]);
Router::post('/admin/revoke/server', [AdminRevokeController::class, 'revokeServer'], [AdminMiddleware::class, CsrfMiddleware::class]);

// Lịch sử giao dịch & Kiểm tra dữ liệu
Router::get('/admin/transactions', [AdminTransactionController::class, 'index'], [AdminMiddleware::class]);
Router::get('/admin/check-data', [AdminCheckDataController::class, 'index'], [AdminMiddleware::class]);
