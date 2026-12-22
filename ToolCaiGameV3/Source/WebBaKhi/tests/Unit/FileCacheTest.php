<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\FileCache;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class FileCacheTest extends TestCase
{
    private string $tempDir;
    private FileCache $cache;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/webbakhi_cache_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0755, true);
        $this->resetRuntimeCache();
        $this->cache = new FileCache($this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->resetRuntimeCache();
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*');
            if (is_array($files)) {
                foreach ($files as $file) {
                    if (is_file($file)) {
                        @unlink($file);
                    }
                }
            }
            @rmdir($this->tempDir);
        }
    }

    public function testSetGetAndForget(): void
    {
        $this->assertSame('fallback', $this->cache->get('missing_key', 'fallback'));

        $this->cache->set('sample', ['a' => 1, 'b' => 'test'], 60);
        $this->assertSame(['a' => 1, 'b' => 'test'], $this->cache->get('sample'));

        $this->resetRuntimeCache();
        $this->assertSame(['a' => 1, 'b' => 'test'], $this->cache->get('sample'));

        $this->cache->forget('sample');
        $this->assertNull($this->cache->get('sample'));
    }

    public function testExpiredEntryReturnsDefault(): void
    {
        $file = $this->tempDir . '/expired_item.json';
        file_put_contents($file, json_encode([
            'expires_at' => time() - 10,
            'value' => 'old_value',
        ]));

        $this->assertSame('default_val', $this->cache->get('expired_item', 'default_val'));
    }

    public function testRememberCachesValueAtomically(): void
    {
        $calls = 0;
        $callback = static function () use (&$calls): string {
            $calls++;
            return 'computed_' . $calls;
        };

        $first = $this->cache->remember('rem_key', 60, $callback);
        $second = $this->cache->remember('rem_key', 60, $callback);

        $this->assertSame('computed_1', $first);
        $this->assertSame('computed_1', $second);
        $this->assertSame(1, $calls);
        $this->assertFileExists($this->tempDir . '/rem_key.json');
    }

    public function testRememberServesStaleValueWhenLockIsHeld(): void
    {
        $key = 'stale_key';
        $dataFile = $this->tempDir . '/' . $key . '.json';
        $lockFile = $dataFile . '.lock';

        file_put_contents($dataFile, json_encode([
            'expires_at' => time() - 5,
            'value' => 'stale_data',
        ]));

        $fp = fopen($lockFile, 'cb');
        $this->assertIsResource($fp);
        $this->assertTrue(flock($fp, LOCK_EX | LOCK_NB));

        try {
            $calls = 0;
            $result = $this->cache->remember($key, 60, static function () use (&$calls): string {
                $calls++;
                return 'fresh_data';
            });

            $this->assertSame('stale_data', $result);
            $this->assertSame(0, $calls);
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public function testCleanupExpiredDeletesExpiredAndOrphanFiles(): void
    {
        $oldTs = time() - 7200;

        $expiredData = $this->tempDir . '/exp_key.json';
        $expiredLock = $expiredData . '.lock';
        file_put_contents($expiredData, json_encode(['expires_at' => time() - 5, 'value' => 'v']));
        file_put_contents($expiredLock, '');

        $freshData = $this->tempDir . '/fresh_key.json';
        $freshLock = $freshData . '.lock';
        file_put_contents($freshData, json_encode(['expires_at' => time() + 300, 'value' => 'v']));
        file_put_contents($freshLock, '');

        $orphanLock = $this->tempDir . '/orphan_key.json.lock';
        file_put_contents($orphanLock, '');
        touch($orphanLock, $oldTs);

        $orphanTmp = $this->tempDir . '/stale_write.tmp';
        file_put_contents($orphanTmp, 'partial');
        touch($orphanTmp, $oldTs);

        $recentTmp = $this->tempDir . '/active_write.tmp';
        file_put_contents($recentTmp, 'partial');

        $stats = $this->cache->cleanupExpired(5000);

        $this->assertGreaterThanOrEqual(5, $stats['scanned']);
        $this->assertSame(3, $stats['deleted']);
        $this->assertFileDoesNotExist($expiredData);
        $this->assertFileDoesNotExist($expiredLock);
        $this->assertFileDoesNotExist($orphanLock);
        $this->assertFileDoesNotExist($orphanTmp);
        $this->assertFileExists($freshData);
        $this->assertFileExists($freshLock);
        $this->assertFileExists($recentTmp);
    }

    private function resetRuntimeCache(): void
    {
        $prop = new ReflectionProperty(FileCache::class, 'runtimeCache');
        $prop->setAccessible(true);
        $prop->setValue(null, []);
    }
}
