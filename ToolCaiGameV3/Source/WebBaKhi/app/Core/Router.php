<?php

namespace App\Core;

use ReflectionMethod;
use ReflectionNamedType;

class Router
{
    private static array $routes = [];

    public static function get(string $path, $handler, array $middlewares = []): void
    {
        self::add('GET', $path, $handler, $middlewares);
    }

    public static function post(string $path, $handler, array $middlewares = []): void
    {
        self::add('POST', $path, $handler, $middlewares);
    }

    private static function add(string $method, string $path, $handler, array $middlewares = []): void
    {
        $normalized = '/' . trim($path, '/');
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $normalized);
        $pattern = '#^' . $pattern . '$#';

        self::$routes[] = [
            'method'      => $method,
            'path'        => $normalized,
            'pattern'     => $pattern,
            'handler'     => $handler,
            'middlewares' => $middlewares,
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
                static fn($key): bool => is_string($key),
                ARRAY_FILTER_USE_KEY
            ));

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
                $handler(...$params);
                return;
            }
        }

        if ($pathMatched) {
            Response::abort(405, 'Phương thức HTTP không được hỗ trợ cho đường dẫn này (405 Method Not Allowed).');
        }

        Response::abort(404, 'Đường dẫn bạn yêu cầu không tồn tại trên hệ thống Ngọc Rồng Ba Khí.');
    }
}