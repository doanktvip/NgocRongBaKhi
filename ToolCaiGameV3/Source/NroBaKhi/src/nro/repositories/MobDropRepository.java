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
import nro.utils.Logger;

/**
 * Cache đọc thread-safe (swap nguyên tử) cho mob_drop_template và boss_drop_template từ nrobakhi_common.
 */
public final class MobDropRepository {

    public record MobDropRule(
            int id,
            Integer mapId,
            Integer mobId,
            String groupCode,
            int itemId,
            int quantityMin,
            int quantityMax,
            double ratePct,
            String optionsJson,
            boolean ownerOnly
    ) {
    }

    public record BossDropRule(
            int id,
            int bossId,
            String groupCode,
            int itemId,
            int quantityMin,
            int quantityMax,
            int dropCount,
            double ratePct,
            String optionsJson,
            boolean ownerOnly
    ) {
    }

    private static final MobDropRepository INSTANCE = new MobDropRepository();

    private volatile List<MobDropRule> mobDrops = Collections.emptyList();
    private volatile Map<Integer, List<MobDropRule>> mobDropsByMap = Collections.emptyMap();
    private volatile Map<Integer, List<BossDropRule>> bossDropsByBoss = Collections.emptyMap();

    private MobDropRepository() {
    }

    public static MobDropRepository gI() {
        return INSTANCE;
    }

    public int loadMobDrops(Connection con) throws SQLException {
        String sql = "SELECT id, map_id, mob_id, group_code, item_id, quantity_min, quantity_max, "
                + "rate_pct, options_json, owner_only "
                + "FROM mob_drop_template WHERE is_active = 1 ORDER BY id ASC";
        List<MobDropRule> nextAll = new ArrayList<>();
        Map<Integer, List<MobDropRule>> nextByMap = new HashMap<>();

        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                Integer mapId = rs.getObject("map_id") != null ? rs.getInt("map_id") : null;
                Integer mobId = rs.getObject("mob_id") != null ? rs.getInt("mob_id") : null;
                MobDropRule rule = new MobDropRule(
                        rs.getInt("id"),
                        mapId,
                        mobId,
                        rs.getString("group_code"),
                        rs.getInt("item_id"),
                        Math.max(1, rs.getInt("quantity_min")),
                        Math.max(1, rs.getInt("quantity_max")),
                        rs.getDouble("rate_pct"),
                        rs.getString("options_json"),
                        rs.getInt("owner_only") == 1
                );
                nextAll.add(rule);
                if (mapId != null) {
                    nextByMap.computeIfAbsent(mapId, k -> new ArrayList<>()).add(rule);
                }
            }
        }

        Map<Integer, List<MobDropRule>> frozenByMap = new HashMap<>();
        for (Map.Entry<Integer, List<MobDropRule>> entry : nextByMap.entrySet()) {
            frozenByMap.put(entry.getKey(), Collections.unmodifiableList(entry.getValue()));
        }

        this.mobDrops = Collections.unmodifiableList(nextAll);
        this.mobDropsByMap = Collections.unmodifiableMap(frozenByMap);
        Logger.success("Successfully loaded mob_drop_template (" + nextAll.size() + ")\n");
        return nextAll.size();
    }

    public int loadBossDrops(Connection con) throws SQLException {
        String sql = "SELECT id, boss_id, group_code, item_id, quantity_min, quantity_max, "
                + "drop_count, rate_pct, options_json, owner_only "
                + "FROM boss_drop_template WHERE is_active = 1 ORDER BY id ASC";
        Map<Integer, List<BossDropRule>> nextByBoss = new HashMap<>();
        int count = 0;

        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                int bossId = rs.getInt("boss_id");
                BossDropRule rule = new BossDropRule(
                        rs.getInt("id"),
                        bossId,
                        rs.getString("group_code"),
                        rs.getInt("item_id"),
                        Math.max(1, rs.getInt("quantity_min")),
                        Math.max(1, rs.getInt("quantity_max")),
                        Math.max(1, rs.getInt("drop_count")),
                        rs.getDouble("rate_pct"),
                        rs.getString("options_json"),
                        rs.getInt("owner_only") == 1
                );
                nextByBoss.computeIfAbsent(bossId, k -> new ArrayList<>()).add(rule);
                count++;
            }
        }

        Map<Integer, List<BossDropRule>> frozenByBoss = new HashMap<>();
        for (Map.Entry<Integer, List<BossDropRule>> entry : nextByBoss.entrySet()) {
            frozenByBoss.put(entry.getKey(), Collections.unmodifiableList(entry.getValue()));
        }

        this.bossDropsByBoss = Collections.unmodifiableMap(frozenByBoss);
        Logger.success("Successfully loaded boss_drop_template (" + count + ")\n");
        return count;
    }

    public List<MobDropRule> getAllMobDrops() {
        return mobDrops;
    }

    public List<MobDropRule> getMobDropsForMap(int mapId) {
        return mobDropsByMap.getOrDefault(mapId, Collections.emptyList());
    }

    public List<BossDropRule> getBossDrops(int bossId) {
        return bossDropsByBoss.getOrDefault(bossId, Collections.emptyList());
    }
}
