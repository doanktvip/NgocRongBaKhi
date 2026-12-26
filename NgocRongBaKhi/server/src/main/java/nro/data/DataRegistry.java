package nro.data;

import nro.data.model.BgItemTemplate;
import nro.data.model.Caption;
import nro.data.model.FlagBag;
import nro.data.model.GameSettings;
import nro.data.model.Head2Frames;
import nro.data.model.HeadAvatar;
import nro.data.model.ImgByName;
import nro.data.model.IntrinsicTemplate;
import nro.data.model.ItemOptionTemplate;
import nro.data.model.ItemTemplate;
import nro.data.model.ItemTemplateOption;
import nro.data.model.MapMobSpawn;
import nro.data.model.MapNpcSpawn;
import nro.data.model.MapTemplate;
import nro.data.model.MapWaypoint;
import nro.data.model.MobTemplate;
import nro.data.model.NClassTemplate;
import nro.data.model.NpcTemplate;
import nro.data.model.PartTemplate;
import nro.data.model.PowerLimit;
import nro.data.model.ServerInfo;
import nro.data.model.SkillTemplate;
import nro.db.DatabaseManager;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.math.BigDecimal;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import java.util.Objects;
import java.util.Optional;
import java.util.concurrent.atomic.AtomicReference;

/**
 * Kho tra cứu dữ liệu game thread-safe, hỗ trợ loadAll() và reload() bằng swap DataSnapshot bất biến.
 * 100% câu truy vấn liệt kê cột tường minh (0 SELECT *).
 */
public final class DataRegistry {

    private static final Logger LOG = LoggerFactory.getLogger(DataRegistry.class);

    private final DatabaseManager db;
    private final AtomicReference<DataSnapshot> snapshotRef;

    public DataRegistry(DatabaseManager db) {
        this.db = Objects.requireNonNull(db, "DatabaseManager must not be null");
        this.snapshotRef = new AtomicReference<>(DataSnapshot.empty());
    }

    /**
     * Constructor phục vụ unit test với snapshot tạo sẵn (không cần MySQL).
     */
    public DataRegistry(DataSnapshot initialSnapshot) {
        this.db = null;
        this.snapshotRef = new AtomicReference<>(Objects.requireNonNull(initialSnapshot, "initialSnapshot must not be null"));
    }

    public DataSnapshot loadAll() throws SQLException {
        return reload();
    }

    public DataSnapshot reload() throws SQLException {
        if (db == null) {
            throw new IllegalStateException("Cannot reload DataRegistry without DatabaseManager");
        }
        long startNs = System.nanoTime();
        try (Connection conn = db.getCommonConnection()) {
            DataSnapshot loaded = DataSnapshot.assemble(
                    loadServers(conn),
                    loadSettings(conn),
                    loadParts(conn),
                    loadHeadAvatars(conn),
                    loadHead2Frames(conn),
                    loadImgByNames(conn),
                    loadBgItems(conn),
                    loadFlagBags(conn),
                    loadCaptions(conn),
                    loadPowerLimits(conn),
                    loadNClasses(conn),
                    loadSkillTemplates(conn),
                    loadIntrinsics(conn),
                    loadItemOptionTemplates(conn),
                    loadItemTemplates(conn),
                    loadItemTemplateOptions(conn),
                    loadMapTemplates(conn),
                    loadMapWaypoints(conn),
                    loadMapMobs(conn),
                    loadMapNpcs(conn),
                    loadMobTemplates(conn),
                    loadNpcTemplates(conn)
            );
            snapshotRef.set(loaded);
            long elapsedMs = (System.nanoTime() - startNs) / 1_000_000L;
            LOG.info("DataRegistry loaded in {} ms: {}", elapsedMs, loaded.summary());
            return loaded;
        }
    }

    public DataSnapshot snapshot() {
        return snapshotRef.get();
    }

    public Optional<ItemTemplate> findItem(int id) {
        return Optional.ofNullable(snapshotRef.get().items().get(id));
    }

    public Optional<ItemOptionTemplate> findItemOption(int id) {
        return Optional.ofNullable(snapshotRef.get().itemOptions().get(id));
    }

    public Optional<MapTemplate> findMap(int id) {
        return Optional.ofNullable(snapshotRef.get().maps().get(id));
    }

    public Optional<MobTemplate> findMob(int id) {
        return Optional.ofNullable(snapshotRef.get().mobs().get(id));
    }

    public Optional<NpcTemplate> findNpc(int id) {
        return Optional.ofNullable(snapshotRef.get().npcs().get(id));
    }

    public Map<Integer, ItemTemplate> items() {
        return snapshotRef.get().items();
    }

    public Map<Integer, MapTemplate> maps() {
        return snapshotRef.get().maps();
    }

    public Map<Integer, MobTemplate> mobs() {
        return snapshotRef.get().mobs();
    }

    public Map<Integer, NpcTemplate> npcs() {
        return snapshotRef.get().npcs();
    }

    private static List<ServerInfo> loadServers(Connection conn) throws SQLException {
        String sql = """
                SELECT id, name, ip, port, admin_api_host, admin_api_port,
                       db_host, db_port, db_name, db_user, db_pass,
                       exp_rate, max_player, is_active, is_maintenance, sort_order
                FROM servers
                ORDER BY sort_order ASC, id ASC
                """;
        List<ServerInfo> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new ServerInfo(
                        rs.getInt("id"),
                        rs.getString("name"),
                        rs.getString("ip"),
                        rs.getInt("port"),
                        rs.getString("admin_api_host"),
                        rs.getInt("admin_api_port"),
                        rs.getString("db_host"),
                        rs.getInt("db_port"),
                        rs.getString("db_name"),
                        rs.getString("db_user"),
                        rs.getString("db_pass"),
                        rs.getInt("exp_rate"),
                        rs.getInt("max_player"),
                        rs.getBoolean("is_active"),
                        rs.getBoolean("is_maintenance"),
                        rs.getInt("sort_order")
                ));
            }
        }
        return list;
    }

    private static List<GameSettings> loadSettings(Connection conn) throws SQLException {
        String sql = """
                SELECT id, Title, Description, Keywords, SiteKey, SecretKey, ServerName,
                       Fanpage, `Group`, Zalo, EmailSupport, status,
                       link_android, link_ios, link_windows, link_java,
                       bank_name, bank_account, bank_owner, topup_prefix,
                       topup_min_amount, topup_promo_percent, vietqr_template, downloads_json
                FROM settings
                ORDER BY id ASC
                """;
        List<GameSettings> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new GameSettings(
                        rs.getInt("id"),
                        rs.getString("Title"),
                        rs.getString("Description"),
                        rs.getString("Keywords"),
                        rs.getString("SiteKey"),
                        rs.getString("SecretKey"),
                        rs.getString("ServerName"),
                        rs.getString("Fanpage"),
                        rs.getString("Group"),
                        rs.getString("Zalo"),
                        rs.getString("EmailSupport"),
                        rs.getBoolean("status"),
                        rs.getString("link_android"),
                        rs.getString("link_ios"),
                        rs.getString("link_windows"),
                        rs.getString("link_java"),
                        rs.getString("bank_name"),
                        rs.getString("bank_account"),
                        rs.getString("bank_owner"),
                        rs.getString("topup_prefix"),
                        rs.getLong("topup_min_amount"),
                        rs.getInt("topup_promo_percent"),
                        rs.getString("vietqr_template"),
                        rs.getString("downloads_json")
                ));
            }
        }
        return list;
    }

    private static List<PartTemplate> loadParts(Connection conn) throws SQLException {
        String sql = "SELECT id, type, data FROM part ORDER BY id ASC";
        List<PartTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new PartTemplate(rs.getInt("id"), rs.getInt("type"), rs.getString("data")));
            }
        }
        return list;
    }

    private static List<HeadAvatar> loadHeadAvatars(Connection conn) throws SQLException {
        String sql = "SELECT head_id, avatar_id FROM head_avatar ORDER BY head_id ASC";
        List<HeadAvatar> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new HeadAvatar(rs.getInt("head_id"), rs.getInt("avatar_id")));
            }
        }
        return list;
    }

    private static List<Head2Frames> loadHead2Frames(Connection conn) throws SQLException {
        String sql = "SELECT id, data FROM array_head_2_frames ORDER BY id ASC";
        List<Head2Frames> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new Head2Frames(rs.getInt("id"), rs.getString("data")));
            }
        }
        return list;
    }

    private static List<ImgByName> loadImgByNames(Connection conn) throws SQLException {
        String sql = "SELECT id, name, n_frame FROM img_by_name ORDER BY id ASC";
        List<ImgByName> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new ImgByName(rs.getInt("id"), rs.getString("name"), rs.getInt("n_frame")));
            }
        }
        return list;
    }

    private static List<BgItemTemplate> loadBgItems(Connection conn) throws SQLException {
        String sql = "SELECT id, image_id, layer, dx, dy FROM bg_item_template ORDER BY id ASC";
        List<BgItemTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new BgItemTemplate(
                        rs.getInt("id"),
                        rs.getInt("image_id"),
                        rs.getInt("layer"),
                        rs.getInt("dx"),
                        rs.getInt("dy")
                ));
            }
        }
        return list;
    }

    private static List<FlagBag> loadFlagBags(Connection conn) throws SQLException {
        String sql = "SELECT id, icon_data FROM flag_bag ORDER BY id ASC";
        List<FlagBag> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new FlagBag(rs.getInt("id"), rs.getString("icon_data")));
            }
        }
        return list;
    }

    private static List<Caption> loadCaptions(Connection conn) throws SQLException {
        String sql = "SELECT id, power, earth, saiya, namek FROM caption ORDER BY id ASC";
        List<Caption> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new Caption(
                        rs.getInt("id"),
                        rs.getLong("power"),
                        rs.getString("earth"),
                        rs.getString("saiya"),
                        rs.getString("namek")
                ));
            }
        }
        return list;
    }

    private static List<PowerLimit> loadPowerLimits(Connection conn) throws SQLException {
        String sql = "SELECT id, power, hp, mp, damage, defense, critical FROM power_limit ORDER BY id ASC";
        List<PowerLimit> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new PowerLimit(
                        rs.getInt("id"),
                        rs.getLong("power"),
                        rs.getInt("hp"),
                        rs.getInt("mp"),
                        rs.getInt("damage"),
                        rs.getInt("defense"),
                        rs.getInt("critical")
                ));
            }
        }
        return list;
    }

    private static List<NClassTemplate> loadNClasses(Connection conn) throws SQLException {
        String sql = "SELECT id, name FROM nclass ORDER BY id ASC";
        List<NClassTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new NClassTemplate(rs.getInt("id"), rs.getString("name")));
            }
        }
        return list;
    }

    private static List<SkillTemplate> loadSkillTemplates(Connection conn) throws SQLException {
        String sql = """
                SELECT nclass_id, id, name, max_point, mana_use_type, type, icon_id, dam_info, slot, skills
                FROM skill_template
                ORDER BY nclass_id ASC, slot ASC, id ASC
                """;
        List<SkillTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new SkillTemplate(
                        rs.getInt("nclass_id"),
                        rs.getInt("id"),
                        rs.getString("name"),
                        rs.getInt("max_point"),
                        rs.getInt("mana_use_type"),
                        rs.getInt("type"),
                        rs.getInt("icon_id"),
                        rs.getString("dam_info"),
                        rs.getInt("slot"),
                        rs.getString("skills")
                ));
            }
        }
        return list;
    }

    private static List<IntrinsicTemplate> loadIntrinsics(Connection conn) throws SQLException {
        String sql = "SELECT id, name, param_from, param_to, icon, gender FROM intrinsic ORDER BY id ASC";
        List<IntrinsicTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new IntrinsicTemplate(
                        rs.getInt("id"),
                        rs.getString("name"),
                        rs.getInt("param_from"),
                        rs.getInt("param_to"),
                        rs.getInt("icon"),
                        rs.getInt("gender")
                ));
            }
        }
        return list;
    }

    private static List<ItemOptionTemplate> loadItemOptionTemplates(Connection conn) throws SQLException {
        String sql = "SELECT id, name, type FROM item_option_template ORDER BY id ASC";
        List<ItemOptionTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new ItemOptionTemplate(rs.getInt("id"), rs.getString("name"), rs.getInt("type")));
            }
        }
        return list;
    }

    private static List<ItemTemplate> loadItemTemplates(Connection conn) throws SQLException {
        String sql = """
                SELECT id, type, gender, name, description, level, icon_id, part, is_up_to_up, head, body, leg
                FROM item_template
                ORDER BY id ASC
                """;
        List<ItemTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new ItemTemplate(
                        rs.getInt("id"),
                        rs.getInt("type"),
                        rs.getInt("gender"),
                        rs.getString("name"),
                        rs.getString("description"),
                        rs.getInt("level"),
                        rs.getInt("icon_id"),
                        rs.getInt("part"),
                        rs.getBoolean("is_up_to_up"),
                        rs.getInt("head"),
                        rs.getInt("body"),
                        rs.getInt("leg"),
                        List.of()
                ));
            }
        }
        return list;
    }

    private static List<ItemTemplateOption> loadItemTemplateOptions(Connection conn) throws SQLException {
        String sql = "SELECT id, item_id, option_id, param FROM item_template_option ORDER BY item_id ASC, id ASC";
        List<ItemTemplateOption> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new ItemTemplateOption(
                        rs.getInt("id"),
                        rs.getInt("item_id"),
                        rs.getInt("option_id"),
                        rs.getInt("param")
                ));
            }
        }
        return list;
    }

    private static List<MapTemplate> loadMapTemplates(Connection conn) throws SQLException {
        String sql = """
                SELECT id, NAME, zones, max_player, type, planet_id, bg_type, tile_id, bg_id,
                       genderType, is_active, event_code
                FROM map_template
                ORDER BY id ASC
                """;
        List<MapTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new MapTemplate(
                        rs.getInt("id"),
                        rs.getString("NAME"),
                        rs.getInt("zones"),
                        rs.getInt("max_player"),
                        rs.getInt("type"),
                        rs.getInt("planet_id"),
                        rs.getInt("bg_type"),
                        rs.getInt("tile_id"),
                        rs.getInt("bg_id"),
                        rs.getInt("genderType"),
                        rs.getBoolean("is_active"),
                        rs.getString("event_code"),
                        List.of(),
                        List.of(),
                        List.of()
                ));
            }
        }
        return list;
    }

    private static List<MapWaypoint> loadMapWaypoints(Connection conn) throws SQLException {
        String sql = """
                SELECT id, map_id, name, min_x, min_y, max_x, max_y,
                       is_enter, is_offline, go_map, go_x, go_y,
                       is_active, event_code, sort_order
                FROM map_waypoints
                ORDER BY map_id ASC, sort_order ASC, id ASC
                """;
        List<MapWaypoint> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new MapWaypoint(
                        rs.getInt("id"),
                        rs.getInt("map_id"),
                        rs.getString("name"),
                        rs.getInt("min_x"),
                        rs.getInt("min_y"),
                        rs.getInt("max_x"),
                        rs.getInt("max_y"),
                        rs.getBoolean("is_enter"),
                        rs.getBoolean("is_offline"),
                        rs.getInt("go_map"),
                        rs.getInt("go_x"),
                        rs.getInt("go_y"),
                        rs.getBoolean("is_active"),
                        rs.getString("event_code"),
                        rs.getInt("sort_order")
                ));
            }
        }
        return list;
    }

    private static List<MapMobSpawn> loadMapMobs(Connection conn) throws SQLException {
        String sql = """
                SELECT id, map_id, mob_id, level, hp, dame, def, dodge,
                       damage_mode, damage_cap_value, x, y, respawn_ms, is_active, sort_order
                FROM map_mobs
                ORDER BY map_id ASC, sort_order ASC, id ASC
                """;
        List<MapMobSpawn> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                long rawDame = rs.getLong("dame");
                Long dame = rs.wasNull() ? null : rawDame;
                int rawRespawn = rs.getInt("respawn_ms");
                Integer respawnMs = rs.wasNull() ? null : rawRespawn;
                BigDecimal capVal = rs.getBigDecimal("damage_cap_value");
                list.add(new MapMobSpawn(
                        rs.getInt("id"),
                        rs.getInt("map_id"),
                        rs.getInt("mob_id"),
                        rs.getInt("level"),
                        rs.getLong("hp"),
                        dame,
                        rs.getInt("def"),
                        rs.getInt("dodge"),
                        rs.getString("damage_mode"),
                        capVal,
                        rs.getInt("x"),
                        rs.getInt("y"),
                        respawnMs,
                        rs.getBoolean("is_active"),
                        rs.getInt("sort_order")
                ));
            }
        }
        return list;
    }

    private static List<MapNpcSpawn> loadMapNpcs(Connection conn) throws SQLException {
        String sql = """
                SELECT id, map_id, npc_id, x, y, is_active, event_code, sort_order
                FROM map_npcs
                ORDER BY map_id ASC, sort_order ASC, id ASC
                """;
        List<MapNpcSpawn> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new MapNpcSpawn(
                        rs.getInt("id"),
                        rs.getInt("map_id"),
                        rs.getInt("npc_id"),
                        rs.getInt("x"),
                        rs.getInt("y"),
                        rs.getBoolean("is_active"),
                        rs.getString("event_code"),
                        rs.getInt("sort_order")
                ));
            }
        }
        return list;
    }

    private static List<MobTemplate> loadMobTemplates(Connection conn) throws SQLException {
        String sql = "SELECT id, type, name, range_move, dart_type, speed FROM mob_template ORDER BY id ASC";
        List<MobTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new MobTemplate(
                        rs.getInt("id"),
                        rs.getInt("type"),
                        rs.getString("name"),
                        rs.getInt("range_move"),
                        rs.getInt("dart_type"),
                        rs.getInt("speed")
                ));
            }
        }
        return list;
    }

    private static List<NpcTemplate> loadNpcTemplates(Connection conn) throws SQLException {
        String sql = """
                SELECT id, name, head, body, leg, layer_mode, avatar, icon_ids_json,
                       render_type, spawn_scope, event_code, note
                FROM npc_template
                ORDER BY id ASC
                """;
        List<NpcTemplate> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql); ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                list.add(new NpcTemplate(
                        rs.getInt("id"),
                        rs.getString("name"),
                        rs.getInt("head"),
                        rs.getInt("body"),
                        rs.getInt("leg"),
                        rs.getInt("layer_mode"),
                        rs.getInt("avatar"),
                        rs.getString("icon_ids_json"),
                        rs.getString("render_type"),
                        rs.getString("spawn_scope"),
                        rs.getString("event_code"),
                        rs.getString("note")
                ));
            }
        }
        return list;
    }
}
