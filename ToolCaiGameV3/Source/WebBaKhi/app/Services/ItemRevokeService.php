<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use PDO;
use Exception;

class ItemRevokeService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Quét tất cả nhân vật đang sở hữu vật phẩm có Template ID chỉ định
     */
    public function scanHolders(int $templateId): array
    {
        $holders = [];

        try {
            // Lấy danh sách người chơi (id, name, account_id, items_bag, items_body, items_box)
            $sql = "SELECT id, name, account_id, items_bag, items_body, items_box FROM player";
            $stmt = $this->db->query($sql);

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $foundItems = [];

                // 1. Quét Hành trang (items_bag)
                $bagItems = json_decode($row['items_bag'] ?? '[]', true);
                if (is_array($bagItems)) {
                    foreach ($bagItems as $slot => $item) {
                        if (is_array($item) && isset($item[0]) && (int)$item[0] === $templateId) {
                            $foundItems[] = [
                                'location' => 'Hành trang',
                                'slot'     => $slot,
                                'quantity' => (int)($item[1] ?? 1)
                            ];
                        }
                    }
                }

                // 2. Quét Trang bị trên người (items_body)
                $bodyItems = json_decode($row['items_body'] ?? '[]', true);
                if (is_array($bodyItems)) {
                    foreach ($bodyItems as $slot => $item) {
                        if (is_array($item) && isset($item[0]) && (int)$item[0] === $templateId) {
                            $foundItems[] = [
                                'location' => 'Trên người',
                                'slot'     => $slot,
                                'quantity' => (int)($item[1] ?? 1)
                            ];
                        }
                    }
                }

                // 3. Quét Rương đồ (items_box)
                $boxItems = json_decode($row['items_box'] ?? '[]', true);
                if (is_array($boxItems)) {
                    foreach ($boxItems as $slot => $item) {
                        if (is_array($item) && isset($item[0]) && (int)$item[0] === $templateId) {
                            $foundItems[] = [
                                'location' => 'Rương đồ',
                                'slot'     => $slot,
                                'quantity' => (int)($item[1] ?? 1)
                            ];
                        }
                    }
                }

                if (!empty($foundItems)) {
                    $totalQty = array_sum(array_column($foundItems, 'quantity'));
                    $holders[] = [
                        'player_id'   => (int)$row['id'],
                        'player_name' => $row['name'],
                        'account_id'  => (int)$row['account_id'],
                        'total_qty'   => $totalQty,
                        'details'     => $foundItems
                    ];
                }
            }
        } catch (Exception $e) {
            Logger::error("ItemRevokeService scanHolders error: " . $e->getMessage());
        }

        return $holders;
    }

    /**
     * Thu hồi vật phẩm khỏi 1 nhân vật cụ thể
     */
    public function revokeFromPlayer(int $playerId, int $templateId, ?int $adminId = null): array
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("SELECT id, name, account_id, items_bag, items_body, items_box FROM player WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $playerId]);
            $player = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$player) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Không tìm thấy nhân vật.'];
            }

            $totalRevoked = 0;
            $nowMs = (int)(microtime(true) * 1000);

            // Xử lý Hành trang
            $bag = json_decode($player['items_bag'] ?? '[]', true) ?: [];
            foreach ($bag as $k => $item) {
                if (is_array($item) && isset($item[0]) && (int)$item[0] === $templateId) {
                    $totalRevoked += (int)($item[1] ?? 1);
                    $bag[$k] = [-1, 0, "[]", $nowMs];
                }
            }

            // Xử lý Trên người
            $body = json_decode($player['items_body'] ?? '[]', true) ?: [];
            foreach ($body as $k => $item) {
                if (is_array($item) && isset($item[0]) && (int)$item[0] === $templateId) {
                    $totalRevoked += (int)($item[1] ?? 1);
                    $body[$k] = [-1, 0, "[]", $nowMs];
                }
            }

            // Xử lý Rương
            $box = json_decode($player['items_box'] ?? '[]', true) ?: [];
            foreach ($box as $k => $item) {
                if (is_array($item) && isset($item[0]) && (int)$item[0] === $templateId) {
                    $totalRevoked += (int)($item[1] ?? 1);
                    $box[$k] = [-1, 0, "[]", $nowMs];
                }
            }

            if ($totalRevoked === 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Nhân vật không còn giữ vật phẩm này.'];
            }

            // Cập nhật lại cơ sở dữ liệu
            $updateStmt = $this->db->prepare("
                UPDATE player 
                SET items_bag = :bag, items_body = :body, items_box = :box 
                WHERE id = :id
            ");
            $updateStmt->execute([
                ':bag'  => json_encode($bag),
                ':body' => json_encode($body),
                ':box'  => json_encode($box),
                ':id'   => $playerId
            ]);

            // Ghi log Admin
            $logStmt = $this->db->prepare("
                INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address, created_at)
                VALUES (:admin_id, 'REVOKE_ITEM', 'PLAYER', :target_id, :details, :ip, NOW())
            ");
            $logStmt->execute([
                ':admin_id'  => $adminId,
                ':target_id' => $playerId,
                ':details'   => "Thu hồi {$totalRevoked} item ID {$templateId} từ nhân vật {$player['name']} (ID: {$playerId})",
                ':ip'        => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
            Logger::info("Admin #{$adminId} đã thu hồi {$totalRevoked} item {$templateId} của nhân vật {$player['name']}");

            return [
                'success' => true,
                'message' => "Đã thu hồi thành công {$totalRevoked} vật phẩm từ {$player['name']}.",
                'total_revoked' => $totalRevoked
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            Logger::error("ItemRevokeService revokeFromPlayer error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Lỗi khi thu hồi: ' . $e->getMessage()];
        }
    }

    /**
     * Thu hồi vật phẩm trên toàn bộ máy chủ
     */
    public function revokeServerWide(int $templateId, ?int $adminId = null): array
    {
        $holders = $this->scanHolders($templateId);
        $successCount = 0;
        $totalItems = 0;

        foreach ($holders as $holder) {
            $res = $this->revokeFromPlayer($holder['player_id'], $templateId, $adminId);
            if ($res['success']) {
                $successCount++;
                $totalItems += $res['total_revoked'];
            }
        }

        return [
            'success'       => true,
            'message'       => "Đã thu hồi tổng cộng {$totalItems} vật phẩm từ {$successCount} nhân vật trên toàn máy chủ.",
            'players_count' => $successCount,
            'total_revoked' => $totalItems
        ];
    }
}
