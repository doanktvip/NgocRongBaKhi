<?php

namespace App\Middlewares;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;

class CsrfMiddleware
{
    public function handle(?Request $request = null): bool
    {
        $method = Request::method();
        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            $path = Request::path();
            // Miễn trừ kiểm tra CSRF cho các webhook & API callback
            if (str_starts_with($path, '/api/') || $path === '/api') {
                return true;
            }

            // Đọc token từ header X-CSRF-TOKEN / X-XSRF-TOKEN hoặc payload POST / JSON
            // (Chỉ đọc từ header/post/body, cấm đọc từ query string $_GET để chống rò rỉ token qua URL)
            $token = Request::header('X-CSRF-TOKEN')
                ?? Request::header('X-XSRF-TOKEN')
                ?? Request::post('_csrf_token');

            if ($token === null) {
                $all = Request::all();
                if (isset($all['_csrf_token']) && !isset($_GET['_csrf_token'])) {
                    $token = $all['_csrf_token'];
                }
            }

            if (empty($token) || !is_string($token) || !Csrf::verify($token)) {
                Response::abort(403, 'Phiên làm việc đã hết hạn hoặc mã bảo mật CSRF không hợp lệ. Vui lòng tải lại trang.');
                return false;
            }
        }
        return true;
    }
}
