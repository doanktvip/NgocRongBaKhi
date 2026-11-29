<?php

namespace App\Core;

class Request
{
    private static ?self $instance = null;
    private array $data;
    private string $method;
    private string $path;

    public function __construct()
    {
        self::$instance = $this;

        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        // Parse path
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $scriptName = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        if ($scriptName !== '/' && $scriptName !== '\\' && str_starts_with($uri, $scriptName)) {
            $uri = substr($uri, strlen($scriptName));
        }
        $this->path = '/' . trim($uri, '/');

        // Parse body & query
        $json = [];
        $raw = file_get_contents('php://input');
        if (!empty($raw) && (isset($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'application/json'))) {
            $json = json_decode($raw, true) ?? [];
        }

        $this->data = array_merge($_GET, $_POST, $json);
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function method(): string
    {
        return self::instance()->method;
    }

    public static function path(): string
    {
        return self::instance()->path;
    }

    public static function input(string $key, $default = null)
    {
        return self::instance()->data[$key] ?? $default;
    }

    public static function all(): array
    {
        return self::instance()->data;
    }

    public static function ip(): string
    {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            return $_SERVER['HTTP_CF_CONNECTING_IP'];
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($parts[0]);
        }
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}
