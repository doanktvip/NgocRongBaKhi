<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$appRoot = dirname(__DIR__);
define('APP_ROOT', $appRoot);

// PSR-4 Autoload fallback (hoạt động ngay cả khi chưa chạy composer dump-autoload)
spl_autoload_register(static function (string $class) use ($appRoot): void {
    $prefix = 'App\\';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $file = $appRoot . '/app/' . str_replace('\\', '/', substr($class, $len)) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$composerAutoload = $appRoot . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}
require_once $appRoot . '/app/Core/helpers.php';

$envFile = $appRoot . '/.env';
if (class_exists(\Dotenv\Dotenv::class)) {
    \Dotenv\Dotenv::createImmutable($appRoot)->safeLoad();
} elseif (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach (is_array($lines) ? $lines : [] as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $trimmed, 2);
        $k = trim($k);
        $v = trim($v);
        if ((str_starts_with($v, '"') && str_ends_with($v, '"'))
            || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
            $v = substr($v, 1, -1);
        } else {
            $v = trim(explode('#', $v)[0]);
        }
        $_ENV[$k] = $v;
        $_SERVER[$k] = $v;
        putenv("{$k}={$v}");
    }
}

$cacheStats = (new \App\Core\FileCache())->cleanupExpired(5000);
$rlDeleted  = (new \App\Core\RateLimiter())->cleanupExpired(3600, 5000);

// Dọn các file log storage/logs/app-*.log cũ hơn 30 ngày
$logsDeleted = 0;
$logDir = $appRoot . '/storage/logs';
if (is_dir($logDir)) {
    $logCutoff = time() - (30 * 86400);
    $handle = @opendir($logDir);
    if ($handle !== false) {
        try {
            while (($entry = readdir($handle)) !== false) {
                if (!str_starts_with($entry, 'app-') || !str_ends_with($entry, '.log')) {
                    continue;
                }
                $logPath = $logDir . '/' . $entry;
                if (!is_file($logPath)) {
                    continue;
                }
                $mtime = @filemtime($logPath);
                if ($mtime !== false && $mtime < $logCutoff && @unlink($logPath)) {
                    $logsDeleted++;
                }
            }
        } finally {
            closedir($handle);
        }
    }
}

echo sprintf(
    "[%s] cleanup_cache: file_cache scanned=%d deleted=%d | rate_limiter deleted=%d | logs deleted=%d\n",
    date('Y-m-d H:i:s'),
    $cacheStats['scanned'],
    $cacheStats['deleted'],
    $rlDeleted,
    $logsDeleted
);
