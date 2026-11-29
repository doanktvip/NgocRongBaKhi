<?php

namespace App\Middlewares;

use App\Core\Session;
use App\Core\Flash;
use App\Core\Response;

class AuthMiddleware
{
    public function handle(): bool
    {
        if (!Session::has('user_id')) {
            Flash::error('Vui lòng đăng nhập để tiếp tục.');
            Response::redirect(url('/login'));
            return false;
        }
        return true;
    }
}
