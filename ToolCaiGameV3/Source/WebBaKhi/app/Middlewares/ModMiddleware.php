<?php
namespace App\Middlewares;

use App\Core\Auth;
use App\Core\View;
use App\Core\Session;

class ModMiddleware {
    public function handle(): void {
        if (!Auth::check()) {
            Session::setFlash('error', 'Vui lòng đăng nhập!');
            View::redirect('/dang-nhap');
        }
        if (!Auth::isMod()) {
            http_response_code(403);
            die("Truy cập bị từ chối: Yêu cầu quyền Cộng tác viên (CTV) hoặc Quản trị viên!");
        }
    }
}
