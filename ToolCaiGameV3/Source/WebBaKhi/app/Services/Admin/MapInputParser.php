<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Core\Request;

class MapInputParser
{
    /** @return array{data?: array<string, mixed>, error?: string} */
    public static function readMapFromPost(int $id, bool $isCreate): array
    {
        $name = trim((string) Request::post('NAME', ''));
        if ($name === '' || mb_strlen($name) > 55) {
            return ['error' => 'Tên map phải dài từ 1 đến 55 ký tự.'];
        }

        $zones = max(1, min(100, (int) Request::post('zones', 1)));
        $maxPlayer = max(1, min(100, (int) Request::post('max_player', 15)));
        $type = max(0, min(5, (int) Request::post('type', 0)));
        $planetId = max(0, min(2, (int) Request::post('planet_id', 0)));
        $genderType = max(0, min(3, (int) Request::post('genderType', 3)));
        // Cổng dịch chuyển: [name, minX, minY, maxX, maxY, isEnter, isOffline, goMap, goX, goY]
        $waypoints = self::parseWaypoints();
        // Quái: [mobId, level, hp, x, y]
        $mobs = self::parseMobs();
        if (isset($mobs['error'])) {
            return ['error' => $mobs['error']];
        }
        // NPC: [npcId, x, y]
        $npcs = self::parseNpcs();

        $data = [
            'NAME' => $name,
            'zones' => $zones,
            'max_player' => $maxPlayer,
            'type' => $type,
            'planet_id' => $planetId,
            'waypoints' => json_encode($waypoints, JSON_UNESCAPED_UNICODE),
            'mobs' => json_encode($mobs['list'], JSON_UNESCAPED_UNICODE),
            'npcs' => json_encode($npcs, JSON_UNESCAPED_UNICODE),
            'genderType' => $genderType,
        ];
        if ($isCreate) {
            $data['id'] = $id;
            $data['bg_type'] = max(0, (int) Request::post('bg_type', 0));
            $data['tile_id'] = max(0, (int) Request::post('tile_id', 1));
            $data['bg_id'] = max(0, (int) Request::post('bg_id', 0));
        }
        return ['data' => $data];
    }

    /** @return array<int, array<int, int|string>> */
    private static function parseWaypoints(): array
    {
        $names = Request::post('wp_name', []);
        if (!is_array($names)) {
            return [];
        }
        $goMaps = Request::post('wp_go_map', []);
        $minXs = Request::post('wp_min_x', []);
        $minYs = Request::post('wp_min_y', []);
        $maxXs = Request::post('wp_max_x', []);
        $maxYs = Request::post('wp_max_y', []);
        $isEnters = Request::post('wp_is_enter', []);
        $isOfflines = Request::post('wp_is_offline', []);
        $goXs = Request::post('wp_go_x', []);
        $goYs = Request::post('wp_go_y', []);
        $out = [];
        foreach ($names as $i => $rawName) {
            $nm = trim((string) $rawName);
            $goMap = (int) (is_array($goMaps) ? ($goMaps[$i] ?? -1) : -1);
            if ($nm === '' || $goMap < 0) {
                continue;
            }
            $out[] = [
                $nm,
                (int) (is_array($minXs) ? ($minXs[$i] ?? 0) : 0),
                (int) (is_array($minYs) ? ($minYs[$i] ?? 0) : 0),
                (int) (is_array($maxXs) ? ($maxXs[$i] ?? 0) : 0),
                (int) (is_array($maxYs) ? ($maxYs[$i] ?? 0) : 0),
                ((int) (is_array($isEnters) ? ($isEnters[$i] ?? 0) : 0)) === 1 ? 1 : 0,
                ((int) (is_array($isOfflines) ? ($isOfflines[$i] ?? 0) : 0)) === 1 ? 1 : 0,
                $goMap,
                (int) (is_array($goXs) ? ($goXs[$i] ?? 0) : 0),
                (int) (is_array($goYs) ? ($goYs[$i] ?? 0) : 0),
            ];
        }
        return $out;
    }

    /** @return array{list?: array<int, array<int, int>>, error?: string} */
    private static function parseMobs(): array
    {
        $ids = Request::post('mob_id', []);
        if (!is_array($ids)) {
            return ['list' => []];
        }
        $levels = Request::post('mob_level', []);
        $hps = Request::post('mob_hp', []);
        $xs = Request::post('mob_x', []);
        $ys = Request::post('mob_y', []);
        $out = [];
        foreach ($ids as $i => $rawId) {
            $s = trim((string) $rawId);
            if ($s === '') {
                continue;
            }
            $mobId = (int) $s;
            $level = max(1, (int) (is_array($levels) ? ($levels[$i] ?? 1) : 1));
            $hp = (int) (is_array($hps) ? ($hps[$i] ?? 0) : 0);
            if ($mobId < 0 || $hp <= 0) {
                return ['error' => 'Mỗi quái phải có mobId >= 0 và HP > 0.'];
            }
            $out[] = [
                $mobId,
                $level,
                $hp,
                (int) (is_array($xs) ? ($xs[$i] ?? 0) : 0),
                (int) (is_array($ys) ? ($ys[$i] ?? 0) : 0),
            ];
        }
        return ['list' => $out];
    }

    /** @return array<int, array<int, int>> */
    private static function parseNpcs(): array
    {
        $ids = Request::post('npc_id', []);
        if (!is_array($ids)) {
            return [];
        }
        $xs = Request::post('npc_x', []);
        $ys = Request::post('npc_y', []);
        $out = [];
        foreach ($ids as $i => $rawId) {
            $s = trim((string) $rawId);
            if ($s === '') {
                continue;
            }
            $npcId = (int) $s;
            if ($npcId < 0) {
                continue;
            }
            $out[] = [
                $npcId,
                (int) (is_array($xs) ? ($xs[$i] ?? 0) : 0),
                (int) (is_array($ys) ? ($ys[$i] ?? 0) : 0),
            ];
        }
        return $out;
    }

    /**
     * Đọc cấu hình rớt đồ quái từ trang Quản lý Map.
     * map_id luôn bị khóa cứng vào $currentMapId:
     * - mob_id = NULL -> Mọi quái trong map này
     * - mob_id = X    -> Riêng quái X ở map này
     * (Rule toàn map map_id = NULL được quản lý riêng ở trang Quản lý Mob.)
     *
     * @return array{data?: array<string, mixed>, error?: string}
     */
    public static function readDropFromPost(int $currentMapId): array
    {
        $itemId = (int) Request::post('item_id', -1);
        if ($itemId < 0) {
            return ['error' => 'Vui lòng chọn vật phẩm hợp lệ.'];
        }
        $mapId = $currentMapId;
        $rawMob = trim((string) Request::post('mob_id', ''));
        $mobId = $rawMob === '' ? null : max(0, (int) $rawMob);

        $qMin = max(1, (int) Request::post('quantity_min', 1));
        $qMax = max($qMin, (int) Request::post('quantity_max', $qMin));
        $rate = max(0.0, min(100.0, (float) Request::post('rate_pct', 1.0)));
        $groupCode = strtoupper(trim((string) Request::post('group_code', 'COMMON')));
        if ($groupCode === '' || strlen($groupCode) > 32) {
            $groupCode = 'COMMON';
        }

        $opts = [];
        $optIds = Request::post('opt_id', []);
        $optMins = Request::post('opt_min', []);
        $optMaxs = Request::post('opt_max', []);
        $optRates = Request::post('opt_rate', []);
        if (is_array($optIds)) {
            foreach ($optIds as $i => $rawOid) {
                $s = trim((string) $rawOid);
                if ($s === '') {
                    continue;
                }
                $oid = (int) $s;
                $min = (int) (is_array($optMins) ? ($optMins[$i] ?? 0) : 0);
                $max = (int) (is_array($optMaxs) ? ($optMaxs[$i] ?? $min) : $min);
                if ($max < $min) {
                    $max = $min;
                }
                $oRateRaw = trim((string) (is_array($optRates) ? ($optRates[$i] ?? '') : ''));
                $oRate = $oRateRaw === '' ? 100.0 : max(0.0, min(100.0, (float) $oRateRaw));
                $opts[] = $oRate < 100.0 ? [$oid, $min, $max, round($oRate, 2)] : [$oid, $min, $max];
            }
        }

        return [
            'data' => [
                'map_id' => $mapId,
                'mob_id' => $mobId,
                'group_code' => $groupCode,
                'item_id' => $itemId,
                'quantity_min' => $qMin,
                'quantity_max' => $qMax,
                'rate_pct' => round($rate, 3),
                'options_json' => json_encode($opts, JSON_UNESCAPED_UNICODE),
                'owner_only' => 1,
                'note' => '',
                'is_active' => ((int) Request::post('is_active', 1)) === 1 ? 1 : 0,
            ],
        ];
    }
}
