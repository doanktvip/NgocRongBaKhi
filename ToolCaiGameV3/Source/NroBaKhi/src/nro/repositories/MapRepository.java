package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;
import nro.models.map.WayPoint;
import nro.models.player.system.Template.*;
import nro.repositories.interfaces.IMapRepository;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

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
    public static final List<NpcTemplate> NPC_TEMPLATES = new ArrayList<>();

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
     * Nạp bảng npc_template (6 cột chuẩn trong nrobakhi.sql):
     * id, name, head, body, leg, avatar
     */
    public void loadNpcTemplates(Connection con) throws SQLException {
        String sql = "SELECT id, name, head, body, leg, avatar FROM npc_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            NPC_TEMPLATES.clear();
            while (rs.next()) {
                NpcTemplate npcTemp = new NpcTemplate();
                npcTemp.id = rs.getByte("id");
                npcTemp.name = rs.getString("name");
                npcTemp.head = rs.getShort("head");
                npcTemp.body = rs.getShort("body");
                npcTemp.leg = rs.getShort("leg");
                npcTemp.avatar = rs.getInt("avatar");
                NPC_TEMPLATES.add(npcTemp);
            }
            Logger.success(Logger.RED + "Successfully loaded npc template (" + NPC_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Nạp bảng map_template kèm waypoints, mobs, npcs (13 cột chuẩn trong nrobakhi.sql):
     * id, NAME, zones, max_player, type, planet_id, bg_type, tile_id, bg_id, waypoints, mobs, npcs, genderType
     */
    public void loadMapTemplates(Connection con) throws SQLException {
        String sql = "SELECT id, NAME, zones, max_player, type, planet_id, bg_type, tile_id, bg_id, "
                + "waypoints, mobs, npcs, genderType FROM map_template ORDER BY id ASC";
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

                // Waypoints JSON (thứ tự 10 phần tử: [name, minX, minY, maxX, maxY, isEnter, isOffline, goMap, goX, goY])
                String wpStr = rs.getString("waypoints");
                if (wpStr != null && !wpStr.isEmpty()) {
                    JSONArray dataArray = (JSONArray) JSONValue.parse(wpStr
                            .replaceAll("\\[\"\\[", "[[")
                            .replaceAll("\\]\"\\]", "]]")
                            .replaceAll("\",\"", ",")
                    );
                    if (dataArray != null) {
                        for (int j = 0; j < dataArray.size(); j++) {
                            WayPoint wp = new WayPoint();
                            JSONArray darr = (JSONArray) dataArray.get(j);
                            if (darr != null && darr.size() >= 10) {
                                wp.name = String.valueOf(darr.get(0));
                                wp.minX = Short.parseShort(String.valueOf(darr.get(1)));
                                wp.minY = Short.parseShort(String.valueOf(darr.get(2)));
                                wp.maxX = Short.parseShort(String.valueOf(darr.get(3)));
                                wp.maxY = Short.parseShort(String.valueOf(darr.get(4)));
                                wp.isEnter = "1".equals(String.valueOf(darr.get(5))) || Boolean.parseBoolean(String.valueOf(darr.get(5)));
                                wp.isOffline = "1".equals(String.valueOf(darr.get(6))) || Boolean.parseBoolean(String.valueOf(darr.get(6)));
                                wp.goMap = Integer.parseInt(String.valueOf(darr.get(7)));
                                wp.goX = Short.parseShort(String.valueOf(darr.get(8)));
                                wp.goY = Short.parseShort(String.valueOf(darr.get(9)));
                                mapTemplate.wayPoints.add(wp);
                            } else if (darr != null && darr.size() >= 8) {
                                // Fallback định dạng 8 phần tử
                                wp.minX = Short.parseShort(String.valueOf(darr.get(0)));
                                wp.minY = Short.parseShort(String.valueOf(darr.get(1)));
                                wp.maxX = Short.parseShort(String.valueOf(darr.get(2)));
                                wp.maxY = Short.parseShort(String.valueOf(darr.get(3)));
                                wp.name = String.valueOf(darr.get(4));
                                wp.goMap = Integer.parseInt(String.valueOf(darr.get(5)));
                                wp.goX = Short.parseShort(String.valueOf(darr.get(6)));
                                wp.goY = Short.parseShort(String.valueOf(darr.get(7)));
                                mapTemplate.wayPoints.add(wp);
                            } else {
                                Logger.warning("Waypoint data không hợp lệ tại map id=" + mapTemplate.id + ": " + darr);
                            }
                        }
                    }
                }

                // Mobs JSON
                String mobStr = rs.getString("mobs");
                if (mobStr != null && !mobStr.isEmpty()) {
                    JSONArray dataArray = (JSONArray) JSONValue.parse(mobStr
                            .replaceAll("\\[\"\\[", "[[")
                            .replaceAll("\\]\"\\]", "]]")
                            .replaceAll("\",\"", ",")
                    );
                    if (dataArray != null) {
                        mapTemplate.mobTemp = new byte[dataArray.size()];
                        mapTemplate.mobLevel = new byte[dataArray.size()];
                        mapTemplate.mobHp = new int[dataArray.size()];
                        mapTemplate.mobX = new short[dataArray.size()];
                        mapTemplate.mobY = new short[dataArray.size()];
                        for (int j = 0; j < dataArray.size(); j++) {
                            JSONArray darr = (JSONArray) dataArray.get(j);
                            if (darr != null && darr.size() >= 5) {
                                mapTemplate.mobTemp[j] = Byte.parseByte(String.valueOf(darr.get(0)));
                                mapTemplate.mobLevel[j] = Byte.parseByte(String.valueOf(darr.get(1)));
                                mapTemplate.mobHp[j] = Integer.parseInt(String.valueOf(darr.get(2)));
                                mapTemplate.mobX[j] = Short.parseShort(String.valueOf(darr.get(3)));
                                mapTemplate.mobY[j] = Short.parseShort(String.valueOf(darr.get(4)));
                            }
                        }
                    }
                }

                // NPCs JSON
                String npcStr = rs.getString("npcs");
                if (npcStr != null && !npcStr.isEmpty()) {
                    JSONArray dataArray = (JSONArray) JSONValue.parse(npcStr
                            .replaceAll("\\[\"\\[", "[[")
                            .replaceAll("\\]\"\\]", "]]")
                            .replaceAll("\",\"", ",")
                    );
                    if (dataArray != null) {
                        mapTemplate.npcId = new byte[dataArray.size()];
                        mapTemplate.npcX = new short[dataArray.size()];
                        mapTemplate.npcY = new short[dataArray.size()];
                        for (int j = 0; j < dataArray.size(); j++) {
                            JSONArray darr = (JSONArray) dataArray.get(j);
                            if (darr != null && darr.size() >= 3) {
                                mapTemplate.npcId[j] = Byte.parseByte(String.valueOf(darr.get(0)));
                                mapTemplate.npcX[j] = Short.parseShort(String.valueOf(darr.get(1)));
                                mapTemplate.npcY[j] = Short.parseShort(String.valueOf(darr.get(2)));
                            }
                        }
                    }
                }

                list.add(mapTemplate);
            }
            MAP_TEMPLATES = list.toArray(new MapTemplate[0]);
            Logger.success(Logger.RED + "Successfully loaded map template (" + MAP_TEMPLATES.length + ")\n");
        }
    }
}
