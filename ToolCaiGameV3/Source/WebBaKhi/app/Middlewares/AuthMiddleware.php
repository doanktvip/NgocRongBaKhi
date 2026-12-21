<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Contracts\MiddlewareInterface;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\AccountRepository;
use App\Services\AuthService;

class AuthMiddleware implements MiddlewareInterface
{
    private const SESSION_REFRESH_TTL_SEC = 15;

    public function handle(?Request $request = null): bool
    {
        $user = Session::get('user');
        if (!is_array($user) || empty($user['id'])) {
            if (Request::wantsJson()) {
                Response::abort(401, 'Vui lòng đăng nhập để tiếp tục.');
                return false;
            }
            Flash::error('Vui lòng đăng nhập để tiếp tục.');
            $loginUrl = '/login';
            if (Request::method() === 'GET') {
                $currentPath = Request::path();
                if ($currentPath !== '/login') {
                    $queryParams = Request::query();
                    $target = $currentPath;
                    if (is_array($queryParams) && !empty($queryParams)) {
                        $target .= '?' . http_build_query($queryParams);
                    }
                    $loginUrl .= '?redirect=' . rawurlencode($target);
                }
            }
            Response::redirect($loginUrl);
            return false;
        }

        $userId = (int) $user['id'];
        $isGet = Request::method() === 'GET';
        $lastSync = (int) Session::get('_auth_sync_ts', 0);

        // Với request GET, chỉ đồng bộ lại từ DB tối đa mỗi 15 giây để giảm tải query lặp.
        // Các request thay đổi dữ liệu (POST/PUT/DELETE/PATCH) luôn kiểm tra trực tiếp DB.
        if ($isGet && $lastSync > 0 && (time() - $lastSync) < self::SESSION_REFRESH_TTL_SEC) {
            return true;
        }

        $account = AccountRepository::findSessionAccountById($userId);

        if (!$account || (int) $account['ban'] === 1) {
            Session::remove('_auth_sync_ts');
            AuthService::logout();
            $msg = !$account
                ? 'Tài khoản không còn tồn tại trên hệ thống.'
                : 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Quản trị viên.';

            if (Request::wantsJson()) {
                Response::abort(403, $msg);
                return false;
            }
            Flash::error($msg);
            Response::redirect('/login');
            return false;
        }

        // Đồng bộ lại thông tin mới nhất vào session
        Session::set('user', array_merge($user, [
            'id'           => (int) $account['id'],
            'username'     => $account['username'],
            'email'        => $account['email'],
            'ban'          => (int) $account['ban'],
            'is_admin'     => (int) $account['is_admin'],
            'active'       => (int) $account['active'],
            'vnd'          => (int) $account['vnd'],
            'hong_ngoc'    => (int) $account['hong_ngoc'],
            'tongnap'      => (int) $account['tongnap'],
            'server_login' => (int) ($account['server_login'] ?? -1),
        ]));
        Session::set('_auth_sync_ts', time());

        return true;
    }
}
