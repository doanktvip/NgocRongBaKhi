package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.Collection;
import java.util.Collections;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import nro.data.LocalManager;
import nro.models.boss.BossData;
import nro.models.boss.BossTemplate;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Repository nạp và cache toàn bộ dữ liệu bảng `boss_template` (`nrobakhi_common`).
 * Hỗ trợ loadAll(Connection) lúc khởi động server và reload() nóng từ lệnh admin/WebBaKhi.
 */
public class BossRepository {

    private static final String SELECT_ACTIVE_SQL =
            "SELECT `id`, `code`, `name`, `gender`, `outfit_json`, `damage`, `hp`, "
            + "`damage_taken_type`, `damage_cap_pct`, `defense`, `dodge_rate`, `damage_reduction_pct`, "
            + "`map_join_json`, `zone_spawn_mode`, `skill_temp_json`, "
            + "`text_start_json`, `text_mid_json`, `text_end_json`, "
            + "`seconds_rest`, `max_alive`, `type_appear`, `appear_together_json`, "
            + "`boss_group`, `is_active` "
            + "FROM `boss_template` WHERE `is_active` = 1 ORDER BY `id` DESC";

    private static final BossRepository INSTANCE = new BossRepository();

    private final Map<Integer, BossTemplate> byId = new ConcurrentHashMap<>();
    private final Map<String, BossTemplate> byCode = new ConcurrentHashMap<>();
    private final Map<String, List<BossTemplate>> byGroup = new ConcurrentHashMap<>();

    public static BossRepository gI() {
        return INSTANCE;
    }

    /**
     * Nạp toàn bộ boss đang bật (is_active = 1) từ CSDL vào bộ nhớ.
     */
    public synchronized void loadAll(Connection con) throws SQLException {
        Map<Integer, BossTemplate> newById = new ConcurrentHashMap<>();
        Map<String, BossTemplate> newByCode = new ConcurrentHashMap<>();
        Map<String, List<BossTemplate>> newByGroup = new ConcurrentHashMap<>();

        try (PreparedStatement ps = con.prepareStatement(SELECT_ACTIVE_SQL);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                BossTemplate tpl = mapRow(rs);
                newById.put(tpl.id, tpl);
                if (tpl.code != null && !tpl.code.isBlank()) {
                    newByCode.put(tpl.code.toUpperCase(), tpl);
                }
                String groupKey = tpl.bossGroup != null ? tpl.bossGroup.toUpperCase() : "WORLD";
                newByGroup.computeIfAbsent(groupKey, k -> new ArrayList<>()).add(tpl);
            }
        }

        byId.clear();
        byId.putAll(newById);
        byCode.clear();
        byCode.putAll(newByCode);
        byGroup.clear();
        byGroup.putAll(newByGroup);

        Logger.success("Đã nạp " + byId.size() + " boss từ bảng boss_template.\n");
    }

    /**
     * Nạp lại nóng danh sách boss mà không cần khởi động lại server.
     */
    public boolean reload() {
        try (Connection con = LocalManager.getConnection()) {
            loadAll(con);
            return true;
        } catch (Exception e) {
            Logger.logException(BossRepository.class, e, "Lỗi reload boss_template");
            return false;
        }
    }

    public BossTemplate get(int id) {
        return byId.get(id);
    }

    public BossTemplate getByCode(String code) {
        if (code == null) {
            return null;
        }
        return byCode.get(code.toUpperCase());
    }

    public List<BossTemplate> getByGroup(String group) {
        if (group == null) {
            return Collections.emptyList();
        }
        List<BossTemplate> list = byGroup.get(group.toUpperCase());
        return list != null ? Collections.unmodifiableList(list) : Collections.emptyList();
    }

    public Collection<BossTemplate> getAll() {
        return Collections.unmodifiableCollection(byId.values());
    }

    /**
     * Lấy nhanh BossData theo BossID (trả về null nếu chưa có hoặc đang bị tắt).
     */
    public BossData getBossData(int id) {
        BossTemplate tpl = byId.get(id);
        return tpl != null ? tpl.toBossData() : null;
    }

    private BossTemplate mapRow(ResultSet rs) throws SQLException {
        BossTemplate tpl = new BossTemplate();
        tpl.id = rs.getInt("id");
        tpl.code = rs.getString("code");
        tpl.name = rs.getString("name");
        tpl.gender = rs.getByte("gender");
        tpl.outfit = parseShortArray(rs.getString("outfit_json"), 6);
        tpl.damage = rs.getLong("damage");
        tpl.hp = rs.getLong("hp");
        tpl.damageTakenType = rs.getByte("damage_taken_type");
        tpl.damageCapPct = rs.getDouble("damage_cap_pct");
        tpl.defense = rs.getInt("defense");
        tpl.dodgeRate = rs.getInt("dodge_rate");
        tpl.damageReductionPct = rs.getInt("damage_reduction_pct");
        tpl.mapJoin = parseIntArray(rs.getString("map_join_json"));
        tpl.zoneSpawnMode = rs.getByte("zone_spawn_mode");
        tpl.skillTemp = parseSkillMatrix(rs.getString("skill_temp_json"));
        tpl.textStart = parseStringArray(rs.getString("text_start_json"));
        tpl.textMid = parseStringArray(rs.getString("text_mid_json"));
        tpl.textEnd = parseStringArray(rs.getString("text_end_json"));
        tpl.secondsRest = rs.getInt("seconds_rest");
        tpl.maxAlive = Math.max(1, rs.getInt("max_alive"));
        tpl.typeAppear = rs.getByte("type_appear");
        tpl.appearTogether = parseNullableIntArray(rs.getString("appear_together_json"));
        tpl.bossGroup = rs.getString("boss_group");
        tpl.active = rs.getInt("is_active") == 1;
        return tpl;
    }

    private static short[] parseShortArray(String json, int minSize) {
        short[] res = new short[minSize];
        for (int i = 0; i < minSize; i++) {
            res[i] = -1;
        }
        if (json == null || json.isBlank()) {
            return res;
        }
        Object parsed = JSONValue.parse(json);
        if (parsed instanceof JSONArray arr) {
            int len = Math.max(minSize, arr.size());
            if (len > res.length) {
                short[] bigger = new short[len];
                for (int i = 0; i < len; i++) {
                    bigger[i] = -1;
                }
                res = bigger;
            }
            for (int i = 0; i < arr.size(); i++) {
                res[i] = ((Number) arr.get(i)).shortValue();
            }
        }
        return res;
    }

    private static int[] parseIntArray(String json) {
        if (json == null || json.isBlank()) {
            return new int[]{};
        }
        Object parsed = JSONValue.parse(json);
        if (parsed instanceof JSONArray arr) {
            int[] res = new int[arr.size()];
            for (int i = 0; i < arr.size(); i++) {
                res[i] = ((Number) arr.get(i)).intValue();
            }
            return res;
        }
        return new int[]{};
    }

    private static int[] parseNullableIntArray(String json) {
        if (json == null || json.isBlank()) {
            return null;
        }
        int[] arr = parseIntArray(json);
        return arr.length > 0 ? arr : null;
    }

    private static int[][] parseSkillMatrix(String json) {
        if (json == null || json.isBlank()) {
            return new int[][]{};
        }
        Object parsed = JSONValue.parse(json);
        if (parsed instanceof JSONArray arr) {
            int[][] res = new int[arr.size()][];
            for (int i = 0; i < arr.size(); i++) {
                if (arr.get(i) instanceof JSONArray row) {
                    res[i] = new int[row.size()];
                    for (int j = 0; j < row.size(); j++) {
                        res[i][j] = ((Number) row.get(j)).intValue();
                    }
                } else {
                    res[i] = new int[]{};
                }
            }
            return res;
        }
        return new int[][]{};
    }

    private static String[] parseStringArray(String json) {
        if (json == null || json.isBlank()) {
            return new String[]{};
        }
        Object parsed = JSONValue.parse(json);
        if (parsed instanceof JSONArray arr) {
            String[] res = new String[arr.size()];
            for (int i = 0; i < arr.size(); i++) {
                res[i] = String.valueOf(arr.get(i));
            }
            return res;
        }
        return new String[]{};
    }
}