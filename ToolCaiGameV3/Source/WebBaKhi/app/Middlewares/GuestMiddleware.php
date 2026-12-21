<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Contracts\MiddlewareInterface;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class GuestMiddleware implements MiddlewareInterface
{
    public function handle(?Request $request = null): bool
    {
        if (Session::has('user')) {
            if (Request::wantsJson()) {
                Response::abort(403, 'Bạn đã đăng nhập rồi.');
                return false;
            }
            Response::redirect('/');
            return false;
        }

        return true;
    }
}
