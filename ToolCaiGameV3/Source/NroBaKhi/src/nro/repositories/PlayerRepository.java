package nro.repositories;

import com.google.gson.Gson;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Timestamp;
import java.text.ParseException;
import java.text.SimpleDateFormat;
import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.Date;
import java.util.List;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.logging.Level;
import nro.consts.ConstPlayer;
import nro.data.DataGame;
import nro.data.LocalManager;
import nro.data.LocalResultSet;
import nro.models.clan.Clan;
import nro.models.clan.ClanMember;
import nro.models.intrinsic.IntrinsicPlayer;
import nro.models.item.Item;
import nro.models.item.ItemTime;
import nro.models.npc.DuaHauEgg;
import nro.models.npc.MabuEgg;
import nro.models.npc.MagicTree;
import nro.models.player.Charms;
import nro.models.player.Enemy;
import nro.models.player.Friend;
import nro.models.player.Fusion;
import nro.models.player.Inventory;
import nro.models.player.KOLProgressData;
import nro.models.player.Location;
import nro.models.player.NPoint;
import nro.models.player.Pet;
import nro.models.player.Player;
import nro.models.player.RewardBlackBall;
import nro.models.player.inventory.WardrobeBox;
import nro.models.player.inventory.WardrobeTab;
import nro.models.player.minigame.VdstData;
import nro.models.player.minigame.WoodChestData;
import nro.models.player.security.AccountProtection;
import nro.models.player.training.OfflineTrainingData;
import nro.models.player.wallet.PlayerWallet;
import nro.models.player.badges.BadgesData;
import nro.models.player.system.AntiLogin;
import nro.models.player.system.Template.AchievementQuest;
import nro.models.player.system.Template;
import nro.models.radar.Card;
import nro.models.radar.OptionCard;
import nro.models.skill.PlayerSkill;
import nro.models.skill.Skill;
import nro.models.skill.SkillUtil;
import nro.models.task.BadgesTask;
import nro.models.task.ClanTask;
import nro.models.task.SideTask;
import nro.models.task.TaskMain;
import nro.models.task.TaskPlayer;
import nro.network.MySession;
import nro.server.Client;
import nro.server.Manager;
import nro.services.BadgesTaskService;
import nro.services.ClanService;
import nro.services.IntrinsicService;
import nro.services.ItemService;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.TaskService;
import nro.services.map.ChangeMapService;
import nro.services.map.MapService;
import nro.repositories.interfaces.IPlayerRepository;
import nro.systems.matches.dai_hoi_vo_thuat.SuperRankBuilder;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import nro.utils.Util;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Repository trung tâm quản lý toàn bộ vòng đời và dữ liệu nhân vật người chơi (Player):
 * - Tạo mới nhân vật (createNewPlayer)
 * - Nạp thông tin nhân vật từ MySQL (loadById, login)
 * - Lưu trữ/cập nhật nhân vật vào MySQL (updatePlayer)
 * - Đổi tên, kiểm tra tên, luyện tập tự động, lịch sử giao dịch
 * 
 * Hợp nhất và chuẩn hóa 100% từ PlayerRepository và PlayerRepository theo Repository Pattern & nrobakhi.sql (46 cột bảng player).
 * 
 * @author NgocRongBaKhi
 */
public class PlayerRepository implements IPlayerRepository {

    private static final PlayerRepository INSTANCE = new PlayerRepository();

    public static final String PLAYER_SELECT_COLUMNS = "id, account_id, name, head, gender, clan_id, rank, create_time, firstTimeLogin, "
            + "data_location, data_point, data_inventory, items_body, items_bag, items_box, items_box_caitrang, "
            + "items_box_lucky_round, items_daban, skills, skills_shortcut, data_intrinsic, data_charm, "
            + "data_item_time, pet, data_magic_tree, data_mabu_egg, data_duahau_egg, data_black_ball, "
            + "data_task, data_side_task, data_clan_task, data_achievement, dataTaskBadges, nhiem_vu_kol, "
            + "data_card, data_luyentap, vodaisinhtu, ruonggo, friends, enemies, baovetaikhoan, "
            + "captcha, giftcode, notify, have_tennis_space_ship";

    public static PlayerRepository gI() {
        return INSTANCE;
    }

    // ==========================================
    // PHƯƠNG THỨC TIỆN ÍCH CHUẨN REPOSITORY
    // ==========================================
    public Player findById(long id) {
        return loadById(id);
    }

    public void save(Player player) {
        updatePlayer(player);
    }

    public boolean create(int userId, String name, byte gender, int hair) {
        return createNewPlayer(userId, name, gender, hair);
    }

    // =========================================================================
    // [REFACTOR REPOSITORY PATTERN] HỆ THỐNG SERIALIZERS CHUẨN HÓA DỮ LIỆU JSON
    // Tách biệt việc tuần tự hóa các đối tượng miền sang JSON array, dùng chung cho
    // cả createNewPlayer và updatePlayer để tránh lặp code và chống lệch format
    // =========================================================================

    public static String serializeInventory(Inventory inv) {
        return PlayerInventoryDAO.serializeInventory(inv);
    }

    public static String serializeLocation(Location loc, int mapId) {
        return PlayerPointDAO.serializeLocation(loc, mapId);
    }

    public static String serializeLocation(Location loc, int mapId, int x, int y) {
        return PlayerPointDAO.serializeLocation(loc, mapId, x, y);
    }

    public static String serializePoint(NPoint np) {
        return PlayerPointDAO.serializePoint(np);
    }

    public static String serializePoint(NPoint np, long hp, long mp) {
        return PlayerPointDAO.serializePoint(np, hp, mp);
    }

    public static String serializeMagicTree(MagicTree mt) {
        return PlayerPointDAO.serializeMagicTree(mt);
    }

    public static String serializeItems(List<Item> items) {
        return PlayerInventoryDAO.serializeItems(items);
    }

    public static String serializeItemsBoxCaiTrang(List<Item> items) {
        return PlayerInventoryDAO.serializeItemsBoxCaiTrang(items);
    }

    public static String serializeFriends(List<Friend> friends) {
        JSONArray arr = new JSONArray();
        if (friends != null) {
            for (Friend f : friends) {
                JSONArray fe = new JSONArray();
                fe.add(f.id);
                fe.add(f.name);
                fe.add(f.head);
                fe.add(f.body);
                fe.add(f.leg);
                fe.add(f.bag);
                fe.add(f.power);
                arr.add(fe);
            }
        }
        return arr.toJSONString();
    }

    public static String serializeEnemies(List<Enemy> enemies) {
        JSONArray arr = new JSONArray();
        if (enemies != null) {
            for (Enemy e : enemies) {
                JSONArray fe = new JSONArray();
                fe.add(e.id);
                fe.add(e.name);
                fe.add(e.head);
                fe.add(e.body);
                fe.add(e.leg);
                fe.add(e.bag);
                fe.add(e.power);
                arr.add(fe);
            }
        }
        return arr.toJSONString();
    }

    public static String serializeIntrinsic(IntrinsicPlayer ip) {
        return PlayerItemTimeDAO.serializeIntrinsic(ip);
    }

    public static String serializeItemTime(ItemTime it) {
        return PlayerItemTimeDAO.serializeItemTime(it);
    }

    public static String serializeTask(TaskPlayer tp) {
        return PlayerTaskDAO.serializeTask(tp);
    }

    public static String serializeSideTask(SideTask st) {
        return PlayerTaskDAO.serializeSideTask(st);
    }

    public static String serializeClanTask(ClanTask ct) {
        return PlayerTaskDAO.serializeClanTask(ct);
    }

    public static String serializeCharms(Charms ch) {
        return PlayerItemTimeDAO.serializeCharms(ch);
    }

    public static String serializeSkills(PlayerSkill ps) {
        JSONArray arr = new JSONArray();
        if (ps != null && ps.skills != null) {
            for (Skill skill : ps.skills) {
                JSONArray dataSkill = new JSONArray();
                dataSkill.add(skill.template.id);
                dataSkill.add(skill.point);
                dataSkill.add(skill.lastTimeUseThisSkill);
                dataSkill.add(skill.currLevel);
                arr.add(dataSkill.toJSONString());
            }
        }
        return arr.toJSONString();
    }

    public static String serializeSkillShortcut(byte[] shortcuts) {
        JSONArray arr = new JSONArray();
        if (shortcuts != null) {
            for (byte sc : shortcuts) {
                arr.add((int) sc);
            }
        }
        return arr.toJSONString();
    }

    public static String serializeMabuEgg(MabuEgg me) {
        return PlayerPetDAO.serializeMabuEgg(me);
    }

    public static String serializeDuaHauEgg(DuaHauEgg dhe) {
        return PlayerPetDAO.serializeDuaHauEgg(dhe);
    }

    public static String serializePet(Player pl) {
        return PlayerPetDAO.serializePet(pl);
    }

    public static String serializeBlackBall(RewardBlackBall rbb) {
        return rbb != null ? rbb.toJSONString() : "[0,0,0,0,0,0,0,0]";
    }

    public static String serializeKol(Player pl) {
        KOLProgressData kolData = new KOLProgressData();
        if (pl != null) {
            kolData.kolQuestStage = pl.kolQuestStage;
            kolData.kolVIPQuestStage = pl.kolVIPQuestStage;
            kolData.destronGas70CompletionCount = (int) pl.destronGas70CompletionCount;
            kolData.martialArtsTournamentWins = (int) pl.martialArtsTournamentWins;
            kolData.dailySuperHardQuestCompletionCount = (int) pl.dailySuperHardQuestCompletionCount;
            kolData.bossBabyDefeatParticipationCount = (int) pl.bossBabyDefeatParticipationCount;
            kolData.monsterKillCountAutoTrain = pl.monsterKillCountAutoTrain;
        }
        Gson gson = new Gson();
        return gson.toJson(kolData);
    }

    // =========================================================================
    // [REFACTOR createNewPlayer] TẠO MỚI NHÂN VẬT THEO CƠ CHẾ DOMAIN DELEGATION
    // 1. Nhận thực thể Player đã khởi tạo đầy đủ từ Player.createDefaultPlayer(...)
    // 2. Sử dụng hệ thống Serializer chuẩn để trích xuất dữ liệu mảng JSON
    // 3. Thực thi INSERT SQL (loại bỏ hoàn toàn hơn 280 dòng code JSON thủ công cũ)
    // =========================================================================
    public static boolean createNewPlayer(int userId, String name, byte gender, int hair) {
        try {
            Player player = Player.createDefaultPlayer(userId, name, gender, hair);

            String inventory = serializeInventory(player.inventory);                // Vàng, ngọc, coupon, điểm săn boss -> data_inventory
            String location = serializeLocation(player.location, player.mapIdBeforeLogout); // Tọa độ map, x, y ban đầu -> data_location
            String point = serializePoint(player.nPoint);                           // Chỉ số máu, ki, dame, sức mạnh, tiềm năng -> data_point
            String magicTree = serializeMagicTree(player.magicTree);                // Đậu thần cấp 1, 5 hạt -> data_magic_tree
            String itemsBody = serializeItems(player.inventory.itemsBody);          // 15 ô trang bị trên người (rỗng) -> items_body
            String itemsBag = serializeItems(player.inventory.itemsBag);            // 20 ô hành trang túi đồ (rỗng) -> items_bag
            String itemsBox = serializeItems(player.inventory.itemsBox);            // 20 ô rương đồ tại nhà (rỗng) -> items_box
            String itemsBoxCaiTrang = serializeItemsBoxCaiTrang(player.inventory.itemsBoxCaiTrang); // 40 ô rương cải trang 1 ngăn phẳng (rỗng) -> items_box_caitrang
            String itemsBoxLuckyRound = serializeItems(player.inventory.itemsBoxLuckyRound); // 100 ô vòng quay may mắn (rỗng) -> items_box_lucky_round
            String itemsDaBan = serializeItems(player.inventory.itemsDaBan);        // 10 ô đồ đã bán chuộc lại (rỗng) -> items_daban

            String friends = serializeFriends(player.friends);                      // Danh sách bạn bè (rỗng []) -> friends
            String enemies = serializeEnemies(player.enemies);                      // Danh sách kẻ thù (rỗng []) -> enemies
            String intrinsic = serializeIntrinsic(player.playerIntrinsic);          // Nội tại [id=0, param=0, countOpen=0] -> data_intrinsic
            String itemTime = serializeItemTime(player.itemTime);                   // 32 mốc thời gian bùa/vật phẩm (toàn bộ 0) -> data_item_time
            String task = serializeTask(player.playerTask);                         // Nhiệm vụ chính đầu tiên -> data_task
            String mabuEgg = serializeMabuEgg(player.mabuEgg);                      // Trứng Ma Bư (chưa có []) -> data_mabu_egg
            String duaHauEgg = serializeDuaHauEgg(player.DuaHauEgg);                // Trứng dưa hấu (chưa có []) -> data_duahau_egg
            String charms = serializeCharms(player.charms);                         // 10 mốc thời gian bùa chú -> data_charm

            String dataSideTask = serializeSideTask(player.playerTask.sideTask);    // Nhiệm vụ hàng ngày [-1, 0, 0, 0, 20, 0] -> data_side_task
            String skills = serializeSkills(player.playerSkill);                    // 8 chiêu thức ban đầu -> skills
            String skillsShortcut = serializeSkillShortcut(player.playerSkill.skillShortCut); // Phím tắt chiêu -> skills_shortcut
            String petData = serializePet(player);                                  // Đệ tử (chưa có []) -> pet
            String dataBlackBall = serializeBlackBall(player.rewardBlackBall);      // 7 ô ngọc rồng sao đen (toàn bộ 0) -> data_black_ball
            String dataKol = serializeKol(player);                                  // Tiến độ nhiệm vụ KOL mặc định -> nhiem_vu_kol

            String luyenTapData = "[]";                                             // Dữ liệu luyện tập tự động -> data_luyentap
            String achievementData = "[]";                                          // Dữ liệu thành tựu ban đầu -> data_achievement
            String giftCode = "[]";                                                 // Giftcode rỗng -> giftcode
            String voDaiSinhTu = "[false,0,0,0]";                                   // Võ đài sinh tử mặc định -> vodaisinhtu
            String ruongGo = "[0,50000000,100," + System.currentTimeMillis() + ",0]"; // Rương gỗ mặc định -> ruonggo

            LocalManager.executeUpdate("insert into player"
                    + "(account_id, name, head, gender, have_tennis_space_ship, clan_id, "
                    + "data_inventory, data_location, data_point, data_magic_tree, items_body, "
                    + "items_bag, items_box, items_box_caitrang, items_box_lucky_round, items_daban, friends, enemies, data_intrinsic, data_item_time,"
                    + "data_task, data_mabu_egg, data_charm, skills, skills_shortcut, pet,"
                    + "data_black_ball, data_side_task, data_luyentap, data_achievement, giftcode, data_duahau_egg, nhiem_vu_kol, data_card, vodaisinhtu, ruonggo) "
                    + "values ()", userId, name, hair, gender, 0, -1, inventory, location, point, magicTree,
                    itemsBody, itemsBag, itemsBox, itemsBoxCaiTrang, itemsBoxLuckyRound, itemsDaBan, friends, enemies, intrinsic,
                    itemTime, task, mabuEgg, charms, skills, skillsShortcut, petData, dataBlackBall, dataSideTask, luyenTapData, achievementData, giftCode, duaHauEgg, dataKol, "[]", voDaiSinhTu, ruongGo);
            Logger.success(Logger.PURPLE + "Tạo player mới thành công!\n");
            return true;
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Lỗi tạo player mới");
            return false;
        }
    }

    public static void updatePlayer(Player player) {
        if (player != null && player.idMark.isLoadedAllDataPlayer()) {
            long st = System.currentTimeMillis();
            try {
                // Serializers từ các Sub-DAOs chuyên biệt
                String inventory = PlayerInventoryDAO.serializeInventory(player.inventory);
                String location = PlayerPointDAO.serializeLocation(player);
                String point = PlayerPointDAO.serializePoint(player);
                String magicTree = PlayerPointDAO.serializeMagicTree(player.magicTree);

                String itemsBody = PlayerInventoryDAO.serializeItems(player.inventory.itemsBody);
                String itemsBag = PlayerInventoryDAO.serializeItems(player.inventory.itemsBag);
                String itemsBox = PlayerInventoryDAO.serializeItems(player.inventory.itemsBox);
                String itemsBoxCaiTrang = PlayerInventoryDAO.serializeItemsBoxCaiTrang(player.inventory.itemsBoxCaiTrang);
                String itemsBoxLuckyRound = PlayerInventoryDAO.serializeItems(player.inventory.itemsBoxLuckyRound);
                String itemsDaBan = PlayerInventoryDAO.serializeItems(player.inventory.itemsDaBan);

                //data bạn bè & kẻ thù
                String friend = serializeFriends(player.friends);
                String enemy = serializeEnemies(player.enemies);

                //data nội tại, item time, bùa ngải
                String intrinsic = PlayerItemTimeDAO.serializeIntrinsic(player.playerIntrinsic);
                String itemTime = PlayerItemTimeDAO.serializeItemTime(player.itemTime);
                String charm = PlayerItemTimeDAO.serializeCharms(player.charms);

                //data nhiệm vụ
                String task = PlayerTaskDAO.serializeTask(player.playerTask);
                String sideTask = PlayerTaskDAO.serializeSideTask(player.playerTask.sideTask);

                //data trứng bư, dưa hấu, đệ tử
                String mabuEgg = PlayerPetDAO.serializeMabuEgg(player.mabuEgg);
                String DuaHauEgg = PlayerPetDAO.serializeDuaHauEgg(player.DuaHauEgg);
                String pet = PlayerPetDAO.serializePet(player);

                //data kỹ năng
                String skills = serializeSkills(player.playerSkill);
                String skillShortcut = serializeSkillShortcut(player.playerSkill.skillShortCut);

                JSONArray dataArray = new JSONArray();

                //data thưởng ngọc rồng đen: chuẩn mới [timeExpire, s1, s2, s3, s4, s5, s6, s7]
                String dataBlackBall = serializeBlackBall(player.rewardBlackBall);

                //Ma Bao Ve [REFACTOR OOP]
                String dataBVTK = (player.protection != null) ? player.protection.toJson() : "[]";

                //Card
                String dataCard = JSONValue.toJSONString(player.Cards);

                //BDKB
                dataArray.add(player.timesPerDayBDKB);
                dataArray.add(player.lastTimeJoinBDKB);
                String dataBDKB = dataArray.toJSONString();
                dataArray.clear();

                //CDRD
                dataArray.add(player.joinCDRD);
                dataArray.add(player.lastTimeJoinCDRD);
                dataArray.add(player.talkToThuongDe);
                dataArray.add(player.talkToThanMeo);
                String dataCDRD = dataArray.toJSONString();
                dataArray.clear();

                //Nhận Thỏi Vàng
                dataArray.add(player.danhanthoivang);
                dataArray.add(player.lastRewardGoldBarTime);
                String dataNhanThoiVang = dataArray.toJSONString();
                dataArray.clear();

                //Rương Gỗ [REFACTOR OOP]
                String dataRuongGo = (player.woodChest != null) ? player.woodChest.toJson() : "[]";

                //Siêu thần thủy
                dataArray.add(player.winSTT);
                dataArray.add(player.lastTimeWinSTT);
                dataArray.add(player.callBossPocolo);
                String dataSieuThanThuy = dataArray.toJSONString();
                dataArray.clear();

                //Võ đài sinh tử [REFACTOR OOP]
                String dataVoDaiSinhTu = (player.vdst != null) ? player.vdst.toJson() : "[]";

                //Data item event
                dataArray.add(player.itemEvent.remainingTVGSCount);
                dataArray.add(player.itemEvent.lastTVGSTime);
                dataArray.add(player.itemEvent.remainingHHCount);
                dataArray.add(player.itemEvent.lastHHTime);
                dataArray.add(player.itemEvent.remainingBNCount);
                dataArray.add(player.itemEvent.lastBNTime);
                String dataItemEvent = dataArray.toJSONString();
                dataArray.clear();

                //Data Luyện Tập [REFACTOR OOP]
                if (player.offlineTraining != null) {
                    if (!player.isOffline) {
                        player.offlineTraining.lastTimeOffline = System.currentTimeMillis();
                    }
                    if (player.traning != null) {
                        player.offlineTraining.top = player.traning.getTop();
                        player.offlineTraining.time = player.traning.getTime();
                        player.offlineTraining.lastTime = player.traning.getLastTime();
                        player.offlineTraining.lastTop = player.traning.getLastTop();
                        player.offlineTraining.lastRewardTime = player.traning.getLastRewardTime();
                    }
                }
                String dataLuyenTap = (player.offlineTraining != null) ? player.offlineTraining.toJson() : "[]";

                //data nhiệm vụ bang hàng ngày
                String clanTask = PlayerTaskDAO.serializeClanTask(player.playerTask.clanTask);

                // Tạo dữ liệu KOL
                KOLProgressData kolData = new KOLProgressData();
                kolData.kolQuestStage = player.kolQuestStage;
                kolData.kolVIPQuestStage = player.kolVIPQuestStage;
                kolData.destronGas70CompletionCount = (int) player.destronGas70CompletionCount;
                kolData.martialArtsTournamentWins = (int) player.martialArtsTournamentWins;
                kolData.dailySuperHardQuestCompletionCount = (int) player.dailySuperHardQuestCompletionCount;
                kolData.bossBabyDefeatParticipationCount = (int) player.bossBabyDefeatParticipationCount;
                kolData.monsterKillCountAutoTrain = player.monsterKillCountAutoTrain;

                Gson gson = new Gson();
                String dataKol = gson.toJson(kolData);
                dataArray.clear();

                // data vip
                dataArray.add(player.timesPerDayCuuSat);
                dataArray.add(player.lastTimeCuuSat);
                dataArray.add(player.nhanDeTuNangVIP);
                dataArray.add(player.nhanVangNangVIP);
                dataArray.add(player.nhanSKHVIP);
                dataArray.add(player.vip);
                dataArray.add(player.timevip);
                dataArray.add(player.vipPurchaseCount);
                String dataVip = dataArray.toJSONString();
                dataArray.clear();

                dataArray.add(player.LearnSkill.Time);
                dataArray.add(player.LearnSkill.ItemTemplateSkillId);
                dataArray.add(player.LearnSkill.Potential);

                String LearnSkill = dataArray.toJSONString();
                dataArray.clear();
                //data achievement
                String achievement = PlayerTaskDAO.serializeAchievements(player);

                //gift code
                for (String code : player.giftCode.rewards) {
                    dataArray.add(code);
                }
                String giftCode = dataArray.toJSONString();
                dataArray.clear();

                for (int idSkill : player.BoughtSkill) {
                    dataArray.add(idSkill);
                }
                String BoughtSkill = dataArray.toJSONString();
                dataArray.clear();

                // data event
                dataArray.add(player.eventPointType1);
                dataArray.add(player.eventPointType2);
                dataArray.add(player.eventPointType3);
                dataArray.add(player.eventPointType4);
                dataArray.add(player.eventPointType5);
                dataArray.add(player.eventPointType6);
                dataArray.add(player.checkDailyReward);
                dataArray.add(player.checkTopReward1);
                dataArray.add(player.checkTopReward2);
                dataArray.add(player.checkTopReward3);
                String dataEvent = dataArray.toJSONString();
                dataArray.clear();

                // dataTaskBadges lưu JSON tiến độ nhiệm vụ danh hiệu
                String dataTaskBadges = PlayerTaskDAO.serializeBadges(player);

                String query = "update player set head = ?, have_tennis_space_ship = ?, "
                        + "clan_id = ?, data_inventory = ?, data_location = ?, data_point = ?, data_magic_tree = ?, "
                        + "items_body = ?, items_bag = ?, items_box = ?, items_box_caitrang = ?, items_box_lucky_round = ?, items_daban = ?, friends = ?, "
                        + "enemies = ?, data_intrinsic = ?, data_item_time = ?, data_task = ?, data_mabu_egg = ?, pet = ?, "
                        + "data_black_ball = ?, data_side_task = ?, data_charm = ?, skills = ?, skills_shortcut = ?, notify = ?, "
                        + "baovetaikhoan = ?, data_card = ?, ruonggo = ?, vodaisinhtu = ?, data_luyentap = ?, data_clan_task = ?, "
                        + "rank = ?, data_achievement = ?, giftcode = ?, dataTaskBadges = ?, firstTimeLogin = ?, "
                        + "data_duahau_egg = ?, nhiem_vu_kol = ? where id = ?";
                LocalManager.executeUpdate(query,
                        player.head,
                        player.haveTennisSpaceShip,
                        (player.clan != null ? player.clan.id : -1),
                        inventory,
                        location,
                        point,
                        magicTree,
                        itemsBody,
                        itemsBag,
                        itemsBox,
                        itemsBoxCaiTrang,
                        itemsBoxLuckyRound,
                        itemsDaBan,
                        friend,
                        enemy,
                        intrinsic,
                        itemTime,
                        task,
                        mabuEgg,
                        pet,
                        dataBlackBall,
                        sideTask,
                        charm,
                        skills,
                        skillShortcut,
                        player.notify,
                        dataBVTK,
                        dataCard,
                        dataRuongGo,
                        dataVoDaiSinhTu,
                        dataLuyenTap,
                        clanTask,
                        player.superRank.rank,
                        achievement,
                        giftCode,
                        dataTaskBadges,
                        Util.toDateString(player.firstTimeLogin),
                        DuaHauEgg,
                        dataKol,
                        player.id);
                SuperRankRepository.updateData(player);
                if (player.isOffline) {
                    Logger.log(Logger.PURPLE, TimeUtil.getCurrHour() + "h" + TimeUtil.getCurrMin() + "m: Player " + player.name + " updated successfully! " + (System.currentTimeMillis() - st) + "ms\n");
                    player.dispose();
                } else {
                    Logger.success(Logger.PURPLE + TimeUtil.getCurrHour() + "h" + TimeUtil.getCurrMin() + "m: Player " + player.name + " save successfully! " + (System.currentTimeMillis() - st) + "ms\n");
                }
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Lỗi save player " + player.name);
            }

        }

    }

    /**
     * Cập nhật tiền tệ hành trang data_inventory chuẩn ranh giới dữ liệu và chống tràn vàng
     */
    public static void updateInventory(Player player) {
        PlayerInventoryDAO.updateInventory(player);
    }

    public static boolean checkLogout(Connection con, Player player) {
        if (player == null || player.getSession() == null) {
            return false;
        }
        return AccountRepository.gI().checkLogout(con, player.getSession().userId);
    }

    public static boolean subvnd(Player player, int num) {
        return AccountRepository.gI().subVnd(player, num);
    }

    public static boolean MuaThanhVien(Player player, int num) {
        return AccountRepository.gI().buyMembership(player, num);
    }

    /**
     * Kiểm tra tên nhân vật đã tồn tại trong CSDL hay chưa
     */
    public static boolean isNameExist(String name) {
        if (name == null || name.trim().isEmpty()) {
            return false;
        }
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("SELECT id FROM player WHERE name = ? LIMIT 1")) {
            ps.setString(1, name);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next();
            }
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Lỗi kiểm tra trùng tên player: " + name);
        }
        return false;
    }

    /**
     * Đổi tên nhân vật trong CSDL
     */
    public static boolean changeName(long playerId, String newName) {
        try {
            int updated = LocalManager.executeUpdate("UPDATE player SET name = ? WHERE id = ?", newName, playerId);
            return updated > 0;
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Lỗi đổi tên player id=" + playerId);
            return false;
        }
    }

    /**
     * Cập nhật tổng sát thương máy đấm
     */
    public static void updateTotalDamageMayDam(long playerId, long totalDamage) {
        // Cột total_damage_maydam không tồn tại trong CSDL chuẩn 46 cột, duy trì trong RAM player
    }

    /**
     * Cập nhật điểm máy đấm
     */
    public static void updatePointMayDam(long playerId, int pointMayDam) {
        // Cột point_maydam không tồn tại trong CSDL chuẩn 46 cột, duy trì trong RAM player
    }

    public static void LogAddPoint(String name, int id, int point, String type) {
        Logger.warning(name + " - " + id + " - " + point + " - " + type);
    }


    // ==========================================
    // TOÀN BỘ NGHIỆP VỤ ĐĂNG NHẬP & NẠP DỮ LIỆU NHÂN VẬT
    // ==========================================


    public static Player login(MySession session, AntiLogin al) {
        Player player = null;
        LocalResultSet rs = null;
        LocalResultSet rsPlayer = null;
        Player plInGame;
        try {
            // Chuẩn hóa tường minh 19 cột có thật của bảng account trong nrobakhi.sql
            String accountSql = "SELECT id, username, password, email, create_time, update_time, ban, is_admin, "
                              + "last_time_login, last_time_logout, ip_address, active, thoi_vang, server_login, "
                              + "vnd, tongnap, token, xsrf_token, newpass FROM account WHERE username = ? AND password = ?";
            rs = LocalManager.executeQuery(accountSql, session.uu, session.pp);
            if (rs.first()) {
                session.userId = rs.getInt("id");
                session.isAdmin = rs.getBoolean("is_admin");
                Timestamp logoutTs = rs.getTimestamp("last_time_logout");
                session.lastTimeLogout = (logoutTs != null) ? logoutTs.getTime() : 0L;
                session.actived = rs.getBoolean("active");
                session.goldBar = rs.getInt("thoi_vang");
                // Gán mặc định các field không tồn tại trong account table của nrobakhi.sql để tránh SQLException
                session.luotquay = 0;
                session.gold = 0L;
                session.eventPoint = 0;
                session.bdPlayer = 0.0;
                session.vip = 0;
                session.vnd = rs.getInt("vnd");
                session.tongnap = rs.getInt("tongnap");
                
                Timestamp loginTs = rs.getTimestamp("last_time_login");
                long lastTimeLogin = (loginTs != null) ? loginTs.getTime() : 0L;
                int secondsPass1 = (int) ((System.currentTimeMillis() - lastTimeLogin) / 1000);
                long lastTimeLogout = session.lastTimeLogout;
                int secondsPass = (int) ((System.currentTimeMillis() - lastTimeLogout) / 1000);
                Timestamp createTs = rs.getTimestamp("create_time");
                long createTime = (createTs != null) ? createTs.getTime() : System.currentTimeMillis();
                int deltaTime = (int) ((System.currentTimeMillis() - createTime) / 1000);

                if (rs.getBoolean("ban")) {
                    Service.gI().sendThongBaoOK(session, "Tài khoản này đang bị khóa. Liên hệ Admin để biết thêm thông tin");
                } else if (secondsPass1 < Manager.SECOND_WAIT_LOGIN) {
                    if (secondsPass < secondsPass1) {
                        Service.gI().sendWaitToLogin(session, Manager.SECOND_WAIT_LOGIN - secondsPass);
                        return null;
                    }
                    Service.gI().sendWaitToLogin(session, Manager.SECOND_WAIT_LOGIN - secondsPass1);
                    return null;
                } else if (lastTimeLogin > session.lastTimeLogout
                        && (plInGame = Client.gI().getPlayerByUser(session.userId)) != null) {
                    if (plInGame != null) {
                        Client.gI().kickSession(plInGame.getSession());
                    }
                } else {
                    if (secondsPass < Manager.SECOND_WAIT_LOGIN) {
                        Service.gI().sendWaitToLogin(session, Manager.SECOND_WAIT_LOGIN - secondsPass);
                    } else {
                        rsPlayer = LocalManager.executeQuery("select " + PLAYER_SELECT_COLUMNS + " from player where account_id = ? limit 1", session.userId);
                        if (!rsPlayer.first()) {
                            //-28 -4 version data game
                            DataGame.sendVersionGame(session);
                            //-31 data item background
                            DataGame.sendDataItemBG(session);
                            Service.gI().switchToCreateChar(session);
                        } else {
                            plInGame = Client.gI().getPlayerByUser(session.userId);
                            if (plInGame != null) {
                                Client.gI().kickSession(plInGame.getSession());
                            }
                            if ((player = loadPlayer(rsPlayer, false)) != null) {
                                player.isPlayer = true;
                                player.deltaTime = deltaTime;
                                player.point_sukien = 0;
                                player.point_sukien1 = 0;
                                player.point_sukien2 = 0;
                                player.thachdauwhis = 0;
                                player.point_maydam = 0;
                                player.total_damage_maydam = 0L;
                                player.isNewMember = !Util.isTimeDifferenceGreaterThanNDays(createTime, 35);
                                LocalManager.executeUpdate("update account set last_time_login = ?, ip_address = ? where id = ?",
                                        new Timestamp(System.currentTimeMillis()), session.ipAddress, session.userId);
                            }
                        }
                    }
                }
                al.reset();
            } else {
                Service.gI().sendThongBaoOK(session, "Thông tin tài khoản hoặc mật khẩu không chính xác");
                Service.gI().sendLoginFail(session, false);
                al.wrong();
            }
        } catch (Exception e) {
            Logger.error(session.uu);
            if (player != null) {
                player.dispose();
                player = null;
            }
            Logger.logException(PlayerRepository.class, e);
        } finally {
            if (rsPlayer != null) {
                rsPlayer.dispose();
            }
            if (rs != null) {
                rs.dispose();
            }
        }
        return player;
    }

    public static Player loadById(long id) {
        Player player = null;
        LocalResultSet rs = null;
        try {
            rs = LocalManager.executeQuery("select " + PLAYER_SELECT_COLUMNS + " from player where id = ? limit 1", id);
            if (rs.first() && (player = loadPlayer(rs, true)) != null) {
                player.isOffline = true;
                player.idMark.setLoadedAllDataPlayer(true);
            }
        } catch (Exception e) {
            if (player != null) {
                player.dispose();
                player = null;
            }
            Logger.logException(PlayerRepository.class, e);
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }
        return player;
    }

    private static Player loadPlayer(LocalResultSet rs, boolean isOffline) throws Exception {
        Player player = null;
        long playerId = 0;
        try {
            JSONArray dataArray;

            player = new Player();

            //base info
            playerId = rs.getInt("id");
            player.id = (int) playerId;
            player.name = rs.getString("name");
            player.head = rs.getShort("head");
            player.gender = rs.getByte("gender");
            if (player.head == -1) {
                switch (player.gender) {
                    case 0 ->
                        player.head = 64;
                    case 1 ->
                        player.head = 9;
                    case 2 ->
                        player.head = 6;
                }
            }
            player.haveTennisSpaceShip = rs.getBoolean("have_tennis_space_ship");

            int clanId = rs.getInt("clan_id");
            if (clanId != -1) {
                try {
                    Clan clan = ClanService.gI().getClanById(clanId);
                    for (ClanMember cm : clan.getMembers()) {
                        if (cm.id == player.id) {
                            if (!isOffline) {
                                clan.addMemberOnline(player);
                            }
                            player.clan = clan;
                            player.clanMember = cm;
                            break;
                        }
                    }
                } catch (Exception e) {
                    player.clan = null;
                }
            }

            // 1. Tọa độ, chỉ số, cây đậu thần (Sub-DAO PlayerPointDAO)
            PlayerPointDAO.loadAll(player, rs);

            // 2. data điểm danh
            player.event.luotNhanNgocMienPhi = 1;
            player.event.luotNhanCapsuleBang = 1;
            player.lastCheckIn = null;

            // 3. data phần thưởng sao đen
            if (player.rewardBlackBall != null) {
                player.rewardBlackBall.loadData(rs.getString("data_black_ball"));
            }

            // 4. Tiền tệ, hành trang, rương đồ, trang bị (Sub-DAO PlayerInventoryDAO)
            PlayerInventoryDAO.loadInventory(player, rs);

            //data friends (Mảng 2 chiều sạch)
            dataArray = (JSONArray) JSONValue.parse(rs.getString("friends"));
            if (dataArray != null) {
                for (int i = 0; i < dataArray.size(); i++) {
                    Object feObj = dataArray.get(i);
                    if (feObj == null) {
                        continue;
                    }
                    JSONArray dataFE;
                    if (feObj instanceof JSONArray) {
                        dataFE = (JSONArray) feObj;
                    } else {
                        dataFE = (JSONArray) JSONValue.parse(String.valueOf(feObj));
                    }
                    if (dataFE == null) {
                        continue;
                    }
                    Friend friend = new Friend();
                    friend.id = Integer.parseInt(String.valueOf(dataFE.get(0)));
                    friend.name = String.valueOf(dataFE.get(1));
                    friend.head = Short.parseShort(String.valueOf(dataFE.get(2)));
                    friend.body = Short.parseShort(String.valueOf(dataFE.get(3)));
                    friend.leg = Short.parseShort(String.valueOf(dataFE.get(4)));
                    friend.bag = Byte.parseByte(String.valueOf(dataFE.get(5)));
                    friend.power = Long.parseLong(String.valueOf(dataFE.get(6)));
                    player.friends.add(friend);
                }
                dataArray.clear();
            }

            //data enemies (Mảng 2 chiều sạch)
            dataArray = (JSONArray) JSONValue.parse(rs.getString("enemies"));
            if (dataArray != null) {
                for (int i = 0; i < dataArray.size(); i++) {
                    Object feObj = dataArray.get(i);
                    if (feObj == null) {
                        continue;
                    }
                    JSONArray dataFE;
                    if (feObj instanceof JSONArray) {
                        dataFE = (JSONArray) feObj;
                    } else {
                        dataFE = (JSONArray) JSONValue.parse(String.valueOf(feObj));
                    }
                    if (dataFE == null) {
                        continue;
                    }
                    Enemy enemy = new Enemy();
                    enemy.id = Integer.parseInt(String.valueOf(dataFE.get(0)));
                    enemy.name = String.valueOf(dataFE.get(1));
                    enemy.head = Short.parseShort(String.valueOf(dataFE.get(2)));
                    enemy.body = Short.parseShort(String.valueOf(dataFE.get(3)));
                    enemy.leg = Short.parseShort(String.valueOf(dataFE.get(4)));
                    enemy.bag = Byte.parseByte(String.valueOf(dataFE.get(5)));
                    enemy.power = Long.parseLong(String.valueOf(dataFE.get(6)));
                    player.enemies.add(enemy);
                }
                dataArray.clear();
            }

            // 5. Nội tại, hiệu ứng thời gian, bùa ngải (Sub-DAO PlayerItemTimeDAO)
            PlayerItemTimeDAO.loadAll(player, rs);

            // 6. Nhiệm vụ chính & nhiệm vụ phụ hàng ngày (Sub-DAO PlayerTaskDAO)
            PlayerTaskDAO.loadMainTask(player, rs.getString("data_task"));
            PlayerTaskDAO.loadSideTask(player, rs.getString("data_side_task"));

            // 7. Trứng Ma Bư & Trứng Dưa Hấu (Sub-DAO PlayerPetDAO)
            PlayerPetDAO.loadMabuEgg(player, rs.getString("data_mabu_egg"));
            PlayerPetDAO.loadDuaHauEgg(player, rs.getString("data_duahau_egg"));

            //data skill
            dataArray = (JSONArray) JSONValue.parse(rs.getString("skills"));
            for (int i = 0; i < dataArray.size(); i++) {
                JSONArray dataSkill = (JSONArray) JSONValue.parse(String.valueOf(dataArray.get(i)));
                int tempId = Integer.parseInt(String.valueOf(dataSkill.get(0)));
                byte point = Byte.parseByte(String.valueOf(dataSkill.get(1)));
                Skill skill;
                if (point != 0) {
                    skill = SkillUtil.createSkill(tempId, point);
                } else {
                    skill = SkillUtil.createSkillLevel0(tempId);
                }
                skill.lastTimeUseThisSkill = Long.parseLong(String.valueOf(dataSkill.get(2)));
                if (dataSkill.size() > 3) {
                    skill.currLevel = Short.parseShort(String.valueOf(dataSkill.get(3)));
                }
                player.playerSkill.skills.add(skill);
            }
            dataArray.clear();

            //data skill shortcut
            dataArray = (JSONArray) JSONValue.parse(rs.getString("skills_shortcut"));
            for (int i = 0; i < dataArray.size(); i++) {
                player.playerSkill.skillShortCut[i] = Byte.parseByte(String.valueOf(dataArray.get(i)));
            }

            for (int i : player.playerSkill.skillShortCut) {
                if (player.playerSkill.getSkillbyId(i) != null && player.playerSkill.getSkillbyId(i).damage > 0) {
                    player.playerSkill.skillSelect = player.playerSkill.getSkillbyId(i);
                    break;
                }
            }
            if (player.playerSkill.skillSelect == null) {
                player.playerSkill.skillSelect = player.playerSkill.getSkillbyId(player.gender == ConstPlayer.TRAI_DAT
                        ? Skill.DRAGON : (player.gender == ConstPlayer.NAMEC ? Skill.DEMON : Skill.GALICK));
            }
            dataArray.clear();

            //notify
            player.notify = rs.getString("notify");
            // 8. Đệ tử (Sub-DAO PlayerPetDAO)
            PlayerPetDAO.loadPet(player, rs.getString("pet"));

            //Data bảo vệ tài khoản [REFACTOR OOP]
            if (player.protection != null) {
                player.protection.parse(rs.getString("baovetaikhoan"));
            }

            // data rada card
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_card"));
            for (int i = 0; i < dataArray.size(); i++) {
                JSONObject obj = (JSONObject) dataArray.get(i);
                player.Cards.add(new Card(Short.parseShort(obj.get("id").toString()), Byte.parseByte(obj.get("amount").toString()), Byte.parseByte(obj.get("max").toString()), Byte.parseByte(obj.get("level").toString()), loadOptionCard((JSONArray) JSONValue.parse(obj.get("option").toString())), Byte.parseByte(obj.get("used").toString())));
            }
            dataArray.clear();

            //data PK Commeson
            player.lastPkCommesonTime = 0;

            //Data BDKB
            player.timesPerDayBDKB = 0;
            player.lastTimeJoinBDKB = System.currentTimeMillis();

            //Data doanh trại
            player.lastTimeJoinDT = 0;

            //Data CDRD
            player.joinCDRD = false;
            player.lastTimeJoinCDRD = 0;
            player.talkToThuongDe = false;
            player.talkToThanMeo = false;

            // Sư phụ không tấn công
            player.doesNotAttack = false;
            player.lastTimePlayerNotAttack = System.currentTimeMillis();

            //data Nhận Thỏi Vàng
            player.danhanthoivang = false;
            player.lastRewardGoldBarTime = 0;

            //data Rương gỗ [REFACTOR OOP]
            if (player.woodChest != null) {
                player.woodChest.parse(rs.getString("ruonggo"));
            }

            //data Siêu Thần Thủy
            player.winSTT = false;
            player.lastTimeWinSTT = 0;
            player.callBossPocolo = false;

            //data Võ đài sinh tử [REFACTOR OOP]
            if (player.vdst != null) {
                player.vdst.parse(rs.getString("vodaisinhtu"));
            }

            //Thời gian gọi rồng
            player.lastTimeShenronAppeared = 0;

            player.event.setEventPoint(0);

            //data item event
            if (player.itemEvent != null) {
                player.itemEvent.remainingTVGSCount = 0;
                player.itemEvent.lastTVGSTime = 0;
                player.itemEvent.remainingHHCount = 0;
                player.itemEvent.lastHHTime = 0;
                player.itemEvent.remainingBNCount = 0;
                player.itemEvent.lastBNTime = 0;
                player.itemEvent.remainingBanhQuyCount = 0;
                player.itemEvent.lastItemBanhQuy = 0;
                player.itemEvent.remainingCaTuyetCount = 0;
                player.itemEvent.lastItemCaTuyet = 0;
                player.itemEvent.remainingChuongDongCount = 0;
                player.itemEvent.lastItemChuongDong = 0;
                player.itemEvent.remainingKeoDuongCount = 0;
                player.itemEvent.lastItemKeoDuong = 0;
                player.itemEvent.remainingKeoNguoiTuyetCount = 0;
                player.itemEvent.lastItemKeoNguoiTuyet = 0;
            }
            //data luyện tập [REFACTOR OOP]
            if (player.offlineTraining != null) {
                player.offlineTraining.parse(rs.getString("data_luyentap"));
                if (player.traning != null) {
                    player.traning.setTop(player.offlineTraining.top);
                    player.traning.setTime(player.offlineTraining.time);
                    player.traning.setLastTime(player.offlineTraining.lastTime);
                    player.traning.setLastTop(player.offlineTraining.lastTop);
                    player.traning.setLastRewardTime(player.offlineTraining.lastRewardTime);
                }
            }

            //data nhiệm vụ bang hàng ngày
            PlayerTaskDAO.loadClanTask(player, rs.getString("data_clan_task"));

            // data vip
            player.timesPerDayCuuSat = 0;
            player.lastTimeCuuSat = 0L;
            player.nhanDeTuNangVIP = false;
            player.nhanVangNangVIP = false;
            player.nhanSKHVIP = false;
            player.vip = 0;
            player.timevip = 0L;
            player.vipPurchaseCount = 0;

            // data event
            player.eventPointType1 = 0;
            player.eventPointType2 = 0;
            player.eventPointType3 = 0;
            player.eventPointType4 = 0;
            player.eventPointType5 = 0;
            player.eventPointType6 = 0;
            player.checkDailyReward = false;
            player.checkTopReward1 = false;
            player.checkTopReward2 = false;
            player.checkTopReward3 = false;

            if (player.LearnSkill != null) {
                player.LearnSkill.Time = 0;
                player.LearnSkill.ItemTemplateSkillId = 0;
                player.LearnSkill.Potential = 0;
            }
            //data super rank
            SuperRankRepository.loadData(player);

            if (Util.isAfterMidnight(player.superRank.lastPKTime)) {
                if (player.superRank.ticket < 3) {
                    player.superRank.ticket++;
                }
                player.superRank.lastPKTime = System.currentTimeMillis();
            }

            //data achievement
            PlayerTaskDAO.loadAchievements(player, rs.getString("data_achievement"));

            //Giftcode
            try {
                String giftcodeStr = rs.getString("giftcode");
                if (giftcodeStr != null && !giftcodeStr.trim().isEmpty()) {
                    dataArray = (JSONArray) JSONValue.parse(giftcodeStr);
                    if (dataArray != null) {
                        for (Object code : dataArray) {
                            player.giftCode.add((String) code);
                        }
                        dataArray.clear();
                    }
                }
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Lỗi parse giftcode player=" + player.name);
            }
            try {
                player.firstTimeLogin = rs.getTimestamp("firstTimeLogin");
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Lỗi parse firstTimeLogin player=" + player.name);
            }
            player.BoughtSkill.clear();
            player.dataBadges.clear();

            // dataTaskBadges
            PlayerTaskDAO.loadBadgesTask(player, rs.getString("dataTaskBadges"));
            // Data KOL
            try {
                String kolJson = rs.getString("nhiem_vu_kol");
                if (kolJson != null && !kolJson.isEmpty()) {
                    KOLProgressData kolData = new Gson().fromJson(kolJson, KOLProgressData.class);
                    if (kolData != null) {
                        player.kolQuestStage = kolData.kolQuestStage;
                        player.kolVIPQuestStage = kolData.kolVIPQuestStage;
                        player.destronGas70CompletionCount = kolData.destronGas70CompletionCount;
                        player.martialArtsTournamentWins = kolData.martialArtsTournamentWins;
                        player.dailySuperHardQuestCompletionCount = kolData.dailySuperHardQuestCompletionCount;
                        player.bossBabyDefeatParticipationCount = kolData.bossBabyDefeatParticipationCount;
                        player.monsterKillCountAutoTrain = (int) kolData.monsterKillCountAutoTrain;
                    } else {
                        throw new Exception("kolData null");
                    }
                }
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Lỗi khi đọc dữ liệu KOL từ database cho player: " + player.name);
                player.kolQuestStage = 1;
                player.kolVIPQuestStage = 1;
                player.destronGas70CompletionCount = 0;
                player.martialArtsTournamentWins = 0;
                player.dailySuperHardQuestCompletionCount = 0;
                player.bossBabyDefeatParticipationCount = 0;
                player.monsterKillCountAutoTrain = 0;
            }

            PlayerService.gI().dailyLogin(player);// RESET DATA KHI QUA 12H ĐÊM
            if (player.getSession() != null && player.getSession().actived && player.getSession().vnd < 0) {
                player.getSession().actived = false;
                player.getSession().vnd = 0;
            }
            player.idMark.setLoadedAllDataPlayer(true);
        } catch (Exception e) {
            if (player != null) {
                player.dispose();
                player = null;
            }
            Logger.logException(PlayerRepository.class, e, "Lỗi loadPlayer id=" + playerId);
        }
        return player;
    }

    public static List<OptionCard> loadOptionCard(JSONArray json) {
        List<OptionCard> ops = new ArrayList<>();
        try {
            for (Object o : json) {
                JSONObject ob = (JSONObject) o;
                if (ob != null) {
                    ops.add(new OptionCard(Integer.parseInt(ob.get("id").toString()), Integer.parseInt(ob.get("param").toString()), Byte.parseByte(ob.get("active").toString())));
                }
            }
        } catch (NumberFormatException e) {
            Logger.logException(PlayerRepository.class, e, "Lỗi parse option card");
        }
        return ops;
    }


    // ==========================================
    // NGHIỆP VỤ LUYỆN TẬP, SIÊU HẠNG & LỊCH SỬ GIAO DỊCH
    // ==========================================

    /**
     * Cập nhật thông tin luyện tập tự động
     */
    public void updateTraining(Player player) {
        if (player != null && player.idMark != null && player.idMark.isLoadedAllDataPlayer()) {
            try {
                if (player.offlineTraining != null) {
                    if (!player.isOffline) {
                        player.offlineTraining.lastTimeOffline = System.currentTimeMillis();
                    }
                    if (player.traning != null) {
                        player.offlineTraining.top = player.traning.getTop();
                        player.offlineTraining.time = player.traning.getTime();
                        player.offlineTraining.lastTime = player.traning.getLastTime();
                        player.offlineTraining.lastTop = player.traning.getLastTop();
                        player.offlineTraining.lastRewardTime = player.traning.getLastRewardTime();
                    }
                }
                String dataLuyenTap = (player.offlineTraining != null) ? player.offlineTraining.toJson() : "[]";

                String query = "UPDATE player SET data_luyentap = ? WHERE id = ?";
                LocalManager.executeUpdate(query, dataLuyenTap, player.id);
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Lỗi update training player " + player.name);
            }
        }
    }

    /**
     * Lấy danh sách người chơi trong BXH Siêu Hạng
     */
    public List<SuperRankBuilder> getPlayerListInRankRange(int rank, int limit) {
        return SuperRankRepository.getPlayerListInRankRange(rank, limit);
    }

    /**
     * Lấy danh sách người chơi Siêu Hạng theo rank
     */
    public List<SuperRankBuilder> getPlayerListInRank(int rank, int limit) {
        return SuperRankRepository.getPlayerListInRank(rank, limit);
    }

    /**
     * Nạp dữ liệu Siêu Hạng của người chơi
     */
    public void loadSuperRankData(Player player) {
        SuperRankRepository.loadData(player);
    }

    /**
     * Cập nhật dữ liệu Siêu Hạng của người chơi
     */
    public void updateSuperRankData(Player player) {
        SuperRankRepository.updateData(player);
    }

    /**
     * Ghi nhận lịch sử giao dịch giữa 2 người chơi
     */
    public void logTransaction(Player pl1, Player pl2,
                               int goldP1, int goldP2, List<Item> itemP1, List<Item> itemP2,
                               List<Item> bag1Before, List<Item> bag2Before,
                               List<Item> bag1After, List<Item> bag2After,
                               long gold1Before, long gold2Before, long gold1After, long gold2After) {
        String player1 = pl1.name + " (" + pl1.id + ") [Gold:" + gold1Before + "->" + gold1After + "]";
        String player2 = pl2.name + " (" + pl2.id + ") [Gold:" + gold2Before + "->" + gold2After + "]";
        StringBuilder itemPlayer1 = new StringBuilder("Gold: ").append(goldP1).append(", ");
        StringBuilder itemPlayer2 = new StringBuilder("Gold: ").append(goldP2).append(", ");

        // Dùng Map tạm để cộng dồn số lượng mà không mutate item.quantityGD của caller
        java.util.Map<Short, Integer> mapGD1 = new java.util.LinkedHashMap<>();
        java.util.Map<Short, String> nameMap1 = new java.util.HashMap<>();
        for (Item item : itemP1) {
            if (item != null && item.isNotNullItem()) {
                mapGD1.put(item.template.id, mapGD1.getOrDefault(item.template.id, 0) + item.quantityGD);
                nameMap1.put(item.template.id, item.template.name);
            }
        }
        for (java.util.Map.Entry<Short, Integer> entry : mapGD1.entrySet()) {
            itemPlayer1.append(nameMap1.get(entry.getKey())).append(" (x").append(entry.getValue()).append("),");
        }

        java.util.Map<Short, Integer> mapGD2 = new java.util.LinkedHashMap<>();
        java.util.Map<Short, String> nameMap2 = new java.util.HashMap<>();
        for (Item item : itemP2) {
            if (item != null && item.isNotNullItem()) {
                mapGD2.put(item.template.id, mapGD2.getOrDefault(item.template.id, 0) + item.quantityGD);
                nameMap2.put(item.template.id, item.template.name);
            }
        }
        for (java.util.Map.Entry<Short, Integer> entry : mapGD2.entrySet()) {
            itemPlayer2.append(nameMap2.get(entry.getKey())).append(" (x").append(entry.getValue()).append("),");
        }

        StringBuilder beforeTran1 = new StringBuilder();
        StringBuilder beforeTran2 = new StringBuilder();
        for (Item item : bag1Before) {
            if (item != null && item.isNotNullItem()) {
                beforeTran1.append(item.template.name).append(" (x").append(item.quantity).append("),");
            }
        }
        for (Item item : bag2Before) {
            if (item != null && item.isNotNullItem()) {
                beforeTran2.append(item.template.name).append(" (x").append(item.quantity).append("),");
            }
        }
        StringBuilder afterTran1 = new StringBuilder();
        StringBuilder afterTran2 = new StringBuilder();
        for (Item item : bag1After) {
            if (item != null && item.isNotNullItem()) {
                afterTran1.append(item.template.name).append(" (x").append(item.quantity).append("),");
            }
        }
        for (Item item : bag2After) {
            if (item != null && item.isNotNullItem()) {
                afterTran2.append(item.template.name).append(" (x").append(item.quantity).append("),");
            }
        }
        try {
            LocalManager.executeUpdate("INSERT INTO history_transaction (player_1, player_2, item_player_1, item_player_2, bag_1_before_tran, bag_2_before_tran, bag_1_after_tran, bag_2_after_tran, time_tran) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    player1, player2, itemPlayer1.toString(), itemPlayer2.toString(), beforeTran1.toString(), beforeTran2.toString(), afterTran1.toString(), afterTran2.toString(), new Timestamp(System.currentTimeMillis()));
        } catch (Exception ex) {
            Logger.logException(PlayerRepository.class, ex, "Lỗi lưu lịch sử giao dịch");
        }
    }

    /**
     * Dọn dẹp lịch sử giao dịch cũ hơn 3 ngày (dùng 3L để tránh tràn số)
     */
    public void deleteTransactionHistory() {
        String cutoff = TimeUtil.getTimeBeforeCurrent(3L * 24 * 60 * 60 * 1000L, "yyyy-MM-dd");
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("DELETE FROM history_transaction WHERE time_tran < ?")) {
            ps.setString(1, cutoff);
            ps.executeUpdate();
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Lỗi xóa lịch sử giao dịch cũ");
        }
    }

    /**
     * Đọc riêng cột data_black_ball từ DB cho nhân vật offline.
     */
    public static String getBlackBallData(int playerId) {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("SELECT data_black_ball FROM player WHERE id = ?")) {
            ps.setInt(1, playerId);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    return rs.getString("data_black_ball");
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Lỗi đọc data_black_ball cho player ID: " + playerId);
        }
        return null;
    }

    /**
     * Cập nhật trực tiếp dữ liệu Ngọc Rồng Sao Đen (data_black_ball) cho nhân vật.
     * Sử dụng cho luồng trao thưởng bang hội mà không cần load & update toàn bộ đối tượng Player.
     * @param playerId ID người chơi
     * @param json Chuỗi JSON của RewardBlackBall
     */
    public static void updateBlackBallReward(int playerId, String json) {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE player SET data_black_ball = ? WHERE id = ?")) {
            ps.setString(1, json);
            ps.setInt(2, playerId);
            ps.executeUpdate();
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Lỗi cập nhật data_black_ball cho player ID: " + playerId);
        }
    }

    /**
     * Reset toàn bộ dữ liệu phần thưởng Ngọc Rồng Sao Đen về 0 lúc 20h00 hàng ngày.
     */
    public static void resetAllBlackBallRewards() {
        try (Connection con = LocalManager.getConnection();
            PreparedStatement ps = con.prepareStatement("UPDATE player SET data_black_ball = '[0,0,0,0,0,0,0]' WHERE data_black_ball != '[0,0,0,0,0,0,0]'")) {
            int updatedRows = ps.executeUpdate();
            Logger.log("Reset phần thưởng Ngọc Rồng Sao Đen hàng ngày: " + updatedRows + " nhân vật.");
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Lỗi reset phần thưởng Ngọc Rồng Sao Đen hàng ngày");
        }
    }

}
