<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\AuthController;
use App\Core\Request;
use App\Repositories\Admin\AdminTransferRepository;
use App\Services\TopupService;
use PHPUnit\Framework\TestCase;

final class SecurityFixesTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $origServer = [];
    private string|false $origTrustProxy;
    private string|false $origTrustedProxies;

    protected function setUp(): void
    {
        $this->origServer = $_SERVER;
        $this->origTrustProxy = getenv('TRUST_PROXY');
        $this->origTrustedProxies = getenv('TRUSTED_PROXIES');
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->origServer;
        $this->restoreEnv('TRUST_PROXY', $this->origTrustProxy);
        $this->restoreEnv('TRUSTED_PROXIES', $this->origTrustedProxies);
    }

    public function testRequestIpDoesNotTrustArbitraryProxyWhenTrustedProxiesIsEmpty(): void
    {
        $this->setEnv('TRUST_PROXY', 'true');
        $this->setEnv('TRUSTED_PROXIES', '');

        // Remote IP không thuộc loopback -> tuyệt đối KHÔNG tin X-Forwarded-For / CF-Connecting-IP
        $_SERVER['REMOTE_ADDR'] = '203.0.113.50';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4';
        $_SERVER['HTTP_CF_CONNECTING_IP'] = '5.6.7.8';
        $this->assertSame('203.0.113.50', Request::ip());

        // Loopback (127.0.0.1 / ::1) mặc định được tin cậy khi TRUSTED_PROXIES rỗng
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        unset($_SERVER['HTTP_CF_CONNECTING_IP']);
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.7, 10.0.0.1';
        $this->assertSame('198.51.100.7', Request::ip());

        $_SERVER['REMOTE_ADDR'] = '::1';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.9';
        $this->assertSame('198.51.100.9', Request::ip());

        // Khi khai báo rõ TRUSTED_PROXIES -> chỉ tin IP trong danh sách đó
        $this->setEnv('TRUSTED_PROXIES', '10.0.0.5');
        $_SERVER['REMOTE_ADDR'] = '10.0.0.5';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.12';
        $this->assertSame('198.51.100.12', Request::ip());

        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $this->assertSame('127.0.0.1', Request::ip());
    }

    public function testSanitizeRedirectBlocksBackslashAndControlCharacters(): void
    {
        $this->assertSame('/forum', AuthController::sanitizeRedirect('/forum'));
        $this->assertSame('/account?tab=1#sec', AuthController::sanitizeRedirect('  /account?tab=1#sec  '));

        $this->assertNull(AuthController::sanitizeRedirect(''));
        $this->assertNull(AuthController::sanitizeRedirect('//evil.com'));
        $this->assertNull(AuthController::sanitizeRedirect('/\\evil.com'));
        $this->assertNull(AuthController::sanitizeRedirect('\\evil.com'));
        $this->assertNull(AuthController::sanitizeRedirect('/forum\\..\\admin'));
        $this->assertNull(AuthController::sanitizeRedirect('https://evil.com'));
        $this->assertNull(AuthController::sanitizeRedirect("/forum\r\nSet-Cookie: x=1"));
        $this->assertNull(AuthController::sanitizeRedirect("/forum\x00evil"));
        $this->assertNull(AuthController::sanitizeRedirect("/forum\x1Ftest"));
    }

    public function testOnlineTransferSyncPreventsDoubleCreditAndHandlesTimeoutSafely(): void
    {
        $this->assertSame('transfer_99', AdminTransferRepository::buildSyncIdempotencyKey(99));

        // 1. Luồng tranh chấp: claim thất bại -> KHÔNG gọi Java Bridge
        $bridgeCalled = false;
        $resClaimFail = TopupService::syncOnlineTransfer(
            99,
            12,
            1,
            50000,
            'FT99',
            static fn (int $id): bool => false,
            static function () use (&$bridgeCalled): array {
                $bridgeCalled = true;
                return ['synced' => true, 'message' => 'OK', 'data' => []];
            },
            static fn (int $id): string => 'ok',
            static fn (int $id): bool => true
        );
        $this->assertFalse($bridgeCalled);
        $this->assertSame('already_claiming', $resClaimFail['action']);

        // 2. Claim thành công + Java OK -> gửi đúng idempotency_key và chốt markApproved
        $capturedPayload = [];
        $markedId = 0;
        $resOk = TopupService::syncOnlineTransfer(
            101,
            12,
            1,
            50000,
            'FT101',
            static fn (int $id): bool => true,
            static function (int $sv, string $ep, array $payload) use (&$capturedPayload): array {
                $capturedPayload = $payload;
                return ['synced' => true, 'message' => 'ACCOUNT_SYNCED', 'data' => [], 'uncertain' => false];
            },
            static function (int $id) use (&$markedId): string {
                $markedId = $id;
                return 'ok';
            },
            static fn (int $id): bool => true
        );
        $this->assertSame('credited_live', $resOk['action']);
        $this->assertSame('transfer_101', $capturedPayload['idempotency_key'] ?? null);
        $this->assertSame(101, $markedId);

        // 3. Lỗi kết nối TCP (uncertain = false) -> nhả claim về status = 0
        $releasedId = 0;
        $resConnectFail = TopupService::syncOnlineTransfer(
            102,
            12,
            1,
            50000,
            'FT102',
            static fn (int $id): bool => true,
            static fn (): array => ['synced' => false, 'message' => 'Connection refused', 'data' => [], 'uncertain' => false],
            static fn (int $id): string => 'ok',
            static function (int $id) use (&$releasedId): bool {
                $releasedId = $id;
                return true;
            }
        );
        $this->assertSame('pending_manual', $resConnectFail['action']);
        $this->assertSame(102, $releasedId);

        // 4. Lỗi timeout không chắc chắn (uncertain = true) -> GIỮ status = 2, KHÔNG nhả claim
        $releasedOnTimeout = false;
        $resTimeout = TopupService::syncOnlineTransfer(
            103,
            12,
            1,
            50000,
            'FT103',
            static fn (int $id): bool => true,
            static fn (): array => ['synced' => false, 'message' => 'Operation timed out', 'data' => [], 'uncertain' => true],
            static fn (int $id): string => 'ok',
            static function () use (&$releasedOnTimeout): bool {
                $releasedOnTimeout = true;
                return true;
            }
        );
        $this->assertSame('syncing_uncertain', $resTimeout['action']);
        $this->assertFalse($releasedOnTimeout);
    }

    private function setEnv(string $key, string $val): void
    {
        putenv($key . '=' . $val);
        $_ENV[$key] = $val;
        $_SERVER[$key] = $val;
    }

    private function restoreEnv(string $key, string|false $orig): void
    {
        if ($orig === false) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        } else {
            putenv($key . '=' . $orig);
            $_ENV[$key] = $orig;
            $_SERVER[$key] = $orig;
        }
    }
}
