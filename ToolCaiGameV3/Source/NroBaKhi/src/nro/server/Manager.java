package nro.server;

import nro.repositories.AccountRepository;
import nro.repositories.ItemRepository;
import nro.repositories.MapRepository;
import nro.repositories.TaskRepository;
import nro.repositories.SkillAndClassRepository;
import nro.repositories.ClanRepository;
import nro.repositories.LeaderboardRepository;
import nro.repositories.ShopRepository;
import nro.models.radar.OptionCard;
import nro.services.RadarService;
import nro.models.radar.RadarCard;
import nro.data.LocalManager;
import nro.consts.ConstPlayer;
import nro.consts.ConstMap;
import nro.consts.ConstTrade;
import nro.data.DataGame;
import nro.repositories.ShopRepository;
import nro.models.player.RewardBlackBallTemplate;
import nro.models.player.system.Template.*;
import nro.models.clan.Clan;
import nro.models.clan.ClanMember;
import static nro.data.DataGame.MAP_MOUNT_NUM;
import nro.models.player.system.GiftCode;
import nro.server.managers.CombineRecipeManager;
import nro.server.managers.GiftCodeManager;
import nro.models.intrinsic.Intrinsic;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.map.WayPoint;
import nro.models.npc.Npc;
import nro.models.npc.NpcFactory;
import nro.models.shop.Shop;
import nro.models.skill.NClass;
import nro.models.skill.Skill;
import nro.models.task.SideTaskTemplate;
import nro.models.task.SubTaskMain;
import nro.models.task.TaskMain;
import nro.services.map.MapService;
import nro.utils.Logger;
import java.io.DataInputStream;
import java.io.DataOutputStream;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.io.IOException;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.util.*;
import java.util.concurrent.Callable;
import java.util.concurrent.CompletionService;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.ExecutorCompletionService;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;
import nro.models.map.Zone;
import nro.systems.matches.TOP;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;
import nro.models.npc.NonInteractiveNPC;
import nro.models.player.Player;
import nro.models.player.NPoint;
import nro.models.player.system.Template;
import nro.models.player.badges.BagesTemplate;
import nro.models.shop.ky_gui.ConsignItem;
import nro.models.shop.ky_gui.ConsignShopManager;
import nro.models.task.BadgesTaskTemplate;
import nro.models.task.ClanTaskTemplate;
import nro.utils.FileIO;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 *
 */
public final class Manager {

    public static long timeRealTop = 0;
    public static byte SERVER = 1;
    public static byte SECOND_WAIT_LOGIN = 5;
    public static int MAX_PER_IP = 1000;
    public static int MAX_PLAYER = 2000;
    public static byte RATE_EXP_SERVER = 1;
    public static boolean LOCAL = false;
    public static boolean TEST = false;
    public static boolean DAO_AUTO_UPDATER = false;
    public static MapTemplate[] MAP_TEMPLATES;
    public static final List<nro.models.map.Map> MAPS = new ArrayList<>();
    private static final ScheduledExecutorService scheduler = Executors.newScheduledThreadPool(Runtime.getRuntime().availableProcessors());
    private static final ExecutorService executor = Executors.newFixedThreadPool(Runtime.getRuntime().availableProcessors());
    public static volatile List<ItemOptionTemplate> ITEM_OPTION_TEMPLATES = ItemRepository.ITEM_OPTION_TEMPLATES;
    public static final List<RewardBlackBallTemplate> REWARD_BLACK_BALLS = ItemRepository.REWARD_BLACK_BALLS;
    public static volatile Map<Short, List<ItemOption>> ITEM_TEMPLATE_OPTIONS = ItemRepository.ITEM_TEMPLATE_OPTIONS;
    public static final List<ArrHead2Frames> ARR_HEAD_2_FRAMES = SkillAndClassRepository.ARR_HEAD_2_FRAMES;
    public static final Map<String, Byte> IMAGES_BY_NAME = SkillAndClassRepository.IMAGES_BY_NAME;
    public static volatile List<ItemTemplate> ITEM_TEMPLATES = ItemRepository.ITEM_TEMPLATES;
    public static final List<MobTemplate> MOB_TEMPLATES = MapRepository.MOB_TEMPLATES;
    public static volatile List<NpcTemplate> NPC_TEMPLATES = MapRepository.NPC_TEMPLATES;
    public static final List<TaskMain> TASKS = TaskRepository.TASKS;
    public static final List<SideTaskTemplate> SIDE_TASKS_TEMPLATE = TaskRepository.SIDE_TASKS_TEMPLATE;
    public static final List<ClanTaskTemplate> CLAN_TASKS_TEMPLATE = TaskRepository.CLAN_TASKS_TEMPLATE;
    public static final List<AchievementTemplate> ACHIEVEMENT_TEMPLATE = TaskRepository.ACHIEVEMENT_TEMPLATE;
    public static final List<Intrinsic> INTRINSICS = SkillAndClassRepository.INTRINSICS;
    public static final List<Intrinsic> INTRINSIC_TD = SkillAndClassRepository.INTRINSIC_TD;
    public static final List<Intrinsic> INTRINSIC_NM = SkillAndClassRepository.INTRINSIC_NM;
    public static final List<Intrinsic> INTRINSIC_XD = SkillAndClassRepository.INTRINSIC_XD;
    public static final List<HeadAvatar> HEAD_AVATARS = ItemRepository.HEAD_AVATARS;
    public static final List<BgItem> BG_ITEMS = ItemRepository.BG_ITEMS;
    public static final List<FlagBag> FLAGS_BAGS = ItemRepository.FLAGS_BAGS;
    public static final List<NClass> NCLASS = SkillAndClassRepository.NCLASS;
    public static final Map<Byte, String> NCLASS_NAMES = SkillAndClassRepository.NCLASS_NAMES;
    public static final Map<Integer, Template.PowerLimit> POWER_LIMITS = SkillAndClassRepository.POWER_LIMITS;
    public static final List<Template.CaptionTemplate> CAPTIONS = SkillAndClassRepository.CAPTIONS;
    public static final Map<Integer, Template.TaskKOLTemplate> TASK_KOL_TEMPLATES = TaskRepository.TASK_KOL_TEMPLATES;
    public static final List<Npc> NPCS = new ArrayList<>();
    public static volatile List<Shop> SHOPS = ShopRepository.SHOPS;
    public static final List<Clan> CLANS = ClanRepository.CLANS;
    public static volatile List<String> NOTIFY = SkillAndClassRepository.NOTIFY;
    public static final List<BadgesTaskTemplate> TASKS_BADGES_TEMPLATE = TaskRepository.TASKS_BADGES_TEMPLATE;
    public static final List<BagesTemplate> BAGES_TEMPLATES = TaskRepository.BAGES_TEMPLATES;
    public static final short[][] trangBiKichHoat = {{0, 6, 21, 27}, {1, 7, 22, 28}, {2, 8, 23, 29}};
    public static List<TOP> Topsukien;
    public static List<TOP> Topsukien1;
    public static List<TOP> Topsukien2 = new ArrayList<>();
    public static List<TOP> Topwhis;
    public static List<TOP> Topmaydam;
    public static boolean isTopMaydamChanged = false;
    public static boolean isTopSukienChanged = false;
    public static boolean isTopSukien1Changed = false;
    public static boolean isTopSukien2Changed = false;
    public static boolean isTopWhisChanged = false;

    public static volatile int TRADE_TIME_MS = ConstTrade.DEFAULT_TIME_TRADE_MS;
    public static volatile int TRADE_MAX_GOLD_PER_TIME = ConstTrade.DEFAULT_MAX_GOLD_PER_TRADE;
    public static volatile int TRADE_DELAY_MS = ConstTrade.DEFAULT_TIME_DELAY_TRADE_MS;
    public static volatile String RESTART_COMMAND = "cmd /c start restart_server.bat";
    public static volatile boolean ADMIN_API_ENABLED = true;
    public static volatile String ADMIN_API_HOST = "127.0.0.1";
    public static volatile int ADMIN_API_PORT = 14446;
    public static volatile String ADMIN_API_SECRET = "";

    private static final class Holder {
        private static final Manager INSTANCE = new Manager();
    }

    public static Manager gI() {
        return Holder.INSTANCE;
    }

    public static boolean hasNewTopScores() {
        return isTopMaydamChanged || isTopSukien2Changed || isTopSukienChanged || isTopSukien1Changed || isTopWhisChanged;
    }

    public static void resetTopFlags() {
        isTopMaydamChanged = false;
        isTopSukienChanged = false;
        isTopSukien1Changed = false;
        isTopSukien2Changed = false;
        isTopWhisChanged = false;
    }

    public static Template.PowerLimit getPowerLimit(int limitPower) {
        return POWER_LIMITS.get(limitPower);
    }

    public static Template.CaptionTemplate getCaptionByLevel(int level) {
        if (level >= 0 && level < CAPTIONS.size()) {
            return CAPTIONS.get(level);
        }
        return null;
    }

    public static Template.CaptionTemplate getCaptionForPower(long power) {
        for (int i = CAPTIONS.size() - 1; i >= 0; i--) {
            Template.CaptionTemplate ct = CAPTIONS.get(i);
            if (power >= ct.power) {
                return ct;
            }
        }
        return CAPTIONS.isEmpty() ? null : CAPTIONS.get(0);
    }

    public static Template.TaskKOLTemplate getTaskKOLTemplate(int id) {
        return TASK_KOL_TEMPLATES.get(id);
    }

    public class MapBgDataManager {

        private static final Map<Integer, byte[]> cacheBgItem = new ConcurrentHashMap<>();

        public static byte[] getBgItem(int mapId) {
            return cacheBgItem.computeIfAbsent(mapId, id -> {
                try {
                    return FileIO.readFile("data/map/item_bg_map_data/" + id);
                } catch (Exception e) {
                    return null;
                }
            });
        }
    }

    private Manager() {
        try {
            loadProperties();

        } catch (IOException ex) {
            Logger.logException(Manager.class, ex, "Lỗi load properites");
            System.exit(0);
        }

        this.loadDatabase();
        NpcFactory.createNpcConMeo();
        NpcFactory.createNpcRongThieng();
        this.initMap();
    }

    private void initMap() {
        int[][] tileTyleTop = readTileIndexTileType(ConstMap.TILE_TOP);
        for (MapTemplate mapTemp : MAP_TEMPLATES) {
            int[][] tileMap = readTileMap(mapTemp.id);
            int[] tileTop = tileTyleTop[mapTemp.tileId - 1];
            nro.models.map.Map map = new nro.models.map.Map(
                    mapTemp.id, mapTemp.name, mapTemp.planetId, mapTemp.tileId,
                    mapTemp.bgId, mapTemp.bgType, mapTemp.type, tileMap, tileTop,
                    mapTemp.zones, mapTemp.maxPlayerPerZone, mapTemp.wayPoints
            );
            MAPS.add(map);
            if (mapTemp.mobSpawns != null && !mapTemp.mobSpawns.isEmpty()) {
                map.initMobSpawns(mapTemp.mobSpawns);
            } else {
                map.initMob(mapTemp.mobTemp, mapTemp.mobLevel, mapTemp.mobHp, mapTemp.mobX, mapTemp.mobY);
            }
            map.initNpc(mapTemp.npcId, mapTemp.npcX, mapTemp.npcY, mapTemp.npcEventCode);
        }
        new NonInteractiveNPC().initNonInteractiveNPC();

        // Pre-compute static zone batch tasks once at startup to eliminate per-second GC pressure
        final List<Callable<Void>> zoneBatchTasks = new ArrayList<>();
        for (nro.models.map.Map map : MAPS) {
            List<Zone> batch = new ArrayList<>(10);
            for (Zone zone : map.zones) {
                batch.add(zone);
                if (batch.size() >= 10) {
                    final List<Zone> finalBatch = List.copyOf(batch);
                    zoneBatchTasks.add(() -> {
                        for (Zone z : finalBatch) {
                            z.update();
                        }
                        return null;
                    });
                    batch.clear();
                }
            }
            if (!batch.isEmpty()) {
                final List<Zone> finalBatch = List.copyOf(batch);
                zoneBatchTasks.add(() -> {
                    for (Zone z : finalBatch) {
                        z.update();
                    }
                    return null;
                });
            }
        }
        final List<Callable<Void>> immutableZoneTasks = List.copyOf(zoneBatchTasks);

        scheduler.scheduleAtFixedRate(() -> {
            try {
                executor.invokeAll(immutableZoneTasks);
            } catch (InterruptedException e) {
                Thread.currentThread().interrupt();
            } catch (Exception e) {
                Logger.logException(Manager.class, e, "Lỗi tick Zone update");
            }
        }, 0, 1, TimeUnit.SECONDS);

        Logger.success(Logger.RED + "Update maps thread started success!\n");
    }

    public static void loadPart() {
        DatabaseLoader.gI().loadPart();
    }

    private void loadDatabase() {
        DatabaseLoader.gI().loadDatabase();
        CombineRecipeManager.gI().reload();
    }

    public static void initRankings() {
        Topsukien = new ArrayList<>();
        Topsukien1 = new ArrayList<>();
        Topsukien2 = new ArrayList<>();
        Topwhis = new ArrayList<>();
        Topmaydam = new ArrayList<>();
        Manager.timeRealTop = System.currentTimeMillis();
    }

    public static List<TOP> realTop(String query) {
        return LeaderboardRepository.gI().getRealTop(query);
    }

    public void loadProperties() throws IOException {
        Properties properties = new Properties();
        try (FileInputStream fis = new FileInputStream("Config.properties")) {
            properties.load(fis);
        }
        Object value;
        if ((value = properties.get("server.sv")) != null) {
            SERVER = Byte.parseByte(String.valueOf(value));
        }
        if ((value = properties.get("server.name")) != null) {
            String name = String.valueOf(value);
            ServerManager.NAME = name.equals("Local") ? " Local" : name;
        }
        if ((value = properties.get("server.port")) != null) {
            ServerManager.PORT = Integer.parseInt(String.valueOf(value));
        }
        String linkServer = "";
        if ((value = properties.get("server.ip")) != null) {
            ServerManager.IP = String.valueOf(value);
            linkServer += ServerManager.NAME + ":" + ServerManager.IP + ":" + ServerManager.PORT + ":0,";
        }
        for (int i = 1; i <= 10; i++) {
            value = properties.get("server.sv" + i);
            if (value != null) {
                linkServer += String.valueOf(value) + ":0,";
            }
        }
        DataGame.LINK_IP_PORT = linkServer.substring(0, linkServer.length() - 1);
        if ((value = properties.get("server.waitlogin")) != null) {
            SECOND_WAIT_LOGIN = Byte.parseByte(String.valueOf(value));
        }
        if ((value = properties.get("server.maxperip")) != null) {
            MAX_PER_IP = Integer.parseInt(String.valueOf(value));
        }
        if ((value = properties.get("server.maxplayer")) != null) {
            MAX_PLAYER = Integer.parseInt(String.valueOf(value));
        }
        if ((value = properties.get("server.expserver")) != null) {
            RATE_EXP_SERVER = Byte.parseByte(String.valueOf(value));
        }
        loadServerConfigFromDatabase();
        AccountRepository.gI().resetServerLoginOnBoot(SERVER);
        if ((value = properties.get("server.local")) != null) {
            LOCAL = String.valueOf(value).toLowerCase().equals("true");
        }
        if ((value = properties.get("server.test")) != null) {
            TEST = String.valueOf(value).toLowerCase().equals("true");
        }
        if ((value = properties.get("server.daoautoupdater")) != null) {
            DAO_AUTO_UPDATER = String.valueOf(value).equalsIgnoreCase("true");
        }
        if ((value = properties.get("trade.timems")) != null) {
            TRADE_TIME_MS = Integer.parseInt(String.valueOf(value));
        }
        if ((value = properties.get("trade.maxgold")) != null) {
            TRADE_MAX_GOLD_PER_TIME = Integer.parseInt(String.valueOf(value));
        }
        if ((value = properties.get("trade.delayms")) != null) {
            TRADE_DELAY_MS = Integer.parseInt(String.valueOf(value));
        }
        if ((value = properties.get("server.restartcmd")) != null && !String.valueOf(value).trim().isEmpty()) {
            RESTART_COMMAND = String.valueOf(value).trim();
        }
        if ((value = properties.get("admin.api.enabled")) != null) {
            ADMIN_API_ENABLED = Boolean.parseBoolean(String.valueOf(value).trim());
        }
        if ((value = properties.get("admin.api.host")) != null && !String.valueOf(value).trim().isEmpty()) {
            ADMIN_API_HOST = String.valueOf(value).trim();
        }
        if ((value = properties.get("admin.api.port")) != null) {
            try {
                ADMIN_API_PORT = Integer.parseInt(String.valueOf(value).trim());
            } catch (NumberFormatException ignored) {
            }
        }
        if ((value = properties.get("admin.api.secret")) != null) {
            ADMIN_API_SECRET = String.valueOf(value).trim();
        }
    }

    /**
     * Nạp thông tin máy chủ hiện tại và danh sách DataGame.LINK_IP_PORT từ bảng `servers` trong DB chung.
     * Nếu bảng `servers` chưa tồn tại hoặc trống, giữ nguyên giá trị fallback từ Config.properties.
     */
    private void loadServerConfigFromDatabase() {
        String sql = "SELECT id, name, ip, port, exp_rate, max_player, is_active FROM servers ORDER BY sort_order ASC, id ASC";
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            StringBuilder linkBuilder = new StringBuilder();
            while (rs.next()) {
                int id = rs.getInt("id");
                String name = rs.getString("name");
                String ip = rs.getString("ip");
                int port = rs.getInt("port");
                int expRate = rs.getInt("exp_rate");
                int maxPlayer = rs.getInt("max_player");
                boolean active = rs.getInt("is_active") == 1;

                if (id == SERVER) {
                    if (name != null && !name.isEmpty()) {
                        ServerManager.NAME = name.equals("Local") ? " Local" : name;
                    }
                    if (ip != null && !ip.isEmpty()) {
                        ServerManager.IP = ip;
                    }
                    if (port > 0) {
                        ServerManager.PORT = port;
                    }
                    if (expRate > 0) {
                        RATE_EXP_SERVER = (byte) expRate;
                    }
                    if (maxPlayer > 0) {
                        MAX_PLAYER = maxPlayer;
                    }
                }

                if (active && name != null && ip != null && port > 0) {
                    if (linkBuilder.length() > 0) {
                        linkBuilder.append(",");
                    }
                    linkBuilder.append(name).append(":").append(ip).append(":").append(port).append(":0");
                }
            }
            if (linkBuilder.length() > 0) {
                DataGame.LINK_IP_PORT = linkBuilder.toString();
            }
        } catch (Exception e) {
            Logger.log(Logger.YELLOW, "Dùng cấu hình server fallback từ Config.properties: " + e.getMessage() + "\n");
        }
    }

    /**
     * @param tileTypeFocus tile type: top, bot, left, right...
     * @return [tileMapId][tileType]
     */
    private int[][] readTileIndexTileType(int tileTypeFocus) {
        int[][] tileIndexTileType = null;
        try (DataInputStream dis = new DataInputStream(new FileInputStream("data/map/tile_set_info"))) {
            int numTileMap = dis.readByte();
            tileIndexTileType = new int[numTileMap][];
            for (int i = 0; i < numTileMap; i++) {
                int numTileOfMap = dis.readByte();
                for (int j = 0; j < numTileOfMap; j++) {
                    int tileType = dis.readInt();
                    int numIndex = dis.readByte();
                    if (tileType == tileTypeFocus) {
                        tileIndexTileType[i] = new int[numIndex];
                    }
                    for (int k = 0; k < numIndex; k++) {
                        int typeIndex = dis.readByte();
                        if (tileType == tileTypeFocus) {
                            tileIndexTileType[i][k] = typeIndex;

                        }
                    }
                }
            }
        } catch (IOException e) {
            Logger.logException(MapService.class, e);
        }
        return tileIndexTileType;
    }

    /**
     * @param mapId mapId
     * @return tile map for paint
     */
    private int[][] readTileMap(int mapId) {
        int[][] tileMap = null;
        java.io.File file = new java.io.File("data/map/tile_map_data/" + mapId);
        if (!file.exists()) {
            return null;
        }
        try (DataInputStream dis = new DataInputStream(new FileInputStream(file))) {
            int w = dis.readUnsignedByte();
            int h = dis.readUnsignedByte();
            tileMap = new int[h][w];
            for (int[] tm : tileMap) {
                for (int j = 0; j < tm.length; j++) {
                    tm[j] = dis.readUnsignedByte();
                }
            }
        } catch (IOException e) {
            Logger.logException(Manager.class, e, "Lỗi đọc tile_map_data: " + mapId);
        }
        return tileMap;
    }

    public static Clan getClanById(int id) throws Exception {
        for (Clan clan : CLANS) {
            if (clan.id == id) {
                return clan;
            }
        }
        throw new Exception("Không tìm thấy clan id: " + id);
    }

    public static void addClan(Clan clan) {
        CLANS.add(clan);
    }

    public static int getNumClan() {
        return CLANS.size();

    }

    public static MobTemplate getMobTemplateByTemp(int mobTempId) {
        for (MobTemplate mobTemp : MOB_TEMPLATES) {
            if (mobTemp.id == mobTempId) {
                return mobTemp;
            }
        }
        return null;
    }

    public static byte getNFrameImageByName(String name) {
        return SkillAndClassRepository.getNFrameImageByName(name);
    }

}
