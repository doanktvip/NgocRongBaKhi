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
        $bgType = max(0, (int) Request::post('bg_type', 0));
        $tileId = max(0, (int) Request::post('tile_id', 1));
        $bgId = max(0, (int) Request::post('bg_id', 0));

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
            'bg_type' => $bgType,
            'tile_id' => $tileId,
            'bg_id' => $bgId,
            'waypoints' => json_encode($waypoints, JSON_UNESCAPED_UNICODE),
            'mobs' => json_encode($mobs['list'], JSON_UNESCAPED_UNICODE),
            'npcs' => json_encode($npcs, JSON_UNESCAPED_UNICODE),
            'genderType' => $genderType,
        ];
        if ($isCreate) {
            $data['id'] = $id;
        }
        return ['data' => $data];
    }

    /** @return array<int, array<int, int|string>> */
    private static function parseWaypoints(): array
    {
        $names = $_POST['wp_name'] ?? [];
        if (!is_array($names)) {
            return [];
        }
        $out = [];
        foreach ($names as $i => $rawName) {
            $nm = trim((string) $rawName);
            $goMap = (int) ($_POST['wp_go_map'][$i] ?? -1);
            if ($nm === '' || $goMap < 0) {
                continue;
            }
            $out[] = [
                $nm,
                (int) ($_POST['wp_min_x'][$i] ?? 0),
                (int) ($_POST['wp_min_y'][$i] ?? 0),
                (int) ($_POST['wp_max_x'][$i] ?? 0),
                (int) ($_POST['wp_max_y'][$i] ?? 0),
                ((int) ($_POST['wp_is_enter'][$i] ?? 0)) === 1 ? 1 : 0,
                ((int) ($_POST['wp_is_offline'][$i] ?? 0)) === 1 ? 1 : 0,
                $goMap,
                (int) ($_POST['wp_go_x'][$i] ?? 0),
                (int) ($_POST['wp_go_y'][$i] ?? 0),
            ];
        }
        return $out;
    }

    /** @return array{list?: array<int, array<int, int>>, error?: string} */
    private static function parseMobs(): array
    {
        $ids = $_POST['mob_id'] ?? [];
        if (!is_array($ids)) {
            return ['list' => []];
        }
        $out = [];
        foreach ($ids as $i => $rawId) {
            $s = trim((string) $rawId);
            if ($s === '') {
                continue;
            }
            $mobId = (int) $s;
            $level = max(1, (int) ($_POST['mob_level'][$i] ?? 1));
            $hp = (int) ($_POST['mob_hp'][$i] ?? 0);
            if ($mobId < 0 || $hp <= 0) {
                return ['error' => 'Mỗi quái phải có mobId >= 0 và HP > 0.'];
            }
            $out[] = [
                $mobId,
                $level,
                $hp,
                (int) ($_POST['mob_x'][$i] ?? 0),
                (int) ($_POST['mob_y'][$i] ?? 0),
            ];
        }
        return ['list' => $out];
    }

    /** @return array<int, array<int, int>> */
    private static function parseNpcs(): array
    {
        $ids = $_POST['npc_id'] ?? [];
        if (!is_array($ids)) {
            return [];
        }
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
                (int) ($_POST['npc_x'][$i] ?? 0),
                (int) ($_POST['npc_y'][$i] ?? 0),
            ];
        }
        return $out;
    }

    /** @return array{data?: array<string, mixed>, error?: string} */
    public static function readDropFromPost(int $currentMapId): array
    {
        $itemId = (int) Request::post('item_id', -1);
        if ($itemId < 0) {
            return ['error' => 'Vui lòng chọn vật phẩm hợp lệ.'];
        }
        $scope = (string) Request::post('scope', 'map');
        $mapId = $scope === 'global' ? null : $currentMapId;
        $rawMob = trim((string) Request::post('mob_id', ''));
        $mobId = $rawMob === '' ? null : max(0, (int) $rawMob);

        if ($mapId === null && $mobId === null) {
            return ['error' => 'Phải chọn ít nhất 1 phạm vi: áp dụng riêng map này hoặc chọn loài mob cụ thể.'];
        }

        $qMin = max(1, (int) Request::post('quantity_min', 1));
        $qMax = max($qMin, (int) Request::post('quantity_max', $qMin));
        $rate = max(0.0, min(100.0, (float) Request::post('rate_pct', 1.0)));
        $groupCode = strtoupper(trim((string) Request::post('group_code', 'COMMON')));
        if ($groupCode === '' || strlen($groupCode) > 32) {
            $groupCode = 'COMMON';
        }

        $opts = [];
        $optIds = $_POST['opt_id'] ?? [];
        if (is_array($optIds)) {
            foreach ($optIds as $i => $rawOid) {
                $s = trim((string) $rawOid);
                if ($s === '') {
                    continue;
                }
                $oid = (int) $s;
                $min = (int) ($_POST['opt_min'][$i] ?? 0);
                $max = (int) ($_POST['opt_max'][$i] ?? $min);
                if ($max < $min) {
                    $max = $min;
                }
                $oRateRaw = trim((string) ($_POST['opt_rate'][$i] ?? ''));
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
                'owner_only' => ((int) Request::post('owner_only', 1)) === 1 ? 1 : 0,
                'note' => mb_substr(trim((string) Request::post('note', '')), 0, 255),
                'is_active' => ((int) Request::post('is_active', 1)) === 1 ? 1 : 0,
            ],
        ];
    }
}