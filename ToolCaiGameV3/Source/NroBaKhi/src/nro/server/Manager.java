package nro.server;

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
import nro.data.DataGame;
import nro.repositories.ShopRepository;
import nro.models.player.RewardBlackBallTemplate;
import nro.models.player.system.Template.*;
import nro.models.clan.Clan;
import nro.models.clan.ClanMember;
import static nro.data.DataGame.MAP_MOUNT_NUM;
import nro.models.player.system.GiftCode;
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
import java.sql.SQLException;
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

    private static Manager instance;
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
    private final ScheduledExecutorService mapUpdater = Executors.newSingleThreadScheduledExecutor();
    private static final ScheduledExecutorService scheduler = Executors.newScheduledThreadPool(Runtime.getRuntime().availableProcessors());
    private static final ExecutorService executor = Executors.newFixedThreadPool(Runtime.getRuntime().availableProcessors());
    public static final List<ItemOptionTemplate> ITEM_OPTION_TEMPLATES = new ArrayList<>();
    public static final List<RewardBlackBallTemplate> REWARD_BLACK_BALLS = new ArrayList<>();
    public static final Map<Short, List<ItemOption>> ITEM_TEMPLATE_OPTIONS = new HashMap<>();
    public static final List<ArrHead2Frames> ARR_HEAD_2_FRAMES = new ArrayList<>();
    public static final Map<String, Byte> IMAGES_BY_NAME = new HashMap<>();
    public static final List<ItemTemplate> ITEM_TEMPLATES = new ArrayList<>();
    public static final List<MobTemplate> MOB_TEMPLATES = new ArrayList<>();
    public static final List<NpcTemplate> NPC_TEMPLATES = new ArrayList<>();
    public static final List<TaskMain> TASKS = new ArrayList<>();
    public static final List<SideTaskTemplate> SIDE_TASKS_TEMPLATE = new ArrayList<>();
    public static final List<ClanTaskTemplate> CLAN_TASKS_TEMPLATE = new ArrayList<>();
    public static final List<AchievementTemplate> ACHIEVEMENT_TEMPLATE = new ArrayList<>();
    public static final List<Intrinsic> INTRINSICS = new ArrayList<>();
    public static final List<Intrinsic> INTRINSIC_TD = new ArrayList<>();
    public static final List<Intrinsic> INTRINSIC_NM = new ArrayList<>();
    public static final List<Intrinsic> INTRINSIC_XD = new ArrayList<>();
    public static final List<HeadAvatar> HEAD_AVATARS = new ArrayList<>();
    public static final List<BgItem> BG_ITEMS = new ArrayList<>();
    public static final List<FlagBag> FLAGS_BAGS = new ArrayList<>();
    public static final List<NClass> NCLASS = new ArrayList<>();
    public static final Map<Byte, String> NCLASS_NAMES = new HashMap<>();
    public static final Map<Integer, Template.PowerLimit> POWER_LIMITS = new HashMap<>();
    public static final List<Template.CaptionTemplate> CAPTIONS = new ArrayList<>();
    public static final Map<Integer, Template.TaskKOLTemplate> TASK_KOL_TEMPLATES = new HashMap<>();
    public static final List<Npc> NPCS = new ArrayList<>();
    public static volatile List<Shop> SHOPS = new ArrayList<>();
    public static final List<Clan> CLANS = new ArrayList<>();
    public static final List<String> NOTIFY = new ArrayList<>();
    public static final List<BadgesTaskTemplate> TASKS_BADGES_TEMPLATE = new ArrayList<>();
    public static final List<BagesTemplate> BAGES_TEMPLATES = new ArrayList<>();
    public static final short[][] trangBiKichHoat = {{0, 6, 21, 27}, {1, 7, 22, 28}, {2, 8, 23, 29}};
    public static List<TOP> Topsukien;
    public static List<TOP> Topsukien1;
    public static List<TOP> Topsukien2 = new ArrayList<>();
    public static List<TOP> Topwhis;
    public static List<TOP> Topmaydam;
    public static final String queryTopmaydam = "SELECT id, point_maydam, total_damage_maydam FROM player ORDER BY point_maydam DESC LIMIT 100";
    public static final String queryTopsukien1 = "SELECT id, point_sukien1 FROM player ORDER BY point_sukien1 DESC LIMIT 100";
    public static final String queryTopsukien2 = "SELECT id, point_sukien2 FROM player ORDER BY point_sukien2 DESC LIMIT 100";
    public static final String queryTopwhis = "SELECT id, thachdauwhis FROM player ORDER BY thachdauwhis DESC LIMIT 100";
    public static final String queryTopsukien = "SELECT id, point_sukien FROM player ORDER BY point_sukien DESC LIMIT 100";
    public static boolean isTopMaydamChanged = false;
    public static boolean isTopSukienChanged = false;
    public static boolean isTopSukien1Changed = false;
    public static boolean isTopSukien2Changed = false;
    public static boolean isTopWhisChanged = false;

    public static Manager gI() {
        if (instance == null) {
            instance = new Manager();
        }
        return instance;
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

    public static boolean isExactly11AM() {
        Calendar calendar = Calendar.getInstance();
        int hour = calendar.get(Calendar.HOUR_OF_DAY);
        int minute = calendar.get(Calendar.MINUTE);
        return hour == 8 && minute == 13;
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
            map.initMob(mapTemp.mobTemp, mapTemp.mobLevel, mapTemp.mobHp, mapTemp.mobX, mapTemp.mobY);
            map.initNpc(mapTemp.npcId, mapTemp.npcX, mapTemp.npcY);
        }
        new NonInteractiveNPC().initNonInteractiveNPC();

        scheduler.scheduleAtFixedRate(() -> {
            try {
                List<Callable<Void>> tasks = new ArrayList<>();
                for (nro.models.map.Map map : MAPS) {
                    List<Zone> batch = new ArrayList<>();
                    for (Zone zone : map.zones) {
                        batch.add(zone);
                        if (batch.size() >= 10) {
                            List<Zone> finalBatch = new ArrayList<>(batch);
                            tasks.add(() -> {
                                for (Zone z : finalBatch) {
                                    z.update();
                                }
                                return null;
                            });
                            batch.clear();
                        }
                    }
                    if (!batch.isEmpty()) {
                        List<Zone> finalBatch = new ArrayList<>(batch);
                        tasks.add(() -> {
                            for (Zone z : finalBatch) {
                                z.update();
                            }
                            return null;
                        });
                    }
                }

                CompletionService<Void> completionService = new ExecutorCompletionService<>(executor);
                for (Callable<Void> task : tasks) {
                    completionService.submit(task);
                }
                for (int i = 0; i < tasks.size(); i++) {
                    completionService.take();
                }

            } catch (Exception e) {
                e.printStackTrace();
            }
        }, 0, 1, TimeUnit.SECONDS);

        Logger.success(Logger.RED + "Update maps thread started success!\n");
    }

    public static void loadPart() {
        JSONValue jv = new JSONValue();
        JSONArray dataArray = null;
        JSONObject dataObject = null;
        PreparedStatement ps = null;
        ResultSet rs = null;
        try (Connection con = LocalManager.getConnection();) {
            //load part
            ps = con.prepareStatement("select * from part order by id");
            rs = ps.executeQuery();
            List<Part> parts = new ArrayList<>();
            while (rs.next()) {
                Part part = new Part();
                part.id = rs.getShort("id");
                part.type = rs.getByte("type");
                dataArray = (JSONArray) jv.parse(rs.getString("data").replaceAll("\\\"", ""));
                for (int j = 0; j < dataArray.size(); j++) {
                    JSONArray pd = (JSONArray) jv.parse(String.valueOf(dataArray.get(j)));
                    part.partDetails.add(new PartDetail(Short.parseShort(String.valueOf(pd.get(0))),
                            Byte.parseByte(String.valueOf(pd.get(1))),
                            Byte.parseByte(String.valueOf(pd.get(2)))));
                    pd.clear();
                }
                parts.add(part);
                dataArray.clear();
            }
            DataOutputStream dos = new DataOutputStream(new FileOutputStream("data/update_data/part"));
            dos.writeShort(parts.size());
            for (Part part : parts) {
                dos.writeByte(part.type);
                for (PartDetail partDetail : part.partDetails) {
                    dos.writeShort(partDetail.iconId);
                    dos.writeByte(partDetail.dx);
                    dos.writeByte(partDetail.dy);
                }
            }
            dos.flush();
            dos.close();
        } catch (Exception e) {
            System.err.print("\nError at 299\n");
            e.printStackTrace();
        }
    }

    private void loadDatabase() {
        long st = System.currentTimeMillis();
        try (Connection con = LocalManager.getConnection()) {
            // 1. Nạp kỹ năng, lớp nhân vật & hệ thống (10 bảng: part, array_head_2_frames, nclass, skill_template, power_limit, caption, intrinsic, notify, img_by_name, radar)
            SkillAndClassRepository.gI().loadAll(con);

            // 2. Nạp bang hội (bảng clan)
            ClanRepository.gI().loadAll(con);

            // 3. Nạp nhiệm vụ & danh hiệu (8 bảng: task_main, task_sub, side_task, clan_task, badges, data_badges, kol, achievement)
            TaskRepository.gI().loadAll(con);

            // 4. Nạp kho vật phẩm & trang bị (6 bảng: item_template, options, bg_item, head_avatar, flag_bag, mount)
            ItemRepository.gI().loadAll(con);

            // 5. Nạp shop NPC & ký gửi (bảng shop, tab_shop, item_shop, item_shop_option, shop_ky_gui)
            SHOPS = ShopRepository.gI().loadShops(con);
            Logger.success(Logger.RED + "Successfully loaded shop (" + SHOPS.size() + ")\n");
            ShopRepository.gI().loadConsignItems(con);

            // 6. Nạp bản đồ, quái vật, NPC (3 bảng: map_template, mob_template, npc_template)
            MapRepository.gI().loadAll(con);

            // 7. Nạp mã quà tặng giftcode (bảng giftcode)
            ShopRepository.gI().loadGiftCodes(con);

            // 8. Khởi tạo danh sách BXH Top an toàn (tránh lỗi truy vấn các cột đã xóa)
            initRankings();

            Logger.log(Logger.PURPLE, "Total database loading time: " + (System.currentTimeMillis() - st) + " (ms)\n");
        } catch (Exception e) {
            Logger.logException(Manager.class, e, "Database loading error");
            System.exit(0);
        }
    }

    private void initRankings() {
        Topsukien = new ArrayList<>();
        Topsukien1 = new ArrayList<>();
        Topsukien2 = new ArrayList<>();
        Topwhis = new ArrayList<>();
        Topmaydam = new ArrayList<>();
        Manager.timeRealTop = System.currentTimeMillis();
    }

    public static List<TOP> realTop(String query, Connection con) {
        return LeaderboardRepository.gI().getRealTop(query);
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
        if ((value = properties.get("server.local")) != null) {
            LOCAL = String.valueOf(value).toLowerCase().equals("true");
        }
        if ((value = properties.get("server.test")) != null) {
            TEST = String.valueOf(value).toLowerCase().equals("true");
        }
        if ((value = properties.get("server.daoautoupdater")) != null) {
            DAO_AUTO_UPDATER = String.valueOf(value).equalsIgnoreCase("true");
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
        Object n = IMAGES_BY_NAME.get(name);
        if (n != null) {
            return Byte.parseByte(String.valueOf(n));
        } else {
            return 0;
        }
    }

}
