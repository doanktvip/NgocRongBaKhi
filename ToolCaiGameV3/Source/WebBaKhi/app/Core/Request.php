<?php

namespace App\Core;

class Request
{
    private static ?self $instance = null;
    private array $data = [];
    private array $query = [];
    private array $post = [];
    private array $json = [];
    private array $files = [];
    private string $method;
    private string $path;

    public function __construct()
    {
        self::$instance = $this;

        // Xử lý HTTP Method và Method Spoofing (_method hoặc X-HTTP-Method-Override)
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST') {
            $override = $_POST['_method'] ?? $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? null;
            if ($override && in_array(strtoupper($override), ['PUT', 'DELETE', 'PATCH'], true)) {
                $method = strtoupper($override);
            }
        }
        $this->method = $method;

        // Parse path (tự cắt thư mục con nếu chạy dưới subfolder trên XAMPP và normalize dấu \ trên Windows)
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptName !== '/' && $scriptName !== '.' && $scriptName !== '' && str_starts_with($uri, $scriptName)) {
            $uri = substr($uri, strlen($scriptName));
        }
        $this->path = '/' . trim($uri, '/');

        // Lưu trữ các nguồn dữ liệu tách biệt
        $this->query = $_GET;
        $this->post = $_POST;
        $this->files = $_FILES;

        // Parse JSON body an toàn
        $json = [];
        $raw = file_get_contents('php://input');
        if (!empty($raw) && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $json = $decoded;
            }
        }
        $this->json = $json;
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

    public static function query(?string $key = null, $default = null)
    {
        $query = self::instance()->query;
        if ($key === null) {
            return $query;
        }
        return $query[$key] ?? $default;
    }

    public static function post(?string $key = null, $default = null)
    {
        $post = self::instance()->post;
        if ($key === null) {
            return $post;
        }
        return $post[$key] ?? $default;
    }

    public static function file(string $key, $default = null)
    {
        return self::instance()->files[$key] ?? $default;
    }

    public static function hasFile(string $key): bool
    {
        $file = self::instance()->files[$key] ?? null;
        return is_array($file) && isset($file['error']) && $file['error'] === UPLOAD_ERR_OK;
    }

    public static function header(string $key, $default = null): ?string
    {
        $normalized = strtoupper(str_replace('-', '_', $key));
        if (isset($_SERVER['HTTP_' . $normalized])) {
            return (string)$_SERVER['HTTP_' . $normalized];
        }
        if (isset($_SERVER[$normalized])) {
            return (string)$_SERVER[$normalized];
        }
        return $default;
    }

    public static function wantsJson(): bool
    {
        $accept = self::header('Accept', '') ?? '';
        $path = self::path();
        return str_contains($accept, 'application/json')
            || str_starts_with($path, '/api/')
            || $path === '/api';
    }

    public static function ip(): string
    {
        $trustProxy = filter_var(env('TRUST_PROXY', false), FILTER_VALIDATE_BOOLEAN);

        if ($trustProxy) {
            if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
                return trim($_SERVER['HTTP_CF_CONNECTING_IP']);
            }
            if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
                return trim($parts[0]);
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}
