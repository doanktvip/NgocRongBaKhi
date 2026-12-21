<?php

declare(strict_types=1);

namespace App\Core;

use App\Middlewares\CsrfMiddleware;
use App\Middlewares\RateLimitMiddleware;
use ReflectionMethod;
use ReflectionNamedType;

class Router
{
    /** @var array<int, array{method: string, path: string, pattern: string, handler: mixed, middlewares: array<int, mixed>}> */
    private static array $routes = [];
    /** @var array<int, array<string, mixed>> */
    private static array $groupStack = [];
    /** @var array<int, mixed> */
    private static array $globalMiddlewares = [
        RateLimitMiddleware::class,
        CsrfMiddleware::class,
    ];

    public static function middleware(mixed $middleware): void
    {
        if (is_array($middleware)) {
            self::$globalMiddlewares = array_merge(self::$globalMiddlewares, $middleware);
        } else {
            self::$globalMiddlewares[] = $middleware;
        }
    }

    /** @param array<string, mixed> $attributes */
    public static function group(array $attributes, callable $callback): void
    {
        self::$groupStack[] = $attributes;
        $callback();
        array_pop(self::$groupStack);
    }

    /** @param array<int, mixed> $middlewares */
    public static function get(string $path, mixed $handler, array $middlewares = []): void
    {
        self::add('GET', $path, $handler, $middlewares);
    }

    /** @param array<int, mixed> $middlewares */
    public static function post(string $path, mixed $handler, array $middlewares = []): void
    {
        self::add('POST', $path, $handler, $middlewares);
    }

    /** @param array<int, mixed> $middlewares */
    public static function put(string $path, mixed $handler, array $middlewares = []): void
    {
        self::add('PUT', $path, $handler, $middlewares);
    }

    /** @param array<int, mixed> $middlewares */
    public static function delete(string $path, mixed $handler, array $middlewares = []): void
    {
        self::add('DELETE', $path, $handler, $middlewares);
    }

    /** @param array<int, mixed> $middlewares */
    public static function patch(string $path, mixed $handler, array $middlewares = []): void
    {
        self::add('PATCH', $path, $handler, $middlewares);
    }

    /** @param array<int, mixed> $middlewares */
    private static function add(string $method, string $path, mixed $handler, array $middlewares = []): void
    {
        $prefix = '';
        $groupMiddlewares = [];

        foreach (self::$groupStack as $group) {
            if (!empty($group['prefix'])) {
                $prefix .= '/' . trim($group['prefix'], '/');
            }
            if (!empty($group['middleware'])) {
                $m = is_array($group['middleware']) ? $group['middleware'] : [$group['middleware']];
                $groupMiddlewares = array_merge($groupMiddlewares, $m);
            }
            if (!empty($group['middlewares'])) {
                $m = is_array($group['middlewares']) ? $group['middlewares'] : [$group['middlewares']];
                $groupMiddlewares = array_merge($groupMiddlewares, $m);
            }
        }

        $fullPath = $prefix . '/' . ltrim($path, '/');
        $normalized = '/' . trim($fullPath, '/');

        // Escape các ký tự đặc biệt của regex (như dấu chấm .) trước khi thay thế {param}
        $pattern = preg_quote($normalized, '#');
        $pattern = preg_replace('/\\\{([a-zA-Z0-9_]+)\\\}/', '(?P<$1>[^/]+)', $pattern);
        $pattern = '#^' . $pattern . '$#';

        $allMiddlewares = array_merge($groupMiddlewares, $middlewares);

        self::$routes[] = [
            'method'      => $method,
            'path'        => $normalized,
            'pattern'     => $pattern,
            'handler'     => $handler,
            'middlewares' => $allMiddlewares,
        ];
    }

    public static function dispatch(Request $request): void
    {
        $reqMethod   = $request->method();
        $matchMethod = $reqMethod === 'HEAD' ? 'GET' : $reqMethod;
        $reqPath     = $request->path();
        $pathMatched = false;

        foreach (self::$routes as $route) {
            if (!preg_match($route['pattern'], $reqPath, $matches)) {
                continue;
            }

            if ($route['method'] !== $matchMethod) {
                $pathMatched = true;
                continue;
            }

            $params = array_values(array_filter(
                $matches,
                static fn ($key): bool => is_string($key),
                ARRAY_FILTER_USE_KEY
            ));

            // Thực thi Global Middlewares (CSRF mặc định, rate-limit...)
            foreach (self::$globalMiddlewares as $middleware) {
                $result = is_string($middleware)
                    ? (new $middleware())->handle($request)
                    : (is_callable($middleware) ? $middleware($request) : true);

                if ($result === false) {
                    return;
                }
            }

            // Thực thi Route Middlewares (Auth, Admin, Role...)
            foreach ($route['middlewares'] as $middleware) {
                $result = is_string($middleware)
                    ? (new $middleware())->handle($request)
                    : (is_callable($middleware) ? $middleware($request) : true);

                if ($result === false) {
                    return;
                }
            }

            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $method] = $handler;
                $controller = new $class();

                $refMethod  = new ReflectionMethod($controller, $method);
                $firstParam = $refMethod->getParameters()[0] ?? null;
                $type       = $firstParam ? $firstParam->getType() : null;

                if ($type instanceof ReflectionNamedType && $type->getName() === Request::class) {
                    $controller->$method($request, ...$params);
                } else {
                    $controller->$method(...$params);
                }
                return;
            }

            if (is_callable($handler)) {
                $refFunc = new \ReflectionFunction($handler);
                $firstParam = $refFunc->getParameters()[0] ?? null;
                $type = $firstParam ? $firstParam->getType() : null;

                if ($type instanceof ReflectionNamedType && $type->getName() === Request::class) {
                    $handler($request, ...$params);
                } else {
                    $handler(...$params);
                }
                return;
            }
        }

        if ($pathMatched) {
            Response::abort(405, 'Phương thức HTTP không được hỗ trợ cho đường dẫn này (405 Method Not Allowed).');
        }

        $brand = setting('ServerName', config('brand.name', 'Ngọc Rồng Bá Khí'));
        Response::abort(404, "Đường dẫn bạn yêu cầu không tồn tại trên hệ thống {$brand}.");
    }
}
