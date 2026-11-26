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
import nro.services.daily_giftcode.DailyGiftData;
import nro.services.daily_giftcode.DailyGiftService;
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
            + "data_card, data_luyentap, dailyGift, vodaisinhtu, ruonggo, friends, enemies, baovetaikhoan, "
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
        JSONArray arr = new JSONArray();
        long maxGold = inv.getLimitGold();
        long gold = inv.gold > maxGold ? maxGold : inv.gold;
        arr.add(gold);
        arr.add(inv.gem);
        arr.add(inv.ruby);
        arr.add(inv.coupon);
        arr.add(inv.pointBoss > 0 ? inv.pointBoss : inv.event);
        return arr.toJSONString();
    }

    public static String serializeLocation(Location loc, int mapId) {
        return serializeLocation(loc, mapId, loc.x, loc.y);
    }

    public static String serializeLocation(Location loc, int mapId, int x, int y) {
        JSONArray arr = new JSONArray();
        arr.add(mapId);
        arr.add(x);
        arr.add(y);
        return arr.toJSONString();
    }

    public static String serializePoint(NPoint np) {
        return serializePoint(np, np.hp, np.mp);
    }

    public static String serializePoint(NPoint np, long hp, long mp) {
        JSONArray arr = new JSONArray();
        arr.add(np.limitPower);
        arr.add(np.power);
        arr.add(np.tiemNang);
        arr.add(np.stamina);
        arr.add(np.maxStamina);
        arr.add(np.hpg);
        arr.add(np.mpg);
        arr.add(np.dameg);
        arr.add(np.defg);
        arr.add(np.critg);
        arr.add(np.critdragon);
        arr.add(0);
        arr.add(hp);
        arr.add(mp);
        return arr.toJSONString();
    }

    public static String serializeMagicTree(MagicTree mt) {
        JSONArray arr = new JSONArray();
        if (mt != null) {
            arr.add(mt.level);
            arr.add(mt.currPeas);
            arr.add(mt.isUpgrade ? 1 : 0);
            arr.add(mt.lastTimeHarvest);
            arr.add(mt.lastTimeUpgrade);
        } else {
            long now = System.currentTimeMillis();
            arr.add(1);
            arr.add(5);
            arr.add(0);
            arr.add(now);
            arr.add(now);
        }
        return arr.toJSONString();
    }

    public static String serializeItems(List<Item> items) {
        JSONArray arr = new JSONArray();
        if (items != null) {
            for (Item item : items) {
                JSONArray dataItem = new JSONArray();
                JSONArray opt = new JSONArray();
                if (item != null && item.isNotNullItem()) {
                    dataItem.add(item.template.id);
                    dataItem.add(item.quantity);
                    JSONArray options = new JSONArray();
                    if (item.itemOptions != null) {
                        for (Item.ItemOption io : item.itemOptions) {
                            opt.add(io.optionTemplate.id);
                            opt.add(io.param);
                            options.add(opt.toJSONString());
                            opt.clear();
                        }
                    }
                    dataItem.add(options.toJSONString());
                } else {
                    dataItem.add(-1);
                    dataItem.add(0);
                    dataItem.add(opt.toJSONString());
                }
                dataItem.add(item != null ? item.createTime : System.currentTimeMillis());
                arr.add(dataItem.toJSONString());
            }
        }
        return arr.toJSONString();
    }

    public static String serializeItemsBoxCaiTrang(List<Item> items) {
        return serializeItems(items);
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
        JSONArray arr = new JSONArray();
        if (ip != null && ip.intrinsic != null) {
            arr.add(ip.intrinsic.id);
            arr.add(ip.intrinsic.param1);
            arr.add(ip.countOpen);
        } else {
            arr.add(0);
            arr.add(0);
            arr.add(0);
        }
        return arr.toJSONString();
    }

    public static String serializeItemTime(ItemTime it) {
        JSONArray arr = new JSONArray();
        if (it != null) {
            arr.add((it.isUseBoHuyet ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeBoHuyet)) : 0));
            arr.add((it.isUseBoHuyet2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeBoHuyet2)) : 0));
            arr.add((it.isUseBoKhi ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeBoKhi)) : 0));
            arr.add((it.isUseBoKhi2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeBoKhi2)) : 0));
            arr.add((it.isUseGiapXen ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeGiapXen)) : 0));
            arr.add((it.isUseGiapXen2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeGiapXen2)) : 0));
            arr.add((it.isUseCuongNo ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeCuongNo)) : 0));
            arr.add((it.isUseCuongNo2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeCuongNo2)) : 0));
            arr.add((it.isUseAnDanh ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeAnDanh)) : 0));
            arr.add((it.isUseAnDanh2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeAnDanh2)) : 0));
            arr.add((it.isOpenPower ? (ItemTime.TIME_OPEN_POWER - (System.currentTimeMillis() - it.lastTimeOpenPower)) : 0));
            arr.add((it.isUseMayDo ? (ItemTime.TIME_MAY_DO - (System.currentTimeMillis() - it.lastTimeUseMayDo)) : 0));
            arr.add((it.isUseCoBonLa ? (ItemTime.TIME_CO_BON_LA - (System.currentTimeMillis() - it.lastTimeUseCoBonLa)) : 0));
            arr.add((it.isUseKhoBauX2 ? (ItemTime.TIME_MAY_DO - (System.currentTimeMillis() - it.lastTimeUseKhoBauX2)) : 0));
            arr.add((it.isUseBuaSanta ? (ItemTime.TIME_BUA_SANTA - (System.currentTimeMillis() - it.lastTimeBuaSanta)) : 0));
            arr.add((it.isEatMeal ? (ItemTime.TIME_EAT_MEAL - (System.currentTimeMillis() - it.lastTimeEatMeal)) : 0));
            arr.add(it.iconMeal);
            arr.add((it.isUseTDLT ? ((it.timeTDLT - (System.currentTimeMillis() - it.lastTimeUseTDLT)) / 60 / 1000) : 0));
            arr.add((it.isUseCMS ? (ItemTime.TIME_CMS - (System.currentTimeMillis() - it.lastTimeUseCMS)) : 0));
            arr.add((it.isUseGTPT ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeUseGTPT)) : 0));
            arr.add((it.isUseDK ? (ItemTime.TIME_DK - (System.currentTimeMillis() - it.lastTimeUseDK)) : 0));
            arr.add((it.isUseRX ? ((it.timeRX - (System.currentTimeMillis() - it.lastTimeUseRX)) / 60 / 1000) : 0));
            arr.add((it.isEatMeal2 ? (ItemTime.TIME_EAT_MEAL - (System.currentTimeMillis() - it.lastTimeEatMeal2)) : 0));
            arr.add(it.iconMeal2);
            arr.add(0);
            arr.add((it.isUseNCD ? (ItemTime.TIME_NCD - (System.currentTimeMillis() - it.lastTimeUseNCD)) : 0));
            arr.add((it.isUseNuocMia1 ? (ItemTime.TIME_NUOC_MIA1 - (System.currentTimeMillis() - it.lastTimeUseNuocMia1)) : 0));
            arr.add((it.isUseNuocMia2 ? (ItemTime.TIME_NUOC_MIA2 - (System.currentTimeMillis() - it.lastTimeUseNuocMia2)) : 0));
            arr.add((it.isUseNuocMia3 ? (ItemTime.TIME_NUOC_MIA3 - (System.currentTimeMillis() - it.lastTimeUseNuocMia3)) : 0));
            arr.add((it.isUseKilis ? (ItemTime.TIME_KILIS - (System.currentTimeMillis() - it.lastTimeUseKilis)) : 0));
            arr.add(0);
            arr.add(0);
        } else {
            for (int i = 0; i < 32; i++) {
                arr.add(0);
            }
        }
        return arr.toJSONString();
    }

    public static String serializeTask(TaskPlayer tp) {
        JSONArray arr = new JSONArray();
        if (tp != null && tp.taskMain != null) {
            arr.add(tp.taskMain.id);
            arr.add(tp.taskMain.index);
            int count = (tp.taskMain.subTasks != null && tp.taskMain.index < tp.taskMain.subTasks.size())
                    ? tp.taskMain.subTasks.get(tp.taskMain.index).count : 0;
            arr.add(count);
            arr.add(tp.taskMain.lastTime);
        } else {
            arr.add((Manager.TEST) ? 28 : 0);
            arr.add(0);
            arr.add(0);
            arr.add(0L);
        }
        return arr.toJSONString();
    }

    public static String serializeSideTask(SideTask st) {
        JSONArray arr = new JSONArray();
        if (st != null) {
            arr.add(st.template != null ? st.template.id : -1);
            arr.add(st.receivedTime);
            arr.add(st.count);
            arr.add(st.maxCount);
            arr.add(st.leftTask);
            arr.add(st.level);
        } else {
            arr.add(-1);
            arr.add(0);
            arr.add(0);
            arr.add(0);
            arr.add(20);
            arr.add(0);
        }
        return arr.toJSONString();
    }

    public static String serializeClanTask(ClanTask ct) {
        JSONArray arr = new JSONArray();
        if (ct != null) {
            arr.add(ct.template != null ? ct.template.id : -1);
            arr.add(ct.receivedTime);
            arr.add(ct.count);
            arr.add(ct.maxCount);
            arr.add(ct.leftTask);
            arr.add(ct.level);
        } else {
            arr.add(-1);
            arr.add(0);
            arr.add(0);
            arr.add(0);
            arr.add(0);
            arr.add(0);
        }
        return arr.toJSONString();
    }

    public static String serializeCharms(Charms ch) {
        JSONArray arr = new JSONArray();
        if (ch != null) {
            arr.add(ch.tdTriTue);
            arr.add(ch.tdManhMe);
            arr.add(ch.tdDaTrau);
            arr.add(ch.tdOaiHung);
            arr.add(ch.tdBatTu);
            arr.add(ch.tdDeoDai);
            arr.add(ch.tdThuHut);
            arr.add(ch.tdDeTu);
            arr.add(ch.tdTriTue3);
            arr.add(ch.tdTriTue4);
        } else {
            long now = System.currentTimeMillis();
            for (int i = 0; i < 10; i++) {
                arr.add(now);
            }
        }
        return arr.toJSONString();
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
        JSONArray arr = new JSONArray();
        if (me != null) {
            arr.add(me.lastTimeCreate);
            arr.add(me.timeDone);
        }
        return arr.toJSONString();
    }

    public static String serializeDuaHauEgg(DuaHauEgg dhe) {
        JSONArray arr = new JSONArray();
        if (dhe != null) {
            arr.add(dhe.lastTimeCreate);
            arr.add(dhe.timeDone);
        }
        return arr.toJSONString();
    }

    public static String serializePet(Player pl) {
        if (pl == null || pl.pet == null) {
            return "[]";
        }
        JSONArray arr = new JSONArray();
        // petInfo
        JSONArray info = new JSONArray();
        info.add(pl.pet.typePet);
        info.add(pl.pet.gender);
        info.add(pl.pet.name);
        info.add(pl.fusion != null ? pl.fusion.typeFusion : 0);
        int timeLeftFusion = (pl.fusion != null) ? (int) (Fusion.TIME_FUSION - (System.currentTimeMillis() - pl.fusion.lastTimeFusion)) : 0;
        info.add(timeLeftFusion < 0 ? 0 : timeLeftFusion);
        info.add(pl.pet.status);
        String petInfo = info.toJSONString();

        // petPoint
        JSONArray point = new JSONArray();
        point.add(pl.pet.nPoint.limitPower);
        point.add(pl.pet.nPoint.power);
        point.add(pl.pet.nPoint.tiemNang);
        point.add(pl.pet.nPoint.stamina);
        point.add(pl.pet.nPoint.maxStamina);
        point.add(pl.pet.nPoint.hpg);
        point.add(pl.pet.nPoint.mpg);
        point.add(pl.pet.nPoint.dameg);
        point.add(pl.pet.nPoint.defg);
        point.add(pl.pet.nPoint.critg);
        point.add(pl.pet.nPoint.hp);
        point.add(pl.pet.nPoint.mp);
        String petPoint = point.toJSONString();

        // petBody
        String petBody = serializeItems(pl.pet.inventory.itemsBody);

        // petSkill
        JSONArray petSkills = new JSONArray();
        if (pl.pet.playerSkill != null && pl.pet.playerSkill.skills != null) {
            for (Skill s : pl.pet.playerSkill.skills) {
                JSONArray pskill = new JSONArray();
                if (s.skillId != -1) {
                    pskill.add(s.template.id);
                    pskill.add(s.point);
                    pskill.add(s.lastTimeUseThisSkill);
                    pskill.add(s.currLevel);
                } else {
                    pskill.add(-1);
                    pskill.add(0);
                    pskill.add(0);
                    pskill.add(0);
                }
                petSkills.add(pskill.toJSONString());
            }
        }
        String petSkill = petSkills.toJSONString();

        arr.add(petInfo);
        arr.add(petPoint);
        arr.add(petBody);
        arr.add(petSkill);
        return arr.toJSONString();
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

            String dailyGift = "[]";                                                // Điểm danh hàng ngày mặc định -> dailyGift
            String luyenTapData = "[]";                                             // Dữ liệu luyện tập tự động -> data_luyentap
            String achievementData = "[]";                                          // Dữ liệu thành tựu ban đầu -> data_achievement
            String giftCode = "";                                                   // Giftcode rỗng -> giftcode

            LocalManager.executeUpdate("insert into player"
                    + "(account_id, name, head, gender, have_tennis_space_ship, clan_id, "
                    + "data_inventory, data_location, data_point, data_magic_tree, items_body, "
                    + "items_bag, items_box, items_box_caitrang, items_box_lucky_round, items_daban, friends, enemies, data_intrinsic, data_item_time,"
                    + "data_task, data_mabu_egg, data_charm, skills, skills_shortcut, pet,"
                    + "data_black_ball, data_side_task, dailyGift, data_luyentap, data_achievement, giftcode, data_duahau_egg, nhiem_vu_kol, data_card) "
                    + "values ()", userId, name, hair, gender, 0, -1, inventory, location, point, magicTree,
                    itemsBody, itemsBag, itemsBox, itemsBoxCaiTrang, itemsBoxLuckyRound, itemsDaBan, friends, enemies, intrinsic,
                    itemTime, task, mabuEgg, charms, skills, skillsShortcut, petData, dataBlackBall, dataSideTask, dailyGift, luyenTapData, achievementData, giftCode, duaHauEgg, dataKol, "[]");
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
                JSONArray dataArray = new JSONArray();

                //data kim lượng
                long maxGold = player.inventory.getLimitGold();
                dataArray.add(player.inventory.gold > maxGold ? maxGold : player.inventory.gold);
                dataArray.add(player.inventory.gem);
                dataArray.add(player.inventory.ruby);
                dataArray.add(player.inventory.coupon);
                dataArray.add(player.inventory.pointBoss > 0 ? player.inventory.pointBoss : player.inventory.event); // [4] điểm săn boss
                String inventory = dataArray.toJSONString();
                dataArray.clear();

                int mapId = player.mapIdBeforeLogout;
                int x = player.location.x;
                int y = player.location.y;
                long hp = player.nPoint.hp;
                long mp = player.nPoint.mp;
                if (player.isDie()) {
                    mapId = player.gender + 21;
                    x = 300;
                    y = 336;
                    hp = 1;
                    mp = 1;
                } else {
                    if (MapService.gI().isMapDoanhTrai(mapId) || MapService.gI().isMapBlackBallWar(mapId) || ChangeMapService.gI().checkMapCanJoin(player, MapService.gI().getMapCanJoin(player, mapId, 0)) == null) {
                        mapId = player.gender + 21;
                        x = 300;
                        y = 336;
                    }
                }

                //data vị trí
                dataArray.add(mapId);
                dataArray.add(x);
                dataArray.add(y);
                String location = dataArray.toJSONString();
                dataArray.clear();
                //data chỉ số
                dataArray.add(player.nPoint.limitPower);
                dataArray.add(player.nPoint.power);
                dataArray.add(player.nPoint.tiemNang);
                dataArray.add(player.nPoint.stamina);
                dataArray.add(player.nPoint.maxStamina);
                dataArray.add(player.nPoint.hpg);
                dataArray.add(player.nPoint.mpg);
                dataArray.add(player.nPoint.dameg);
                dataArray.add(player.nPoint.defg);
                dataArray.add(player.nPoint.critg);
                dataArray.add(player.nPoint.critdragon);
                dataArray.add(0);
                dataArray.add(hp);
                dataArray.add(mp);
                String point = dataArray.toJSONString();
                dataArray.clear();

                //data đậu thần
                dataArray.add(player.magicTree.level);
                dataArray.add(player.magicTree.currPeas);
                dataArray.add(player.magicTree.isUpgrade ? 1 : 0);
                dataArray.add(player.magicTree.lastTimeHarvest);
                dataArray.add(player.magicTree.lastTimeUpgrade);
                String magicTree = dataArray.toJSONString();
                dataArray.clear();

                //data body
                JSONArray dataItem = new JSONArray();
                for (Item item : player.inventory.itemsBody) {
                    JSONArray opt = new JSONArray();
                    if (item.isNotNullItem()) {
                        dataItem.add(item.template.id);
                        dataItem.add(item.quantity);
                        JSONArray options = new JSONArray();
                        for (Item.ItemOption io : item.itemOptions) {
                            opt.add(io.optionTemplate.id);
                            opt.add(io.param);
                            options.add(opt.toJSONString());
                            opt.clear();
                        }
                        dataItem.add(options.toJSONString());
                    } else {
                        dataItem.add(-1);
                        dataItem.add(0);
                        dataItem.add(opt.toJSONString());
                    }
                    dataItem.add(item.createTime);
                    dataArray.add(dataItem.toJSONString());
                    dataItem.clear();
                }
                String itemsBody = dataArray.toJSONString();
                dataArray.clear();

                //data bag
                for (Item item : player.inventory.itemsBag) {
                    JSONArray opt = new JSONArray();
                    if (item.isNotNullItem()) {
                        dataItem.add(item.template.id);
                        dataItem.add(item.quantity);
                        JSONArray options = new JSONArray();
                        for (Item.ItemOption io : item.itemOptions) {
                            opt.add(io.optionTemplate.id);
                            opt.add(io.param);
                            options.add(opt.toJSONString());
                            opt.clear();
                        }
                        dataItem.add(options.toJSONString());
                    } else {
                        dataItem.add(-1);
                        dataItem.add(0);
                        dataItem.add(opt.toJSONString());
                    }
                    dataItem.add(item.createTime);
                    dataArray.add(dataItem.toJSONString());
                    dataItem.clear();
                }
                String itemsBag = dataArray.toJSONString();
                dataArray.clear();

                //data box
                for (Item item : player.inventory.itemsBox) {
                    JSONArray opt = new JSONArray();
                    if (item.isNotNullItem()) {
                        dataItem.add(item.template.id);
                        dataItem.add(item.quantity);
                        JSONArray options = new JSONArray();
                        for (Item.ItemOption io : item.itemOptions) {
                            opt.add(io.optionTemplate.id);
                            opt.add(io.param);
                            options.add(opt.toJSONString());
                            opt.clear();
                        }
                        dataItem.add(options.toJSONString());
                    } else {
                        dataItem.add(-1);
                        dataItem.add(0);
                        dataItem.add(opt.toJSONString());
                    }
                    dataItem.add(item.createTime);
                    dataArray.add(dataItem.toJSONString());
                    dataItem.clear();
                }
                String itemsBox = dataArray.toJSONString();
                dataArray.clear();

                //data box cai trang (Mảng phẳng 1 chiều)
                String itemsBoxCaiTrang = serializeItems(player.inventory.itemsBoxCaiTrang);

                //data box lucky round
                for (Item item : player.inventory.itemsBoxLuckyRound) {
                    JSONArray opt = new JSONArray();
                    if (item.isNotNullItem()) {
                        dataItem.add(item.template.id);
                        dataItem.add(item.quantity);
                        JSONArray options = new JSONArray();
                        for (Item.ItemOption io : item.itemOptions) {
                            opt.add(io.optionTemplate.id);
                            opt.add(io.param);
                            options.add(opt.toJSONString());
                            opt.clear();
                        }
                        dataItem.add(options.toJSONString());
                    } else {
                        dataItem.add(-1);
                        dataItem.add(0);
                        dataItem.add(opt.toJSONString());
                    }
                    dataItem.add(item.createTime);
                    dataArray.add(dataItem.toJSONString());
                    dataItem.clear();
                }
                String itemsBoxLuckyRound = dataArray.toJSONString();
                dataArray.clear();

                //data item da ban
                for (Item item : player.inventory.itemsDaBan) {
                    JSONArray opt = new JSONArray();
                    if (item.isNotNullItem()) {
                        dataItem.add(item.template.id);
                        dataItem.add(item.quantity);
                        JSONArray options = new JSONArray();
                        for (Item.ItemOption io : item.itemOptions) {
                            opt.add(io.optionTemplate.id);
                            opt.add(io.param);
                            options.add(opt.toJSONString());
                            opt.clear();
                        }
                        dataItem.add(options.toJSONString());
                    } else {
                        dataItem.add(-1);
                        dataItem.add(0);
                        dataItem.add(opt.toJSONString());
                    }
                    dataItem.add(item.createTime);
                    dataArray.add(dataItem.toJSONString());
                    dataItem.clear();
                }
                String itemsDaBan = dataArray.toJSONString();
                dataArray.clear();

                //data bạn bè (Mảng 2 chiều sạch)
                for (Friend f : player.friends) {
                    JSONArray fe = new JSONArray();
                    fe.add(f.id);
                    fe.add(f.name);
                    fe.add(f.head);
                    fe.add(f.body);
                    fe.add(f.leg);
                    fe.add(f.bag);
                    fe.add(f.power);
                    dataArray.add(fe);
                }
                String friend = dataArray.toJSONString();
                dataArray.clear();

                //data kẻ thù (Mảng 2 chiều sạch)
                for (Enemy e : player.enemies) {
                    JSONArray fe = new JSONArray();
                    fe.add(e.id);
                    fe.add(e.name);
                    fe.add(e.head);
                    fe.add(e.body);
                    fe.add(e.leg);
                    fe.add(e.bag);
                    fe.add(e.power);
                    dataArray.add(fe);
                }
                String enemy = dataArray.toJSONString();
                dataArray.clear();

                //data nội tại (3 phần tử: id, chỉ số, số lần mở)
                dataArray.add(player.playerIntrinsic.intrinsic.id);
                dataArray.add(player.playerIntrinsic.intrinsic.param1);
                dataArray.add(player.playerIntrinsic.countOpen);
                String intrinsic = dataArray.toJSONString();
                dataArray.clear();

                //data item time
                dataArray.add((player.itemTime.isUseBoHuyet ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeBoHuyet)) : 0));
                dataArray.add((player.itemTime.isUseBoHuyet2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeBoHuyet2)) : 0));
                dataArray.add((player.itemTime.isUseBoKhi ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeBoKhi)) : 0));
                dataArray.add((player.itemTime.isUseBoKhi2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeBoKhi2)) : 0));
                dataArray.add((player.itemTime.isUseGiapXen ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeGiapXen)) : 0));
                dataArray.add((player.itemTime.isUseGiapXen2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeGiapXen2)) : 0));
                dataArray.add((player.itemTime.isUseCuongNo ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeCuongNo)) : 0));
                dataArray.add((player.itemTime.isUseCuongNo2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeCuongNo2)) : 0));
                dataArray.add((player.itemTime.isUseAnDanh ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeAnDanh)) : 0));
                dataArray.add((player.itemTime.isUseAnDanh2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeAnDanh2)) : 0));
                dataArray.add((player.itemTime.isOpenPower ? (ItemTime.TIME_OPEN_POWER - (System.currentTimeMillis() - player.itemTime.lastTimeOpenPower)) : 0));
                dataArray.add((player.itemTime.isUseMayDo ? (ItemTime.TIME_MAY_DO - (System.currentTimeMillis() - player.itemTime.lastTimeUseMayDo)) : 0));
                dataArray.add((player.itemTime.isUseCoBonLa ? (ItemTime.TIME_CO_BON_LA - (System.currentTimeMillis() - player.itemTime.lastTimeUseCoBonLa)) : 0));
                dataArray.add((player.itemTime.isUseKhoBauX2 ? (ItemTime.TIME_MAY_DO - (System.currentTimeMillis() - player.itemTime.lastTimeUseKhoBauX2)) : 0));
                dataArray.add((player.itemTime.isUseBuaSanta ? (ItemTime.TIME_BUA_SANTA - (System.currentTimeMillis() - player.itemTime.lastTimeBuaSanta)) : 0));

                dataArray.add((player.itemTime.isEatMeal ? (ItemTime.TIME_EAT_MEAL - (System.currentTimeMillis() - player.itemTime.lastTimeEatMeal)) : 0));
                dataArray.add(player.itemTime.iconMeal);
                dataArray.add((player.itemTime.isUseTDLT ? ((player.itemTime.timeTDLT - (System.currentTimeMillis() - player.itemTime.lastTimeUseTDLT)) / 60 / 1000) : 0));
                dataArray.add((player.itemTime.isUseCMS ? (ItemTime.TIME_CMS - (System.currentTimeMillis() - player.itemTime.lastTimeUseCMS)) : 0));
                dataArray.add((player.itemTime.isUseGTPT ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - player.itemTime.lastTimeUseGTPT)) : 0));
                dataArray.add((player.itemTime.isUseDK ? (ItemTime.TIME_DK - (System.currentTimeMillis() - player.itemTime.lastTimeUseDK)) : 0));
                dataArray.add((player.itemTime.isUseRX ? ((player.itemTime.timeRX - (System.currentTimeMillis() - player.itemTime.lastTimeUseRX)) / 60 / 1000) : 0));
                dataArray.add((player.itemTime.isEatMeal2 ? (ItemTime.TIME_EAT_MEAL - (System.currentTimeMillis() - player.itemTime.lastTimeEatMeal2)) : 0));
                dataArray.add(player.itemTime.iconMeal2);
                dataArray.add(0);
                dataArray.add((player.itemTime.isUseNCD ? (ItemTime.TIME_NCD - (System.currentTimeMillis() - player.itemTime.lastTimeUseNCD)) : 0));
                dataArray.add((player.itemTime.isUseNuocMia1 ? (ItemTime.TIME_NUOC_MIA1 - (System.currentTimeMillis() - player.itemTime.lastTimeUseNuocMia1)) : 0));
                dataArray.add((player.itemTime.isUseNuocMia2 ? (ItemTime.TIME_NUOC_MIA2 - (System.currentTimeMillis() - player.itemTime.lastTimeUseNuocMia2)) : 0));
                dataArray.add((player.itemTime.isUseNuocMia3 ? (ItemTime.TIME_NUOC_MIA3 - (System.currentTimeMillis() - player.itemTime.lastTimeUseNuocMia3)) : 0));
                dataArray.add((player.itemTime.isUseKilis ? (ItemTime.TIME_KILIS - (System.currentTimeMillis() - player.itemTime.lastTimeUseKilis)) : 0));
                dataArray.add(0);
                dataArray.add(0);
                String itemTime = dataArray.toJSONString();
                dataArray.clear();

                //data nhiệm vụ
                dataArray.add(player.playerTask.taskMain.id);
                dataArray.add(player.playerTask.taskMain.index);
                dataArray.add(player.playerTask.taskMain.subTasks.get(player.playerTask.taskMain.index).count);
                dataArray.add(player.playerTask.taskMain.lastTime);
                String task = dataArray.toJSONString();
                dataArray.clear();

                //data nhiệm vụ hàng ngày
                dataArray.add(player.playerTask.sideTask.template != null ? player.playerTask.sideTask.template.id : -1);
                dataArray.add(player.playerTask.sideTask.receivedTime);
                dataArray.add(player.playerTask.sideTask.count);
                dataArray.add(player.playerTask.sideTask.maxCount);
                dataArray.add(player.playerTask.sideTask.leftTask);
                dataArray.add(player.playerTask.sideTask.level);
                String sideTask = dataArray.toJSONString();
                dataArray.clear();

                // data nhận ngọc hàng ngày
                dataArray.add(player.event.luotNhanNgocMienPhi);
                dataArray.add(player.event.luotNhanCapsuleBang);
                dataArray.add(player.lastCheckIn != null ? player.lastCheckIn.toString() : null);

                String checkNhanQua = dataArray.toJSONString();
                dataArray.clear();

                //data trứng bư
                if (player.mabuEgg != null) {
                    dataArray.add(player.mabuEgg.lastTimeCreate);
                    dataArray.add(player.mabuEgg.timeDone);
                }
                String mabuEgg = dataArray.toJSONString();
                dataArray.clear();

                //data dưa hấu
                if (player.DuaHauEgg != null) {
                    dataArray.add(player.DuaHauEgg.lastTimeCreate);
                    dataArray.add(player.DuaHauEgg.timeDone);
                }
                String DuaHauEgg = dataArray.toJSONString();
                dataArray.clear();

                //data bùa
                dataArray.add(player.charms.tdTriTue);
                dataArray.add(player.charms.tdManhMe);
                dataArray.add(player.charms.tdDaTrau);
                dataArray.add(player.charms.tdOaiHung);
                dataArray.add(player.charms.tdBatTu);
                dataArray.add(player.charms.tdDeoDai);
                dataArray.add(player.charms.tdThuHut);
                dataArray.add(player.charms.tdDeTu);
                dataArray.add(player.charms.tdTriTue3);
                dataArray.add(player.charms.tdTriTue4);
                String charm = dataArray.toJSONString();
                dataArray.clear();

                //data skill
                JSONArray dataSkill = new JSONArray();
                for (Skill skill : player.playerSkill.skills) {
                    dataSkill.add(skill.template.id);
                    dataSkill.add(skill.point);
                    dataSkill.add(skill.lastTimeUseThisSkill);
                    dataSkill.add(skill.currLevel);
                    dataArray.add(dataSkill.toJSONString());
                    dataSkill.clear();
                }
                String skills = dataArray.toJSONString();
                dataArray.clear();
                dataArray.clear();

                //data skill shortcut
                for (int skillId : player.playerSkill.skillShortCut) {
                    dataArray.add(skillId);
                }
                String skillShortcut = dataArray.toJSONString();
                dataArray.clear();

                String pet = dataArray.toJSONString();
                String petInfo;
                String petPoint;
                String petBody;
                String petSkill;

                //data pet
                if (player.pet != null) {
                    dataArray.add(player.pet.typePet);
                    dataArray.add(player.pet.gender);
                    dataArray.add(player.pet.name);
                    dataArray.add(player.fusion.typeFusion);
                    int timeLeftFusion = (int) (Fusion.TIME_FUSION - (System.currentTimeMillis() - player.fusion.lastTimeFusion));
                    dataArray.add(timeLeftFusion < 0 ? 0 : timeLeftFusion);
                    dataArray.add(player.pet.status);
                    petInfo = dataArray.toJSONString();
                    dataArray.clear();

                    dataArray.add(player.pet.nPoint.limitPower);
                    dataArray.add(player.pet.nPoint.power);
                    dataArray.add(player.pet.nPoint.tiemNang);
                    dataArray.add(player.pet.nPoint.stamina);
                    dataArray.add(player.pet.nPoint.maxStamina);
                    dataArray.add(player.pet.nPoint.hpg);
                    dataArray.add(player.pet.nPoint.mpg);
                    dataArray.add(player.pet.nPoint.dameg);
                    dataArray.add(player.pet.nPoint.defg);
                    dataArray.add(player.pet.nPoint.critg);
                    dataArray.add(player.pet.nPoint.hp);
                    dataArray.add(player.pet.nPoint.mp);
                    petPoint = dataArray.toJSONString();
                    dataArray.clear();

                    JSONArray items = new JSONArray();
                    JSONArray options = new JSONArray();
                    JSONArray opt = new JSONArray();
                    for (Item item : player.pet.inventory.itemsBody) {
                        if (item.isNotNullItem()) {
                            dataItem.add(item.template.id);
                            dataItem.add(item.quantity);
                            for (Item.ItemOption io : item.itemOptions) {
                                opt.add(io.optionTemplate.id);
                                opt.add(io.param);
                                options.add(opt.toJSONString());
                                opt.clear();
                            }
                            dataItem.add(options.toJSONString());
                        } else {
                            dataItem.add(-1);
                            dataItem.add(0);
                            dataItem.add(options.toJSONString());
                        }

                        dataItem.add(item.createTime);

                        items.add(dataItem.toJSONString());
                        dataItem.clear();
                        options.clear();
                    }
                    petBody = items.toJSONString();

                    JSONArray petSkills = new JSONArray();
                    for (Skill s : player.pet.playerSkill.skills) {
                        JSONArray pskill = new JSONArray();
                        if (s.skillId != -1) {
                            pskill.add(s.template.id);
                            pskill.add(s.point);
                            pskill.add(s.lastTimeUseThisSkill);
                            pskill.add(s.currLevel);
                        } else {
                            pskill.add(-1);
                            pskill.add(0);
                            pskill.add(0);
                            pskill.add(0);
                        }
                        petSkills.add(pskill.toJSONString());
                    }
                    petSkill = petSkills.toJSONString();

                    dataArray.add(petInfo);
                    dataArray.add(petPoint);
                    dataArray.add(petBody);
                    dataArray.add(petSkill);

                    pet = dataArray.toJSONString();
                }
                dataArray.clear();

                //data thưởng ngọc rồng đen: chuẩn mới [timeExpire, s1, s2, s3, s4, s5, s6, s7]
                String dataBlackBall = serializeBlackBall(player.rewardBlackBall);

                //Ma Bao Ve
                dataArray.add(player.mbv);
                dataArray.add(player.baovetaikhoan);
                dataArray.add(player.mbvtime);
                String dataBVTK = dataArray.toJSONString();
                dataArray.clear();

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

                //Rương Gỗ
                dataArray.add(player.levelWoodChest);
                dataArray.add(player.goldChallenge);
                dataArray.add(player.rubyChallenge);
                dataArray.add(player.lastTimeRewardWoodChest);
                dataArray.add(player.lastTimePKDHVT23);
                String dataRuongGo = dataArray.toJSONString();
                dataArray.clear();

                //Siêu thần thủy
                dataArray.add(player.winSTT);
                dataArray.add(player.lastTimeWinSTT);
                dataArray.add(player.callBossPocolo);
                String dataSieuThanThuy = dataArray.toJSONString();
                dataArray.clear();

                //Võ đài sinh tử
                dataArray.add(player.haveRewardVDST);
                dataArray.add(player.thoiVangVoDaiSinhTu);
                dataArray.add(player.lastTimePKVoDaiSinhTu);
                dataArray.add(player.timePKVDST);
                String dataVoDaiSinhTu = dataArray.toJSONString();
                dataArray.clear();

                //Data item event
                dataArray.add(player.itemEvent.remainingTVGSCount);
                dataArray.add(player.itemEvent.lastTVGSTime);
                dataArray.add(player.itemEvent.remainingHHCount);
                dataArray.add(player.itemEvent.lastHHTime);
                dataArray.add(player.itemEvent.remainingBNCount);
                dataArray.add(player.itemEvent.lastBNTime);
                String dataItemEvent = dataArray.toJSONString();
                dataArray.clear();

                //Data Luyện Tập
                dataArray.add(player.levelLuyenTap);
                dataArray.add(player.dangKyTapTuDong);
                dataArray.add(player.mapIdDangTapTuDong);
                dataArray.add(player.tnsmLuyenTap);
                if (player.isOffline) {
                    dataArray.add(player.lastTimeOffline);
                } else {
                    dataArray.add(System.currentTimeMillis());
                }
                dataArray.add(player.traning.getTop());
                dataArray.add(player.traning.getTime());
                dataArray.add(player.traning.getLastTime());
                dataArray.add(player.traning.getLastTop());
                dataArray.add(player.traning.getLastRewardTime());

                String dataLuyenTap = dataArray.toJSONString();
                dataArray.clear();

                //data nhiệm vụ bang hàng ngày
                dataArray.add(player.playerTask.clanTask.template != null ? player.playerTask.clanTask.template.id : -1);
                dataArray.add(player.playerTask.clanTask.receivedTime);
                dataArray.add(player.playerTask.clanTask.count);
                dataArray.add(player.playerTask.clanTask.maxCount);
                dataArray.add(player.playerTask.clanTask.leftTask);
                dataArray.add(player.playerTask.clanTask.level);
                String clanTask = dataArray.toJSONString();
                dataArray.clear();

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
                if (player.achievement != null) {
                    for (Template.AchievementQuest aq : player.achievement.getAchievementList()) {
                        JSONArray a = new JSONArray();
                        a.add(aq.completed);
                        a.add(aq.isRecieve);
                        dataArray.add(a.toJSONString());
                        a.clear();
                    }
                }
                String achievement = dataArray.toJSONString();
                dataArray.clear();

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
                String dataTaskBadges = JSONValue.toJSONString(player.dataTaskBadges);

                String dataDailyGift = JSONValue.toJSONString(player.dailyGiftData);
                String query = "update player set head = ?, have_tennis_space_ship = ?, "
                        + "clan_id = ?, data_inventory = ?, data_location = ?, data_point = ?, data_magic_tree = ?, "
                        + "items_body = ?, items_bag = ?, items_box = ?, items_box_caitrang = ?, items_box_lucky_round = ?, items_daban = ?, friends = ?, "
                        + "enemies = ?, data_intrinsic = ?, data_item_time = ?, data_task = ?, data_mabu_egg = ?, pet = ?, "
                        + "data_black_ball = ?, data_side_task = ?, data_charm = ?, skills = ?, skills_shortcut = ?, notify = ?, "
                        + "baovetaikhoan = ?, data_card = ?, ruonggo = ?, vodaisinhtu = ?, data_luyentap = ?, data_clan_task = ?, "
                        + "rank = ?, data_achievement = ?, giftcode = ?, dataTaskBadges = ?, firstTimeLogin = ?, dailyGift = ?, "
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
                        dataDailyGift,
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
        if (player != null && player.idMark != null && player.idMark.isLoadedAllDataPlayer()) {
            try {
                JSONArray dataArray = new JSONArray();
                long maxGold = player.inventory.getLimitGold();
                dataArray.add(player.inventory.gold > maxGold ? maxGold : player.inventory.gold);
                dataArray.add(player.inventory.gem);
                dataArray.add(player.inventory.ruby);
                dataArray.add(player.inventory.coupon);
                dataArray.add(player.inventory.pointBoss > 0 ? player.inventory.pointBoss : player.inventory.event); // [4] điểm săn boss
                String inventory = dataArray.toJSONString();
                LocalManager.executeUpdate("UPDATE player SET data_inventory = ? WHERE id = ?", inventory, player.id);
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Lỗi updateInventory player=" + player.name);
            }
        }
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
            int plHp;
            int plMp;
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

            //data kim lượng
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_inventory"));
            player.inventory.gold = Long.parseLong(String.valueOf(dataArray.get(0)));
            player.inventory.gem = Integer.parseInt(String.valueOf(dataArray.get(1)));
            player.inventory.ruby = Integer.parseInt(String.valueOf(dataArray.get(2)));
            player.inventory.coupon = Integer.parseInt(String.valueOf(dataArray.get(3)));
            if (dataArray.size() >= 4) {
                player.inventory.coupon = Integer.parseInt(String.valueOf(dataArray.get(3)));
            } else {
                player.inventory.coupon = 0;
            }
            if (dataArray.size() >= 5) {
                int diemSanBoss = Integer.parseInt(String.valueOf(dataArray.get(4)));
                player.inventory.pointBoss = diemSanBoss;
                player.inventory.event = diemSanBoss;
            } else {
                player.inventory.pointBoss = 0;
                player.inventory.event = 0;
            }
            dataArray.clear();

            // data điểm danh
            player.event.luotNhanNgocMienPhi = 1;
            player.event.luotNhanCapsuleBang = 1;
            player.lastCheckIn = null;

            //data tọa độ
            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("data_location"));
                int mapId = Integer.parseInt(String.valueOf(dataArray.get(0)));
                player.location.x = Integer.parseInt(String.valueOf(dataArray.get(1)));
                player.location.y = Integer.parseInt(String.valueOf(dataArray.get(2)));
                player.location.lastTimeplayerMove = System.currentTimeMillis();
                if (mapId == 51 || MapService.gI().isMapDoanhTrai(mapId) || MapService.gI().isMapBlackBallWar(mapId) || MapService.gI().isMapSieuThanhThuy(mapId) || MapService.gI().isMapMabu2H(mapId)) {
                    mapId = player.gender + 21;
                    player.location.x = 300;
                    player.location.y = 336;
                }
                if (MapService.gI().isMapMaBu(mapId)) {
                    if (!TimeUtil.isMabuOpen()) {
                        mapId = player.gender + 21;
                        player.location.x = 300;
                        player.location.y = 336;
                    }
                }
                if (mapId == 112) {
                    player.location.y = 408;
                } else if (mapId == 129 || mapId == 113) {
                    player.location.y = 360;
                }
                if (mapId == 49) {
                    mapId = 45;
                    player.location.x = 359;
                    player.location.y = 408;
                }

                player.zone = MapService.gI().getMapCanJoin(player, mapId, -1);
            } catch (Exception e) {
                Logger.error(e + "\n");
            }
            dataArray.clear();

            //data chỉ số
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_point"));
            player.nPoint.limitPower = Byte.parseByte(String.valueOf(dataArray.get(0)));
            player.nPoint.power = Long.parseLong(String.valueOf(dataArray.get(1)));
            player.nPoint.tiemNang = Long.parseLong(String.valueOf(dataArray.get(2)));
            player.nPoint.stamina = Short.parseShort(String.valueOf(dataArray.get(3)));
            player.nPoint.maxStamina = Short.parseShort(String.valueOf(dataArray.get(4)));
            player.nPoint.hpg = Integer.parseInt(String.valueOf(dataArray.get(5)));
            player.nPoint.mpg = Integer.parseInt(String.valueOf(dataArray.get(6)));
            player.nPoint.dameg = Integer.parseInt(String.valueOf(dataArray.get(7)));
            player.nPoint.defg = Integer.parseInt(String.valueOf(dataArray.get(8)));
            player.nPoint.critg = Byte.parseByte(String.valueOf(dataArray.get(9)));
            player.nPoint.critdragon = Byte.parseByte(String.valueOf(dataArray.get(10)));
            dataArray.get(11); //** Năng động
            plHp = Integer.parseInt(String.valueOf(dataArray.get(12)));
            plMp = Integer.parseInt(String.valueOf(dataArray.get(13)));
            dataArray.clear();

            //data đậu thần
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_magic_tree"));
            byte level = Byte.parseByte(String.valueOf(dataArray.get(0)));
            byte currPea = Byte.parseByte(String.valueOf(dataArray.get(1)));
            boolean isUpgrade = Byte.parseByte(String.valueOf(dataArray.get(2))) == 1;
            long lastTimeHarvest = Long.parseLong(String.valueOf(dataArray.get(3)));
            long lastTimeUpgrade = Long.parseLong(String.valueOf(dataArray.get(4)));
            player.magicTree = new MagicTree(player, level, currPea, lastTimeHarvest, isUpgrade, lastTimeUpgrade);
            dataArray.clear();

            //data phần thưởng sao đen
            if (player.rewardBlackBall != null) {
                player.rewardBlackBall.loadData(rs.getString("data_black_ball"));
            }

            //data body
            dataArray = (JSONArray) JSONValue.parse(rs.getString("items_body"));
            for (int i = 0; i < dataArray.size(); i++) {
                Item item;
                JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                if (tempId != -1) {
                    item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                    JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                    for (int j = 0; j < options.size(); j++) {
                        JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                        item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                Integer.parseInt(String.valueOf(opt.get(1)))));
                    }
                    item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                    if (ItemService.gI().isOutOfDateTime(item)) {
                        item = ItemService.gI().createItemNull();
                    }
                } else {
                    item = ItemService.gI().createItemNull();
                }
                player.inventory.itemsBody.add(item);
            }
            while (player.inventory.itemsBody.size() < 15) {
                player.inventory.itemsBody.add(ItemService.gI().createItemNull());
            }
            dataArray.clear();

            //data bag
            dataArray = (JSONArray) JSONValue.parse(rs.getString("items_bag"));
            for (int i = 0; i < dataArray.size(); i++) {
                Item item;
                JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                if (tempId != -1) {
                    item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                    JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                    for (int j = 0; j < options.size(); j++) {
                        JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                        item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                Integer.parseInt(String.valueOf(opt.get(1)))));
                    }
                    item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                    if (ItemService.gI().isOutOfDateTime(item)) {
                        item = ItemService.gI().createItemNull();
                    }
                } else {
                    item = ItemService.gI().createItemNull();
                }
                player.inventory.itemsBag.add(item);
            }
            dataArray.clear();

            //data box
            dataArray = (JSONArray) JSONValue.parse(rs.getString("items_box"));
            for (int i = 0; i < dataArray.size(); i++) {
                Item item;
                JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                if (tempId != -1) {
                    item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                    JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                    for (int j = 0; j < options.size(); j++) {
                        JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                        item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                Integer.parseInt(String.valueOf(opt.get(1)))));
                    }
                    item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                    if (item.template.id == 2132) {
                        SimpleDateFormat formatter = new SimpleDateFormat("dd/MM/yyyy");

                        try {
                            Date currentDate = new Date(item.createTime);
                            Date startDate = formatter.parse("15/03/2024");
                            Date endDate = formatter.parse("28/03/2024");
                            if (currentDate.compareTo(startDate) >= 0 && currentDate.compareTo(endDate) <= 0) {
                                Logger.warning("Thu hồi cải trang rồng lộn bug player=" + player.name);
                                item = ItemService.gI().createItemNull();
                            }
                        } catch (ParseException e) {
                        Logger.logException(PlayerRepository.class, e, "Lỗi parse HSD item body player=" + player.name);
                    }
                    }
                    if (ItemService.gI().isOutOfDateTime(item)) {
                        item = ItemService.gI().createItemNull();
                    }
                } else {
                    item = ItemService.gI().createItemNull();
                }
                player.inventory.itemsBox.add(item);
            }
            dataArray.clear();

            //data box cai trang (Mảng 2 chiều 7 Tab x 10 ô)
            String strBoxCaiTrang = rs.getString("items_box_caitrang");
            if (strBoxCaiTrang != null && !strBoxCaiTrang.isEmpty()) {
                dataArray = (JSONArray) JSONValue.parse(strBoxCaiTrang);
                if (dataArray != null) {
                    for (int i = 0; i < dataArray.size(); i++) {
                        Object element = dataArray.get(i);
                        if (element == null) {
                            continue;
                        }
                        Object parsedElement = JSONValue.parse(element.toString());
                        if (parsedElement instanceof JSONArray) {
                            JSONArray tabArr = (JSONArray) parsedElement;
                            if (!tabArr.isEmpty() && (tabArr.get(0) instanceof String)) {
                                // Cấu trúc 2 chiều: tabArr là 1 Tab chứa danh sách các slot
                                for (int slot = 0; slot < tabArr.size(); slot++) {
                                    Item item;
                                    JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(tabArr.get(slot)));
                                    short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                                    if (tempId != -1) {
                                        item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                                        JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                                        for (int j = 0; j < options.size(); j++) {
                                            JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                                            item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                                    Integer.parseInt(String.valueOf(opt.get(1)))));
                                        }
                                        item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                                        if (ItemService.gI().isOutOfDateTime(item)) {
                                            item = ItemService.gI().createItemNull();
                                        }
                                    } else {
                                        item = ItemService.gI().createItemNull();
                                    }
                                    player.inventory.itemsBoxCaiTrang.add(item);
                                }
                            } else {
                                // Fallback nếu dữ liệu cũ là mảng phẳng 1 chiều (tabArr chính là 1 item)
                                Item item;
                                short tempId = Short.parseShort(String.valueOf(tabArr.get(0)));
                                if (tempId != -1) {
                                    item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(tabArr.get(1))));
                                    JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(tabArr.get(2)).replaceAll("\"", ""));
                                    for (int j = 0; j < options.size(); j++) {
                                        JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                                        item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                                Integer.parseInt(String.valueOf(opt.get(1)))));
                                    }
                                    item.createTime = Long.parseLong(String.valueOf(tabArr.get(3)));
                                    if (ItemService.gI().isOutOfDateTime(item)) {
                                        item = ItemService.gI().createItemNull();
                                    }
                                } else {
                                    item = ItemService.gI().createItemNull();
                                }
                                player.inventory.itemsBoxCaiTrang.add(item);
                            }
                        }
                    }
                }
            }
            while (player.inventory.itemsBoxCaiTrang.size() < Inventory.MIN_ITEMS_BOX_CAI_TRANG) {
                player.inventory.itemsBoxCaiTrang.add(ItemService.gI().createItemNull());
            }
            dataArray.clear();

            //data box lucky round
            dataArray = (JSONArray) JSONValue.parse(rs.getString("items_box_lucky_round"));
            for (int i = 0; i < dataArray.size(); i++) {
                Item item;
                JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                if (tempId != -1) {
                    item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                    JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                    for (int j = 0; j < options.size(); j++) {
                        JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                        item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                Integer.parseInt(String.valueOf(opt.get(1)))));
                    }
                    player.inventory.itemsBoxLuckyRound.add(item);
                }
            }
            dataArray.clear();

            //data item da ban
            dataArray = (JSONArray) JSONValue.parse(rs.getString("items_daban"));
            for (int i = 0; i < dataArray.size() && i < 20; i++) {
                Item item;
                JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                if (tempId != -1) {
                    item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                    JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                    for (int j = 0; j < options.size(); j++) {
                        JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                        item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                Integer.parseInt(String.valueOf(opt.get(1)))));
                    }
                    item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                    if (item.template.id == 2322) {
                        SimpleDateFormat formatter = new SimpleDateFormat("dd/MM/yyyy");

                        try {
                            Date currentDate = new Date(item.createTime);
                            Date startDate = formatter.parse("06/02/2025");
                            Date endDate = formatter.parse("28/06/2025");
                            if (currentDate.compareTo(startDate) >= 0 && currentDate.compareTo(endDate) <= 0) {
                                Logger.warning("Thu hồi đệ tử dám mặc ván bay player=" + player.name);
                                item = ItemService.gI().createItemNull();
                            }
                        } catch (ParseException e) {
                        Logger.logException(PlayerRepository.class, e, "Lỗi parse HSD item daban player=" + player.name);
                    }
                    }
                    if (!ItemService.gI().isOutOfDateTime(item)) {
                        player.inventory.itemsDaBan.add(item);
                    }
                    //player.inventory.itemsDaBan.add(item);
                }
            }
            dataArray.clear();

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

            //data nội tại (3 phần tử: id, chỉ số, số lần mở)
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_intrinsic"));
            if (dataArray != null && !dataArray.isEmpty()) {
                byte intrinsicId = Byte.parseByte(String.valueOf(dataArray.get(0)));
                player.playerIntrinsic.intrinsic = IntrinsicService.gI().getIntrinsicById(intrinsicId);
                if (dataArray.size() > 1) {
                    player.playerIntrinsic.intrinsic.param1 = Short.parseShort(String.valueOf(dataArray.get(1)));
                }
                if (dataArray.size() == 3) {
                    // Chuẩn mới 3 phần tử: [id, param, countOpen]
                    player.playerIntrinsic.countOpen = Byte.parseByte(String.valueOf(dataArray.get(2)));
                } else if (dataArray.size() > 3) {
                    // Fallback dữ liệu cũ: [id, param1, param2, countOpen, ...]
                    player.playerIntrinsic.intrinsic.param2 = Short.parseShort(String.valueOf(dataArray.get(2)));
                    player.playerIntrinsic.countOpen = Byte.parseByte(String.valueOf(dataArray.get(3)));
                }
            }
            dataArray.clear();

            //data item time
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_item_time"));
            int timeUseTDLT = 0;
            int timeOpenPower = 0;
            int timeMayDo = 0;
            long timeCoBonLa= 0;
            int timeKhoBauX2 = 0;
            int timeBuaSanta = 0;
            int timeMeal = 0;
            int iconMeal = 0;
            int timeUseCMS = 0;
            int timeUseGTPT = 0;
            int timeUseDK = 0;
            int timeUseRX = 0;
            int timeMeal2 = 0;
            int iconMeal2 = 0;
            int timeUseNCD = 0;
            long timeKilis = 0;
            long timeNuocMia1 = 0;
            long timeNuocMia2 = 0;
            long timeNuocMia3 = 0;
            int timeBoHuyet = Integer.parseInt(String.valueOf(dataArray.get(0)));
            int timeBoHuyet2 = Integer.parseInt(String.valueOf(dataArray.get(1)));
            int timeBoKhi = Integer.parseInt(String.valueOf(dataArray.get(2)));
            int timeBoKhi2 = Integer.parseInt(String.valueOf(dataArray.get(3)));
            int timeGiapXen = Integer.parseInt(String.valueOf(dataArray.get(4)));
            int timeGiapXen2 = Integer.parseInt(String.valueOf(dataArray.get(5)));
            int timeCuongNo = Integer.parseInt(String.valueOf(dataArray.get(6)));
            int timeCuongNo2 = Integer.parseInt(String.valueOf(dataArray.get(7)));
            int timeAnDanh = Integer.parseInt(String.valueOf(dataArray.get(8)));
            int timeAnDanh2 = Integer.parseInt(String.valueOf(dataArray.get(9)));
            if (dataArray.size() > 10) {
                timeOpenPower = Integer.parseInt(String.valueOf(dataArray.get(10)));
            }
            if (dataArray.size() > 11) {
                timeMayDo = Integer.parseInt(String.valueOf(dataArray.get(11)));
            }
            if (dataArray.size() > 12) {
                timeKhoBauX2 = Integer.parseInt(String.valueOf(dataArray.get(12)));
            }
            if (dataArray.size() > 13) {
            }
            if (dataArray.size() > 14) {
                timeMeal = Integer.parseInt(String.valueOf(dataArray.get(14)));
            }
            if (dataArray.size() > 15) {
                iconMeal = Integer.parseInt(String.valueOf(dataArray.get(15)));
            }
            if (dataArray.size() > 16) {
                timeUseTDLT = Integer.parseInt(String.valueOf(dataArray.get(16)));
            }
            if (dataArray.size() > 17) {
                timeUseCMS = Integer.parseInt(String.valueOf(dataArray.get(17)));
            }
            if (dataArray.size() > 18) {
                timeUseGTPT = Integer.parseInt(String.valueOf(dataArray.get(18)));
            }
            if (dataArray.size() > 19) {
                timeUseDK = Integer.parseInt(String.valueOf(dataArray.get(19)));
            }
            if (dataArray.size() > 20) {
                timeUseRX = Integer.parseInt(String.valueOf(dataArray.get(20)));
            }
            if (dataArray.size() > 21) {
                timeMeal2 = Integer.parseInt(String.valueOf(dataArray.get(21)));
            }
            if (dataArray.size() > 22) {
                iconMeal2 = Integer.parseInt(String.valueOf(dataArray.get(22)));
            }
            if (dataArray.size() > 23) {
            }
            if (dataArray.size() > 24) {
                timeUseNCD = Integer.parseInt(String.valueOf(dataArray.get(24)));
            }
            if (dataArray.size() > 25) {
                timeBuaSanta = Integer.parseInt(String.valueOf(dataArray.get(25)));
            }
            if (dataArray.size() > 26) {
                timeKilis = (int) Long.parseLong(String.valueOf(dataArray.get(26)));
            }
            if (dataArray.size() > 27) {
                timeNuocMia1 = (int) Long.parseLong(String.valueOf(dataArray.get(27)));
            }
            if (dataArray.size() > 28) {
                timeNuocMia2 = (int) Long.parseLong(String.valueOf(dataArray.get(28)));
            }
            if (dataArray.size() > 29) {
                timeNuocMia3 = (int) Long.parseLong(String.valueOf(dataArray.get(28)));
            }
            if (dataArray.size() > 30) {
            }

            player.itemTime.lastTimeBoHuyet = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeBoHuyet);
            player.itemTime.lastTimeBoKhi = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeBoKhi);
            player.itemTime.lastTimeGiapXen = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeGiapXen);
            player.itemTime.lastTimeCuongNo = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeCuongNo);
            player.itemTime.lastTimeAnDanh = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeAnDanh);
            player.itemTime.lastTimeBoHuyet2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeBoHuyet2);
            player.itemTime.lastTimeBoKhi2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeBoKhi2);
            player.itemTime.lastTimeGiapXen2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeGiapXen2);
            player.itemTime.lastTimeCuongNo2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeCuongNo2);
            player.itemTime.lastTimeAnDanh2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeAnDanh2);
            player.itemTime.lastTimeOpenPower = System.currentTimeMillis() - (ItemTime.TIME_OPEN_POWER - timeOpenPower);
            player.itemTime.lastTimeUseMayDo = System.currentTimeMillis() - (ItemTime.TIME_MAY_DO - timeMayDo);
            player.itemTime.lastTimeUseCoBonLa = System.currentTimeMillis() - (ItemTime.TIME_CO_BON_LA - timeCoBonLa);
            player.itemTime.lastTimeUseKhoBauX2 = System.currentTimeMillis() - (ItemTime.TIME_MAY_DO2 - timeKhoBauX2);
            player.itemTime.lastTimeBuaSanta = System.currentTimeMillis() - (ItemTime.TIME_BUA_SANTA - timeBuaSanta);
            player.itemTime.lastTimeEatMeal = System.currentTimeMillis() - (ItemTime.TIME_EAT_MEAL - timeMeal);
            player.itemTime.timeTDLT = timeUseTDLT * 60 * 1000;
            player.itemTime.lastTimeUseTDLT = System.currentTimeMillis();
            player.itemTime.lastTimeUseCMS = System.currentTimeMillis() - (ItemTime.TIME_CMS - timeUseCMS);
            player.itemTime.lastTimeUseGTPT = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeUseGTPT);
            player.itemTime.lastTimeUseDK = System.currentTimeMillis() - (ItemTime.TIME_DK - timeUseDK);
            player.itemTime.timeRX = timeUseRX * 60 * 1000;
            player.itemTime.lastTimeUseRX = System.currentTimeMillis();
            player.itemTime.lastTimeEatMeal2 = System.currentTimeMillis() - (ItemTime.TIME_EAT_MEAL - timeMeal2);
            player.itemTime.lastTimeUseNCD = System.currentTimeMillis() - (ItemTime.TIME_NCD - timeUseNCD);

            player.itemTime.iconMeal = iconMeal;
            player.itemTime.isEatMeal = timeMeal != 0;
            player.itemTime.isUseBoHuyet = timeBoHuyet != 0;
            player.itemTime.isUseBoKhi = timeBoKhi != 0;
            player.itemTime.isUseGiapXen = timeGiapXen != 0;
            player.itemTime.isUseCuongNo = timeCuongNo != 0;
            player.itemTime.isUseAnDanh = timeAnDanh != 0;
            player.itemTime.isUseBoHuyet2 = timeBoHuyet2 != 0;
            player.itemTime.isUseBoKhi2 = timeBoKhi2 != 0;
            player.itemTime.isUseGiapXen2 = timeGiapXen2 != 0;
            player.itemTime.isUseCuongNo2 = timeCuongNo2 != 0;
            player.itemTime.isUseAnDanh2 = timeAnDanh2 != 0;
            player.itemTime.isOpenPower = timeOpenPower != 0;
            player.itemTime.isUseMayDo = timeMayDo != 0;
            player.itemTime.isUseKhoBauX2 = timeKhoBauX2 != 0;
            player.itemTime.isUseBuaSanta = timeBuaSanta != 0;
            player.itemTime.isUseTDLT = timeUseTDLT != 0;
            player.itemTime.isUseCMS = timeUseCMS != 0;
            player.itemTime.isUseGTPT = timeUseGTPT != 0;
            player.itemTime.isUseDK = timeUseDK != 0;
            player.itemTime.isUseRX = timeUseRX != 0;
            player.itemTime.iconMeal2 = iconMeal2;
            player.itemTime.isEatMeal2 = timeMeal2 != 0;
            player.itemTime.isUseNCD = timeUseNCD != 0;
            player.itemTime.isUseKilis = timeKilis != 0;
            player.itemTime.isUseNuocMia1 = timeNuocMia1 != 0;
            player.itemTime.isUseNuocMia2 = timeNuocMia2 != 0;
            player.itemTime.isUseNuocMia3 = timeNuocMia3 != 0;
            dataArray.clear();

            //data nhiệm vụ
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_task"));
            TaskMain taskMain = TaskService.gI().getTaskMainById(player, Byte.parseByte(String.valueOf(dataArray.get(0))));
            taskMain.index = Byte.parseByte(String.valueOf(dataArray.get(1)));
            taskMain.subTasks.get(taskMain.index).count = Short.parseShort(String.valueOf(dataArray.get(2)));
            if (dataArray.size() > 3) {
                taskMain.lastTime = Long.parseLong(String.valueOf(dataArray.get(3)));
            } else {
                taskMain.lastTime = System.currentTimeMillis();
            }
            player.playerTask.taskMain = taskMain;
            dataArray.clear();

            //data nhiệm vụ hàng ngày
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_side_task"));
            String format = "dd-MM-yyyy";
            long receivedTime = Long.parseLong(String.valueOf(dataArray.get(1)));
            Date date = new Date(receivedTime);
            if (TimeUtil.formatTime(date, format).equals(TimeUtil.formatTime(new Date(), format))) {
                player.playerTask.sideTask.template = TaskService.gI().getSideTaskTemplateById(Integer.parseInt(String.valueOf(dataArray.get(0))));
                player.playerTask.sideTask.count = Integer.parseInt(String.valueOf(dataArray.get(2)));
                player.playerTask.sideTask.maxCount = Integer.parseInt(String.valueOf(dataArray.get(3)));
                player.playerTask.sideTask.leftTask = Integer.parseInt(String.valueOf(dataArray.get(4)));
                player.playerTask.sideTask.level = Integer.parseInt(String.valueOf(dataArray.get(5)));
                player.playerTask.sideTask.receivedTime = receivedTime;
            }

            // data nhận ngọc hàng ngày
            dataArray.add(player.event.luotNhanNgocMienPhi);
            dataArray.add(player.event.luotNhanCapsuleBang);
            dataArray.add(player.lastCheckIn != null ? player.lastCheckIn.toString() : null);

            String checkNhanQua = dataArray.toJSONString();
            dataArray.clear();

            //data trứng bư
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_mabu_egg"));
            if (!dataArray.isEmpty()) {
                player.mabuEgg = new MabuEgg(player, Long.parseLong(String.valueOf(dataArray.get(0))),
                        Long.parseLong(String.valueOf(dataArray.get(1))));
            }
            dataArray.clear();

            //data dua hau
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_duahau_egg"));
            if (!dataArray.isEmpty()) {
                player.DuaHauEgg = new DuaHauEgg(player, Long.parseLong(String.valueOf(dataArray.get(0))),
                        Long.parseLong(String.valueOf(dataArray.get(1))));
            }
            dataArray.clear();

            //data bùa
            dataArray = (JSONArray) JSONValue.parse(rs.getString("data_charm"));
            player.charms.tdTriTue = Long.parseLong(String.valueOf(dataArray.get(0)));
            player.charms.tdManhMe = Long.parseLong(String.valueOf(dataArray.get(1)));
            player.charms.tdDaTrau = Long.parseLong(String.valueOf(dataArray.get(2)));
            player.charms.tdOaiHung = Long.parseLong(String.valueOf(dataArray.get(3)));
            player.charms.tdBatTu = Long.parseLong(String.valueOf(dataArray.get(4)));
            player.charms.tdDeoDai = Long.parseLong(String.valueOf(dataArray.get(5)));
            player.charms.tdThuHut = Long.parseLong(String.valueOf(dataArray.get(6)));
            player.charms.tdDeTu = Long.parseLong(String.valueOf(dataArray.get(7)));
            player.charms.tdTriTue3 = Long.parseLong(String.valueOf(dataArray.get(8)));
            player.charms.tdTriTue4 = Long.parseLong(String.valueOf(dataArray.get(9)));
            dataArray.clear();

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
            // data pet
            JSONArray petData = (JSONArray) JSONValue.parse(rs.getString("pet"));
            if (!petData.isEmpty()) {
                dataArray = (JSONArray) JSONValue.parse(String.valueOf(petData.get(0)));
                Pet pet = new Pet(player);
                pet.id = -player.id;
                pet.typePet = Byte.parseByte(String.valueOf(dataArray.get(0)));
                pet.type = (byte) Integer.parseInt(String.valueOf(dataArray.get(0)));
                pet.gender = Byte.parseByte(String.valueOf(dataArray.get(1)));
                pet.name = String.valueOf(dataArray.get(2));
                player.fusion.typeFusion = Byte.parseByte(String.valueOf(dataArray.get(3)));
                player.fusion.lastTimeFusion = System.currentTimeMillis()
                        - (Fusion.TIME_FUSION - Integer.parseInt(String.valueOf(dataArray.get(4))));
                pet.status = Byte.parseByte(String.valueOf(dataArray.get(5)));

                // data chỉ số
                dataArray = (JSONArray) JSONValue.parse(String.valueOf(petData.get(1)));
                pet.nPoint.limitPower = Byte.parseByte(String.valueOf(dataArray.get(0)));
                pet.nPoint.power = Long.parseLong(String.valueOf(dataArray.get(1)));
                pet.nPoint.tiemNang = Long.parseLong(String.valueOf(dataArray.get(2)));
                pet.nPoint.stamina = Short.parseShort(String.valueOf(dataArray.get(3)));
                pet.nPoint.maxStamina = Short.parseShort(String.valueOf(dataArray.get(4)));
                pet.nPoint.hpg = Integer.parseInt(String.valueOf(dataArray.get(5)));
                pet.nPoint.mpg = Integer.parseInt(String.valueOf(dataArray.get(6)));
                pet.nPoint.dameg = Integer.parseInt(String.valueOf(dataArray.get(7)));
                pet.nPoint.defg = Integer.parseInt(String.valueOf(dataArray.get(8)));
                pet.nPoint.critg = Integer.parseInt(String.valueOf(dataArray.get(9)));
                int hp = Integer.parseInt(String.valueOf(dataArray.get(10)));
                int mp = Integer.parseInt(String.valueOf(dataArray.get(11)));

                //data body
                dataArray = (JSONArray) JSONValue.parse(String.valueOf(petData.get(2)));
                for (int i = 0; i < dataArray.size(); i++) {
                    Item item;
                    JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(dataArray.get(i)));
                    short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                    if (tempId != -1) {
                        item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                        JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                        for (int j = 0; j < options.size(); j++) {
                            JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                            item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                    Integer.parseInt(String.valueOf(opt.get(1)))));
                        }
                        item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                        if (item.template.id == 2132) {
                            SimpleDateFormat formatter = new SimpleDateFormat("dd/MM/yyyy");

                            try {
                                Date currentDate = new Date(item.createTime);
                                Date startDate = formatter.parse("15/03/2024");
                                Date endDate = formatter.parse("28/03/2024");
                                if (currentDate.compareTo(startDate) >= 0 && currentDate.compareTo(endDate) <= 0) {
                                    Logger.warning("Thu hồi cải trang rồng lộn bug player=" + player.name);
                                    item = ItemService.gI().createItemNull();
                                }
                            } catch (ParseException e) {
                            Logger.logException(PlayerRepository.class, e, "Lỗi parse HSD item pet player=" + player.name);
                        }
                        }
                        if (ItemService.gI().isOutOfDateTime(item)) {
                            item = ItemService.gI().createItemNull();
                        }
                    } else {
                        item = ItemService.gI().createItemNull();
                    }
                    pet.inventory.itemsBody.add(item);
                }
                int requiredSize;
                switch (pet.typePet) {
                    case 2: // Uub
                    case 3: // kid beer
                    case 4: // kid jiren
                        requiredSize = 9;
                        break;
                    default:
                        requiredSize = 7;
                        break;
                }
                while (pet.inventory.itemsBody.size() < requiredSize) {
                    pet.inventory.itemsBody.add(ItemService.gI().createItemNull());
                }
                // data skills
                dataArray = (JSONArray) JSONValue.parse(String.valueOf(petData.get(3)));
                for (int i = 0; i < dataArray.size(); i++) {
                    JSONArray skillTemp = (JSONArray) JSONValue.parse(String.valueOf(dataArray.get(i)));
                    int tempId = Integer.parseInt(String.valueOf(skillTemp.get(0)));
                    byte point = Byte.parseByte(String.valueOf(skillTemp.get(1)));
                    Skill skill;
                    if (point != 0) {
                        skill = SkillUtil.createSkill(tempId, point);
                    } else {
                        skill = SkillUtil.createSkillLevel0(tempId);
                    }
                    if (skillTemp.size() > 3) {
                        skill.lastTimeUseThisSkill = Long.parseLong(String.valueOf(skillTemp.get(2)));
                    }
                    if (skillTemp.size() > 3) {
                        skill.currLevel = Short.parseShort(String.valueOf(skillTemp.get(3)));
                    }
                    switch (skill.template.id) {
                        case Skill.KAMEJOKO, Skill.MASENKO, Skill.ANTOMIC ->
                            skill.coolDown = 1000;
                    }
                    pet.playerSkill.skills.add(skill);
                }

                int maxSkillCount = 4;
                if (pet.typePet == 3 || pet.typePet == 4) {
                    maxSkillCount = 5;
                }
                while (pet.playerSkill.skills.size() < maxSkillCount) {
                    pet.playerSkill.skills.add(SkillUtil.createSkillLevel0(-1));
                }

                pet.nPoint.hp = hp;
                pet.nPoint.mp = mp;
                player.pet = pet;
            }

            //Data bảo vệ tài khoản
            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("baovetaikhoan"));
                player.mbv = Integer.parseInt(dataArray.get(0).toString());
                player.baovetaikhoan = Boolean.parseBoolean(dataArray.get(1).toString());
                player.mbvtime = Long.parseLong(dataArray.get(2).toString());
            } catch (Exception e) {
                player.mbv = 0;
                player.baovetaikhoan = false;
                player.mbvtime = System.currentTimeMillis();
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

            //data Rương gỗ
            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("ruonggo"));
                player.levelWoodChest = Integer.parseInt(dataArray.get(0).toString());
                player.goldChallenge = Long.parseLong(dataArray.get(1).toString());
                player.rubyChallenge = Long.parseLong(dataArray.get(2).toString());
                player.lastTimeRewardWoodChest = Long.parseLong(dataArray.get(3).toString());
                player.lastTimePKDHVT23 = Long.parseLong(dataArray.get(4).toString());
            } catch (Exception e) {
                player.levelWoodChest = 0;
                player.goldChallenge = 50000000;
                player.rubyChallenge = 100;
                player.lastTimeRewardWoodChest = System.currentTimeMillis();
                player.lastTimePKDHVT23 = 0;
            }

            //data Siêu Thần Thủy
            player.winSTT = false;
            player.lastTimeWinSTT = 0;
            player.callBossPocolo = false;

            //data Võ đài sinh tử
            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("vodaisinhtu"));
                player.haveRewardVDST = Boolean.parseBoolean(dataArray.get(0).toString());
                player.thoiVangVoDaiSinhTu = Integer.parseInt(dataArray.get(1).toString());
                player.lastTimePKVoDaiSinhTu = Long.parseLong(dataArray.get(2).toString());
                player.timePKVDST = Long.parseLong(dataArray.get(3).toString());
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Lỗi parse vodaisinhtu player=" + player.name);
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
            //data luyện tập
            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("data_luyentap"));
                player.levelLuyenTap = Integer.parseInt(dataArray.get(0).toString());
                player.dangKyTapTuDong = Boolean.parseBoolean(dataArray.get(1).toString());
                player.mapIdDangTapTuDong = Integer.parseInt(dataArray.get(2).toString());
                player.tnsmLuyenTap = Integer.parseInt(dataArray.get(3).toString());
                player.lastTimeOffline = Long.parseLong(dataArray.get(4).toString());
                if (dataArray.size() > 5) {
                    player.traning.setTop(Integer.parseInt(dataArray.get(5).toString()));
                    player.traning.setTime(Integer.parseInt(dataArray.get(6).toString()));
                    player.traning.setLastTime(Long.parseLong(dataArray.get(7).toString()));
                    player.traning.setLastTop(Integer.parseInt(dataArray.get(8).toString()));
                    player.traning.setLastRewardTime(Long.parseLong(dataArray.get(9).toString()));
                }
            } catch (Exception e) {
                player.levelLuyenTap = 0;
                player.dangKyTapTuDong = false;
                player.mapIdDangTapTuDong = -1;
                player.tnsmLuyenTap = 0;
                player.lastTimeOffline = System.currentTimeMillis();
            }

            //data nhiệm vụ bang hàng ngày
            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("data_clan_task"));
                format = "dd-MM-yyyy";
                receivedTime = Long.parseLong(String.valueOf(dataArray.get(1)));
                date = new Date(receivedTime);
                if (TimeUtil.formatTime(date, format).equals(TimeUtil.formatTime(new Date(), format))) {
                    player.playerTask.clanTask.template = TaskService.gI().getClanTaskTemplateById(Integer.parseInt(String.valueOf(dataArray.get(0))));
                    player.playerTask.clanTask.count = Integer.parseInt(String.valueOf(dataArray.get(2)));
                    player.playerTask.clanTask.maxCount = Integer.parseInt(String.valueOf(dataArray.get(3)));
                    player.playerTask.clanTask.leftTask = Integer.parseInt(String.valueOf(dataArray.get(4)));
                    player.playerTask.clanTask.level = Integer.parseInt(String.valueOf(dataArray.get(5)));
                    player.playerTask.clanTask.receivedTime = receivedTime;
                }
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Lỗi parse data_luyentap player=" + player.name);
            }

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
            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("data_achievement"));
                for (int i = 0; i < Manager.ACHIEVEMENT_TEMPLATE.size(); i++) {
                    AchievementQuest aq;
                    if (i < dataArray.size()) {
                        JSONArray data = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                        aq = new AchievementQuest(Long.parseLong(data.get(0).toString()), Boolean.parseBoolean(data.get(1).toString()));
                    } else {
                        aq = new AchievementQuest(0, false);
                    }
                    player.achievement.add(aq);
                }
                dataArray.clear();
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Lỗi parse clan task player=" + player.name);
            }

            //Giftcode
            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("giftcode"));
                for (Object code : dataArray) {
                    player.giftCode.add((String) code);
                }
                dataArray.clear();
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

            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("dataTaskBadges"));

                for (int i = 0; i < dataArray.size(); i++) {
                    JSONObject obj = (JSONObject) dataArray.get(i);

                    BadgesTask data = new BadgesTask();
                    data.id = Integer.parseInt(obj.get("id").toString());
                    data.count = Integer.parseInt(obj.get("count").toString());
                    data.countMax = Integer.parseInt(obj.get("countMax").toString());
                    data.idBadgesReward = Integer.parseInt(obj.get("idBadgesReward").toString());
                    player.dataTaskBadges.add(data);
                }
                dataArray.clear();
            } catch (Exception ex) {
                BadgesTaskService.createAndResetTask(player);
            }
            try {
                dataArray = (JSONArray) JSONValue.parse(rs.getString("dailyGift"));
                if (dataArray.size() < 2) {
                    DailyGiftService.addAndReset(player);
                } else {
                    for (int i = 0; i < dataArray.size(); i++) {
                        JSONObject obj = (JSONObject) dataArray.get(i);
                        DailyGiftData data = new DailyGiftData();
                        data.id = Byte.parseByte(obj.get("id").toString());
                        data.daNhan = Boolean.parseBoolean(obj.get("daNhan").toString());
                        player.dailyGiftData.add(data);
                    }
                }
                dataArray.clear();
            } catch (Exception ex) {
                DailyGiftService.addAndReset(player);
            }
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
            player.nPoint.hp = plHp;
            player.nPoint.mp = plMp;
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
                JSONArray dataArray = new JSONArray();
                dataArray.add(player.levelLuyenTap);
                dataArray.add(player.dangKyTapTuDong);
                dataArray.add(player.mapIdDangTapTuDong);
                dataArray.add(player.tnsmLuyenTap);
                if (player.isOffline) {
                    dataArray.add(player.lastTimeOffline);
                } else {
                    dataArray.add(System.currentTimeMillis());
                }
                dataArray.add(player.traning.getTop());
                dataArray.add(player.traning.getTime());
                dataArray.add(player.traning.getLastTime());
                dataArray.add(player.traning.getLastTop());
                dataArray.add(player.traning.getLastRewardTime());

                String dataLuyenTap = dataArray.toJSONString();
                dataArray.clear();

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

}
