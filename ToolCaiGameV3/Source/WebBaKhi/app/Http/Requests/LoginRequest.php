<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Core\Request;

class LoginRequest
{
    public string $username;
    public string $password;
    public bool $remember;

    public static function fromRequest(): self
    {
        $req = new self();
        $req->username = trim((string) Request::post('username', ''));
        $req->password = (string) Request::post('password', '');
        $req->remember = Request::post('remember') === '1';
        return $req;
    }

    public function validate(): ?string
    {
        if ($this->username === '' || $this->password === '') {
            return 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
        }
        return null;
    }
}
