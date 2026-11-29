<?php

namespace App\Middlewares;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;

class CsrfMiddleware
{
    public function handle(): bool
    {
        $method = Request::method();
        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            $path = Request::path();
            // Miễn trừ kiểm tra CSRF cho các webhook & API callback
            if (str_starts_with($path, '/api/')) {
                return true;
            }

            $token = Request::input('_csrf_token');
            if (!Csrf::verify($token)) {
                Response::abort(403, 'Phiên làm việc đã hết hạn hoặc mã bảo mật CSRF không hợp lệ. Vui lòng tải lại trang.');
                return false;
            }
        }
        return true;
    }
}
