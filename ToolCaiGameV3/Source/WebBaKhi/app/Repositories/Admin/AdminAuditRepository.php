<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\Logger;
use PDO;
use Throwable;

class AdminAuditRepository
{
    /** @var array<string, string> */
    public const ACTION_LABELS = [
        'account.balance'     => 'Điều chỉnh số dư',
        'account.ban'         => 'Khóa / Mở khóa tài khoản',
        'account.active'      => 'Đổi trạng thái thành viên',
        'account.reset_pin'   => 'Gỡ mã PIN tài khoản',
        'transfer.approve'    => 'Duyệt giao dịch nạp',
        'transfer.reject'     => 'Từ chối giao dịch nạp',
        'sync.push'           => 'Đồng bộ dữ liệu Game',
        'server.update'       => 'Cập nhật máy chủ',
        'server.toggle'       => 'Bật / Tắt máy chủ',
        'server.maintenance'  => 'Bật / Tắt bảo trì máy chủ',
        'settings.update'     => 'Cập nhật cấu hình Web',
        'content.delete'      => 'Xóa nội dung / diễn đàn',
        'guide.delete'        => 'Xóa bài cẩm nang',
        'giftcode.delete'     => 'Xóa giftcode',
        'recipe.delete'       => 'Xóa công thức ghép',
        'item.delete'         => 'Xóa vật phẩm',
        'item_option.delete'  => 'Xóa chỉ số option',
        'boss.delete'         => 'Xóa boss / drop',
        'npc.delete'          => 'Xóa NPC / vị trí',
        'shop.delete'         => 'Xóa cửa hàng / tab / món',
        'map.delete'          => 'Xóa bản đồ / drop',
        'task.delete'         => 'Xóa nhiệm vụ',
        'package.delete'      => 'Xóa gói quy đổi',
        'player.send_gift'    => 'Gửi quà / đền bù người chơi',
    ];

    public static function actionLabel(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? $action;
    }

    /**
     * @param array<string, mixed> $detail
     */
    public static function insert(
        int $adminId,
        string $adminUsername,
        string $action,
        string $targetType,
        string $targetId,
        array $detail,
        string $ipAddress
    ): void {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'INSERT INTO admin_audit_logs
                    (admin_id, admin_username, action, target_type, target_id, detail_json, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $json = empty($detail)
                ? null
                : (string) json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $stmt->execute([
                max(0, $adminId),
                mb_substr(trim($adminUsername), 0, 60, 'UTF-8'),
                mb_substr(trim($action), 0, 80, 'UTF-8'),
                mb_substr(trim($targetType), 0, 50, 'UTF-8'),
                mb_substr(trim($targetId), 0, 64, 'UTF-8'),
                $json,
                mb_substr(trim($ipAddress), 0, 45, 'UTF-8'),
            ]);
        } catch (Throwable $e) {
            Logger::warning('AdminAuditRepository::insert error: ' . $e->getMessage());
        }
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, table_ready: bool}
     */
    public static function paginate(
        int $page,
        int $perPage = 25,
        string $admin = '',
        string $action = '',
        string $targetId = '',
        string $dateFrom = '',
        string $dateTo = ''
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        try {
            $pdo = Database::getInstance();
            $where = 'WHERE 1 = 1';
            $params = [];

            if ($admin !== '') {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $admin);
                $where .= " AND admin_username LIKE ? ESCAPE '\\\\'";
                $params[] = ['%' . $escaped . '%', PDO::PARAM_STR];
            }
            if ($action !== '') {
                $where .= ' AND action = ?';
                $params[] = [$action, PDO::PARAM_STR];
            }
            if ($targetId !== '') {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $targetId);
                $where .= " AND (target_id LIKE ? ESCAPE '\\\\' OR target_type LIKE ? ESCAPE '\\\\')";
                $like = '%' . $escaped . '%';
                $params[] = [$like, PDO::PARAM_STR];
                $params[] = [$like, PDO::PARAM_STR];
            }
            if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
                $where .= ' AND created_at >= ?';
                $params[] = [$dateFrom . ' 00:00:00', PDO::PARAM_STR];
            }
            if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
                $where .= ' AND created_at <= ?';
                $params[] = [$dateTo . ' 23:59:59', PDO::PARAM_STR];
            }

            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM admin_audit_logs {$where}");
            foreach ($params as $i => [$val, $type]) {
                $countStmt->bindValue($i + 1, $val, $type);
            }
            $countStmt->execute();
            $total = (int) $countStmt->fetchColumn();

            if ($total === 0) {
                return ['items' => [], 'total' => 0, 'table_ready' => true];
            }

            $stmt = $pdo->prepare(
                "SELECT id, admin_id, admin_username, action, target_type, target_id, detail_json, ip_address, created_at
                 FROM admin_audit_logs
                 {$where}
                 ORDER BY id DESC
                 LIMIT ? OFFSET ?"
            );
            $idx = 1;
            foreach ($params as [$val, $type]) {
                $stmt->bindValue($idx++, $val, $type);
            }
            $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
            $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'items'       => $stmt->fetchAll() ?: [],
                'total'       => $total,
                'table_ready' => true,
            ];
        } catch (Throwable $e) {
            Logger::warning('AdminAuditRepository::paginate error: ' . $e->getMessage());
            return ['items' => [], 'total' => 0, 'table_ready' => false];
        }
    }

    /**
     * @return array<int, string>
     */
    public static function distinctActions(): array
    {
        $actions = array_keys(self::ACTION_LABELS);
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT DISTINCT action FROM admin_audit_logs ORDER BY action ASC');
            foreach ($stmt ? ($stmt->fetchAll() ?: []) : [] as $row) {
                $act = trim((string) ($row['action'] ?? ''));
                if ($act !== '' && !in_array($act, $actions, true)) {
                    $actions[] = $act;
                }
            }
        } catch (Throwable $e) {
            Logger::warning('AdminAuditRepository::distinctActions error: ' . $e->getMessage());
        }
        return $actions;
    }
}
