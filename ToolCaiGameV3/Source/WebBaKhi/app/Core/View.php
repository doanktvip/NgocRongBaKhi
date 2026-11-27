<?php
namespace App\Core;

/**
 * View Renderer
 */
class View {
    public static function render(string $viewPath, array $data = [], string $layout = 'main'): void {
        extract($data);
        $contentView = __DIR__ . '/../../views/' . str_replace('.', '/', $viewPath) . '.php';

        if (!file_exists($contentView)) {
            die("Không tìm thấy tệp giao diện View: {$viewPath}");
        }

        if ($layout === 'none') {
            include $contentView;
            return;
        }

        $layoutFile = __DIR__ . '/../../views/layouts/' . $layout . '.php';
        if (!file_exists($layoutFile)) {
            die("Không tìm thấy tệp Layout: {$layout}");
        }

        ob_start();
        include $contentView;
        $content = ob_get_clean();

        include $layoutFile;
    }

    public static function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $url): void {
        if (function_exists('url')) {
            $url = url($url);
        }
        header("Location: {$url}");
        exit;
    }
}
