<?php
// app/Middlewares/AdminMiddleware.php
namespace App\Middlewares;

use App\Core\Flash;
use App\Core\Response;

class AdminMiddleware
{
    public function handle(): bool
    {
        if (!is_admin()) {
            Flash::error('Bạn không có quyền truy cập khu vực Quản trị.');
            Response::redirect(url('/'));
            return false;
        }
        return true;
    }
}