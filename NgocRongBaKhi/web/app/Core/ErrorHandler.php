<?php

declare(strict_types=1);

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

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code(500);
        $debug = self::isDebug();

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

        if ($debug) {
            $debugView = dirname(__DIR__, 2) . '/views/errors/debug.php';
            if (file_exists($debugView)) {
                $exception = $e;
                require $debugView;
            } else {
                echo '500 Error: ' . e($e->getMessage()) . ' in ' . e($e->getFile()) . ':' . $e->getLine();
            }
            exit();
        }

        try {
            View::render('errors/http', [
                'title'   => 'Lỗi 500',
                'status'  => 500,
                'message' => 'Hệ thống đang gặp sự cố, vui lòng thử lại sau ít phút.',
                'styles'  => ['css/pages/error.css'],
                'scripts' => ['js/pages/error.js'],
            ]);
        } catch (Throwable) {
            echo '500 - Hệ thống đang gặp sự cố, vui lòng thử lại sau.';
        }
        exit();
    }

    private static function wantsJson(): bool
    {
        return Request::wantsJson();
    }
}
