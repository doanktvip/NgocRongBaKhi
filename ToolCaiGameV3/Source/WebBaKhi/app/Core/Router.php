<?php
namespace App\Core;

/**
 * Lightweight Router
 */
class Router {
    private static array $routes = [];

    public static function get(string $uri, $handler, array $middlewares = []): void {
        self::addRoute('GET', $uri, $handler, $middlewares);
    }

    public static function post(string $uri, $handler, array $middlewares = []): void {
        self::addRoute('POST', $uri, $handler, $middlewares);
    }

    private static function addRoute(string $method, string $uri, $handler, array $middlewares): void {
        self::$routes[] = [
            'method'      => $method,
            'uri'         => rtrim($uri, '/') ?: '/',
            'handler'     => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public static function dispatch(string $requestUri, string $requestMethod): void {
        // Resolve dynamic URI (supports mod_rewrite, subdirectories and ?route= fallback)
        $cleanUri = self::resolveUri($requestUri);

        foreach (self::$routes as $route) {
            if ($route['method'] === $requestMethod && $route['uri'] === $cleanUri) {
                // Execute Middlewares
                foreach ($route['middlewares'] as $mwClass) {
                    $mw = new $mwClass();
                    $mw->handle();
                }

                // Call Handler
                $handler = $route['handler'];
                if (is_callable($handler)) {
                    call_user_func($handler);
                    return;
                }

                if (is_array($handler) && count($handler) === 2) {
                    [$class, $method] = $handler;
                    $controller = new $class();
                    $controller->$method();
                    return;
                }
            }
        }

        // 404 Not Found
        http_response_code(404);
        View::render('user.404', ['title' => '404 - Không tìm thấy trang'], 'main');
    }

    private static function resolveUri(string $rawUri): string {
        if (!empty($_GET['route'])) {
            return '/' . ltrim($_GET['route'], '/');
        }

        $path = parse_url($rawUri, PHP_URL_PATH);
        if ($path === null) {
            $path = '/';
        }

        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $scriptDir = str_replace('\\', '/', dirname($scriptName));

        if ($scriptName && strpos($path, $scriptName) === 0) {
            $path = substr($path, strlen($scriptName));
        } elseif ($scriptDir !== '/' && $scriptDir !== '.' && strpos($path, $scriptDir) === 0) {
            $path = substr($path, strlen($scriptDir));
        }

        return rtrim($path, '/') ?: '/';
    }
}
