<?php

namespace App\Middlewares;

use App\Core\Database;
use App\Contracts\MiddlewareInterface;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

class AdminMiddleware implements MiddlewareInterface
{
    public function handle(?Request $request = null): bool
    {
        $user = Session::get('user');
        if (!is_array($user) || empty($user['id'])) {
            if (Request::wantsJson()) {
                Response::abort(401, 'Vui lòng đăng nhập tài khoản Quản trị.');
                return false;
            }
            Flash::error('Vui lòng đăng nhập để truy cập khu vực Quản trị.');
            Response::redirect('/login');
            return false;
        }

        $userId = (int) $user['id'];
        $isGet = Request::method() === 'GET';
        $cache = Session::get('_admin_auth_cache');
        $cacheValid = $isGet
            && is_array($cache)
            && (int) ($cache['user_id'] ?? 0) === $userId
            && (time() - (int) ($cache['ts'] ?? 0)) < 30;

        if (!$cacheValid) {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('SELECT id, ban, is_admin, pin FROM account WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $account = $stmt->fetch();

            if (!$account || (int) $account['ban'] === 1) {
                Session::remove('_admin_auth_cache');
                AuthService::logout();
                $msg = 'Tài khoản không hợp lệ hoặc đã bị khóa.';
                if (Request::wantsJson()) {
                    Response::abort(403, $msg);
                    return false;
                }
                Flash::error($msg);
                Response::redirect('/login');
                return false;
            }

            if ((int) $account['is_admin'] !== 1) {
                Session::remove('_admin_auth_cache');
                $user['is_admin'] = 0;
                Session::set('user', $user);

                $msg = 'Bạn không có quyền truy cập khu vực Quản trị.';
                if (Request::wantsJson()) {
                    Response::abort(403, $msg);
                    return false;
                }
                Flash::error($msg);
                Response::redirect('/');
                return false;
            }

            if (empty($account['pin'])) {
                Session::remove('_admin_auth_cache');
                $msg = 'Tài khoản Admin bắt buộc phải cài đặt mã PIN trước khi vào trang quản trị.';
                if (Request::wantsJson()) {
                    Response::abort(403, $msg);
                    return false;
                }
                Flash::error($msg);
                Response::redirect('/account#security');
                return false;
            }

            if ($isGet) {
                Session::set('_admin_auth_cache', [
                    'user_id' => $userId,
                    'ts'      => time(),
                ]);
            }
        }

        if (!AuthService::isAdminPinVerified()) {
            $msg = 'Vui lòng xác thực mã PIN Admin trước khi thực hiện thao tác này.';
            if (Request::wantsJson()) {
                Response::abort(403, $msg);
                return false;
            }
            $redirectTarget = '/';
            if (Request::method() === 'GET') {
                $redirectTarget = Request::path();
            } else {
                $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
                $refHost = (string) parse_url($referer, PHP_URL_HOST);
                $curHost = (string) (parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?? '');
                $refPath = (string) parse_url($referer, PHP_URL_PATH);
                if ($refHost !== '' && $curHost !== '' && strcasecmp($refHost, $curHost) === 0 && str_starts_with($refPath, '/')) {
                    $basePath = Request::resolveBasePath();
                    if ($basePath !== '' && str_starts_with($refPath, $basePath)) {
                        $refPath = substr($refPath, strlen($basePath)) ?: '/';
                    }
                    $redirectTarget = str_starts_with($refPath, '/') ? $refPath : '/' . $refPath;
                }
            }
            Session::set('_admin_pin_redirect', $redirectTarget);
            Flash::error($msg);
            Response::redirect('/?admin_pin=1');
            return false;
        }

        return true;
    }
}