<?php
namespace App\Middlewares;

use App\Core\Auth;
use App\Core\View;
use App\Core\Session;

class AuthMiddleware {
    public function handle(): void {
        if (!Auth::check()) {
            Session::setFlash('error', 'Vui lòng đăng nhập để tiếp tục!');
            View::redirect('/dang-nhap');
        }
    }
}
