<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$appRoot = dirname(__DIR__);
define('APP_ROOT', $appRoot);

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

echo sprintf(
    "[%s] cleanup_cache: file_cache scanned=%d deleted=%d | rate_limiter deleted=%d\n",
    date('Y-m-d H:i:s'),
    $cacheStats['scanned'],
    $cacheStats['deleted'],
    $rlDeleted
);
