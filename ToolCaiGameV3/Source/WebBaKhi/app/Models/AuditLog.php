<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Auth;

/**
 * Audit Log Model
 * Nhật ký lưu vết mọi thao tác của CTV và Super Admin
 */
class AuditLog {
    public static function log(
        int $userId,
        string $username,
        int|string $roleOrAction,
        ?string $actionOrTarget = null,
        int|string|null $targetIdOrDetails = null,
        ?string $targetName = null,
        array|string $details = []
    ): int {
        if (is_string($roleOrAction)) {
            // Gọi dạng gọn: log($userId, $username, $action, $targetName, $details)
            $role = Auth::user()['is_admin'] ?? 2;
            $action = $roleOrAction;
            $targetId = null;
            $targetName = is_string($actionOrTarget) ? $actionOrTarget : null;
            $detailData = is_array($targetIdOrDetails) ? $targetIdOrDetails : ['note' => (string)$targetIdOrDetails];
        } else {
            // Gọi dạng đầy đủ: log($userId, $username, $role, $action, $targetId, $targetName, $details)
            $role = $roleOrAction;
            $action = (string)$actionOrTarget;
            $targetId = is_int($targetIdOrDetails) ? $targetIdOrDetails : null;
            $detailData = is_array($details) ? $details : ['note' => (string)$details];
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }

        return Database::insert('admin_action_log', [
            'user_id'     => $userId,
            'username'    => $username,
            'role'        => $role,
            'action'      => $action,
            'target_id'   => $targetId,
            'target_name' => $targetName,
            'details'     => json_encode($detailData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip_address'  => $ip,
        ]);
    }

    public static function getRecent(int $limit = 50, int $offset = 0): array {
        $sql = "SELECT * FROM `admin_action_log` ORDER BY `id` DESC LIMIT {$limit} OFFSET {$offset}";
        return Database::fetchAll($sql);
    }
}
