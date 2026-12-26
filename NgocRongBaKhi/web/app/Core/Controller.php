<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /** @param array<string, mixed> $data */
    protected function view(string $view, array $data = [], ?string $layout = 'layouts/base'): void
    {
        View::render($view, $data, $layout);
    }

    /** @param array<mixed> $data */
    protected function json(array $data, int $status = 200): void
    {
        Response::json($data, $status);
    }

    protected function redirect(string $path, int $status = 302): void
    {
        Response::redirect($path, $status);
    }
}
