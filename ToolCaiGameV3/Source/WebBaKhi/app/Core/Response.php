<?php

namespace App\Core;

class Response
{
    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }

    public static function redirect(string $path, int $status = 302): void
    {
        http_response_code($status);
        header('Location: ' . url($path));
        exit();
    }

    public static function abort(int $status = 404, string $message = ''): void
    {
        http_response_code($status);
        if (empty($message)) {
            $message = match ($status) {
                400 => 'Yêu cầu không hợp lệ (400 Bad Request)',
                401 => 'Chưa được ủy quyền (401 Unauthorized)',
                403 => 'Không có quyền truy cập (403 Forbidden)',
                404 => 'Trang không tồn tại (404 Not Found)',
                500 => 'Lỗi máy chủ nội bộ (500 Internal Server Error)',
                default => "Lỗi {$status}"
            };
        }
        View::render('home/error', ['status' => $status, 'message' => $message]);
        exit();
    }
}
