<?php

use App\Core\Router;
use App\Controllers\HomeController;

// Route mặc định kiểm tra khung MVC
Router::get('/', [HomeController::class, 'index']);

// Route kiểm tra kết nối DB nrobakhi (trả JSON)
Router::get('/health', [HomeController::class, 'health']);