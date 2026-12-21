<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\TopupService;
use PHPUnit\Framework\TestCase;

final class TopupServiceTest extends TestCase
{
    private string|false $originalToken;

    protected function setUp(): void
    {
        $this->originalToken = getenv('SEPAY_WEBHOOK_TOKEN');
    }

    protected function tearDown(): void
    {
        if ($this->originalToken === false) {
            putenv('SEPAY_WEBHOOK_TOKEN');
            unset($_ENV['SEPAY_WEBHOOK_TOKEN'], $_SERVER['SEPAY_WEBHOOK_TOKEN']);
        } else {
            putenv('SEPAY_WEBHOOK_TOKEN=' . $this->originalToken);
            $_ENV['SEPAY_WEBHOOK_TOKEN'] = $this->originalToken;
            $_SERVER['SEPAY_WEBHOOK_TOKEN'] = $this->originalToken;
        }
    }

    public function testVerifySepayAuth(): void
    {
        putenv('SEPAY_WEBHOOK_TOKEN');
        unset($_ENV['SEPAY_WEBHOOK_TOKEN'], $_SERVER['SEPAY_WEBHOOK_TOKEN']);
        $this->assertFalse(TopupService::verifySepayAuth('Apikey test123'));

        putenv('SEPAY_WEBHOOK_TOKEN=super-secret-token-xyz');
        $_ENV['SEPAY_WEBHOOK_TOKEN'] = 'super-secret-token-xyz';
        $_SERVER['SEPAY_WEBHOOK_TOKEN'] = 'super-secret-token-xyz';

        $this->assertTrue(TopupService::verifySepayAuth('Apikey super-secret-token-xyz'));
        $this->assertTrue(TopupService::verifySepayAuth('apikey super-secret-token-xyz'));
        $this->assertTrue(TopupService::verifySepayAuth('  APIKEY   super-secret-token-xyz  '));
        $this->assertFalse(TopupService::verifySepayAuth('Bearer super-secret-token-xyz'));
        $this->assertFalse(TopupService::verifySepayAuth('Apikey wrong-token'));
        $this->assertFalse(TopupService::verifySepayAuth(null));
        $this->assertFalse(TopupService::verifySepayAuth(''));
    }

    public function testParseAccountIdFromContent(): void
    {
        $this->assertSame(123, TopupService::parseAccountIdFromContent('NROBK123', 'NROBK'));
        $this->assertSame(456, TopupService::parseAccountIdFromContent('Chuyen tien nrobk 456 FT241234', 'NROBK'));
        $this->assertSame(789, TopupService::parseAccountIdFromContent('MBVCB.12345.NROBK-789.CT tu ABC', 'NROBK'));
        $this->assertSame(42, TopupService::parseAccountIdFromContent('abc_NROBK_42xyz', 'NROBK'));
        $this->assertSame(15, TopupService::parseAccountIdFromContent('NAPGAME: 15', 'napgame'));
        $this->assertNull(TopupService::parseAccountIdFromContent('Chuyen tien an trua', 'NROBK'));
        $this->assertNull(TopupService::parseAccountIdFromContent('NROBK0', 'NROBK'));
    }

    public function testCalculateExchangeHongNgoc(): void
    {
        $this->assertSame(3000, TopupService::calculateExchangeHongNgoc(3000, 0));
        $this->assertSame(3600, TopupService::calculateExchangeHongNgoc(3000, 20));
        $this->assertSame(1125, TopupService::calculateExchangeHongNgoc(1005, 12));
        $this->assertSame(333, TopupService::calculateExchangeHongNgoc(333, -10));
        $this->assertSame(0, TopupService::calculateExchangeHongNgoc(-500, 50));
        $this->assertSame(115, TopupService::calculateExchangeHongNgoc(100, 15));
    }

    public function testBuildVietQrUrlAndBankCodeMapping(): void
    {
        $this->assertSame('MB', TopupService::resolveVietQrBankCode('MB Bank'));
        $this->assertSame('VCB', TopupService::resolveVietQrBankCode('Vietcombank'));
        $this->assertSame('ICB', TopupService::resolveVietQrBankCode('VietinBank'));
        $this->assertSame('TCB', TopupService::resolveVietQrBankCode('Techcombank'));
        $this->assertSame('VBA', TopupService::resolveVietQrBankCode('Agribank'));

        $url = TopupService::buildVietQrUrl('MB Bank', '0123 456 789', 'NGUYEN VAN A', 50000, 'NROBK123', 'compact2');
        $this->assertStringStartsWith('https://img.vietqr.io/image/MB-0123456789-compact2.png?', $url);
        $this->assertStringContainsString('amount=50000', $url);
        $this->assertStringContainsString('addInfo=NROBK123', $url);
        $this->assertStringContainsString('accountName=NGUYEN%20VAN%20A', $url);

        $invalidTpl = TopupService::buildVietQrUrl('VCB', '999999', '', 20000, 'NROBK5', 'unknown');
        $this->assertStringStartsWith('https://img.vietqr.io/image/VCB-999999-compact2.png?', $invalidTpl);
        $this->assertSame('', TopupService::buildVietQrUrl('VCB', '', 'OWNER', 20000, 'NROBK5'));
    }
}
