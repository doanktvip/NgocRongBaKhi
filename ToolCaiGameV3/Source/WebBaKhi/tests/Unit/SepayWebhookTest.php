<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\TopupService;
use PHPUnit\Framework\TestCase;

final class SepayWebhookTest extends TestCase
{
    public function testOutgoingTransferIsIgnored(): void
    {
        $res = TopupService::processWebhookPayload([
            'id'             => 1001,
            'gateway'        => 'MBBank',
            'transferType'   => 'out',
            'transferAmount' => 50000,
            'referenceCode'  => 'FT2612230001',
            'content'        => 'NROBK1 chuyen tien',
        ]);

        $this->assertTrue($res['ok']);
        $this->assertSame('ignored_outgoing', $res['action']);
    }

    public function testBelowMinAmountIsIgnored(): void
    {
        $res = TopupService::processWebhookPayload([
            'id'             => 1002,
            'gateway'        => 'MBBank',
            'transferType'   => 'in',
            'transferAmount' => 500,
            'referenceCode'  => 'FT2612230002',
            'content'        => 'NROBK1',
        ]);

        $this->assertTrue($res['ok']);
        $this->assertSame('below_min_amount', $res['action']);
    }

    public function testMissingTransactionIdReturnsMissingTxIdAction(): void
    {
        $res = TopupService::processWebhookPayload([
            'gateway'        => 'MBBank',
            'transferType'   => 'in',
            'transferAmount' => 50000,
            'content'        => 'NROBK1',
        ]);

        $this->assertTrue($res['ok']);
        $this->assertSame('missing_tx_id', $res['action']);
    }

    public function testUnmatchedContentReturnsUnmatchedAction(): void
    {
        $res = TopupService::processWebhookPayload([
            'id'             => 1003,
            'gateway'        => 'MBBank',
            'transferType'   => 'in',
            'transferAmount' => 50000,
            'referenceCode'  => 'FT2612230003',
            'content'        => 'Thanh toan tien an trua',
        ]);

        $this->assertTrue($res['ok']);
        $this->assertSame('unmatched_content', $res['action']);
    }
}
