<?php
namespace App\Controllers\Admin;

use App\Core\View;
use App\Core\Database;
use App\Models\ItemTemplate;
use App\Models\Player;

class ItemController {
    public function index(): void {
        $itemId = isset($_GET['item_id']) && is_numeric($_GET['item_id']) ? (int)$_GET['item_id'] : null;
        $keyword = trim($_GET['q'] ?? '');

        // Gợi ý danh sách item tìm kiếm
        $suggestItems = [];
        if (!empty($keyword)) {
            $suggestItems = ItemTemplate::search($keyword, 15);
        }

        $itemInfo = null;
        $holders = [];
        $totalQuantity = 0;

        if ($itemId !== null && $itemId >= 0) {
            $itemInfo = ItemTemplate::findById($itemId);

            if ($itemInfo) {
                // Quét dữ liệu người chơi sở hữu item này trên toàn server (chuẩn thuật toán AWN CheckData)
                $sql = "SELECT id, account_id, name, items_bag, items_body, items_box, pet FROM player";
                $players = Database::fetchAll($sql);

                foreach ($players as $p) {
                    $totalInPlayer = 0;
                    $locations = [];

                    // 1. Kiểm tra trong túi đồ (items_bag)
                    $bag = json_decode($p['items_bag'] ?? '[]', true) ?: [];
                    foreach ($bag as $slot) {
                        if (is_string($slot)) $slot = json_decode($slot, true);
                        if (is_array($slot) && ($slot[0] ?? -1) === $itemId) {
                            $qty = max(1, (int)($slot[1] ?? 1));
                            $totalInPlayer += $qty;
                            $locations[] = "Hành trang (x{$qty})";
                        }
                    }

                    // 2. Kiểm tra trên người (items_body)
                    $body = json_decode($p['items_body'] ?? '[]', true) ?: [];
                    foreach ($body as $slot) {
                        if (is_string($slot)) $slot = json_decode($slot, true);
                        if (is_array($slot) && ($slot[0] ?? -1) === $itemId) {
                            $qty = max(1, (int)($slot[1] ?? 1));
                            $totalInPlayer += $qty;
                            $locations[] = "Đang mặc (x{$qty})";
                        }
                    }

                    // 3. Kiểm tra trong rương (items_box)
                    $box = json_decode($p['items_box'] ?? '[]', true) ?: [];
                    foreach ($box as $slot) {
                        if (is_string($slot)) $slot = json_decode($slot, true);
                        if (is_array($slot) && ($slot[0] ?? -1) === $itemId) {
                            $qty = max(1, (int)($slot[1] ?? 1));
                            $totalInPlayer += $qty;
                            $locations[] = "Rương đồ (x{$qty})";
                        }
                    }

                    if ($totalInPlayer > 0) {
                        $totalQuantity += $totalInPlayer;
                        $holders[] = [
                            'player_id'  => $p['id'],
                            'account_id' => $p['account_id'],
                            'name'       => $p['name'],
                            'quantity'   => $totalInPlayer,
                            'locations'  => implode(', ', $locations),
                            'is_online'  => Player::isOnline($p['id']),
                        ];
                    }
                }

                // Sắp xếp người ôm nhiều nhất lên đầu
                usort($holders, fn($a, $b) => $b['quantity'] <=> $a['quantity']);
            }
        }

        View::render('admin.items', [
            'title'         => 'Soi Vật Phẩm & Chống Bug Dup - NRO Ba Khi',
            'itemId'        => $itemId,
            'keyword'       => $keyword,
            'suggestItems'  => $suggestItems,
            'itemInfo'      => $itemInfo,
            'holders'       => $holders,
            'totalQuantity' => $totalQuantity,
        ], 'admin');
    }
}
