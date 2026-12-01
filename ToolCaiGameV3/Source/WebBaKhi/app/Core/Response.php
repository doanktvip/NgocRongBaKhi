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
        $location = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
            ? $path
            : url($path);

        http_response_code($status);
        header('Location: ' . $location);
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
                405 => 'Phương thức HTTP không được hỗ trợ (405 Method Not Allowed)',
                429 => 'Bạn gửi quá nhiều yêu cầu. Vui lòng thử lại sau (429 Too Many Requests)',
                500 => 'Lỗi máy chủ nội bộ (500 Internal Server Error)',
                default => "Lỗi {$status}",
            };
        }

        // Tự động trả về JSON nếu là request API hoặc client yêu cầu JSON
        if (Request::wantsJson()) {
            self::json([
                'status'  => 'error',
                'code'    => $status,
                'message' => $message,
            ], $status);
            return;
        }

        $errorView = file_exists(dirname(__DIR__, 2) . "/views/errors/{$status}.php")
            ? "errors/{$status}"
            : 'errors/http';

        View::render($errorView, [
            'title'   => "Lỗi {$status}",
            'status'  => $status,
            'message' => $message,
            'styles'  => ['css/pages/error.css'],
            'scripts' => ['js/pages/error.js'],
        ]);
        exit();
    }
}