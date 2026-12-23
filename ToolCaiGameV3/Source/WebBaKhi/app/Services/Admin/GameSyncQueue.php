<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Core\FileCache;
use App\Services\GameServerBridge;

/**
 * Hàng đợi đồng bộ dữ liệu Game thủ công (Pending Sync Queue).
 * Lưu tập module đã thay đổi qua FileCache (ghi atomic) theo đúng thứ tự phụ thuộc.
 */
class GameSyncQueue
{
    private const CACHE_KEY = 'admin_game_sync_pending';

    /**
     * Danh sách module theo đúng thứ tự phụ thuộc khi đẩy reload sang Java Server:
     * item_options -> items (bump_vs_item) -> shops -> các module còn lại.
     *
     * @var array<string, array{label: string, endpoint: string, payload: array<string, mixed>, description: string}>
     */
    public const MODULES = [
        'item_options' => [
            'label'       => 'Chỉ số vật phẩm (Item Options)',
            'endpoint'    => '/api/admin/reload/item-options',
            'payload'     => [],
            'description' => 'item_option_template và item_template_option',
        ],
        'items' => [
            'label'       => 'Vật phẩm (Items)',
            'endpoint'    => '/api/admin/reload/items',
            'payload'     => ['bump_vs_item' => true],
            'description' => 'item_template (tự động tăng vs_item để client nạp lại)',
        ],
        'shops' => [
            'label'       => 'Cửa hàng (Shops)',
            'endpoint'    => '/api/admin/reload/shops',
            'payload'     => [],
            'description' => 'shop, tab_shop và item_shop',
        ],
        'giftcodes' => [
            'label'       => 'Giftcode',
            'endpoint'    => '/api/admin/reload/giftcodes',
            'payload'     => [],
            'description' => 'Danh sách mã quà tặng và số lượt còn lại',
        ],
        'recipes' => [
            'label'       => 'Công thức ghép (Recipes)',
            'endpoint'    => '/api/admin/reload/recipes',
            'payload'     => [],
            'description' => 'combine_recipes và combine_recipe_tiers',
        ],
        'tasks' => [
            'label'       => 'Nhiệm vụ (Tasks)',
            'endpoint'    => '/api/admin/reload/tasks',
            'payload'     => [],
            'description' => 'task_main_template, bước con và phần thưởng',
        ],
        'events' => [
            'label'       => 'Sự kiện (Events)',
            'endpoint'    => '/api/admin/reload/events',
            'payload'     => [],
            'description' => 'Trạng thái bật/tắt sự kiện trong game',
        ],
        'notifies' => [
            'label'       => 'Thông báo định kỳ (Notifies)',
            'endpoint'    => '/api/admin/reload/notifies',
            'payload'     => [],
            'description' => 'Danh sách thông báo chạy trong game',
        ],
        'bosses' => [
            'label'       => 'Boss và Rớt đồ Boss',
            'endpoint'    => '/api/admin/reload/bosses',
            'payload'     => [],
            'description' => 'boss_template và boss_drop_template',
        ],
        'npcs' => [
            'label'       => 'NPC và Vị trí NPC',
            'endpoint'    => '/api/admin/reload/npcs',
            'payload'     => [],
            'description' => 'npc_template và cấu hình sự kiện map_npcs',
        ],
        'mob_drops' => [
            'label'       => 'Rớt đồ quái và Map',
            'endpoint'    => '/api/admin/reload/mob-drops',
            'payload'     => [],
            'description' => 'mob_drop_template và cấu hình quái trên bản đồ',
        ],
    ];

    private ?FileCache $cache;

    public function __construct(?FileCache $cache = null)
    {
        $this->cache = $cache;
    }

    public static function isAutoSyncEnabled(): bool
    {
        return filter_var(config('game_bridge.auto_sync_data', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param array<string, mixed> $meta
     */
    public static function markDirty(string $module, string $adminUsername, array $meta = [], ?FileCache $cache = null): void
    {
        if (!isset(self::MODULES[$module])) {
            return;
        }

        $store = $cache ?? new FileCache();
        self::withQueueLock($store, static function () use ($store, $module, $adminUsername, $meta): void {
            $raw = $store->get(self::CACHE_KEY, []);
            $map = is_array($raw) ? $raw : [];

            $prev = isset($map[$module]) && is_array($map[$module]) ? $map[$module] : [];
            $changes = (int) ($prev['changes'] ?? 0) + 1;

            $map[$module] = [
                'module'     => $module,
                'updated_at' => date('Y-m-d H:i:s'),
                'admin'      => $adminUsername !== '' ? $adminUsername : 'Admin',
                'changes'    => $changes,
                'meta'       => $meta,
            ];

            $store->set(self::CACHE_KEY, $map, 0);
        });
    }

    /**
     * Trả về danh sách module đang chờ đồng bộ, đã sắp xếp đúng thứ tự phụ thuộc.
     *
     * @return array<int, array{
     *     module: string,
     *     label: string,
     *     endpoint: string,
     *     payload: array<string, mixed>,
     *     description: string,
     *     updated_at: string,
     *     admin: string,
     *     changes: int,
     *     meta: array<string, mixed>
     * }>
     */
    public static function getPending(?FileCache $cache = null): array
    {
        $store = $cache ?? new FileCache();
        $raw = $store->get(self::CACHE_KEY, []);
        if (!is_array($raw) || empty($raw)) {
            return [];
        }

        $ordered = [];
        foreach (self::MODULES as $key => $def) {
            if (!isset($raw[$key]) || !is_array($raw[$key])) {
                continue;
            }
            $item = $raw[$key];
            $ordered[] = [
                'module'      => $key,
                'label'       => $def['label'],
                'endpoint'    => $def['endpoint'],
                'payload'     => $def['payload'],
                'description' => $def['description'],
                'updated_at'  => (string) ($item['updated_at'] ?? ''),
                'admin'       => (string) ($item['admin'] ?? 'Admin'),
                'changes'     => max(1, (int) ($item['changes'] ?? 1)),
                'meta'        => is_array($item['meta'] ?? null) ? $item['meta'] : [],
            ];
        }

        return $ordered;
    }

    /**
     * @param array<int, string> $modules
     */
    public static function clear(array $modules, ?FileCache $cache = null): void
    {
        if (empty($modules)) {
            return;
        }

        $store = $cache ?? new FileCache();
        self::withQueueLock($store, static function () use ($store, $modules): void {
            $raw = $store->get(self::CACHE_KEY, []);
            if (!is_array($raw) || empty($raw)) {
                return;
            }

            foreach ($modules as $mod) {
                unset($raw[$mod]);
            }

            if (empty($raw)) {
                $store->forget(self::CACHE_KEY);
                return;
            }

            $store->set(self::CACHE_KEY, $raw, 0);
        });
    }

    /**
     * Khóa độc quyền trên file .lock riêng để chống Lost Update khi nhiều Admin thao tác đồng thời.
     */
    private static function withQueueLock(FileCache $store, callable $fn): void
    {
        $dir = $store->getDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $lockPath = $dir . '/' . self::CACHE_KEY . '.queue.lock';
        $fp = @fopen($lockPath, 'cb');
        if ($fp === false) {
            $store->clearRuntimeEntry(self::CACHE_KEY);
            $fn();
            return;
        }

        try {
            flock($fp, LOCK_EX);
            // Xóa bộ đệm RAM trước khi đọc để luôn lấy trạng thái mới nhất từ đĩa
            $store->clearRuntimeEntry(self::CACHE_KEY);
            $fn();
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public static function countPending(?FileCache $cache = null): int
    {
        return count(self::getPending($cache));
    }

    /**
     * Sắp xếp danh sách module theo đúng thứ tự phụ thuộc chuẩn.
     *
     * @param array<int, string> $modules
     * @return array<int, string>
     */
    public static function orderedModules(array $modules): array
    {
        $lookup = array_flip($modules);
        $ordered = [];
        foreach (array_keys(self::MODULES) as $key) {
            if (isset($lookup[$key])) {
                $ordered[] = $key;
            }
        }
        return $ordered;
    }

    /**
     * Nếu `auto_sync_data = true` thì đồng bộ tức thời sang tất cả máy chủ;
     * ngược lại đưa vào hàng đợi chờ Admin bấm nút Đồng bộ Game.
     *
     * @param array<string, mixed> $payloadOverride
     * @param array<string, mixed> $meta
     * @return array{synced: bool, queued: bool, message: string}
     */
    public static function syncOrQueue(
        string $module,
        string $adminUsername,
        array $payloadOverride = [],
        array $meta = []
    ): array {
        if (!isset(self::MODULES[$module])) {
            return ['synced' => false, 'queued' => false, 'message' => 'Module đồng bộ không hợp lệ.'];
        }

        if (self::isAutoSyncEnabled()) {
            $def = self::MODULES[$module];
            $payload = !empty($payloadOverride) ? $payloadOverride : $def['payload'];
            $res = GameServerBridge::broadcastAllActiveServers($def['endpoint'], $payload);
            return [
                'synced'  => $res['synced'],
                'queued'  => false,
                'message' => $res['message'],
            ];
        }

        self::markDirty($module, $adminUsername, $meta);

        return [
            'synced'  => false,
            'queued'  => true,
            'message' => 'Đã lưu DB — đang chờ bấm nút Đồng bộ Game',
        ];
    }

    public function instanceCountPending(): int
    {
        return self::countPending($this->cache);
    }
}
