<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Admin\KolTaskInputParser;
use PHPUnit\Framework\TestCase;

final class KolTaskInputParserTest extends TestCase
{
    public function testParsesValidKolTaskWithItemsAndMonthlyBoxTokens(): void
    {
        $res = KolTaskInputParser::parse([
            'sort_order'          => '10',
            'info'                => '  Hoàn thành 30 nhiệm vụ hằng ngày (Siêu Khó trở lên)  ',
            'objective_type'      => 'COMPLETE_TASK',
            'params_json'         => '{"task_kind":"SIDE","min_level":4}',
            'max_count'           => '30',
            'normal_rewards_json' => '[{"token":"MONTHLY_BOX_NORMAL","qty":5},{"item_id":1836,"qty":1}]',
            'vip_rewards_json'    => '[{"token":"MONTHLY_BOX_VIP","qty":5},{"item_id":722,"qty":1}]',
            'is_active'           => '1',
        ], static fn (int $id): bool => in_array($id, [1836, 722], true));

        $this->assertArrayHasKey('data', $res);
        $this->assertSame(10, $res['data']['sort_order']);
        $this->assertSame('COMPLETE_TASK', $res['data']['objective_type']);
        $this->assertSame('{"task_kind":"SIDE","min_level":4}', $res['data']['params_json']);
        $this->assertSame(30, $res['data']['max_count']);
        $this->assertSame('[{"token":"MONTHLY_BOX_NORMAL","qty":5},{"item_id":1836,"qty":1}]', $res['data']['normal_rewards_json']);
        $this->assertSame('[{"token":"MONTHLY_BOX_VIP","qty":5},{"item_id":722,"qty":1}]', $res['data']['vip_rewards_json']);
        $this->assertSame(1, $res['data']['is_active']);
    }

    public function testRejectsInvalidKolTaskInputs(): void
    {
        $always = static fn (int $id): bool => true;
        $base = [
            'sort_order'          => '1',
            'info'                => 'Hạ 15.000 quái',
            'objective_type'      => 'KILL_MOB',
            'params_json'         => '{}',
            'max_count'           => '15000',
            'normal_rewards_json' => '[{"item_id":1154,"qty":5}]',
            'vip_rewards_json'    => '[{"item_id":1154,"qty":20}]',
            'is_active'           => '1',
        ];

        $this->assertArrayHasKey('error', KolTaskInputParser::parse(['info' => ''] + $base, $always));
        $this->assertArrayHasKey('error', KolTaskInputParser::parse(['sort_order' => '300'] + $base, $always));
        $this->assertArrayHasKey('error', KolTaskInputParser::parse(['objective_type' => 'INVALID'] + $base, $always));
        $this->assertArrayHasKey('error', KolTaskInputParser::parse(['max_count' => '0'] + $base, $always));
        $this->assertArrayHasKey('error', KolTaskInputParser::parse(['params_json' => '[1,2,3]'] + $base, $always));
        $this->assertArrayHasKey('error', KolTaskInputParser::parse(['normal_rewards_json' => '[]'] + $base, $always));
        $this->assertArrayHasKey('error', KolTaskInputParser::parse(['vip_rewards_json' => '[{"token":"UNKNOWN_TOKEN","qty":1}]'] + $base, $always));
        $this->assertArrayHasKey('error', KolTaskInputParser::parse($base, static fn (int $id): bool => false));
    }
}
