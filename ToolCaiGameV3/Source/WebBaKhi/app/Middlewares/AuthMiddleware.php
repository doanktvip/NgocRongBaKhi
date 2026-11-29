<?php
// app/Middlewares/AuthMiddleware.php
namespace App\Middlewares;

use App\Core\Flash;
use App\Core\Response;
use App\Core\Session;

class AuthMiddleware
{
    public function handle(): bool
    {
        if (!Session::has('user')) {
            Flash::error('Vui lòng đăng nhập để tiếp tục.');
            Response::redirect(url('/login'));
            return false;
        }
        return true;
    }
}