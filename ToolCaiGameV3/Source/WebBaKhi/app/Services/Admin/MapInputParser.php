<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Core\Request;

class MapInputParser
{
    /** @return array{data?: array<string, mixed>, map_npcs?: array<int, array{npc_id: int, x: int, y: int, is_active: int, event_code: string|null}>, map_mobs?: array<int, array{mob_id: int, level: int, hp: int, dame: int|null, def: int, dodge: int, damage_mode: string, damage_cap_value: float|null, x: int, y: int, respawn_ms: int|null, is_active: int}>, map_waypoints?: array<int, array{name: string, min_x: int, min_y: int, max_x: int, max_y: int, is_enter: int, is_offline: int, go_map: int, go_x: int, go_y: int, is_active: int, event_code: string|null}>, error?: string} */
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
        $isActive = ((int) Request::post('is_active', 1)) === 1 ? 1 : 0;
        $eventCodeRaw = trim((string) Request::post('event_code', ''));
        if (mb_strlen($eventCodeRaw) > 64) {
            return ['error' => 'Mã sự kiện của map tối đa 64 ký tự.'];
        }
        // Cổng dịch chuyển: chi tiết map_waypoints + JSON tương thích ngược map_template.waypoints (chỉ is_active = 1)
        $mapWaypoints = self::parseMapWaypoints();
        $activeWaypoints = [];
        foreach ($mapWaypoints as $wp) {
            if ($wp['is_active'] === 1) {
                $activeWaypoints[] = [
                    $wp['name'],
                    $wp['min_x'],
                    $wp['min_y'],
                    $wp['max_x'],
                    $wp['max_y'],
                    $wp['is_enter'],
                    $wp['is_offline'],
                    $wp['go_map'],
                    $wp['go_x'],
                    $wp['go_y'],
                ];
            }
        }
        // Quái: chi tiết map_mobs
        $mobs = self::parseMapMobs();
        if (isset($mobs['error'])) {
            return ['error' => $mobs['error']];
        }
        // NPC: chi tiết map_npcs
        $mapNpcs = self::parseMapNpcs();

        $data = [
            'NAME' => $name,
            'zones' => $zones,
            'max_player' => $maxPlayer,
            'type' => $type,
            'planet_id' => $planetId,
            'waypoints' => json_encode($activeWaypoints, JSON_UNESCAPED_UNICODE),
            'genderType' => $genderType,
            'is_active' => $isActive,
            'event_code' => $eventCodeRaw !== '' ? $eventCodeRaw : null,
        ];
        if ($isCreate) {
            $data['id'] = $id;
            $data['bg_type'] = max(0, (int) Request::post('bg_type', 0));
            $data['tile_id'] = max(0, (int) Request::post('tile_id', 1));
            $data['bg_id'] = max(0, (int) Request::post('bg_id', 0));
        }
        return [
            'data' => $data,
            'map_npcs' => $mapNpcs,
            'map_mobs' => $mobs['list'],
            'map_waypoints' => $mapWaypoints,
        ];
    }

    /** @return array<int, array{name: string, min_x: int, min_y: int, max_x: int, max_y: int, is_enter: int, is_offline: int, go_map: int, go_x: int, go_y: int, is_active: int, event_code: string|null}> */
    private static function parseMapWaypoints(): array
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
        $isActives = Request::post('wp_is_active', []);
        $events = Request::post('wp_event_code', []);
        $out = [];
        foreach ($names as $i => $rawName) {
            $nm = trim((string) $rawName);
            $goMap = (int) (is_array($goMaps) ? ($goMaps[$i] ?? -1) : -1);
            if ($nm === '' || $goMap < 0) {
                continue;
            }
            $evRaw = is_array($events) && array_key_exists($i, $events)
                ? trim((string) $events[$i])
                : '';
            if (mb_strlen($evRaw) > 64) {
                $evRaw = mb_substr($evRaw, 0, 64);
            }
            $activeVal = is_array($isActives) && array_key_exists($i, $isActives)
                ? (((int) $isActives[$i]) === 1 ? 1 : 0)
                : 1;
            $out[] = [
                'name'       => mb_substr($nm, 0, 100),
                'min_x'      => (int) (is_array($minXs) ? ($minXs[$i] ?? 0) : 0),
                'min_y'      => (int) (is_array($minYs) ? ($minYs[$i] ?? 0) : 0),
                'max_x'      => (int) (is_array($maxXs) ? ($maxXs[$i] ?? 0) : 0),
                'max_y'      => (int) (is_array($maxYs) ? ($maxYs[$i] ?? 0) : 0),
                'is_enter'   => ((int) (is_array($isEnters) ? ($isEnters[$i] ?? 0) : 0)) === 1 ? 1 : 0,
                'is_offline' => ((int) (is_array($isOfflines) ? ($isOfflines[$i] ?? 0) : 0)) === 1 ? 1 : 0,
                'go_map'     => $goMap,
                'go_x'       => (int) (is_array($goXs) ? ($goXs[$i] ?? 0) : 0),
                'go_y'       => (int) (is_array($goYs) ? ($goYs[$i] ?? 0) : 0),
                'is_active'  => $activeVal,
                'event_code' => $evRaw !== '' ? $evRaw : null,
            ];
        }
        return $out;
    }

    /** @return array{list?: array<int, array{mob_id: int, level: int, hp: int, dame: int|null, def: int, dodge: int, damage_mode: string, damage_cap_value: float|null, x: int, y: int, respawn_ms: int|null, is_active: int}>, error?: string} */
    private static function parseMapMobs(): array
    {
        $ids = Request::post('mob_id', []);
        if (!is_array($ids)) {
            return ['list' => []];
        }
        $levels = Request::post('mob_level', []);
        $hps = Request::post('mob_hp', []);
        $dames = Request::post('mob_dame', []);
        $defs = Request::post('mob_def', []);
        $dodges = Request::post('mob_dodge', []);
        $damageModes = Request::post('mob_damage_mode', []);
        $damageCaps = Request::post('mob_damage_cap', []);
        $xs = Request::post('mob_x', []);
        $ys = Request::post('mob_y', []);
        $respawns = Request::post('mob_respawn_ms', []);
        $actives = Request::post('mob_is_active', []);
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
            $dameRaw = is_array($dames) && array_key_exists($i, $dames) ? trim((string) $dames[$i]) : '';
            $dame = null;
            if ($dameRaw !== '') {
                $dameVal = (int) $dameRaw;
                if ($dameVal < 0) {
                    return ['error' => 'Sức đánh của quái phải >= 0 (hoặc để trống).'];
                }
                $dame = $dameVal;
            }
            $defVal = max(0, (int) (is_array($defs) ? ($defs[$i] ?? 0) : 0));
            $dodgeRaw = is_array($dodges) && array_key_exists($i, $dodges) ? trim((string) $dodges[$i]) : '0';
            $dodgeVal = $dodgeRaw === '' ? 0 : (int) $dodgeRaw;
            if ($dodgeVal < 0 || $dodgeVal > 80) {
                return ['error' => 'Né đòn của quái phải trong khoảng 0 đến 80%.'];
            }
            $modeRaw = is_array($damageModes) && array_key_exists($i, $damageModes)
                ? trim((string) $damageModes[$i])
                : 'normal';
            if (!in_array($modeRaw, ['normal', 'max_hp_percent', 'fixed_hit'], true)) {
                $modeRaw = 'normal';
            }
            $capRaw = is_array($damageCaps) && array_key_exists($i, $damageCaps)
                ? trim((string) $damageCaps[$i])
                : '';
            $damageCap = null;
            if ($modeRaw === 'max_hp_percent') {
                if ($capRaw === '' || !is_numeric($capRaw)) {
                    return ['error' => 'Quái chọn "Trần % HP/đòn" phải nhập giới hạn từ 0.01 đến 100.'];
                }
                $capVal = round((float) $capRaw, 2);
                if ($capVal < 0.01 || $capVal > 100.0) {
                    return ['error' => 'Giá trị trần % HP/đòn phải nằm trong khoảng 0.01 đến 100.'];
                }
                $damageCap = $capVal;
            } elseif ($modeRaw === 'fixed_hit') {
                if ($capRaw === '' || !is_numeric($capRaw)) {
                    return ['error' => 'Quái chọn "Cố định HP/đòn" phải nhập giá trị >= 1.'];
                }
                $capVal = round((float) $capRaw, 2);
                if ($capVal < 1.0 || $capVal > 9999.99) {
                    return ['error' => 'Giá trị cố định HP/đòn phải nằm trong khoảng 1 đến 9999.99.'];
                }
                $damageCap = $capVal;
            }
            $respawnRaw = is_array($respawns) && array_key_exists($i, $respawns) ? trim((string) $respawns[$i]) : '';
            $respawnMs = null;
            if ($respawnRaw !== '') {
                $respawnVal = (int) $respawnRaw;
                if ($respawnVal < 0) {
                    return ['error' => 'Thời gian hồi sinh (ms) phải >= 0 (hoặc để trống).'];
                }
                $respawnMs = $respawnVal;
            }
            $isActive = is_array($actives) && array_key_exists($i, $actives)
                ? (((int) $actives[$i]) === 1 ? 1 : 0)
                : 1;

            $out[] = [
                'mob_id'           => $mobId,
                'level'            => $level,
                'hp'               => $hp,
                'dame'             => $dame,
                'def'              => $defVal,
                'dodge'            => $dodgeVal,
                'damage_mode'      => $modeRaw,
                'damage_cap_value' => $damageCap,
                'x'                => (int) (is_array($xs) ? ($xs[$i] ?? 0) : 0),
                'y'                => (int) (is_array($ys) ? ($ys[$i] ?? 0) : 0),
                'respawn_ms'       => $respawnMs,
                'is_active'        => $isActive,
            ];
        }
        return ['list' => $out];
    }

    /** @return array<int, array{npc_id: int, x: int, y: int, is_active: int, event_code: string|null}> */
    private static function parseMapNpcs(): array
    {
        $ids = Request::post('npc_id', []);
        if (!is_array($ids)) {
            return [];
        }
        $xs = Request::post('npc_x', []);
        $ys = Request::post('npc_y', []);
        $actives = Request::post('npc_is_active', []);
        $events = Request::post('npc_event_code', []);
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
            $activeVal = is_array($actives) && array_key_exists($i, $actives)
                ? (((int) $actives[$i]) === 1 ? 1 : 0)
                : 1;
            $evRaw = is_array($events) && array_key_exists($i, $events)
                ? trim((string) $events[$i])
                : '';
            if (mb_strlen($evRaw) > 64) {
                $evRaw = mb_substr($evRaw, 0, 64);
            }
            $out[] = [
                'npc_id'     => $npcId,
                'x'          => (int) (is_array($xs) ? ($xs[$i] ?? 0) : 0),
                'y'          => (int) (is_array($ys) ? ($ys[$i] ?? 0) : 0),
                'is_active'  => $activeVal,
                'event_code' => $evRaw !== '' ? $evRaw : null,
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
