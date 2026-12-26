<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/base'): void
    {
        $viewPath = self::resolvePath($view);
        if (!file_exists($viewPath)) {
            throw new RuntimeException("View file [{$viewPath}] không tồn tại.");
        }

        $content = self::renderFile($viewPath, $data);

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutPath = self::resolvePath($layout);
        if (!file_exists($layoutPath)) {
            throw new RuntimeException("Layout file [{$layoutPath}] không tồn tại.");
        }

        echo self::renderFile($layoutPath, array_merge($data, ['content' => $content]));
    }

    /** @param array<string, mixed> $data */
    public static function partial(string $partial, array $data = []): void
    {
        $path = self::resolvePath($partial);
        if (!file_exists($path)) {
            if (ErrorHandler::isDebug()) {
                throw new RuntimeException("Partial file [{$path}] không tồn tại.");
            }
            return;
        }

        echo self::renderFile($path, $data);
    }

    private static function resolvePath(string $name): string
    {
        return dirname(__DIR__, 2) . '/views/' . ltrim($name, '/') . '.php';
    }

    /** @param array<string, mixed> $__data */
    private static function renderFile(string $__path, array $__data): string
    {
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            require $__path;
            return (string) ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
