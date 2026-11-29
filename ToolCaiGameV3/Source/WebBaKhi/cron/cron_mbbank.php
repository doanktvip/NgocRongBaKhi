<?php

/**
 * CLI Script: Đồng bộ giao dịch ngân hàng MBBank
 * Chạy định kỳ qua Windows Task Scheduler: php cron/cron_mbbank.php
 */

require_once __DIR__ . '/../app/Core/helpers.php';

if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

// Autoloader fallback
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) require $file;
});

use App\Services\BankCronService;
use App\Core\Logger;

echo "[" . date('Y-m-d H:i:s') . "] Checking MBBank statements...\n";

$bankCronService = new BankCronService();
$apiToken = env('MBBANK_API_TOKEN', '');
$accountNumber = env('MBBANK_ACCOUNT_NUMBER', '999988889999');

if (empty($apiToken)) {
    echo "Notice: MBBANK_API_TOKEN is empty in .env. Skipping external API call.\n";
    exit(0);
}

// Khi có token API MBBank bên thứ ba (hoặc SePay):
// $response = file_get_contents(...);
echo "[" . date('Y-m-d H:i:s') . "] MBBank statement check finished.\n";
