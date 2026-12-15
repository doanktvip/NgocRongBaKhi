<?php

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
    public function handle(?Request $request = null): bool
    {
        $user = Session::get('user');
        if (!is_array($user) || empty($user['id'])) {
            if (Request::wantsJson()) {
                Response::abort(401, 'Vui lòng đăng nhập để tiếp tục.');
                return false;
            }
            Flash::error('Vui lòng đăng nhập để tiếp tục.');
            Response::redirect('/login');
            return false;
        }

        $account = AccountRepository::findSessionAccountById((int) $user['id']);

        if (!$account || (int) $account['ban'] === 1) {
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
            'id'        => (int) $account['id'],
            'username'  => $account['username'],
            'email'     => $account['email'],
            'ban'       => (int) $account['ban'],
            'is_admin'  => (int) $account['is_admin'],
            'active'    => (int) $account['active'],
            'vnd'          => (int) $account['vnd'],
            'hong_ngoc'    => (int) $account['hong_ngoc'],
            'tongnap'      => (int) $account['tongnap'],
            'server_login' => (int) ($account['server_login'] ?? -1),
        ]));

        return true;
    }
}