<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Core\View;

class MaintenanceMiddleware
{
    public static function handle(): bool
    {
        if ((int) Settings::get('status', 1) !== 0) {
            return true;
        }

        if (is_admin()) {
            return true;
        }

        $path = Request::path();
        if ($path === '/login' && auth() !== null) {
            \App\Services\AuthService::logout();
        }

        $allowedExact = ['/login', '/logout', '/admin'];
        if (in_array($path, $allowedExact, true)) {
            return true;
        }

        $allowedPrefixes = ['/admin/', '/api/webhook', '/api/sepay'];
        foreach ($allowedPrefixes as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        if (Request::wantsJson()) {
            Response::json([
                'status'  => 'error',
                'code'    => 503,
                'message' => 'Hệ thống đang bảo trì nâng cấp. Vui lòng quay lại sau.',
            ], 503);
            return false;
        }

        http_response_code(503);
        header('Retry-After: 300');
        View::render('errors/503', [
            'title'       => 'Hệ thống đang bảo trì',
            'serverName'  => (string) Settings::get('ServerName', 'Ngọc Rồng Bá Khí'),
            'fanpage'     => (string) Settings::get('Fanpage', ''),
            'group'       => (string) Settings::get('Group', ''),
            'zalo'        => (string) Settings::get('Zalo', ''),
        ], null);

        return false;
    }
}
