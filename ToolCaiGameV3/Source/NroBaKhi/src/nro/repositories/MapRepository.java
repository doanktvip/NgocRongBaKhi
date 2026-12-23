package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.Collections;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import nro.models.map.WayPoint;
import nro.models.npc.Npc;
import nro.models.player.system.Template.MapMobSpawn;
import nro.models.player.system.Template.MapTemplate;
import nro.models.player.system.Template.MobTemplate;
import nro.models.player.system.Template.NpcTemplate;
import nro.repositories.interfaces.IMapRepository;
import nro.server.Manager;
import nro.utils.Logger;

/**
 * Repository phụ trách truy vấn dữ liệu các bảng bản đồ:
 * map_template, mob_template, npc_template
 * 
 * Toàn bộ câu lệnh SQL và mapping cột chuẩn hóa 100% theo nrobakhi.sql.
 * 
 * @author NgocRongBaKhi
 */
public class MapRepository implements IMapRepository {

    public static MapTemplate[] MAP_TEMPLATES;
    public static final List<MobTemplate> MOB_TEMPLATES = new ArrayList<>();
    public static volatile List<NpcTemplate> NPC_TEMPLATES = Collections.emptyList();

    private static final MapRepository INSTANCE = new MapRepository();

    public static MapRepository gI() {
        return INSTANCE;
    }

    /**
     * Nạp toàn bộ dữ liệu bản đồ, quái, NPC từ CSDL vào Manager
     */
    public void loadAll(Connection con) throws Exception {
        loadMobTemplates(con);
        loadNpcTemplates(con);
        loadMapTemplates(con);
    }

    /**
     * Nạp bảng mob_template (6 cột chuẩn trong nrobakhi.sql):
     * id, type, name, range_move, dart_type, speed
     */
    public void loadMobTemplates(Connection con) throws SQLException {
        String sql = "SELECT id, type, name, range_move, dart_type, speed FROM mob_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            MOB_TEMPLATES.clear();
            while (rs.next()) {
                MobTemplate mobTemp = new MobTemplate();
                mobTemp.id = rs.getByte("id");
                mobTemp.type = rs.getByte("type");
                mobTemp.name = rs.getString("name");
                mobTemp.rangeMove = rs.getByte("range_move");
                mobTemp.dartType = rs.getByte("dart_type");
                mobTemp.speed = rs.getByte("speed");
                mobTemp.hp = 0;
                mobTemp.percentDame = 0;
                mobTemp.percentTiemNang = 0;
                MOB_TEMPLATES.add(mobTemp);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded mob template (" + MOB_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Nạp bảng npc_template (giữ nguyên 6 cột gốc gửi client + đọc thêm render_type, spawn_scope, event_code).
     * Swap nguyên tử để hot-reload an toàn khi người chơi đang online.
     */
    public void loadNpcTemplates(Connection con) throws SQLException {
        String sql = "SELECT id, name, head, body, leg, avatar, layer_mode, render_type, spawn_scope, event_code FROM npc_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            List<NpcTemplate> next = new ArrayList<>();
            while (rs.next()) {
                NpcTemplate npcTemp = new NpcTemplate();
                npcTemp.id = rs.getByte("id");
                npcTemp.name = rs.getString("name");
                npcTemp.head = rs.getShort("head");
                npcTemp.body = rs.getShort("body");
                npcTemp.leg = rs.getShort("leg");
                npcTemp.avatar = rs.getInt("avatar");
                npcTemp.layerMode = rs.getByte("layer_mode");
                String rType = rs.getString("render_type");
                String sScope = rs.getString("spawn_scope");
                String evCode = rs.getString("event_code");
                npcTemp.renderType = (rType == null || rType.isBlank()) ? "character" : rType.trim();
                npcTemp.spawnScope = (sScope == null || sScope.isBlank()) ? "global" : sScope.trim();
                npcTemp.eventCode = (evCode == null || evCode.isBlank()) ? null : evCode.trim();
                next.add(npcTemp);
            }
            NPC_TEMPLATES = Collections.unmodifiableList(next);
            Manager.NPC_TEMPLATES = NPC_TEMPLATES;
            Logger.success(Logger.RED + "Successfully loaded npc template (" + NPC_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Đồng bộ nóng event_code cho các NPC đang đứng trên bản đồ từ bảng map_npcs
     * (không thay đổi cấu trúc mảng map.npcs của người chơi đang online).
     */
    public int reloadNpcEventCodes(Connection con) throws SQLException {
        Map<String, String> placementEvents = new HashMap<>();
        String sql = "SELECT map_id, npc_id, is_active, event_code FROM map_npcs";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                if (rs.getInt("is_active") != 1) {
                    continue;
                }
                int mid = rs.getInt("map_id");
                int nid = rs.getInt("npc_id");
                String ev = rs.getString("event_code");
                String cleanEv = (ev == null || ev.isBlank()) ? null : ev.trim();
                placementEvents.put(mid + ":" + nid, cleanEv);
            }
        }
        int updated = 0;
        for (int i = Manager.NPCS.size() - 1; i >= 0; i--) {
            Npc npc = Manager.NPCS.get(i);
            if (npc == null) {
                continue;
            }
            String key = npc.mapId + ":" + npc.tempId;
            if (placementEvents.containsKey(key)) {
                npc.eventCode = placementEvents.get(key);
                updated++;
            }
        }
        return updated;
    }

    private record MapNpcRow(byte npcId, short x, short y, String eventCode) {
    }

    /**
     * Nạp bảng map_template kèm waypoints (từ map_waypoints), mobs (từ map_mobs) và npcs (từ map_npcs).
     */
    public void loadMapTemplates(Connection con) throws SQLException {
        Map<Integer, List<WayPoint>> mapWaypointsByMap = new HashMap<>();
        String mapWpSql = "SELECT map_id, name, min_x, min_y, max_x, max_y, is_enter, is_offline, "
                + "go_map, go_x, go_y, is_active, event_code "
                + "FROM map_waypoints ORDER BY map_id ASC, sort_order ASC, id ASC";
        try (PreparedStatement mwPs = con.prepareStatement(mapWpSql);
             ResultSet mwRs = mwPs.executeQuery()) {
            while (mwRs.next()) {
                int mid = mwRs.getInt("map_id");
                if (mwRs.getInt("is_active") != 1) {
                    continue;
                }
                WayPoint wp = new WayPoint();
                wp.name = mwRs.getString("name");
                wp.minX = mwRs.getShort("min_x");
                wp.minY = mwRs.getShort("min_y");
                wp.maxX = mwRs.getShort("max_x");
                wp.maxY = mwRs.getShort("max_y");
                wp.isEnter = mwRs.getInt("is_enter") == 1;
                wp.isOffline = mwRs.getInt("is_offline") == 1;
                wp.goMap = mwRs.getInt("go_map");
                wp.goX = mwRs.getShort("go_x");
                wp.goY = mwRs.getShort("go_y");
                String ev = mwRs.getString("event_code");
                wp.eventCode = (ev == null || ev.isBlank()) ? null : ev.trim();
                mapWaypointsByMap.computeIfAbsent(mid, k -> new ArrayList<>()).add(wp);
            }
        } catch (SQLException e) {
            Logger.warning("Khong doc duoc bang map_waypoints: " + e.getMessage());
        }

        Map<Integer, List<MapNpcRow>> mapNpcsByMap = new HashMap<>();
        String mapNpcSql = "SELECT map_id, npc_id, x, y, is_active, event_code "
                + "FROM map_npcs ORDER BY map_id ASC, sort_order ASC, id ASC";
        try (PreparedStatement mnPs = con.prepareStatement(mapNpcSql);
             ResultSet mnRs = mnPs.executeQuery()) {
            while (mnRs.next()) {
                int mid = mnRs.getInt("map_id");
                if (mnRs.getInt("is_active") != 1) {
                    continue;
                }
                String ev = mnRs.getString("event_code");
                String evClean = (ev == null || ev.isBlank()) ? null : ev.trim();
                mapNpcsByMap
                        .computeIfAbsent(mid, k -> new ArrayList<>())
                        .add(new MapNpcRow(
                                mnRs.getByte("npc_id"),
                                mnRs.getShort("x"),
                                mnRs.getShort("y"),
                                evClean
                        ));
            }
        } catch (SQLException e) {
            Logger.warning("Khong doc duoc bang map_npcs: " + e.getMessage());
        }

        Map<Integer, List<MapMobSpawn>> mapMobsByMap = new HashMap<>();
        String mapMobSql = "SELECT map_id, mob_id, level, hp, dame, def, dodge, damage_mode, damage_cap_value, x, y, respawn_ms, is_active "
                + "FROM map_mobs ORDER BY map_id ASC, sort_order ASC, id ASC";
        try (PreparedStatement mmPs = con.prepareStatement(mapMobSql);
             ResultSet mmRs = mmPs.executeQuery()) {
            while (mmRs.next()) {
                int mid = mmRs.getInt("map_id");
                if (mmRs.getInt("is_active") != 1) {
                    continue;
                }
                Long dameObj = mmRs.getObject("dame") != null ? mmRs.getLong("dame") : null;
                Integer respawnObj = mmRs.getObject("respawn_ms") != null ? mmRs.getInt("respawn_ms") : null;
                int defVal = Math.max(0, mmRs.getInt("def"));
                int dodgeVal = Math.max(0, Math.min(80, mmRs.getInt("dodge")));
                String dmgModeRaw = mmRs.getString("damage_mode");
                String dmgMode = (dmgModeRaw == null || dmgModeRaw.isBlank()) ? "normal" : dmgModeRaw.trim();
                if (!"normal".equals(dmgMode) && !"max_hp_percent".equals(dmgMode) && !"fixed_hit".equals(dmgMode)) {
                    dmgMode = "normal";
                }
                double dmgCapVal = mmRs.getObject("damage_cap_value") != null ? mmRs.getDouble("damage_cap_value") : 0.0;
                mapMobsByMap
                        .computeIfAbsent(mid, k -> new ArrayList<>())
                        .add(new MapMobSpawn(
                                mmRs.getByte("mob_id"),
                                mmRs.getByte("level"),
                                Math.max(1L, mmRs.getLong("hp")),
                                dameObj,
                                defVal,
                                dodgeVal,
                                dmgMode,
                                dmgCapVal,
                                mmRs.getShort("x"),
                                mmRs.getShort("y"),
                                respawnObj
                        ));
            }
        } catch (SQLException e) {
            Logger.warning("Khong doc duoc bang map_mobs: " + e.getMessage());
        }

        String sql = "SELECT id, NAME, zones, max_player, type, planet_id, bg_type, tile_id, bg_id, "
                + "genderType, is_active, event_code FROM map_template ORDER BY id ASC";
        List<MapTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                MapTemplate mapTemplate = new MapTemplate();
                mapTemplate.id = rs.getInt("id");
                mapTemplate.name = rs.getString("NAME");
                mapTemplate.zones = rs.getByte("zones");
                mapTemplate.maxPlayerPerZone = rs.getByte("max_player");
                mapTemplate.type = rs.getByte("type");
                mapTemplate.planetId = rs.getByte("planet_id");
                mapTemplate.bgType = rs.getByte("bg_type");
                mapTemplate.tileId = rs.getByte("tile_id");
                mapTemplate.bgId = rs.getByte("bg_id");
                mapTemplate.genderType = rs.getByte("genderType");
                mapTemplate.isActive = rs.getInt("is_active") == 1;
                String mapEv = rs.getString("event_code");
                mapTemplate.eventCode = (mapEv == null || mapEv.isBlank()) ? null : mapEv.trim();

                // Waypoints (nguồn duy nhất từ bảng quan hệ map_waypoints)
                mapTemplate.wayPoints.addAll(mapWaypointsByMap.getOrDefault(mapTemplate.id, List.of()));

                // Mobs (nguồn duy nhất từ bảng quan hệ map_mobs)
                List<MapMobSpawn> mobRows = mapMobsByMap.getOrDefault(mapTemplate.id, List.of());
                mapTemplate.mobSpawns = new ArrayList<>(mobRows);
                mapTemplate.mobTemp = new byte[mobRows.size()];
                mapTemplate.mobLevel = new byte[mobRows.size()];
                mapTemplate.mobHp = new int[mobRows.size()];
                mapTemplate.mobX = new short[mobRows.size()];
                mapTemplate.mobY = new short[mobRows.size()];
                for (int j = 0; j < mobRows.size(); j++) {
                    MapMobSpawn sp = mobRows.get(j);
                    mapTemplate.mobTemp[j] = sp.mobId();
                    mapTemplate.mobLevel[j] = sp.level();
                    mapTemplate.mobHp[j] = (int) Math.min(Integer.MAX_VALUE, Math.max(1L, sp.hp()));
                    mapTemplate.mobX[j] = sp.x();
                    mapTemplate.mobY[j] = sp.y();
                }

                // NPCs (nguồn duy nhất từ bảng quan hệ map_npcs)
                List<MapNpcRow> npcRows = mapNpcsByMap.getOrDefault(mapTemplate.id, List.of());
                mapTemplate.npcId = new byte[npcRows.size()];
                mapTemplate.npcX = new short[npcRows.size()];
                mapTemplate.npcY = new short[npcRows.size()];
                mapTemplate.npcEventCode = new String[npcRows.size()];
                for (int j = 0; j < npcRows.size(); j++) {
                    MapNpcRow row = npcRows.get(j);
                    mapTemplate.npcId[j] = row.npcId();
                    mapTemplate.npcX[j] = row.x();
                    mapTemplate.npcY[j] = row.y();
                    mapTemplate.npcEventCode[j] = row.eventCode();
                }

                list.add(mapTemplate);
            }
            MAP_TEMPLATES = list.toArray(new MapTemplate[0]);
            Logger.success(Logger.RED + "Successfully loaded map template (" + MAP_TEMPLATES.length + ")\n");
        }
    }
}
