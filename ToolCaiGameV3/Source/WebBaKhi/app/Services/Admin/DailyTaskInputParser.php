<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Repositories\Admin\AdminDailyTaskRepository;

class DailyTaskInputParser
{
    /**
     * Validate dữ liệu POST cho side_task_template / clan_task_template.
     *
     * @param array<string, mixed> $input
     * @return array{data?: array<string, mixed>, error?: string}
     */
    public static function parseTemplate(array $input): array
    {
        $objectiveType = strtoupper(trim((string) ($input['objective_type'] ?? '')));
        if (!array_key_exists($objectiveType, AdminDailyTaskRepository::OBJECTIVE_TYPES)) {
            return ['error' => 'Loại mục tiêu (objective_type) không hợp lệ.'];
        }

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 255) {
            return ['error' => 'Mô tả nhiệm vụ phải dài từ 1 đến 255 ký tự.'];
        }
        if (!str_contains($name, '%1')) {
            return ['error' => 'Mô tả nhiệm vụ bắt buộc phải chứa biến %1 (đại diện số lượng mục tiêu).'];
        }

        $levels = [];
        for ($lv = 1; $lv <= 5; $lv++) {
            $key = 'max_count_lv' . $lv;
            $raw = trim((string) ($input[$key] ?? ''));
            if (preg_match('/^(\d+)-(\d+)$/', $raw, $m) !== 1) {
                $lvName = AdminDailyTaskRepository::DIFFICULTY_LEVELS[$lv] ?? ("Lv{$lv}");
                return ['error' => "Khoảng mục tiêu {$lvName} ({$key}) phải đúng định dạng min-max (ví dụ: 50-150)."];
            }
            $minVal = (int) $m[1];
            $maxVal = (int) $m[2];
            if ($minVal < 1) {
                $lvName = AdminDailyTaskRepository::DIFFICULTY_LEVELS[$lv] ?? ("Lv{$lv}");
                return ['error' => "Giá trị tối thiểu của {$lvName} ({$key}) phải >= 1."];
            }
            if ($maxVal < $minVal) {
                $lvName = AdminDailyTaskRepository::DIFFICULTY_LEVELS[$lv] ?? ("Lv{$lv}");
                return ['error' => "Giá trị tối đa của {$lvName} ({$key}) phải >= giá trị tối thiểu."];
            }
            $levels[$key] = "{$minVal}-{$maxVal}";
        }

        $isActive = (string) ($input['is_active'] ?? '1') === '0' ? 0 : 1;

        return [
            'data' => array_merge([
                'objective_type' => $objectiveType,
                'name'           => $name,
                'is_active'      => $isActive,
            ], $levels),
        ];
    }

    /**
     * Validate dữ liệu POST cho daily_task_reward.
     *
     * @param array<string, mixed> $input
     * @param (callable(int): bool)|null $itemExistsChecker
     * @return array{data?: array<string, mixed>, error?: string}
     */
    public static function parseReward(array $input, ?callable $itemExistsChecker = null): array
    {
        $taskKind = strtoupper(trim((string) ($input['task_kind'] ?? '')));
        if (!array_key_exists($taskKind, AdminDailyTaskRepository::TASK_KINDS)) {
            return ['error' => 'Loại nhiệm vụ (task_kind) phải là SIDE hoặc CLAN.'];
        }

        $diffRaw = trim((string) ($input['difficulty_level'] ?? ''));
        if ($diffRaw === '' || !ctype_digit($diffRaw)) {
            return ['error' => 'Độ khó (difficulty_level) phải là số nguyên từ 1 đến 5.'];
        }
        $difficultyLevel = (int) $diffRaw;
        if (!array_key_exists($difficultyLevel, AdminDailyTaskRepository::DIFFICULTY_LEVELS)) {
            return ['error' => 'Độ khó (difficulty_level) phải nằm trong khoảng 1 đến 5.'];
        }

        $rewardType = strtoupper(trim((string) ($input['reward_type'] ?? '')));
        if (!array_key_exists($rewardType, AdminDailyTaskRepository::REWARD_TYPES)) {
            return ['error' => 'Loại phần thưởng (reward_type) không hợp lệ.'];
        }

        $itemId = null;
        if ($rewardType === 'ITEM') {
            $itemRaw = trim((string) ($input['item_id'] ?? ''));
            if ($itemRaw === '' || !ctype_digit($itemRaw) || (int) $itemRaw <= 0) {
                return ['error' => 'Vui lòng chọn Item ID hợp lệ khi loại phần thưởng là Vật phẩm (ITEM).'];
            }
            $itemId = (int) $itemRaw;
            $checker = $itemExistsChecker ?? [AdminDailyTaskRepository::class, 'itemExists'];
            if (!$checker($itemId)) {
                return ['error' => "Item #{$itemId} không tồn tại trong item_template."];
            }
        }

        $minRaw = trim((string) ($input['min_amount'] ?? ''));
        $maxRaw = trim((string) ($input['max_amount'] ?? ''));
        if ($minRaw === '' || !ctype_digit($minRaw) || $maxRaw === '' || !ctype_digit($maxRaw)) {
            return ['error' => 'Số lượng tối thiểu (min_amount) và tối đa (max_amount) phải là số nguyên dương.'];
        }
        $minAmount = (int) $minRaw;
        $maxAmount = (int) $maxRaw;
        if ($minAmount < 1 || $maxAmount < 1) {
            return ['error' => 'Số lượng thưởng phải >= 1.'];
        }
        if ($maxAmount < $minAmount) {
            return ['error' => 'Số lượng tối đa (max_amount) không được nhỏ hơn số lượng tối thiểu (min_amount).'];
        }

        $rateRaw = str_replace(',', '.', trim((string) ($input['rate'] ?? '100')));
        if ($rateRaw === '' || !is_numeric($rateRaw)) {
            return ['error' => 'Tỉ lệ nhận (%) không hợp lệ.'];
        }
        $rate = round((float) $rateRaw, 2);
        if ($rate <= 0.0 || $rate > 100.0) {
            return ['error' => 'Tỉ lệ nhận (%) phải nằm trong khoảng lớn hơn 0 đến 100.'];
        }

        return [
            'data' => [
                'task_kind'        => $taskKind,
                'difficulty_level' => $difficultyLevel,
                'reward_type'      => $rewardType,
                'item_id'          => $itemId,
                'min_amount'       => $minAmount,
                'max_amount'       => $maxAmount,
                'rate'             => number_format($rate, 2, '.', ''),
            ],
        ];
    }
}
