<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Repositories\Admin\AdminBoxDropRepository;

class BoxDropInputParser
{
    /**
     * Parse và validate dữ liệu POST khi thêm/sửa 1 dòng drop hộp quà.
     *
     * @param array<string, mixed> $input
     * @param (callable(int): bool)|null $itemExistsChecker
     * @return array{data?: array<string, mixed>, error?: string}
     */
    public static function parse(array $input, ?callable $itemExistsChecker = null): array
    {
        $rawGroup = strtoupper(trim((string) ($input['group_code'] ?? 'MAIN')));
        if ($rawGroup === '') {
            $rawGroup = 'MAIN';
        }
        if (preg_match('/^[A-Z0-9_]{1,32}$/', $rawGroup) !== 1) {
            return ['error' => 'Mã nhóm (group_code) chỉ được chứa chữ in hoa, số, dấu gạch dưới và tối đa 32 ký tự.'];
        }

        $rewardTypeRaw = $input['reward_type'] ?? null;
        if ($rewardTypeRaw === null || !preg_match('/^\d+$/', trim((string) $rewardTypeRaw))) {
            return ['error' => 'Loại phần thưởng không hợp lệ.'];
        }
        $rewardType = (int) $rewardTypeRaw;
        if (!array_key_exists($rewardType, AdminBoxDropRepository::REWARD_TYPES)) {
            return ['error' => 'Loại phần thưởng phải thuộc 0 (Vật phẩm), 1 (Vàng), 2 (Ngọc xanh) hoặc 3 (Hồng ngọc).'];
        }

        $itemId = null;
        if ($rewardType === 0) {
            $itemIdRaw = trim((string) ($input['item_id'] ?? ''));
            if ($itemIdRaw === '' || !ctype_digit($itemIdRaw) || (int) $itemIdRaw <= 0) {
                return ['error' => 'Vui lòng nhập Item ID là số nguyên dương khi loại phần thưởng là Vật phẩm.'];
            }
            $itemId = (int) $itemIdRaw;
            $checker = $itemExistsChecker ?? [AdminBoxDropRepository::class, 'itemExists'];
            if (!$checker($itemId)) {
                return ['error' => "Item #{$itemId} không tồn tại trong item_template."];
            }
        }

        $genderRaw = trim((string) ($input['gender'] ?? '-1'));
        if (!preg_match('/^-?\d+$/', $genderRaw)) {
            return ['error' => 'Hành tinh áp dụng không hợp lệ.'];
        }
        $gender = (int) $genderRaw;
        if (!array_key_exists($gender, AdminBoxDropRepository::GENDERS)) {
            return ['error' => 'Hành tinh áp dụng phải thuộc -1 (Mọi hành tinh), 0 (Trái Đất), 1 (Namec) hoặc 2 (Xayda).'];
        }

        $qMinRaw = trim((string) ($input['quantity_min'] ?? '1'));
        $qMaxRaw = trim((string) ($input['quantity_max'] ?? '1'));
        if (!ctype_digit($qMinRaw) || !ctype_digit($qMaxRaw)) {
            return ['error' => 'Số lượng min và max phải là số nguyên dương.'];
        }
        $qMin = (int) $qMinRaw;
        $qMax = (int) $qMaxRaw;
        if ($qMin < 1 || $qMax < 1) {
            return ['error' => 'Số lượng min và max phải lớn hơn hoặc bằng 1.'];
        }
        if ($qMax < $qMin) {
            return ['error' => 'Số lượng tối đa (quantity_max) không được nhỏ hơn số lượng tối thiểu (quantity_min).'];
        }

        $rateRaw = str_replace(',', '.', trim((string) ($input['rate_pct'] ?? '')));
        if ($rateRaw === '' || !is_numeric($rateRaw)) {
            return ['error' => 'Tỷ lệ (%) không hợp lệ.'];
        }
        $rate = (float) $rateRaw;
        if ($rate < 0.001 || $rate > 100.0) {
            return ['error' => 'Tỷ lệ (%) phải nằm trong khoảng từ 0.001 đến 100.000.'];
        }
        $rateFormatted = number_format($rate, 3, '.', '');

        $optionsJson = null;
        if ($rewardType === 0) {
            $optResult = self::parseOptionsJson((string) ($input['options_json'] ?? ''));
            if (isset($optResult['error'])) {
                return ['error' => $optResult['error']];
            }
            $optionsJson = $optResult['json'] ?? null;
        }

        $isBroadcast = (string) ($input['is_broadcast'] ?? '0') === '1' ? 1 : 0;
        $isActive = (string) ($input['is_active'] ?? '1') === '0' ? 0 : 1;

        $sortRaw = trim((string) ($input['sort_order'] ?? '0'));
        if ($sortRaw === '' || !ctype_digit($sortRaw)) {
            return ['error' => 'Thứ tự sắp xếp (sort_order) phải là số nguyên từ 0 đến 65535.'];
        }
        $sortOrder = (int) $sortRaw;
        if ($sortOrder < 0 || $sortOrder > 65535) {
            return ['error' => 'Thứ tự sắp xếp (sort_order) phải nằm trong khoảng 0 đến 65535.'];
        }

        $noteRaw = trim((string) ($input['note'] ?? ''));
        if (mb_strlen($noteRaw, 'UTF-8') > 150) {
            return ['error' => 'Ghi chú không được vượt quá 150 ký tự.'];
        }
        $note = $noteRaw === '' ? null : $noteRaw;

        return [
            'data' => [
                'group_code'   => $rawGroup,
                'reward_type'  => $rewardType,
                'item_id'      => $itemId,
                'gender'       => $gender,
                'quantity_min' => $qMin,
                'quantity_max' => $qMax,
                'rate_pct'     => $rateFormatted,
                'options_json' => $optionsJson,
                'is_broadcast' => $isBroadcast,
                'sort_order'   => $sortOrder,
                'note'         => $note,
                'is_active'    => $isActive,
            ],
        ];
    }

    /**
     * Validate options_json theo chuẩn [[option_id, min, max]] hoặc [[option_id, min, max, rate_pct]].
     *
     * @return array{json?: ?string, error?: string}
     */
    private static function parseOptionsJson(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return ['json' => null];
        }

        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            return ['error' => 'options_json không đúng định dạng JSON mảng hợp lệ.'];
        }
        if ($decoded === []) {
            return ['json' => null];
        }

        $normalized = [];
        foreach ($decoded as $idx => $row) {
            $pos = is_int($idx) ? $idx + 1 : (string) $idx;
            if (!is_array($row) || !array_is_list($row)) {
                return ['error' => "options_json dòng #{$pos} phải là mảng [option_id, min, max] hoặc [option_id, min, max, rate_pct]."];
            }
            $len = count($row);
            if ($len !== 3 && $len !== 4) {
                return ['error' => "options_json dòng #{$pos} phải có đúng 3 hoặc 4 phần tử số."];
            }
            if (!is_numeric($row[0]) || !is_numeric($row[1]) || !is_numeric($row[2])) {
                return ['error' => "options_json dòng #{$pos} phải chứa các giá trị số hợp lệ."];
            }
            $optId = (int) $row[0];
            $minVal = (int) $row[1];
            $maxVal = (int) $row[2];
            if ($optId < 0) {
                return ['error' => "options_json dòng #{$pos}: option_id phải >= 0."];
            }
            if ($minVal > $maxVal) {
                return ['error' => "options_json dòng #{$pos}: giá trị min ({$minVal}) không được lớn hơn max ({$maxVal})."];
            }

            if ($len === 4) {
                if (!is_numeric($row[3])) {
                    return ['error' => "options_json dòng #{$pos}: rate_pct phải là số."];
                }
                $optRate = (float) $row[3];
                if ($optRate < 0.0 || $optRate > 100.0) {
                    return ['error' => "options_json dòng #{$pos}: rate_pct phải nằm trong khoảng 0..100."];
                }
                $normalized[] = [$optId, $minVal, $maxVal, round($optRate, 3)];
            } else {
                $normalized[] = [$optId, $minVal, $maxVal];
            }
        }

        return ['json' => (string) json_encode($normalized, JSON_UNESCAPED_UNICODE)];
    }
}
