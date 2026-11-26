<?php
namespace App\Models;

use App\Core\Database;
use PDO;

class HistoryTransaction {
    public static function search(string $keyword = '', int $limit = 30, int $offset = 0): array {
        $sql = "SELECT * FROM history_transaction";
        $params = [];

        if (!empty($keyword)) {
            $sql .= " WHERE player_1 LIKE :kw1 OR player_2 LIKE :kw2";
            $params[':kw1'] = "%{$keyword}%";
            $params[':kw2'] = "%{$keyword}%";
        }

        $sql .= " ORDER BY time_tran DESC LIMIT :limit OFFSET :offset";
        $stmt = Database::getInstance()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(string $keyword = ''): int {
        $sql = "SELECT COUNT(*) as total FROM history_transaction";
        $params = [];

        if (!empty($keyword)) {
            $sql .= " WHERE player_1 LIKE :kw1 OR player_2 LIKE :kw2";
            $params[':kw1'] = "%{$keyword}%";
            $params[':kw2'] = "%{$keyword}%";
        }

        $res = Database::fetchOne($sql, $params);
        return (int)($res['total'] ?? 0);
    }
}
