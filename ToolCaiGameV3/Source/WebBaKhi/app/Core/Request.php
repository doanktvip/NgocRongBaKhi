<?php

declare(strict_types=1);

namespace App\Core;

class Request
{
    private static ?self $instance = null;
    /** @var array<string, mixed> */
    private array $data = [];
    /** @var array<string, mixed> */
    private array $query = [];
    /** @var array<string, mixed> */
    private array $post = [];
    /** @var array<string, mixed> */
    private array $json = [];
    /** @var array<string, mixed> */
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
            if (is_string($override) && in_array(strtoupper($override), ['PUT', 'DELETE', 'PATCH'], true)) {
                $method = strtoupper($override);
            }
        }
        $this->method = $method;

        // Parse path (tự cắt thư mục con nếu chạy dưới subfolder trên XAMPP và normalize dấu \ trên Windows)
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $basePath = self::resolveBasePath();
        if ($basePath !== '' && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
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

    public static function input(string $key, mixed $default = null): mixed
    {
        return self::instance()->data[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return self::instance()->data;
    }

    public static function query(?string $key = null, mixed $default = null): mixed
    {
        $query = self::instance()->query;
        if ($key === null) {
            return $query;
        }
        return $query[$key] ?? $default;
    }

    public static function post(?string $key = null, mixed $default = null): mixed
    {
        $post = self::instance()->post;
        if ($key === null) {
            return $post;
        }
        return $post[$key] ?? $default;
    }

    public static function file(string $key, mixed $default = null): mixed
    {
        return self::instance()->files[$key] ?? $default;
    }

    public static function hasFile(string $key): bool
    {
        $file = self::instance()->files[$key] ?? null;
        return is_array($file) && isset($file['error']) && $file['error'] === UPLOAD_ERR_OK;
    }

    public static function header(string $key, ?string $default = null): ?string
    {
        $normalized = strtoupper(str_replace('-', '_', $key));
        if (isset($_SERVER['HTTP_' . $normalized])) {
            return (string)$_SERVER['HTTP_' . $normalized];
        }
        if (isset($_SERVER['REDIRECT_HTTP_' . $normalized])) {
            return (string)$_SERVER['REDIRECT_HTTP_' . $normalized];
        }
        if (isset($_SERVER[$normalized])) {
            return (string)$_SERVER[$normalized];
        }
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (strcasecmp((string) $name, $key) === 0) {
                        return (string) $value;
                    }
                }
            }
        }
        return $default;
    }

    public static function cookie(string $key, ?string $default = null): ?string
    {
        $val = $_COOKIE[$key] ?? null;
        return is_string($val) ? $val : $default;
    }

    public static function referer(): string
    {
        return (string) self::header('Referer', '');
    }

    public static function host(): string
    {
        return (string) self::header('Host', '');
    }

    public static function wantsJson(): bool
    {
        $accept = strtolower((string) self::header('Accept', ''));
        $xhr = strtolower((string) self::header('X-Requested-With', ''));
        $path = self::path();
        return str_contains($accept, 'application/json')
            || $xhr === 'xmlhttprequest'
            || str_starts_with($path, '/api/')
            || $path === '/api';
    }

    /**
     * Lấy giá trị từ JSON body (tách riêng khỏi query string và form data)
     */
    public static function json(?string $key = null, mixed $default = null): mixed
    {
        $json = self::instance()->json;
        if ($key === null) {
            return $json;
        }
        return $json[$key] ?? $default;
    }

    /**
     * Tính base path từ SCRIPT_NAME, hỗ trợ cả trường hợp:
     *   - Truy cập trực tiếp: SCRIPT_NAME = /WebBaKhi/public/index.php → basePath = /WebBaKhi/public
     *   - Qua root .htaccess redirect: SCRIPT_NAME = /WebBaKhi/public/index.php → basePath = /WebBaKhi/public
     * Hàm url() trong helpers.php phải dùng cùng logic này.
     */
    public static function resolveBasePath(): string
    {
        $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptName === '/' || $scriptName === '.' || $scriptName === '') {
            return '';
        }
        return rtrim($scriptName, '/');
    }

    public static function ip(): string
    {
        $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        $trustProxy = filter_var(env('TRUST_PROXY', false), FILTER_VALIDATE_BOOLEAN);

        if ($trustProxy) {
            $trustedList = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));
            if ($trustedList === []) {
                $trustedList = ['127.0.0.1', '::1'];
            }
            $isTrustedProxy = in_array($remoteAddr, $trustedList, true);

            if ($isTrustedProxy) {
                $candidates = [];
                if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
                    $candidates[] = trim((string) $_SERVER['HTTP_CF_CONNECTING_IP']);
                }
                if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                    $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
                    $candidates[] = trim($parts[0]);
                }

                foreach ($candidates as $candidate) {
                    if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                        return $candidate;
                    }
                }
            }
        }

        return filter_var($remoteAddr, FILTER_VALIDATE_IP) !== false ? $remoteAddr : '127.0.0.1';
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }
        $trustProxy = filter_var(env('TRUST_PROXY', false), FILTER_VALIDATE_BOOLEAN);
        if ($trustProxy) {
            $proto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
            if ($proto === 'https') {
                return true;
            }
        }
        return false;
    }
}
