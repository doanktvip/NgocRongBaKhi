<?php

namespace App\Middlewares;

use App\Core\Session;
use App\Core\Flash;
use App\Core\Response;

class AdminMiddleware
{
    public function handle(): bool
    {
        if (!Session::has('user_id')) {
            Flash::error('Vui lòng đăng nhập với tư cách Quản trị viên.');
            Response::redirect(url('/login'));
            return false;
        }

        $user = Session::get('user');
        if (!$user || (int)($user['is_admin'] ?? 0) !== 1) {
            Flash::error('Bạn không có quyền truy cập vào trang Quản trị viên.');
            Response::redirect(url('/'));
            return false;
        }

        return true;
    }
}
