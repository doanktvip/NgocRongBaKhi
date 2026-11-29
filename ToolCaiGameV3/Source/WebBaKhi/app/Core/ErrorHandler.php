<?php

namespace App\Core;

use Throwable;

class ErrorHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);

        set_error_handler(function ($severity, $message, $file, $line) {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(function (Throwable $e) {
            self::handleException($e);
        });
    }

    public static function handleException(Throwable $e): void
    {
        Logger::error($e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);

        http_response_code(500);

        if (env('APP_ENV') === 'local' || env('APP_DEBUG') === true) {
            echo "<!DOCTYPE html><html lang='vi'><head><meta charset='UTF-8'><title>500 Internal Server Error</title>";
            echo "<style>body{background:#101217;color:#f3f4f6;font-family:monospace;padding:24px;}";
            echo ".box{background:#181c24;border:1px solid #ea580c;padding:20px;border-radius:8px;}";
            echo "h1{color:#ea580c;margin-top:0;} pre{background:#0b0d11;padding:15px;overflow:auto;border-radius:4px;color:#d97706;}</style></head><body>";
            echo "<div class='box'>";
            echo "<h1>500 - Lỗi Máy Chủ Nội Bộ</h1>";
            echo "<p><strong>Ngoại lệ:</strong> " . e($e->getMessage()) . "</p>";
            echo "<p><strong>Tệp tin:</strong> " . e($e->getFile()) . " (Dòng " . $e->getLine() . ")</p>";
            echo "<h3>Stack Trace:</h3>";
            echo "<pre>" . e($e->getTraceAsString()) . "</pre>";
            echo "</div></body></html>";
        } else {
            View::render('home/error', [
                'status' => 500,
                'message' => 'Đã xảy ra sự cố nội bộ. Ban quản trị đã ghi nhận và đang xử lý.'
            ]);
        }
        exit();
    }
}
