<?php
namespace App\Models;

use App\Core\Database;

/**
 * Player Model
 * Tuân thủ nghiêm ngặt DB_JSON_SCHEMA.md (39 cột JSON Array)
 * Tích hợp chốt chặn Online/Offline Guard (Điều 16 GEMINI.md)
 */
class Player {
    public static function findById(int $id): ?array {
        $sql = "SELECT * FROM `player` WHERE `id` = :id LIMIT 1";
        return Database::fetchOne($sql, ['id' => $id]);
    }

    public static function findByAccountId(int $accountId): array {
        $sql = "SELECT id, name, gender, head, clan_id, data_point, data_inventory, data_location, pet 
                FROM `player` WHERE `account_id` = :acc_id";
        return Database::fetchAll($sql, ['acc_id' => $accountId]);
    }

    public static function searchByName(string $name): array {
        $sql = "SELECT id, name, gender, account_id, data_point, data_inventory 
                FROM `player` WHERE `name` LIKE :name LIMIT 20";
        return Database::fetchAll($sql, ['name' => "%{$name}%"]);
    }

    /**
     * Chốt chặn an toàn: Kiểm tra nhân vật có đang Online không
     * Tránh bị RAM Java Server ghi đè mất dữ liệu (Điều 16 GEMINI.md)
     */
    public static function isOnline(int $accountId): bool {
        $acc = Account::findById($accountId);
        if (!$acc) {
            return false;
        }
        $loginTime = strtotime($acc['last_time_login'] ?? '2000-01-01');
        $logoutTime = strtotime($acc['last_time_logout'] ?? '2000-01-01');

        // Nếu login > logout và thời gian đăng nhập cách hiện tại dưới 10 phút -> Đang Online
        return ($loginTime > $logoutTime) && ((time() - $loginTime) < 600);
    }

    /**
     * Cập nhật chỉ số Sức mạnh & Tiềm năng (data_point)
     * Format: [limitPower, power, tiemNang, stamina, maxStamina, hpg, mpg, dameg, defg, critg...]
     */
    public static function updatePoint(int $playerId, float $power, float $tiemNang): bool {
        $p = self::findById($playerId);
        if (!$p) return false;

        $dp = json_decode($p['data_point'], true);
        if (!is_array($dp) || count($dp) < 3) {
            return false;
        }
        $dp[1] = $power;
        $dp[2] = $tiemNang;

        $jsonStr = json_encode($dp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return Database::update('player', ['data_point' => $jsonStr], '`id` = :id', ['id' => $playerId]) > 0;
    }

    /**
     * Cập nhật tiền tệ hành trang (data_inventory)
     * Format: [gold, gem, ruby, coupon, event]
     */
    public static function updateInventory(int $playerId, int $gold, int $gem, int $ruby): bool {
        $p = self::findById($playerId);
        if (!$p) return false;

        $inv = json_decode($p['data_inventory'], true);
        if (!is_array($inv) || count($inv) < 3) {
            return false;
        }
        $inv[0] = $gold;
        $inv[1] = $gem;
        $inv[2] = $ruby;

        $jsonStr = json_encode($inv, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return Database::update('player', ['data_inventory' => $jsonStr], '`id` = :id', ['id' => $playerId]) > 0;
    }

    /**
     * Lấy Top Sức mạnh (Cache thân thiện)
     */
    public static function getTopPower(int $limit = 20): array {
        // Query nhanh từ player
        $sql = "SELECT id, name, gender, head, data_point FROM `player` ORDER BY id ASC LIMIT 100";
        $list = Database::fetchAll($sql);

        $parsed = [];
        foreach ($list as $p) {
            $dp = json_decode($p['data_point'] ?? '[]', true);
            $power = isset($dp[1]) ? (float)$dp[1] : 0;
            $parsed[] = [
                'id'     => $p['id'],
                'name'   => $p['name'],
                'gender' => $p['gender'],
                'head'   => $p['head'],
                'power'  => $power
            ];
        }

        usort($parsed, fn($a, $b) => $b['power'] <=> $a['power']);
        return array_slice($parsed, 0, $limit);
    }

    /**
     * Parse mảng JSON items (items_body, items_bag, items_box) kèm Icon và Tên
     */
    public static function parseItems(?string $jsonItems): array {
        if (empty($jsonItems)) {
            return [];
        }

        $rawList = json_decode($jsonItems, true);
        if (!is_array($rawList)) {
            return [];
        }

        // Gom các Item ID hợp lệ để nạp batch 1 lần
        $itemIds = [];
        $slots = [];

        foreach ($rawList as $index => $slotData) {
            // Trường hợp item được bọc thêm 1 lần json_encode
            if (is_string($slotData)) {
                $slotData = json_decode($slotData, true);
            }

            if (!is_array($slotData) || empty($slotData) || ($slotData[0] ?? -1) === -1) {
                $slots[] = ['id' => -1, 'empty' => true];
                continue;
            }

            $id = (int)$slotData[0];
            $quantity = max(1, (int)($slotData[1] ?? 1));
            $options = $slotData[2] ?? '[]';
            if (is_string($options)) {
                $options = json_decode($options, true) ?: [];
            }

            $itemIds[] = $id;
            $slots[] = [
                'id'       => $id,
                'quantity' => $quantity,
                'options'  => $options,
                'empty'    => false,
            ];
        }

        // Nạp thông tin Template (icon, name, type)
        ItemTemplate::loadBatch($itemIds);

        foreach ($slots as &$slot) {
            if ($slot['empty']) continue;
            $tmpl = ItemTemplate::findById($slot['id']);
            $slot['name'] = $tmpl['name'] ?? "Vật phẩm #{$slot['id']}";
            $slot['icon_id'] = $tmpl['icon_id'] ?? 0;
            $slot['icon_url'] = "/icon/" . ($tmpl['icon_id'] ?? 0) . ".png";
            $slot['type'] = $tmpl['type'] ?? 99;
        }

        return $slots;
    }
}
