<?php
namespace App\Middlewares;

use App\Core\Auth;
use App\Core\View;

class AdminMiddleware {
    public function handle(): void {
        if (!Auth::check()) {
            View::redirect('/dang-nhap');
        }
        if (!Auth::isAdmin()) {
            http_response_code(403);
            die("Truy cập bị từ chối: Khu vực này chỉ dành riêng cho Super Admin!");
        }
    }
}
