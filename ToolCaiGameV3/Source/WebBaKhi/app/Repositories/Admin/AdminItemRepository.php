<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use PDO;

class AdminItemRepository
{
    public const TYPE_GROUPS = [
        'Đồ mặc' => [
            0  => 'Áo',
            1  => 'Quần',
            2  => 'Găng',
            3  => 'Giày',
            4  => 'Rada',
            5  => 'Cải trang',
            6  => 'Avatar',
            7  => 'Giáp tập luyện',
            8  => 'Đeo lưng',
            9  => 'Thú cưỡi',
            10 => 'Linh thú',
            11 => 'Pet theo sau',
            12 => 'Sách tuyệt kỹ',
            13 => 'Danh hiệu',
            14 => 'Ngọc bội',
            15 => 'Chân thiên tử',
        ],
        'Vật phẩm túi' => [
            16 => 'Vĩnh viễn',
            17 => 'Tiêu hao',
            18 => 'Hộp quà / Rương',
            19 => 'Hệ thống (Vàng, Ngọc)',
            20 => 'Bùa',
            21 => 'Đá và Sao pha lê',
            22 => 'Ngọc rồng (1–7s)',
            23 => 'Sách võ công',
            24 => 'Thẻ sưu tập',
            25 => 'Tiền tệ tích lũy',
            26 => 'Vé và Thẻ dịch vụ',
            27 => 'Nguyên liệu',
            28 => 'Nhiệm vụ',
            29 => 'Sự kiện',
            30 => 'Cờ PK'
        ],
        'Khác' => [
            99 => 'Rác',
        ],
    ];

    public const GENDERS = [
        0 => 'Trái Đất',
        1 => 'Namếc',
        2 => 'Xayda',
        3 => 'Chung',
    ];

    public static function typeLabel(int $type): string
    {
        foreach (self::TYPE_GROUPS as $group) {
            if (isset($group[$type])) {
                return $group[$type];
            }
        }
        return 'Loại #' . $type;
    }

    public static function genderLabel(int $gender): string
    {
        return self::GENDERS[$gender] ?? ('Hành tinh #' . $gender);
    }

    public static function isValidType(int $type): bool
    {
        foreach (self::TYPE_GROUPS as $group) {
            if (array_key_exists($type, $group)) {
                return true;
            }
        }
        return false;
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public static function paginate(
        int $page,
        int $perPage = 25,
        string $keyword = '',
        ?int $type = null,
        ?int $gender = null,
        ?int $level = null
    ): array {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $conditions = [];
        $params = [];

        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $like = '%' . $escaped . '%';
            if (ctype_digit($keyword)) {
                $num = (int) $keyword;
                $conditions[] = '(it.id = ? OR it.icon_id = ? OR it.name LIKE ? ESCAPE \'\\\\\')';
                $params[] = $num;
                $params[] = $num;
                $params[] = $like;
            } else {
                $conditions[] = '(it.name LIKE ? ESCAPE \'\\\\\' OR it.description LIKE ? ESCAPE \'\\\\\')';
                $params[] = $like;
                $params[] = $like;
            }
        }

        if ($type !== null) {
            $conditions[] = 'it.type = ?';
            $params[] = $type;
        }
        if ($gender !== null) {
            $conditions[] = 'it.gender = ?';
            $params[] = $gender;
        }
        if ($level !== null) {
            $conditions[] = 'it.level = ?';
            $params[] = $level;
        }

        $where = empty($conditions) ? '' : ('WHERE ' . implode(' AND ', $conditions));

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM item_template it {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT it.id, it.type, it.gender, it.name, it.description, it.level, it.icon_id,
                       it.part, it.is_up_to_up, it.head, it.body, it.leg
                FROM item_template it
                {$where}
                ORDER BY it.id ASC
                LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($idx++, $p, is_int($p) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, type, gender, name, description, level, icon_id, part, is_up_to_up, head, body, leg
             FROM item_template
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function existsById(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM item_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);

        return (bool) $stmt->fetchColumn();
    }

    public static function nextSuggestedId(): int
    {
        $pdo = Database::getInstance();
        return (int) $pdo->query('SELECT COALESCE(MAX(id), -1) + 1 FROM item_template')->fetchColumn();
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO item_template (id, type, gender, name, description, level, icon_id, part, is_up_to_up, head, body, leg)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['id'],
            $data['type'],
            $data['gender'],
            $data['name'],
            $data['description'],
            $data['level'],
            $data['icon_id'],
            $data['part'],
            $data['is_up_to_up'],
            $data['head'],
            $data['body'],
            $data['leg'],
        ]);
    }

    /** @param array<string, mixed> $data */
    public static function update(int $id, array $data): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE item_template
             SET type = ?, gender = ?, name = ?, description = ?, level = ?, icon_id = ?,
                 part = ?, is_up_to_up = ?, head = ?, body = ?, leg = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['type'],
            $data['gender'],
            $data['name'],
            $data['description'],
            $data['level'],
            $data['icon_id'],
            $data['part'],
            $data['is_up_to_up'],
            $data['head'],
            $data['body'],
            $data['leg'],
            $id,
        ]);

        return $stmt->rowCount() >= 0;
    }

    /**
     * @param array<int, int> $partIds
     * @return array<int, array<string, mixed>>
     */
    public static function getPartsByIds(array $partIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $partIds), static fn (int $v): bool => $v >= 0)));
        if (empty($ids)) {
            return [];
        }

        $pdo = Database::getInstance();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, type, data FROM part WHERE id IN ({$placeholders})");
        foreach ($ids as $i => $pid) {
            $stmt->bindValue($i + 1, $pid, PDO::PARAM_INT);
        }
        $stmt->execute();

        $map = [];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $map[(int) $row['id']] = $row;
        }
        return $map;
    }

    /** @return array<string, mixed>|null */
    public static function findFlagBag(int $id): ?array
    {
        if ($id < 0) {
            return null;
        }
        $pdo = Database::getInstance();
        try {
            $stmt = $pdo->prepare(
                "SELECT fb.id, fb.icon_data, COALESCE(cf.name, '') AS name, COALESCE(cf.icon_id, -1) AS icon_id
                 FROM flag_bag fb
                 LEFT JOIN clan_flag cf ON cf.flag_bag_id = fb.id
                 WHERE fb.id = ? LIMIT 1"
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        } catch (\Throwable $e) {
            // Fallback sang nrobakhi_common.flag_bag bên dưới
        }
        try {
            $stmt = $pdo->prepare(
                "SELECT fb.id, fb.icon_data, COALESCE(cf.name, '') AS name, COALESCE(cf.icon_id, -1) AS icon_id
                 FROM nrobakhi_common.flag_bag fb
                 LEFT JOIN nrobakhi_common.clan_flag cf ON cf.flag_bag_id = fb.id
                 WHERE fb.id = ? LIMIT 1"
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function quickUpdate(int $id, int $type, int $level, ?int $part = null, ?string $name = null, ?int $iconId = null, ?string $description = null, ?int $isUpToUp = null): bool
    {
        $pdo = Database::getInstance();
        $sets = ['type = ?', 'level = ?'];
        $params = [$type, $level];
        if ($part !== null) {
            $sets[] = 'part = ?';
            $params[] = $part;
        }
        if ($name !== null && $name !== '') {
            $sets[] = 'name = ?';
            $params[] = $name;
        }
        if ($iconId !== null && $iconId >= 0) {
            $sets[] = 'icon_id = ?';
            $params[] = $iconId;
        }
        if ($description !== null) {
            $sets[] = 'description = ?';
            $params[] = $description;
        }
        if ($isUpToUp !== null) {
            $sets[] = 'is_up_to_up = ?';
            $params[] = $isUpToUp;
        }
        $params[] = $id;
        $stmt = $pdo->prepare('UPDATE item_template SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $stmt->execute($params);

        return $stmt->rowCount() >= 0;
    }

    /** @return array<int, array<string, mixed>> */
    public static function getOptionsForItem(int $itemId): array
    {
        return AdminItemOptionRepository::getOptionsForItem($itemId);
    }

    /**
     * @param array<int, int> $itemIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public static function getOptionsForItems(array $itemIds): array
    {
        return AdminItemOptionRepository::getOptionsForItems($itemIds);
    }

    /** @return array<int, array<string, mixed>> */
    public static function getAllOptionTemplates(): array
    {
        return AdminItemOptionRepository::getAllOptionTemplates();
    }

    public static function optionTemplateExists(int $optionId): bool
    {
        return AdminItemOptionRepository::optionTemplateExists($optionId);
    }

    public static function addItemOption(int $itemId, int $optionId, int $param): int
    {
        return AdminItemOptionRepository::addItemOption($itemId, $optionId, $param);
    }

    public static function updateItemOption(int $itemId, int $rowId, int $optionId, int $param): bool
    {
        return AdminItemOptionRepository::updateItemOption($itemId, $rowId, $optionId, $param);
    }

    public static function deleteItemOption(int $itemId, int $rowId): bool
    {
        return AdminItemOptionRepository::deleteItemOption($itemId, $rowId);
    }
    /** @return array<int, array<string, mixed>> */
    public static function searchQuick(string $keyword, int $limit = 120): array
    {
        $pdo = Database::getInstance();
        $limit = max(1, min(200, $limit));
        $keyword = trim($keyword);

        if ($keyword === '') {
            $stmt = $pdo->prepare('SELECT id, name, type, gender, icon_id FROM item_template ORDER BY id ASC LIMIT ?');
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        }

        $escapeLike = static fn (string $s): string => str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);

        if (ctype_digit($keyword)) {
            $like = '%' . $escapeLike($keyword) . '%';
            $stmt = $pdo->prepare(
                'SELECT id, name, type, gender, icon_id
                 FROM item_template
                 WHERE id = ? OR name LIKE ? ESCAPE \'\\\\\'
                 ORDER BY (id = ?) DESC, id ASC
                 LIMIT ?'
            );
            $stmt->bindValue(1, (int) $keyword, PDO::PARAM_INT);
            $stmt->bindValue(2, $like, PDO::PARAM_STR);
            $stmt->bindValue(3, (int) $keyword, PDO::PARAM_INT);
            $stmt->bindValue(4, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        }

        $tokens = preg_split('/\s+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [$keyword];
        $whereParts = [];
        $params = [];
        foreach ($tokens as $tok) {
            $whereParts[] = 'name LIKE ? ESCAPE \'\\\\\'';
            $params[] = '%' . $escapeLike($tok) . '%';
        }

        $prefixLike = $escapeLike($keyword) . '%';
        $sql = 'SELECT id, name, type, gender, icon_id
                FROM item_template
                WHERE ' . implode(' AND ', $whereParts) . '
                ORDER BY (name LIKE ? ESCAPE \'\\\\\') DESC, id ASC
                LIMIT ?';

        $stmt = $pdo->prepare($sql);
        $pos = 1;
        foreach ($params as $p) {
            $stmt->bindValue($pos++, $p, PDO::PARAM_STR);
        }
        $stmt->bindValue($pos++, $prefixLike, PDO::PARAM_STR);
        $stmt->bindValue($pos, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function paginateOptionTemplates(
        int $page,
        int $perPage = 30,
        string $keyword = '',
        ?int $type = null,
        string $sort = 'id_asc'
    ): array {
        return AdminItemOptionRepository::paginateOptionTemplates($page, $perPage, $keyword, $type, $sort);
    }

    /** @return array<int, int> */
    public static function getOptionTemplateTypes(): array
    {
        return AdminItemOptionRepository::getOptionTemplateTypes();
    }

    public static function nextOptionTemplateId(): int
    {
        return AdminItemOptionRepository::nextOptionTemplateId();
    }

    /** @return array<string, mixed>|null */
    public static function findOptionTemplateById(int $id): ?array
    {
        return AdminItemOptionRepository::findOptionTemplateById($id);
    }

    public static function createOptionTemplate(int $id, string $name, int $type): void
    {
        AdminItemOptionRepository::createOptionTemplate($id, $name, $type);
    }

    public static function updateOptionTemplate(int $id, string $name, int $type): bool
    {
        return AdminItemOptionRepository::updateOptionTemplate($id, $name, $type);
    }

    public static function deleteOptionTemplate(int $id): string
    {
        return AdminItemOptionRepository::deleteOptionTemplate($id);
    }

    /** @return array<int, array<string, mixed>> */
    public static function getItemsUsingOption(int $optionId, int $limit = 60): array
    {
        return AdminItemOptionRepository::getItemsUsingOption($optionId, $limit);
    }

    public static function clearOptionTemplateCache(): void
    {
        AdminItemOptionRepository::clearOptionTemplateCache();
    }
    /**
     * @param array<int, int> $ids
     * @return array<int, array{id: int, name: string, icon_id: int, type: int}>
     */
    public static function getItemSummariesByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $idList = array_values(array_unique(array_map('intval', $ids)));
        $placeholders = implode(',', array_fill(0, count($idList), '?'));
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT id, name, icon_id, type FROM item_template WHERE id IN ({$placeholders})");
        foreach ($idList as $idx => $val) {
            $stmt->bindValue($idx + 1, $val, PDO::PARAM_INT);
        }
        $stmt->execute();

        $map = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $iid = (int) $row['id'];
            $map[$iid] = [
                'id'      => $iid,
                'name'    => (string) $row['name'],
                'icon_id' => (int) $row['icon_id'],
                'type'    => (int) $row['type'],
            ];
        }
        return $map;
    }

    /**
     * @param array<int, string> $names
     * @return array<string, int>
     */
    public static function getImgByNameFrames(array $names): array
    {
        if (empty($names)) {
            return [];
        }
        $pdo = Database::getInstance();
        $placeholders = implode(',', array_fill(0, count($names), '?'));
        $stmt = $pdo->prepare("SELECT name, n_frame FROM img_by_name WHERE name IN ({$placeholders})");
        $stmt->execute(array_values($names));
        $frameMap = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $frameMap[(string) $row['name']] = max(1, (int) $row['n_frame']);
        }
        return $frameMap;
    }
}
