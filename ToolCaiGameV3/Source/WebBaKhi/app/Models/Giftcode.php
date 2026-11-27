<?php
namespace App\Models;

use App\Core\Database;
use PDO;

class Giftcode {
    public static function getAll(int $limit = 50, int $offset = 0): array {
        $sql = "SELECT * FROM giftcode ORDER BY id DESC LIMIT :limit OFFSET :offset";
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function countAll(): int {
        $res = Database::fetchOne("SELECT COUNT(*) as total FROM giftcode");
        return (int)($res['total'] ?? 0);
    }

    public static function create(string $code, int $countLeft, array $detail, string $expired): bool {
        $detailJson = json_encode($detail, JSON_UNESCAPED_UNICODE);
        
        $sql = "INSERT INTO giftcode (code, count_left, detail, datecreate, expired) 
                VALUES (:code, :count_left, :detail, NOW(), :expired)";
        $params = [
            ':code'       => strtoupper(trim($code)),
            ':count_left' => $countLeft,
            ':detail'     => $detailJson,
            ':expired'    => $expired
        ];

        $ok = Database::query($sql, $params)->rowCount() > 0;
        if ($ok) {
            // Gửi tín hiệu reload sang Java Server qua giftcode_reload_request
            try {
                Database::query("INSERT INTO giftcode_reload_request () VALUES ()");
            } catch (\Exception $e) {
                // Bỏ qua nếu bảng chưa tồn tại
            }
        }
        return $ok;
    }

    public static function delete(int $id): bool {
        $ok = Database::query("DELETE FROM giftcode WHERE id = :id", [':id' => $id])->rowCount() > 0;
        if ($ok) {
            try {
                Database::query("INSERT INTO giftcode_reload_request () VALUES ()");
            } catch (\Exception $e) {
                // Bỏ qua nếu bảng reload chưa có
            }
        }
        return $ok;
    }
}
