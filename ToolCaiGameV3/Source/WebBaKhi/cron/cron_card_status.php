<?php

/**
 * CLI Script: Kiểm tra và đồng bộ trạng thái thẻ cào đang chờ xử lý
 * Chạy định kỳ qua Windows Task Scheduler hoặc cron: php cron/cron_card_status.php
 */

require_once __DIR__ . '/../app/Core/helpers.php';

// Nạp biến môi trường nếu có
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

use App\Core\Database;
use App\Core\Logger;

$db = Database::getInstance();

echo "[" . date('Y-m-d H:i:s') . "] Starting Card Status Cron Check...\n";

try {
    // Tìm các thẻ đang ở trạng thái 0 (Đang xử lý) tạo trong vòng 24 giờ qua
    $stmt = $db->query("
        SELECT id, request_id, telco, declared_value, serial, pin, created_at 
        FROM card_transactions 
        WHERE status = 0 AND created_at >= NOW() - INTERVAL 24 HOUR
        LIMIT 50
    ");
    $pendingCards = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Found " . count($pendingCards) . " pending card(s).\n";

    foreach ($pendingCards as $card) {
        $requestId = $card['request_id'];
        $createdAt = strtotime($card['created_at']);

        // Nếu quá 20 phút mà không có webhook phản hồi, đánh dấu thẻ quá hạn để người chơi nạp lại
        if (time() - $createdAt > 1200) {
            $up = $db->prepare("UPDATE card_transactions SET status = 2, note = 'Quá thời gian chờ phản hồi (Timeout)' WHERE id = :id");
            $up->execute([':id' => $card['id']]);
            echo " - Card {$requestId} timed out. Set to status 2 (FAILED).\n";
            Logger::warning("Card Cron: Request {$requestId} marked as TIMEOUT.");
        }
    }

    echo "[" . date('Y-m-d H:i:s') . "] Card Status Cron completed.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    Logger::error("Card Status Cron Error: " . $e->getMessage());
}
