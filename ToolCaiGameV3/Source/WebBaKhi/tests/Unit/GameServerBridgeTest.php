<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\FileCache;
use App\Services\GameServerBridge;
use PHPUnit\Framework\TestCase;

final class GameServerBridgeTest extends TestCase
{
    private string $tempDir;
    private FileCache $cache;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/wbk_bridge_test_' . bin2hex(random_bytes(4));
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

    public function testSignRequestMatchesHmacSha256ContractWithJavaServer(): void
    {
        $ts = '1766450000';
        $body = '{"account_id":12,"vnd_delta":50000}';
        $secret = 'test_admin_secret_key_64_chars';

        $expected = hash_hmac('sha256', $ts . '.' . $body, $secret);
        $this->assertSame($expected, GameServerBridge::signRequest($ts, $body, $secret));
        $this->assertNotSame($expected, GameServerBridge::signRequest($ts, $body, 'wrong_secret'));

        // GET request dùng body rỗng
        $expectedGet = hash_hmac('sha256', $ts . '.', $secret);
        $this->assertSame($expectedGet, GameServerBridge::signRequest($ts, '', $secret));
    }

    public function testCircuitBreakerKeyAndLifecycle(): void
    {
        $key = GameServerBridge::circuitBreakerKey('127.0.0.1', 14446);
        $this->assertSame('bridge_down_127_0_0_1_14446', $key);

        $this->assertFalse(GameServerBridge::isCircuitOpen('127.0.0.1', 14446, $this->cache));

        GameServerBridge::tripCircuit('127.0.0.1', 14446, $this->cache, 15);
        $this->assertTrue(GameServerBridge::isCircuitOpen('127.0.0.1', 14446, $this->cache));
        $this->assertFalse(GameServerBridge::isCircuitOpen('127.0.0.1', 14447, $this->cache));

        GameServerBridge::resetCircuit('127.0.0.1', 14446, $this->cache);
        $this->assertFalse(GameServerBridge::isCircuitOpen('127.0.0.1', 14446, $this->cache));
    }
}
