<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Contracts\MiddlewareInterface;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;

class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(?Request $request = null): bool
    {
        $method = Request::method();
        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            $path = Request::path();
            $exemptPrefixes = config('security.exempt_prefixes', ['/api/webhook', '/api/sepay']);
            if (is_array($exemptPrefixes)) {
                foreach ($exemptPrefixes as $prefix) {
                    if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                        return true;
                    }
                }
            }

            // Đọc token theo thứ tự ưu tiên:
            // 1. Header X-CSRF-TOKEN / X-XSRF-TOKEN (fetch/AJAX)
            // 2. POST body '_csrf_token' (HTML form)
            // 3. JSON body '_csrf_token' (fetch với Content-Type: application/json)
            $token = Request::header('X-CSRF-TOKEN')
                ?? Request::header('X-XSRF-TOKEN')
                ?? Request::post('_csrf_token')
                ?? Request::json('_csrf_token');

            if (empty($token) || !is_string($token) || !Csrf::verify($token)) {
                Response::abort(403, 'Phiên làm việc đã hết hạn hoặc mã bảo mật CSRF không hợp lệ. Vui lòng tải lại trang.');
                return false;
            }
        }
        return true;
    }
}
