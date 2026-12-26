<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\RateLimiter;
use PHPUnit\Framework\TestCase;

final class RateLimiterTest extends TestCase
{
    private string $tempDir;
    private RateLimiter $limiter;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/wbk_ratelimit_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0777, true);
        $this->limiter = new RateLimiter($this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->removeDirRecursive($this->tempDir);
    }

    public function testAttemptEnforcesLimitAndClearsProperly(): void
    {
        $key = 'unit_test_login_user_42';

        $r1 = $this->limiter->attempt($key, 3, 60);
        $this->assertTrue($r1['allowed']);
        $this->assertSame(2, $r1['remaining']);
        $this->assertSame(0, $r1['retry_after']);

        $r2 = $this->limiter->attempt($key, 3, 60);
        $this->assertTrue($r2['allowed']);
        $this->assertSame(1, $r2['remaining']);

        $r3 = $this->limiter->attempt($key, 3, 60);
        $this->assertTrue($r3['allowed']);
        $this->assertSame(0, $r3['remaining']);

        $r4 = $this->limiter->attempt($key, 3, 60);
        $this->assertFalse($r4['allowed']);
        $this->assertSame(0, $r4['remaining']);
        $this->assertGreaterThan(0, $r4['retry_after']);
        $this->assertLessThanOrEqual(60, $r4['retry_after']);

        // Key khác không bị ảnh hưởng
        $other = $this->limiter->attempt('unit_test_other_key', 3, 60);
        $this->assertTrue($other['allowed']);

        // Clear xong cho phép lại ngay
        $this->limiter->clear($key);
        $afterClear = $this->limiter->attempt($key, 3, 60);
        $this->assertTrue($afterClear['allowed']);
        $this->assertSame(2, $afterClear['remaining']);
    }

    public function testCleanupExpiredDeletesOnlyOldFiles(): void
    {
        $this->limiter->attempt('fresh_key', 5, 60);
        $this->limiter->attempt('stale_key', 5, 60);

        $staleHash = hash('sha256', 'stale_key');
        $stalePath = $this->tempDir . '/' . substr($staleHash, 0, 2) . '/' . $staleHash . '.json';
        $this->assertFileExists($stalePath);

        // Đặt mtime lùi về 2 giờ trước
        touch($stalePath, time() - 7200);

        $deleted = $this->limiter->cleanupExpired(3600, 100);
        $this->assertSame(1, $deleted);
        $this->assertFileDoesNotExist($stalePath);

        $freshHash = hash('sha256', 'fresh_key');
        $freshPath = $this->tempDir . '/' . substr($freshHash, 0, 2) . '/' . $freshHash . '.json';
        $this->assertFileExists($freshPath);
    }

    private function removeDirRecursive(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $entries = scandir($dir);
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $path = $dir . '/' . $entry;
                if (is_dir($path)) {
                    $this->removeDirRecursive($path);
                } else {
                    @unlink($path);
                }
            }
        }
        @rmdir($dir);
    }
}
