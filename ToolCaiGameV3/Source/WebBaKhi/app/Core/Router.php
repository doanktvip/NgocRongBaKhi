<?php

namespace App\Core;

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
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', '/' . trim($path, '/'));
        $pattern = '#^' . $pattern . '$#';

        self::$routes[] = [
            'method' => $method,
            'path' => '/' . trim($path, '/'),
            'pattern' => $pattern,
            'handler' => $handler,
            'middlewares' => $middlewares
        ];
    }

    public static function dispatch(Request $request): void
    {
        $reqMethod = $request->method();
        $reqPath = $request->path();

        foreach (self::$routes as $route) {
            if ($route['method'] !== $reqMethod) {
                continue;
            }

            if (preg_match($route['pattern'], $reqPath, $matches)) {
                // Filter named parameters
                $params = array_filter($matches, function ($key) {
                    return is_string($key);
                }, ARRAY_FILTER_USE_KEY);

                // Run Middleware pipeline
                foreach ($route['middlewares'] as $middleware) {
                    if (is_string($middleware)) {
                        $middlewareInstance = new $middleware();
                        $middlewareInstance->handle($request);
                    } elseif (is_callable($middleware)) {
                        $middleware($request);
                    }
                }

                // Call Handler
                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $method] = $handler;
                    $controller = new $class();
                    
                    // Kiểm tra xem handler có cần truyền Request không qua Reflection
                    $refMethod = new \ReflectionMethod($controller, $method);
                    $firstParam = $refMethod->getParameters()[0] ?? null;
                    if ($firstParam && $firstParam->getType() && $firstParam->getType()->getName() === Request::class) {
                        $controller->$method($request, ...array_values($params));
                    } else {
                        $controller->$method(...array_values($params));
                    }
                    return;
                } elseif (is_callable($handler)) {
                    $handler(...array_values($params));
                    return;
                }
            }
        }

        Response::abort(404, 'Đường dẫn bạn yêu cầu không tồn tại trên hệ thống Ngọc Rồng Ba Khí.');
    }
}
