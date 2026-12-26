<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Admin\BoxDropInputParser;
use PHPUnit\Framework\TestCase;

final class BoxDropInputParserTest extends TestCase
{
    public function testParsesValidItemDropWithOptions(): void
    {
        $res = BoxDropInputParser::parse([
            'group_code'   => '  main_1 ',
            'reward_type'  => '0',
            'item_id'      => '457',
            'gender'       => '-1',
            'quantity_min' => '1',
            'quantity_max' => '5',
            'rate_pct'     => '12.5',
            'options_json' => '[[50, 5, 15], [93, 7, 7, 50.5]]',
            'is_broadcast' => '1',
            'sort_order'   => '10',
            'note'         => '  Thỏi vàng thưởng  ',
            'is_active'    => '1',
        ], static fn (int $id): bool => $id === 457);

        $this->assertArrayHasKey('data', $res);
        $this->assertSame('MAIN_1', $res['data']['group_code']);
        $this->assertSame(0, $res['data']['reward_type']);
        $this->assertSame(457, $res['data']['item_id']);
        $this->assertSame(-1, $res['data']['gender']);
        $this->assertSame(1, $res['data']['quantity_min']);
        $this->assertSame(5, $res['data']['quantity_max']);
        $this->assertSame('12.500', $res['data']['rate_pct']);
        $this->assertSame('[[50,5,15],[93,7,7,50.5]]', $res['data']['options_json']);
        $this->assertSame(1, $res['data']['is_broadcast']);
        $this->assertSame(10, $res['data']['sort_order']);
        $this->assertSame('Thỏi vàng thưởng', $res['data']['note']);
        $this->assertSame(1, $res['data']['is_active']);
    }

    public function testCurrencyRewardForcesItemIdAndOptionsToNull(): void
    {
        $res = BoxDropInputParser::parse([
            'group_code'   => '',
            'reward_type'  => '1',
            'item_id'      => '99999',
            'gender'       => '2',
            'quantity_min' => '1000000',
            'quantity_max' => '5000000',
            'rate_pct'     => '0.001',
            'options_json' => '[[50,1,2]]',
            'is_broadcast' => '0',
            'sort_order'   => '0',
            'note'         => '',
            'is_active'    => '0',
        ], static fn (int $id): bool => false);

        $this->assertArrayHasKey('data', $res);
        $this->assertSame('MAIN', $res['data']['group_code']);
        $this->assertSame(1, $res['data']['reward_type']);
        $this->assertNull($res['data']['item_id']);
        $this->assertNull($res['data']['options_json']);
        $this->assertSame('0.001', $res['data']['rate_pct']);
        $this->assertNull($res['data']['note']);
        $this->assertSame(0, $res['data']['is_active']);
    }

    public function testRejectsInvalidInputs(): void
    {
        $alwaysExists = static fn (int $id): bool => true;

        $base = [
            'group_code'   => 'MAIN',
            'reward_type'  => '0',
            'item_id'      => '10',
            'gender'       => '-1',
            'quantity_min' => '1',
            'quantity_max' => '2',
            'rate_pct'     => '10',
            'options_json' => '',
            'is_broadcast' => '0',
            'sort_order'   => '0',
            'note'         => '',
            'is_active'    => '1',
        ];

        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['group_code' => 'BAD GROUP!'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['reward_type' => '9'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['item_id' => '0'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse($base, static fn (int $id): bool => false));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['gender' => '5'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['quantity_min' => '5', 'quantity_max' => '3'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['rate_pct' => '0'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['rate_pct' => '100.001'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['options_json' => 'not-json'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['options_json' => '[[50, 10, 5]]'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['options_json' => '[[50, 1, 2, 150]]'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['sort_order' => '70000'] + $base, $alwaysExists));
        $this->assertArrayHasKey('error', BoxDropInputParser::parse(['note' => str_repeat('a', 151)] + $base, $alwaysExists));
    }
}
