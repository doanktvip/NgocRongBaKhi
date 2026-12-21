<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Core\Request;
use App\Repositories\Admin\AdminBossRepository;

/**
 * Tách riêng từ AdminBossController:
 * Đọc và kiểm tra hợp lệ dữ liệu form Boss & Boss Drop từ POST request.
 */
class BossInputParser
{
    /**
     * @return array{data?: array<string, mixed>, error?: string}
     */
    public static function readBossFromPost(int $id, ?int $excludeCodeId = null): array
    {
        $code = strtoupper(trim((string) Request::post('code', '')));
        $name = trim((string) Request::post('name', ''));

        if ($code === '' || strlen($code) > 64 || !preg_match('/^[A-Z0-9_]+$/', $code)) {
            return ['error' => 'Mã code phải dài 1–64 ký tự và chỉ gồm chữ in hoa, số, dấu gạch dưới (_).'];
        }
        if ($name === '' || mb_strlen($name) > 100) {
            return ['error' => 'Tên boss phải dài từ 1 đến 100 ký tự.'];
        }
        if (AdminBossRepository::codeExists($code, $excludeCodeId)) {
            return ['error' => "Mã boss {$code} đã được dùng bởi boss khác."];
        }

        $gender = max(0, min(2, (int) Request::post('gender', 0)));
        $group  = strtoupper(trim((string) Request::post('boss_group', 'WORLD')));
        if (!in_array($group, AdminBossRepository::BOSS_GROUPS, true)) {
            $group = 'WORLD';
        }

        $outfit = [
            (int) Request::post('outfit_head', -1),
            (int) Request::post('outfit_body', -1),
            (int) Request::post('outfit_leg', -1),
            (int) Request::post('outfit_flag', -1),
            (int) Request::post('outfit_aura', -1),
            (int) Request::post('outfit_eff', -1),
        ];

        $mapJoinRaw = trim((string) Request::post('map_join_csv', ''));
        $mapJoin = [];
        if ($mapJoinRaw !== '') {
            foreach (preg_split('/[\s,;]+/', $mapJoinRaw) ?: [] as $tok) {
                if (preg_match('/^\d+$/', $tok)) {
                    $mapJoin[] = (int) $tok;
                }
            }
        }
        $mapJoin = array_values(array_unique($mapJoin));

        $skillIds  = Request::post('skill_id', []);
        $skillLvls = Request::post('skill_level', []);
        $skillCds  = Request::post('skill_cd', []);
        $skills = [];
        if (is_array($skillIds)) {
            for ($i = 0, $n = count($skillIds); $i < $n; $i++) {
                $sidRaw = trim((string) ($skillIds[$i] ?? ''));
                if ($sidRaw === '' || !preg_match('/^\d+$/', $sidRaw)) {
                    continue;
                }
                $lvl = max(1, (int) ($skillLvls[$i] ?? 1));
                $cdRaw = trim((string) ($skillCds[$i] ?? ''));
                if ($cdRaw !== '' && preg_match('/^\d+$/', $cdRaw) && (int) $cdRaw > 0) {
                    $skills[] = [(int) $sidRaw, $lvl, (int) $cdRaw];
                } else {
                    $skills[] = [(int) $sidRaw, $lvl];
                }
            }
        }

        $textToJson = static function (string $raw): ?string {
            $lines = [];
            foreach (preg_split("/\r\n|\r|\n/", $raw) ?: [] as $line) {
                $t = trim($line);
                if ($t !== '') {
                    $lines[] = $t;
                }
            }
            return empty($lines) ? null : json_encode($lines, JSON_UNESCAPED_UNICODE);
        };

        $togetherRaw = Request::post('appear_together', []);
        $together = [];
        if (is_array($togetherRaw)) {
            foreach ($togetherRaw as $tid) {
                if (preg_match('/^-?\d+$/', (string) $tid)) {
                    $together[] = (int) $tid;
                }
            }
        }
        $together = array_values(array_unique($together));

        return [
            'data' => [
                'code'                 => $code,
                'name'                 => $name,
                'gender'               => $gender,
                'outfit_json'          => json_encode($outfit),
                'damage'               => max(0, (int) Request::post('damage', 0)),
                'hp'                   => max(1, (int) Request::post('hp', 1)),
                'damage_taken_type'    => max(0, min(2, (int) Request::post('damage_taken_type', 0))),
                'damage_cap_pct'       => number_format(max(0.0, min(100.0, (float) Request::post('damage_cap_pct', 1.0))), 2, '.', ''),
                'defense'              => max(0, (int) Request::post('defense', 0)),
                'dodge_rate'           => max(0, min(100, (int) Request::post('dodge_rate', 0))),
                'damage_reduction_pct' => max(0, min(100, (int) Request::post('damage_reduction_pct', 0))),
                'map_join_json'        => json_encode($mapJoin),
                'zone_spawn_mode'      => max(0, min(2, (int) Request::post('zone_spawn_mode', 1))),
                'skill_temp_json'      => json_encode($skills),
                'text_start_json'      => $textToJson((string) Request::post('text_start_lines', '')),
                'text_mid_json'        => $textToJson((string) Request::post('text_mid_lines', '')),
                'text_end_json'        => $textToJson((string) Request::post('text_end_lines', '')),
                'seconds_rest'         => max(0, (int) Request::post('seconds_rest', 0)),
                'max_alive'            => max(1, min(255, (int) Request::post('max_alive', 1))),
                'type_appear'          => max(0, min(3, (int) Request::post('type_appear', 0))),
                'appear_together_json' => empty($together) ? null : json_encode($together),
                'boss_group'           => $group,
                'is_active'            => (string) Request::post('is_active', '1') === '0' ? 0 : 1,
            ],
        ];
    }

    /**
     * @return array{data?: array<string, mixed>, error?: string}
     */
    public static function readDropFromPost(): array
    {
        $groupCode = strtoupper(trim((string) Request::post('group_code', 'FREE')));
        if ($groupCode === '' || strlen($groupCode) > 32 || !preg_match('/^[A-Z0-9_]+$/', $groupCode)) {
            return ['error' => 'Nhóm rớt (group_code) chỉ gồm chữ in hoa, số, gạch dưới (_).'];
        }
        $itemIdRaw = trim((string) Request::post('item_id', ''));
        if (!preg_match('/^\d+$/', $itemIdRaw)) {
            return ['error' => 'Item ID phải là số nguyên >= 0.'];
        }
        $qMin = max(1, (int) Request::post('quantity_min', 1));
        $qMax = max($qMin, (int) Request::post('quantity_max', $qMin));
        $count = max(1, min(255, (int) Request::post('drop_count', 1)));
        $rate = max(0.01, min(100.0, (float) Request::post('rate_pct', 100.0)));

        $optIds   = Request::post('opt_id', []);
        $optMins  = Request::post('opt_min', []);
        $optMaxs  = Request::post('opt_max', []);
        $optRates = Request::post('opt_rate', []);
        $options  = [];
        if (is_array($optIds)) {
            for ($i = 0, $n = count($optIds); $i < $n; $i++) {
                $oidRaw = trim((string) ($optIds[$i] ?? ''));
                if ($oidRaw === '' || !preg_match('/^\d+$/', $oidRaw)) {
                    continue;
                }
                $omin = (int) ($optMins[$i] ?? 0);
                $omax = (int) ($optMaxs[$i] ?? $omin);
                if ($omax < $omin) {
                    $omax = $omin;
                }
                $rateRaw = trim((string) ($optRates[$i] ?? ''));
                $orate = ($rateRaw === '') ? 100.0 : max(0.01, min(100.0, (float) $rateRaw));
                if ($orate < 100.0) {
                    $options[] = [(int) $oidRaw, $omin, $omax, round($orate, 2)];
                } else {
                    $options[] = [(int) $oidRaw, $omin, $omax];
                }
            }
        }

        return [
            'data' => [
                'group_code'   => $groupCode,
                'item_id'      => (int) $itemIdRaw,
                'quantity_min' => $qMin,
                'quantity_max' => $qMax,
                'drop_count'   => $count,
                'rate_pct'     => number_format($rate, 2, '.', ''),
                'options_json' => empty($options) ? null : json_encode($options),
                'owner_only'   => (string) Request::post('owner_only', '1') === '0' ? 0 : 1,
                'note'         => mb_substr(trim((string) Request::post('note', '')), 0, 120) ?: null,
                'is_active'    => (string) Request::post('is_active', '1') === '0' ? 0 : 1,
            ],
        ];
    }
}
