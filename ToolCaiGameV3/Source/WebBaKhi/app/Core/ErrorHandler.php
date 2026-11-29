<?php

namespace App\Core;

use Throwable;

class ErrorHandler
{
    public static function isDebug(): bool
    {
        return filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler([self::class, 'handleException']);

        register_shutdown_function(function (): void {
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                self::handleException(new \ErrorException(
                    $error['message'],
                    0,
                    $error['type'],
                    $error['file'],
                    $error['line']
                ));
            }
        });
    }

    public static function handleException(Throwable $e): void
    {
        Logger::error($e->getMessage(), [
            'exception' => get_class($e),
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
        ]);

        // Xóa buffer đang render dở trước khi xuất trang lỗi
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code(500);
        $debug = self::isDebug();

        // Nếu là API / JSON request thì trả JSON thay vì HTML
        if (self::wantsJson()) {
            header('Content-Type: application/json; charset=utf-8');
            $payload = [
                'status'  => 'error',
                'message' => $debug ? $e->getMessage() : 'Hệ thống đang gặp sự cố, vui lòng thử lại sau.',
            ];
            if ($debug) {
                $payload['exception'] = get_class($e);
                $payload['file']      = $e->getFile();
                $payload['line']      = $e->getLine();
            }
            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit();
        }

        $errorView = $debug
            ? dirname(__DIR__, 2) . '/views/errors/debug.php'
            : dirname(__DIR__, 2) . '/views/errors/500.php';

        if (file_exists($errorView)) {
            $exception = $e;
            require $errorView;
        } else {
            echo $debug
                ? '500 Error: ' . e($e->getMessage()) . ' in ' . e($e->getFile()) . ':' . $e->getLine()
                : '500 - Hệ thống đang gặp sự cố, vui lòng thử lại sau.';
        }
        exit();
    }

    private static function wantsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $uri    = $_SERVER['REQUEST_URI'] ?? '';
        return str_contains($accept, 'application/json') || str_starts_with(parse_url($uri, PHP_URL_PATH) ?: '', '/api/');
    }
}