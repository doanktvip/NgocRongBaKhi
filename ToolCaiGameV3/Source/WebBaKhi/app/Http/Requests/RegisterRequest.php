<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Core\Request;

class RegisterRequest
{
    public string $username;
    public string $email;
    public string $password;
    public string $passwordConfirm;
    public string $captcha;
    public string $referralCode;

    public static function fromRequest(): self
    {
        $req = new self();
        $req->username = trim((string) Request::post('username', ''));
        $req->email = trim((string) Request::post('email', ''));
        $req->password = (string) Request::post('password', '');
        $req->passwordConfirm = (string) Request::post('password_confirm', '');
        $req->captcha = trim((string) Request::post('captcha', ''));
        $req->referralCode = trim((string) Request::post('referral_code', ''));
        return $req;
    }

    public function validate(): ?string
    {
        if (preg_match('/^[a-zA-Z0-9_]{4,20}$/', $this->username) !== 1) {
            return 'Tên đăng nhập từ 4–20 ký tự, chỉ gồm chữ, số và dấu gạch dưới.';
        }
        if ($this->email !== '' && filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) {
            return 'Địa chỉ email không hợp lệ.';
        }
        if (strlen($this->password) < 6) {
            return 'Mật khẩu phải có ít nhất 6 ký tự.';
        }
        if ($this->password !== $this->passwordConfirm) {
            return 'Mật khẩu xác nhận không khớp.';
        }
        return null;
    }
}
