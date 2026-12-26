<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\Logger;
use App\Repositories\ServerRepository;
use App\Services\PlayerJsonParser;
use PDO;
use Throwable;

/**
 * Truy vấn dữ liệu chi tiết đa máy chủ và lịch sử tài chính cho trang /admin/accounts/{id}.
 */
class AdminAccountDetailRepository
{
    /**
     * Tra cứu nhân vật của tài khoản trên từng máy chủ đang hoạt động.
     *
     * @return array<int, array{
     *     server_id: int,
     *     server_name: string,
     *     found: bool,
     *     error: string,
     *     player: array<string, mixed>|null
     * }>
     */
    public static function getPlayersAcrossServers(int $accountId): array
    {
        $servers = ServerRepository::getActiveServers();
        $results = [];
        $allItemIds = [];

        foreach ($servers as $sv) {
            $svId = (int) ($sv['id'] ?? 0);
            $svName = (string) ($sv['name'] ?? ('Server #' . $svId));
            if ($svId <= 0) {
                continue;
            }

            try {
                $pdo = Database::serverConnection($svId);
                $stmt = $pdo->prepare(
                    'SELECT id, account_id, name, gender, head, clan_id,
                            data_inventory, data_point, items_bag, items_body,
                            items_box_lucky_round, total_power, firstTimeLogin
                     FROM player
                     WHERE account_id = ?
                     LIMIT 1'
                );
                $stmt->execute([$accountId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!is_array($row)) {
                    $results[] = [
                        'server_id'   => $svId,
                        'server_name' => $svName,
                        'found'       => false,
                        'error'       => '',
                        'player'      => null,
                    ];
                    continue;
                }

                $inv = self::parseInventory((string) ($row['data_inventory'] ?? '[]'));
                $power = PlayerJsonParser::extractPower((string) ($row['data_point'] ?? '[]'));
                $totalPower = max($power, (int) ($row['total_power'] ?? 0));
                $bagItems = self::parseItemsPreview((string) ($row['items_bag'] ?? '[]'), 18);
                $bodyItems = self::parseItemsPreview((string) ($row['items_body'] ?? '[]'), 15);
                $luckyItems = self::parseItemsPreview((string) ($row['items_box_lucky_round'] ?? '[]'), 12);

                foreach (array_merge($bagItems['items'], $bodyItems['items'], $luckyItems['items']) as $it) {
                    $allItemIds[] = $it['item_id'];
                }

                $results[] = [
                    'server_id'   => $svId,
                    'server_name' => $svName,
                    'found'       => true,
                    'error'       => '',
                    'player'      => [
                        'id'              => (int) $row['id'],
                        'name'            => (string) ($row['name'] ?? ''),
                        'gender'          => (int) ($row['gender'] ?? 0),
                        'gender_label'    => PlayerJsonParser::genderLabel((int) ($row['gender'] ?? 0)),
                        'clan_id'         => (int) ($row['clan_id'] ?? -1),
                        'power'           => $power,
                        'total_power'     => $totalPower,
                        'gold'            => $inv['gold'],
                        'gem'             => $inv['gem'],
                        'ruby'            => $inv['ruby'],
                        'coupon'          => $inv['coupon'],
                        'bag_used'        => $bagItems['used'],
                        'bag_total'       => $bagItems['total'],
                        'bag_items'       => $bagItems['items'],
                        'body_items'      => $bodyItems['items'],
                        'lucky_count'     => $luckyItems['used'],
                        'lucky_items'     => $luckyItems['items'],
                        'first_login'     => (string) ($row['firstTimeLogin'] ?? ''),
                    ],
                ];
            } catch (Throwable $e) {
                Logger::warning("AdminAccountDetailRepository: lỗi đọc player server #{$svId}: " . $e->getMessage());
                $results[] = [
                    'server_id'   => $svId,
                    'server_name' => $svName,
                    'found'       => false,
                    'error'       => 'Không thể kết nối CSDL máy chủ này.',
                    'player'      => null,
                ];
            }
        }

        // Batch resolve item names & icons từ item_template (0 N+1 query)
        $itemMeta = self::resolveItemTemplates($allItemIds);
        foreach ($results as &$entry) {
            if (!is_array($entry['player'])) {
                continue;
            }
            foreach (['bag_items', 'body_items', 'lucky_items'] as $listKey) {
                foreach ($entry['player'][$listKey] as &$it) {
                    $iid = (int) $it['item_id'];
                    $it['name'] = $itemMeta[$iid]['name'] ?? ('Item #' . $iid);
                    $it['icon_id'] = $itemMeta[$iid]['icon_id'] ?? 0;
                }
                unset($it);
            }
        }
        unset($entry);

        return $results;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getRecentTransfers(int $accountId, int $limit = 10): array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT id, transaction_id, bank_name, amount, status, is_credited, description, created_at
                 FROM bank_transfers
                 WHERE account_id = ?
                 ORDER BY id DESC
                 LIMIT ?'
            );
            $stmt->bindValue(1, $accountId, PDO::PARAM_INT);
            $stmt->bindValue(2, max(1, min(50, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            Logger::warning('AdminAccountDetailRepository::getRecentTransfers error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getRecentExchanges(int $accountId, int $limit = 10): array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT id, package_id, package_name, vnd_spent, hong_ngoc_received, created_at
                 FROM vnd_exchange_logs
                 WHERE account_id = ?
                 ORDER BY id DESC
                 LIMIT ?'
            );
            $stmt->bindValue(1, $accountId, PDO::PARAM_INT);
            $stmt->bindValue(2, max(1, min(50, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            Logger::warning('AdminAccountDetailRepository::getRecentExchanges error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * @return array{gold: int, gem: int, ruby: int, coupon: int}
     */
    private static function parseInventory(string $raw): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['gold' => 0, 'gem' => 0, 'ruby' => 0, 'coupon' => 0];
        }

        return [
            'gold'   => max(0, (int) ($decoded[0] ?? 0)),
            'gem'    => max(0, (int) ($decoded[1] ?? 0)),
            'ruby'   => max(0, (int) ($decoded[2] ?? 0)),
            'coupon' => max(0, (int) ($decoded[3] ?? 0)),
        ];
    }

    /**
     * Parse các ô vật phẩm từ cột JSON (double-encoded JSON arrays).
     *
     * @return array{used: int, total: int, items: array<int, array{item_id: int, quantity: int, name: string, icon_id: int}>}
     */
    private static function parseItemsPreview(string $raw, int $maxPreview): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['used' => 0, 'total' => 0, 'items' => []];
        }

        $total = count($decoded);
        $used = 0;
        $items = [];

        foreach ($decoded as $slot) {
            $slotArr = is_string($slot) ? json_decode($slot, true) : $slot;
            if (!is_array($slotArr) || !isset($slotArr[0])) {
                continue;
            }
            $itemId = (int) $slotArr[0];
            if ($itemId < 0) {
                continue;
            }
            $used++;
            if (count($items) < $maxPreview) {
                $items[] = [
                    'item_id'  => $itemId,
                    'quantity' => max(1, (int) ($slotArr[1] ?? 1)),
                    'name'     => 'Item #' . $itemId,
                    'icon_id'  => 0,
                ];
            }
        }

        return ['used' => $used, 'total' => $total, 'items' => $items];
    }

    /**
     * @param array<int, int> $itemIds
     * @return array<int, array{name: string, icon_id: int}>
     */
    private static function resolveItemTemplates(array $itemIds): array
    {
        $unique = array_values(array_unique(array_filter($itemIds, static fn (int $id): bool => $id >= 0)));
        if ($unique === []) {
            return [];
        }

        try {
            $pdo = Database::getInstance();
            $ph = implode(',', array_fill(0, count($unique), '?'));
            $stmt = $pdo->prepare("SELECT id, NAME AS name, icon_id FROM item_template WHERE id IN ({$ph})");
            $stmt->execute($unique);
            $map = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $map[(int) $row['id']] = [
                    'name'    => (string) ($row['name'] ?? ''),
                    'icon_id' => (int) ($row['icon_id'] ?? 0),
                ];
            }
            return $map;
        } catch (Throwable $e) {
            Logger::warning('AdminAccountDetailRepository::resolveItemTemplates error: ' . $e->getMessage());
            return [];
        }
    }
}
