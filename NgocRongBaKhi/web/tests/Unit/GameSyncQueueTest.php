<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\FileCache;
use App\Services\Admin\GameSyncQueue;
use PHPUnit\Framework\TestCase;

final class GameSyncQueueTest extends TestCase
{
    private string $tempDir;
    private FileCache $cache;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/wbk_sync_queue_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0777, true);
        $this->cache = new FileCache($this->tempDir);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = scandir($this->tempDir);
            if (is_array($files)) {
                foreach ($files as $f) {
                    if ($f === '.' || $f === '..') {
                        continue;
                    }
                    @unlink($this->tempDir . '/' . $f);
                }
            }
            @rmdir($this->tempDir);
        }
    }

    public function testMarkDirtyOrdersModulesByDependencyAndCountsChanges(): void
    {
        GameSyncQueue::markDirty('shops', 'admin_a', ['shop_id' => 1], $this->cache);
        GameSyncQueue::markDirty('items', 'admin_b', ['item_id' => 457], $this->cache);
        GameSyncQueue::markDirty('item_options', 'admin_c', [], $this->cache);
        GameSyncQueue::markDirty('shops', 'admin_d', ['shop_id' => 2], $this->cache);
        GameSyncQueue::markDirty('invalid_module_xyz', 'admin_e', [], $this->cache);

        $pending = GameSyncQueue::getPending($this->cache);
        $this->assertCount(3, $pending);
        $this->assertSame(['item_options', 'items', 'shops'], array_column($pending, 'module'));
        $this->assertSame(1, $pending[0]['changes']);
        $this->assertSame(1, $pending[1]['changes']);
        $this->assertSame(2, $pending[2]['changes']);
        $this->assertSame('admin_d', $pending[2]['admin']);
        $this->assertSame(['bump_vs_item' => true], $pending[1]['payload']);

        $this->assertSame(3, GameSyncQueue::countPending($this->cache));
        $queue = new GameSyncQueue($this->cache);
        $this->assertSame(3, $queue->instanceCountPending());
    }

    public function testClearPartiallyRemovesSucceededModulesAndKeepsRemaining(): void
    {
        GameSyncQueue::markDirty('bosses', 'admin', [], $this->cache);
        GameSyncQueue::markDirty('npcs', 'admin', [], $this->cache);
        GameSyncQueue::markDirty('mob_drops', 'admin', [], $this->cache);

        GameSyncQueue::clear(['bosses', 'npcs'], $this->cache);
        $remaining = GameSyncQueue::getPending($this->cache);
        $this->assertCount(1, $remaining);
        $this->assertSame('mob_drops', $remaining[0]['module']);

        GameSyncQueue::clear(['mob_drops'], $this->cache);
        $this->assertSame(0, GameSyncQueue::countPending($this->cache));
        $this->assertSame([], GameSyncQueue::getPending($this->cache));
    }

    public function testOrderedModulesSortsAndDeduplicatesCanonicalKeys(): void
    {
        $ordered = GameSyncQueue::orderedModules([
            'mob_drops',
            'shops',
            'unknown_key',
            'items',
            'item_options',
            'shops',
        ]);

        $this->assertSame(['item_options', 'items', 'shops', 'mob_drops'], $ordered);
    }

    public function testFileLockPreventsLostUpdatesAcrossSeparateCacheInstances(): void
    {
        $cacheA = new FileCache($this->tempDir);
        $cacheB = new FileCache($this->tempDir);

        // Cache A đọc trước (nạp vào runtime cache), sau đó Cache B ghi module khác
        GameSyncQueue::markDirty('items', 'admin_a', [], $cacheA);
        $this->assertSame(1, GameSyncQueue::countPending($cacheA));

        GameSyncQueue::markDirty('bosses', 'admin_b', [], $cacheB);

        // Cache A ghi tiếp module thứ 3: nhờ flock + clearRuntimeEntry phải giữ nguyên 'bosses' của admin_b
        GameSyncQueue::markDirty('npcs', 'admin_a', [], $cacheA);

        $cacheFresh = new FileCache($this->tempDir);
        $modules = array_column(GameSyncQueue::getPending($cacheFresh), 'module');
        $this->assertSame(['items', 'bosses', 'npcs'], $modules);
        $this->assertFileExists($this->tempDir . '/admin_game_sync_pending.queue.lock');

        // Xóa chọn lọc từ cacheB không làm mất dữ liệu của cacheA
        GameSyncQueue::clear(['bosses'], $cacheB);
        $afterClear = array_column(GameSyncQueue::getPending(new FileCache($this->tempDir)), 'module');
        $this->assertSame(['items', 'npcs'], $afterClear);
    }
}
