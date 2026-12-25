<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Repositories\Admin\AdminKolTaskRepository;

class KolTaskInputParser
{
    /**
     * Parse và validate dữ liệu POST khi thêm/sửa 1 mốc Nhiệm vụ KOL theo tháng.
     *
     * @param array<string, mixed> $input
     * @param (callable(int): bool)|null $itemExistsChecker
     * @return array{data?: array<string, mixed>, error?: string}
     */
    public static function parse(array $input, ?callable $itemExistsChecker = null): array
    {
        $info = trim((string) ($input['info'] ?? ''));
        if ($info === '' || mb_strlen($info, 'UTF-8') > 255) {
            return ['error' => 'Mô tả nhiệm vụ KOL phải dài từ 1 đến 255 ký tự.'];
        }

        $sortRaw = trim((string) ($input['sort_order'] ?? '0'));
        if ($sortRaw === '' || !ctype_digit($sortRaw) || (int) $sortRaw > 255) {
            return ['error' => 'Thứ tự hiển thị (sort_order) phải là số nguyên từ 0 đến 255.'];
        }
        $sortOrder = (int) $sortRaw;

        $objectiveType = strtoupper(trim((string) ($input['objective_type'] ?? '')));
        if (!array_key_exists($objectiveType, AdminKolTaskRepository::OBJECTIVE_TYPES)) {
            return ['error' => 'Loại mục tiêu (objective_type) không hợp lệ.'];
        }

        $maxRaw = trim((string) ($input['max_count'] ?? ''));
        if ($maxRaw === '' || !ctype_digit($maxRaw) || (int) $maxRaw < 1) {
            return ['error' => 'Mục tiêu hoàn thành (max_count) phải là số nguyên dương >= 1.'];
        }
        $maxCount = (int) $maxRaw;

        $paramsResult = self::parseParamsJson((string) ($input['params_json'] ?? ''));
        if (isset($paramsResult['error'])) {
            return ['error' => $paramsResult['error']];
        }

        $checker = $itemExistsChecker ?? [AdminKolTaskRepository::class, 'itemExists'];

        $normalRes = self::parseRewardsJson((string) ($input['normal_rewards_json'] ?? ''), 'Quà nhánh Thường', $checker);
        if (isset($normalRes['error'])) {
            return ['error' => $normalRes['error']];
        }

        $vipRes = self::parseRewardsJson((string) ($input['vip_rewards_json'] ?? ''), 'Quà nhánh VIP', $checker);
        if (isset($vipRes['error'])) {
            return ['error' => $vipRes['error']];
        }

        $isActive = (string) ($input['is_active'] ?? '1') === '0' ? 0 : 1;

        return [
            'data' => [
                'sort_order'          => $sortOrder,
                'info'                => $info,
                'objective_type'      => $objectiveType,
                'params_json'         => $paramsResult['json'] ?? '{}',
                'max_count'           => $maxCount,
                'normal_rewards_json' => (string) ($normalRes['json'] ?? '[]'),
                'vip_rewards_json'    => (string) ($vipRes['json'] ?? '[]'),
                'is_active'           => $isActive,
            ],
        ];
    }

    /**
     * @return array{json?: string, error?: string}
     */
    private static function parseParamsJson(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || $trimmed === '{}') {
            return ['json' => '{}'];
        }
        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded) || (array_is_list($decoded) && $decoded !== [])) {
            return ['error' => 'params_json phải là JSON object hợp lệ (ví dụ: {} hoặc {"dungeon":"BDKB","min_level":50}).'];
        }
        if ($decoded === []) {
            return ['json' => '{}'];
        }
        return ['json' => (string) json_encode($decoded, JSON_UNESCAPED_UNICODE)];
    }

    /**
     * @param callable(int): bool $itemExistsChecker
     * @return array{json?: string, error?: string}
     */
    private static function parseRewardsJson(string $raw, string $fieldLabel, callable $itemExistsChecker): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return ['error' => "{$fieldLabel} không được để trống."];
        }
        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded) || !array_is_list($decoded) || $decoded === []) {
            return ['error' => "{$fieldLabel} phải là mảng JSON khác rỗng, ví dụ: [{\"item_id\":385,\"qty\":5}]."];
        }

        $normalized = [];
        foreach ($decoded as $idx => $entry) {
            $pos = $idx + 1;
            if (!is_array($entry)) {
                return ['error' => "{$fieldLabel} phần tử #{$pos} không phải object JSON hợp lệ."];
            }
            $qtyRaw = $entry['qty'] ?? null;
            if (!is_int($qtyRaw) && !(is_string($qtyRaw) && ctype_digit($qtyRaw))) {
                return ['error' => "{$fieldLabel} phần tử #{$pos}: qty phải là số nguyên dương."];
            }
            $qty = (int) $qtyRaw;
            if ($qty < 1) {
                return ['error' => "{$fieldLabel} phần tử #{$pos}: qty phải >= 1."];
            }

            if (isset($entry['token']) && trim((string) $entry['token']) !== '') {
                $token = strtoupper(trim((string) $entry['token']));
                if (!array_key_exists($token, AdminKolTaskRepository::REWARD_TOKENS)) {
                    return ['error' => "{$fieldLabel} phần tử #{$pos}: token \"{$token}\" không hợp lệ."];
                }
                $normalized[] = ['token' => $token, 'qty' => $qty];
                continue;
            }

            $itemIdRaw = $entry['item_id'] ?? null;
            if (!is_int($itemIdRaw) && !(is_string($itemIdRaw) && ctype_digit($itemIdRaw))) {
                return ['error' => "{$fieldLabel} phần tử #{$pos}: cần có item_id hợp lệ hoặc token hộp tháng."];
            }
            $itemId = (int) $itemIdRaw;
            if ($itemId <= 0 || !$itemExistsChecker($itemId)) {
                return ['error' => "{$fieldLabel} phần tử #{$pos}: Item #{$itemId} không tồn tại trong item_template."];
            }
            $normalized[] = ['item_id' => $itemId, 'qty' => $qty];
        }

        return ['json' => (string) json_encode($normalized, JSON_UNESCAPED_UNICODE)];
    }
}
