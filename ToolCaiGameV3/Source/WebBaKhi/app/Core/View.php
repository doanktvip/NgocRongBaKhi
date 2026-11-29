<?php

namespace App\Core;

class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $baseViewsDir = dirname(__DIR__, 2) . '/views';
        $viewPath = $baseViewsDir . '/' . ltrim($view, '/') . '.php';

        if (!file_exists($viewPath)) {
            throw new \RuntimeException("View file [{$viewPath}] không tồn tại.");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        if ($layout !== null) {
            $layoutPath = $baseViewsDir . '/' . ltrim($layout, '/') . '.php';
            if (!file_exists($layoutPath)) {
                throw new \RuntimeException("Layout file [{$layoutPath}] không tồn tại.");
            }
            require $layoutPath;
        } else {
            echo $content;
        }
    }
}
