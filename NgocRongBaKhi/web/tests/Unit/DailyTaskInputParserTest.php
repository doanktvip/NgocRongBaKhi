<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Admin\DailyTaskInputParser;
use PHPUnit\Framework\TestCase;

class DailyTaskInputParserTest extends TestCase
{
    public function testParseTemplateValidSideTask(): void
    {
        $res = DailyTaskInputParser::parseTemplate([
            'objective_type' => 'kill_mob',
            'name'           => 'Tiêu diệt %1 quái vật bất kỳ',
            'max_count_lv1'  => '50-150',
            'max_count_lv2'  => '150-350',
            'max_count_lv3'  => '350-700',
            'max_count_lv4'  => '700-1500',
            'max_count_lv5'  => '1500-3000',
            'is_active'      => '1',
        ]);

        $this->assertArrayNotHasKey('error', $res);
        $this->assertArrayHasKey('data', $res);
        $this->assertSame('KILL_MOB', $res['data']['objective_type']);
        $this->assertSame('Tiêu diệt %1 quái vật bất kỳ', $res['data']['name']);
        $this->assertSame('50-150', $res['data']['max_count_lv1']);
        $this->assertSame('1500-3000', $res['data']['max_count_lv5']);
        $this->assertSame(1, $res['data']['is_active']);
    }

    public function testParseTemplateValidClanTaskInactive(): void
    {
        $res = DailyTaskInputParser::parseTemplate([
            'objective_type' => 'DONATE_PEA',
            'name'           => 'Cho đậu thần cho thành viên bang %1 lần',
            'max_count_lv1'  => '1-2',
            'max_count_lv2'  => '2-4',
            'max_count_lv3'  => '4-6',
            'max_count_lv4'  => '6-10',
            'max_count_lv5'  => '10-15',
            'is_active'      => '0',
        ]);

        $this->assertArrayNotHasKey('error', $res);
        $this->assertSame('DONATE_PEA', $res['data']['objective_type']);
        $this->assertSame(0, $res['data']['is_active']);
    }

    public function testParseTemplateRejectsMissingPlaceholder(): void
    {
        $res = DailyTaskInputParser::parseTemplate([
            'objective_type' => 'PICK_GOLD',
            'name'           => 'Nhặt vàng rơi từ quái',
            'max_count_lv1'  => '5-10',
            'max_count_lv2'  => '10-20',
            'max_count_lv3'  => '20-30',
            'max_count_lv4'  => '30-40',
            'max_count_lv5'  => '40-50',
        ]);

        $this->assertArrayHasKey('error', $res);
        $this->assertStringContainsString('%1', $res['error']);
    }

    public function testParseTemplateRejectsInvalidObjectiveType(): void
    {
        $res = DailyTaskInputParser::parseTemplate([
            'objective_type' => 'HACK_GAME',
            'name'           => 'Làm %1 lần',
            'max_count_lv1'  => '1-2',
            'max_count_lv2'  => '2-3',
            'max_count_lv3'  => '3-4',
            'max_count_lv4'  => '4-5',
            'max_count_lv5'  => '5-6',
        ]);

        $this->assertArrayHasKey('error', $res);
    }

    public function testParseTemplateRejectsMalformedRange(): void
    {
        $res = DailyTaskInputParser::parseTemplate([
            'objective_type' => 'KILL_BOSS',
            'name'           => 'Hạ %1 Boss',
            'max_count_lv1'  => '1-2',
            'max_count_lv2'  => '50',
            'max_count_lv3'  => '3-5',
            'max_count_lv4'  => '5-8',
            'max_count_lv5'  => '8-12',
        ]);

        $this->assertArrayHasKey('error', $res);
        $this->assertStringContainsString('max_count_lv2', $res['error']);
    }

    public function testParseTemplateRejectsMinLessThanOne(): void
    {
        $res = DailyTaskInputParser::parseTemplate([
            'objective_type' => 'KILL_BOSS',
            'name'           => 'Hạ %1 Boss',
            'max_count_lv1'  => '0-2',
            'max_count_lv2'  => '2-3',
            'max_count_lv3'  => '3-5',
            'max_count_lv4'  => '5-8',
            'max_count_lv5'  => '8-12',
        ]);

        $this->assertArrayHasKey('error', $res);
    }

    public function testParseTemplateRejectsMaxLessThanMin(): void
    {
        $res = DailyTaskInputParser::parseTemplate([
            'objective_type' => 'KILL_PLAYER',
            'name'           => 'Hạ %1 người chơi',
            'max_count_lv1'  => '1-2',
            'max_count_lv2'  => '2-3',
            'max_count_lv3'  => '10-5',
            'max_count_lv4'  => '10-20',
            'max_count_lv5'  => '20-30',
        ]);

        $this->assertArrayHasKey('error', $res);
    }

    public function testParseRewardValidCurrencyForcesNullItemId(): void
    {
        $res = DailyTaskInputParser::parseReward([
            'task_kind'        => 'clan',
            'difficulty_level' => '3',
            'reward_type'      => 'capsule_bang',
            'item_id'          => '457',
            'min_amount'       => '20',
            'max_amount'       => '35',
            'rate'             => '100',
        ]);

        $this->assertArrayNotHasKey('error', $res);
        $this->assertSame('CLAN', $res['data']['task_kind']);
        $this->assertSame(3, $res['data']['difficulty_level']);
        $this->assertSame('CAPSULE_BANG', $res['data']['reward_type']);
        $this->assertNull($res['data']['item_id']);
        $this->assertSame(20, $res['data']['min_amount']);
        $this->assertSame(35, $res['data']['max_amount']);
        $this->assertSame('100.00', $res['data']['rate']);
    }

    public function testParseRewardValidClanPointForcesNullItemId(): void
    {
        $res = DailyTaskInputParser::parseReward([
            'task_kind'        => 'clan',
            'difficulty_level' => '2',
            'reward_type'      => 'clan_point',
            'item_id'          => '457',
            'min_amount'       => '100',
            'max_amount'       => '200',
            'rate'             => '100',
        ]);

        $this->assertArrayNotHasKey('error', $res);
        $this->assertSame('CLAN', $res['data']['task_kind']);
        $this->assertSame(2, $res['data']['difficulty_level']);
        $this->assertSame('CLAN_POINT', $res['data']['reward_type']);
        $this->assertNull($res['data']['item_id']);
        $this->assertSame(100, $res['data']['min_amount']);
        $this->assertSame(200, $res['data']['max_amount']);
        $this->assertSame('100.00', $res['data']['rate']);
    }

    public function testParseRewardValidItemChecksExistence(): void
    {
        $res = DailyTaskInputParser::parseReward([
            'task_kind'        => 'SIDE',
            'difficulty_level' => '5',
            'reward_type'      => 'ITEM',
            'item_id'          => '457',
            'min_amount'       => '1',
            'max_amount'       => '3',
            'rate'             => '25.5',
        ], static fn (int $id): bool => $id === 457);

        $this->assertArrayNotHasKey('error', $res);
        $this->assertSame('ITEM', $res['data']['reward_type']);
        $this->assertSame(457, $res['data']['item_id']);
        $this->assertSame('25.50', $res['data']['rate']);
    }

    public function testParseRewardRejectsMissingOrNonExistentItemId(): void
    {
        $missing = DailyTaskInputParser::parseReward([
            'task_kind'        => 'SIDE',
            'difficulty_level' => '2',
            'reward_type'      => 'ITEM',
            'item_id'          => '',
            'min_amount'       => '1',
            'max_amount'       => '1',
            'rate'             => '100',
        ], static fn (int $id): bool => true);
        $this->assertArrayHasKey('error', $missing);

        $notFound = DailyTaskInputParser::parseReward([
            'task_kind'        => 'SIDE',
            'difficulty_level' => '2',
            'reward_type'      => 'ITEM',
            'item_id'          => '999999',
            'min_amount'       => '1',
            'max_amount'       => '1',
            'rate'             => '100',
        ], static fn (int $id): bool => false);
        $this->assertArrayHasKey('error', $notFound);
    }

    public function testParseRewardRejectsInvalidKindDifficultyAmountAndRate(): void
    {
        $badKind = DailyTaskInputParser::parseReward([
            'task_kind'        => 'MAIN',
            'difficulty_level' => '1',
            'reward_type'      => 'GOLD',
            'min_amount'       => '100',
            'max_amount'       => '200',
            'rate'             => '100',
        ]);
        $this->assertArrayHasKey('error', $badKind);

        $badDiff = DailyTaskInputParser::parseReward([
            'task_kind'        => 'SIDE',
            'difficulty_level' => '6',
            'reward_type'      => 'GOLD',
            'min_amount'       => '100',
            'max_amount'       => '200',
            'rate'             => '100',
        ]);
        $this->assertArrayHasKey('error', $badDiff);

        $badAmount = DailyTaskInputParser::parseReward([
            'task_kind'        => 'SIDE',
            'difficulty_level' => '1',
            'reward_type'      => 'GOLD',
            'min_amount'       => '500',
            'max_amount'       => '200',
            'rate'             => '100',
        ]);
        $this->assertArrayHasKey('error', $badAmount);

        $zeroRate = DailyTaskInputParser::parseReward([
            'task_kind'        => 'SIDE',
            'difficulty_level' => '1',
            'reward_type'      => 'GEM',
            'min_amount'       => '5',
            'max_amount'       => '10',
            'rate'             => '0',
        ]);
        $this->assertArrayHasKey('error', $zeroRate);

        $overRate = DailyTaskInputParser::parseReward([
            'task_kind'        => 'SIDE',
            'difficulty_level' => '1',
            'reward_type'      => 'RUBY',
            'min_amount'       => '5',
            'max_amount'       => '10',
            'rate'             => '100.01',
        ]);
        $this->assertArrayHasKey('error', $overRate);
    }
}
