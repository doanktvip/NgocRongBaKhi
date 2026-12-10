package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import nro.data.LocalManager;
import nro.data.LocalResultSet;
import nro.models.player.Player;
import nro.repositories.interfaces.IPlayerRepository;
import nro.repositories.player.PlayerHydrator;
import nro.repositories.player.PlayerInventoryDAO;
import nro.repositories.player.PlayerItemTimeDAO;
import nro.repositories.player.PlayerPetDAO;
import nro.repositories.player.PlayerPointDAO;
import nro.repositories.player.PlayerSnapshotAssembler;
import nro.repositories.player.PlayerTaskDAO;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Repository thuần CRUD SQL cho bảng `player` (`nrobakhi_sv1`).
 * Toàn bộ việc đóng gói/giải mã JSON được ủy quyền cho gói `nro.repositories.player`.
 */
public class PlayerRepository implements IPlayerRepository {

    private static final PlayerRepository INSTANCE = new PlayerRepository();

    public static final String PLAYER_SELECT_COLUMNS = "id, account_id, name, head, gender, clan_id, `rank`, create_time, firstTimeLogin, power_updated_at, "
            + "data_location, data_point, data_inventory, items_body, items_bag, items_box, items_box_caitrang, "
            + "items_box_lucky_round, items_daban, skills, skills_shortcut, data_intrinsic, data_charm, "
            + "data_item_time, pet, data_magic_tree, data_mabu_egg, data_duahau_egg, data_black_ball, "
            + "data_task, data_side_task, data_clan_task, data_achievement, dataTaskBadges, nhiem_vu_kol, "
            + "data_card, data_luyentap, vodaisinhtu, ruonggo, friends, enemies, baovetaikhoan, "
            + "captcha, giftcode, notify, have_tennis_space_ship";

    private PlayerRepository() {
    }

    public static PlayerRepository gI() {
        return INSTANCE;
    }

    @Override
    public Player findById(long id) {
        return loadById(id);
    }

    @Override
    public void save(Player player) {
        updatePlayer(player);
    }

    @Override
    public boolean create(int userId, String name, byte gender, int hair) {
        return createNewPlayer(userId, name, gender, hair);
    }

    public static boolean createNewPlayer(int userId, String name, byte gender, int hair) {
        try {
            Player player = Player.createDefaultPlayer(userId, name, gender, hair);

            String inventory = PlayerInventoryDAO.serializeInventory(player.inventory);
            String location = PlayerPointDAO.serializeLocation(player.location, player.mapIdBeforeLogout);
            String point = PlayerPointDAO.serializePoint(player.nPoint);
            String magicTree = PlayerPointDAO.serializeMagicTree(player.magicTree);
            String itemsBody = PlayerInventoryDAO.serializeItems(player.inventory.itemsBody);
            String itemsBag = PlayerInventoryDAO.serializeItems(player.inventory.itemsBag);
            String itemsBox = PlayerInventoryDAO.serializeItems(player.inventory.itemsBox);
            String itemsBoxCaiTrang = PlayerInventoryDAO.serializeItems(player.inventory.itemsBoxCaiTrang);
            String itemsBoxLuckyRound = PlayerInventoryDAO.serializeItems(player.inventory.itemsBoxLuckyRound);
            String itemsDaBan = PlayerInventoryDAO.serializeItems(player.inventory.itemsDaBan);

            String friends = PlayerSnapshotAssembler.serializeFriends(player.friends);
            String enemies = PlayerSnapshotAssembler.serializeEnemies(player.enemies);
            String intrinsic = PlayerItemTimeDAO.serializeIntrinsic(player.playerIntrinsic);
            String itemTime = PlayerItemTimeDAO.serializeItemTime(player.itemTime);
            String task = PlayerTaskDAO.serializeTask(player.playerTask);
            String mabuEgg = PlayerPetDAO.serializeMabuEgg(player.mabuEgg);
            String duaHauEgg = PlayerPetDAO.serializeDuaHauEgg(player.DuaHauEgg);
            String charms = PlayerItemTimeDAO.serializeCharms(player.charms);

            String dataSideTask = PlayerTaskDAO.serializeSideTask(player.playerTask.sideTask);
            String skills = PlayerSnapshotAssembler.serializeSkills(player.playerSkill);
            String skillsShortcut = PlayerSnapshotAssembler.serializeSkillShortcut(player.playerSkill.skillShortCut);
            String petData = PlayerPetDAO.serializePet(player);
            String dataBlackBall = PlayerSnapshotAssembler.serializeBlackBall(player.rewardBlackBall);
            String dataKol = PlayerSnapshotAssembler.serializeKol(player);

            String ruongGo = "[0,50000000,100," + System.currentTimeMillis() + ",0]";

            LocalManager.executeUpdate("insert into player"
                    + "(account_id, name, head, gender, have_tennis_space_ship, clan_id, "
                    + "data_inventory, data_location, data_point, data_magic_tree, items_body, "
                    + "items_bag, items_box, items_box_caitrang, items_box_lucky_round, items_daban, friends, enemies, data_intrinsic, data_item_time,"
                    + "data_task, data_mabu_egg, data_charm, skills, skills_shortcut, pet,"
                    + "data_black_ball, data_side_task, data_luyentap, data_achievement, giftcode, data_duahau_egg, nhiem_vu_kol, data_card, vodaisinhtu, ruonggo) "
                    + "values ()", userId, name, hair, gender, 0, -1, inventory, location, point, magicTree,
                    itemsBody, itemsBag, itemsBox, itemsBoxCaiTrang, itemsBoxLuckyRound, itemsDaBan, friends, enemies, intrinsic,
                    itemTime, task, mabuEgg, charms, skills, skillsShortcut, petData, dataBlackBall, dataSideTask, "[]", "[]", "[]", duaHauEgg, dataKol, "[]", "[false,0,0,0]", ruongGo);
            Logger.success(Logger.PURPLE + "Tao player moi thanh cong!\n");
            return true;
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Loi tao player moi");
            return false;
        }
    }

    public static PlayerSaveSnapshot captureSnapshot(int accountId, Player player) {
        return PlayerSnapshotAssembler.captureSnapshot(accountId, player);
    }

    public static void saveSnapshot(PlayerSaveSnapshot s) {
        if (s == null) {
            return;
        }
        long st = System.currentTimeMillis();
        try {
            long totalPower = PlayerSnapshotAssembler.extractSelfPower(s.point())
                    + PlayerSnapshotAssembler.extractPetPower(s.pet());
            int taskId = 0;
            int subTask = 0;
            long taskTime = 0L;
            try {
                Object parsedTask = JSONValue.parse(s.task());
                if (parsedTask instanceof JSONArray arr) {
                    if (arr.size() > 0 && arr.get(0) != null) {
                        taskId = Integer.parseInt(String.valueOf(arr.get(0)));
                    }
                    if (arr.size() > 1 && arr.get(1) != null) {
                        subTask = Integer.parseInt(String.valueOf(arr.get(1)));
                    }
                    if (arr.size() > 3 && arr.get(3) != null) {
                        taskTime = Long.parseLong(String.valueOf(arr.get(3)));
                    }
                }
            } catch (Exception ignored) {
            }

            String query = "update player set head = ?, have_tennis_space_ship = ?, "
                    + "clan_id = ?, data_inventory = ?, data_location = ?, data_point = ?, data_magic_tree = ?, "
                    + "items_body = ?, items_bag = ?, items_box = ?, items_box_caitrang = ?, items_box_lucky_round = ?, items_daban = ?, friends = ?, "
                    + "enemies = ?, data_intrinsic = ?, data_item_time = ?, data_task = ?, data_mabu_egg = ?, pet = ?, "
                    + "data_black_ball = ?, data_side_task = ?, data_charm = ?, skills = ?, skills_shortcut = ?, notify = ?, "
                    + "baovetaikhoan = ?, data_card = ?, ruonggo = ?, vodaisinhtu = ?, data_luyentap = ?, data_clan_task = ?, "
                    + "`rank` = ?, data_achievement = ?, giftcode = ?, dataTaskBadges = ?, firstTimeLogin = ?, power_updated_at = ?, "
                    + "total_power = ?, task_id = ?, sub_task = ?, task_time = ?, "
                    + "data_duahau_egg = ?, nhiem_vu_kol = ? where id = ?";
            LocalManager.executeUpdate(query,
                    s.head(), s.haveTennisSpaceShip(), s.clanId(), s.inventory(), s.location(), s.point(), s.magicTree(),
                    s.itemsBody(), s.itemsBag(), s.itemsBox(), s.itemsBoxCaiTrang(), s.itemsBoxLuckyRound(), s.itemsDaBan(),
                    s.friends(), s.enemies(), s.intrinsic(), s.itemTime(), s.task(), s.mabuEgg(), s.pet(),
                    s.dataBlackBall(), s.sideTask(), s.charm(), s.skills(), s.skillShortcut(), s.notifyMessage(),
                    s.dataBVTK(), s.dataCard(), s.dataRuongGo(), s.dataVoDaiSinhTu(), s.dataLuyenTap(), s.clanTask(),
                    s.superRankRank(), s.achievement(), s.giftCode(), s.dataTaskBadges(), s.firstTimeLogin(), s.powerUpdatedAt(),
                    totalPower, taskId, subTask, taskTime, s.duaHauEgg(), s.dataKol(), s.playerId());

            SuperRankRepository.updateDataSnapshot(
                    s.playerId(), s.playerName(), s.superRankRank(), s.superRankInfoJson(),
                    s.superRankLastPKTime(), s.superRankLastRewardTime(), s.superRankTicket(),
                    s.superRankWinStreak(), s.superRankWin(), s.superRankLose(), s.superRankHistoryJson());

            if (s.isOffline()) {
                Logger.log(Logger.PURPLE, TimeUtil.getCurrHour() + "h" + TimeUtil.getCurrMin() + "m: Player " + s.playerName() + " updated successfully! " + (System.currentTimeMillis() - st) + "ms\n");
            } else {
                Logger.success(Logger.PURPLE + TimeUtil.getCurrHour() + "h" + TimeUtil.getCurrMin() + "m: Player " + s.playerName() + " save successfully! " + (System.currentTimeMillis() - st) + "ms\n");
            }
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Loi save player " + s.playerName());
        }
    }

    public static void updatePlayer(Player player) {
        if (player == null || player.idMark == null || !player.idMark.isLoadedAllDataPlayer()) {
            return;
        }
        PlayerSaveSnapshot snapshot = PlayerSnapshotAssembler.captureSnapshot(0, player);
        saveSnapshot(snapshot);
        if (player.isOffline) {
            player.dispose();
        }
    }

    public static void updateInventory(Player player) {
        if (player != null && player.idMark != null && player.idMark.isLoadedAllDataPlayer()) {
            try {
                String inventory = PlayerInventoryDAO.serializeInventory(player.inventory);
                LocalManager.executeUpdate("UPDATE player SET data_inventory = ? WHERE id = ?", inventory, player.id);
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Loi updateInventory player=" + player.name);
            }
        }
    }

    public void updateTraining(Player player) {
        if (player != null && player.idMark != null && player.idMark.isLoadedAllDataPlayer()) {
            try {
                String dataLuyenTap = PlayerSnapshotAssembler.syncAndSerializeOfflineTraining(player);
                LocalManager.executeUpdate("UPDATE player SET data_luyentap = ? WHERE id = ?", dataLuyenTap, player.id);
            } catch (Exception e) {
                Logger.logException(PlayerRepository.class, e, "Loi updateTraining player=" + player.name);
            }
        }
    }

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
            Logger.logException(PlayerRepository.class, e, "Loi kiem tra trung ten player: " + name);
        }
        return false;
    }

    public static boolean changeName(long playerId, String newName) {
        try {
            return LocalManager.executeUpdate("UPDATE player SET name = ? WHERE id = ?", newName, playerId) > 0;
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Loi doi ten player id=" + playerId);
            return false;
        }
    }

    public static Player loadByAccountId(int accountId) {
        Player player = null;
        LocalResultSet rsPlayer = null;
        try {
            rsPlayer = LocalManager.executeQuery("select " + PLAYER_SELECT_COLUMNS + " from player where account_id = ? limit 1", accountId);
            if (rsPlayer.first()) {
                player = PlayerHydrator.hydrate(rsPlayer, false);
            }
        } catch (Exception e) {
            if (player != null) {
                player.dispose();
                player = null;
            }
            Logger.logException(PlayerRepository.class, e);
        } finally {
            if (rsPlayer != null) {
                rsPlayer.dispose();
            }
        }
        return player;
    }

    public static Player loadById(long id) {
        Player player = null;
        LocalResultSet rs = null;
        try {
            rs = LocalManager.executeQuery("select " + PLAYER_SELECT_COLUMNS + " from player where id = ? limit 1", id);
            if (rs.first() && (player = PlayerHydrator.hydrate(rs, true)) != null) {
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
            Logger.logException(PlayerRepository.class, e, "Loi doc data_black_ball playerId=" + playerId);
        }
        return null;
    }

    public static void updateBlackBallReward(int playerId, String json) {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE player SET data_black_ball = ? WHERE id = ?")) {
            ps.setString(1, json);
            ps.setInt(2, playerId);
            ps.executeUpdate();
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Loi cap nhat data_black_ball playerId=" + playerId);
        }
    }

    public static void resetAllBlackBallRewards() {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE player SET data_black_ball = '[0,0,0,0,0,0,0]' WHERE data_black_ball != '[0,0,0,0,0,0,0]'")) {
            int updatedRows = ps.executeUpdate();
            Logger.info("Reset phan thuong Ngoc Rong Sao Den hang ngay: " + updatedRows + " nhan vat.");
        } catch (Exception e) {
            Logger.logException(PlayerRepository.class, e, "Loi reset phan thuong Ngoc Rong Sao Den");
        }
    }
}