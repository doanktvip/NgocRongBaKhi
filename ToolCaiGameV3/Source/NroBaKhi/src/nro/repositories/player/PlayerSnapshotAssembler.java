package nro.repositories.player;

import com.google.gson.Gson;
import java.util.List;
import nro.models.player.Enemy;
import nro.models.player.Friend;
import nro.models.player.KOLProgressData;
import nro.models.player.Player;
import nro.models.player.RewardBlackBall;
import nro.models.skill.PlayerSkill;
import nro.models.skill.Skill;
import nro.repositories.PlayerSaveSnapshot;
import nro.repositories.SuperRankRepository;
import nro.utils.Util;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Chuyển đổi đối tượng Player trên RAM thành các chuỗi JSON và PlayerSaveSnapshot bất biến.
 */
public final class PlayerSnapshotAssembler {

    private static final Gson GSON = new Gson();

    private PlayerSnapshotAssembler() {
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
        return GSON.toJson(kolData);
    }

    public static String syncAndSerializeOfflineTraining(Player player) {
        if (player == null || player.offlineTraining == null) {
            return "[]";
        }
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
        return player.offlineTraining.toJson();
    }

    public static PlayerSaveSnapshot captureSnapshot(int accountId, Player player) {
        if (player == null || player.idMark == null || !player.idMark.isLoadedAllDataPlayer()) {
            return null;
        }
        String inventory = PlayerInventoryDAO.serializeInventory(player.inventory);
        String location = PlayerPointDAO.serializeLocation(player);
        String point = PlayerPointDAO.serializePoint(player);
        String magicTree = PlayerPointDAO.serializeMagicTree(player.magicTree);

        String itemsBody = PlayerInventoryDAO.serializeItems(player.inventory.itemsBody);
        String itemsBag = PlayerInventoryDAO.serializeItems(player.inventory.itemsBag);
        String itemsBox = PlayerInventoryDAO.serializeItems(player.inventory.itemsBox);
        String itemsBoxCaiTrang = PlayerInventoryDAO.serializeItems(player.inventory.itemsBoxCaiTrang);
        String itemsBoxLuckyRound = PlayerInventoryDAO.serializeItems(player.inventory.itemsBoxLuckyRound);
        String itemsDaBan = PlayerInventoryDAO.serializeItems(player.inventory.itemsDaBan);

        String friend = serializeFriends(player.friends);
        String enemy = serializeEnemies(player.enemies);

        String intrinsic = PlayerItemTimeDAO.serializeIntrinsic(player.playerIntrinsic);
        String itemTime = PlayerItemTimeDAO.serializeItemTime(player.itemTime);
        String charm = PlayerItemTimeDAO.serializeCharms(player.charms);

        String task = PlayerTaskDAO.serializeTask(player.playerTask);
        String sideTask = PlayerTaskDAO.serializeSideTask(player.playerTask != null ? player.playerTask.sideTask : null);
        String clanTask = PlayerTaskDAO.serializeClanTask(player.playerTask != null ? player.playerTask.clanTask : null);

        String mabuEgg = PlayerPetDAO.serializeMabuEgg(player.mabuEgg);
        String duaHauEgg = PlayerPetDAO.serializeDuaHauEgg(player.DuaHauEgg);
        String pet = PlayerPetDAO.serializePet(player);

        String skills = serializeSkills(player.playerSkill);
        String skillShortcut = serializeSkillShortcut(player.playerSkill != null ? player.playerSkill.skillShortCut : null);

        String dataBlackBall = serializeBlackBall(player.rewardBlackBall);
        String dataBVTK = (player.protection != null) ? player.protection.toJson() : "[]";
        String dataCard = JSONValue.toJSONString(player.Cards);
        String dataRuongGo = (player.woodChest != null) ? player.woodChest.toJson() : "[]";
        String dataVoDaiSinhTu = (player.vdst != null) ? player.vdst.toJson() : "[]";
        String dataLuyenTap = syncAndSerializeOfflineTraining(player);
        String dataKol = serializeKol(player);
        String achievement = PlayerTaskDAO.serializeAchievements(player);

        JSONArray giftArray = new JSONArray();
        if (player.giftCode != null && player.giftCode.rewards != null) {
            giftArray.addAll(player.giftCode.rewards);
        }
        String giftCode = giftArray.toJSONString();
        String dataTaskBadges = PlayerTaskDAO.serializeBadges(player);

        int srRank = player.superRank != null ? player.superRank.rank : 0;
        long srLastPk = player.superRank != null ? player.superRank.lastPKTime : 0L;
        long srLastReward = player.superRank != null ? player.superRank.lastRewardTime : 0L;
        int srTicket = player.superRank != null ? player.superRank.ticket : 0;
        int srWinStreak = player.superRank != null ? player.superRank.winStreak : 0;
        int srWin = player.superRank != null ? player.superRank.win : 0;
        int srLose = player.superRank != null ? player.superRank.lose : 0;
        String srInfo = SuperRankRepository.buildInfoJson(player);
        String srHistory = SuperRankRepository.buildHistoryJson(player);

        return new PlayerSaveSnapshot(
                accountId,
                player.id,
                player.name,
                player.isOffline,
                player.head,
                player.haveTennisSpaceShip,
                player.clan != null ? player.clan.id : -1,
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
                srRank,
                achievement,
                giftCode,
                dataTaskBadges,
                Util.toDateString(player.firstTimeLogin),
                player.powerUpdatedAt,
                duaHauEgg,
                dataKol,
                srInfo,
                srLastPk,
                srLastReward,
                srTicket,
                srWinStreak,
                srWin,
                srLose,
                srHistory
        );
    }

    public static long extractSelfPower(String pointJson) {
        if (pointJson == null || pointJson.isEmpty()) {
            return 0L;
        }
        try {
            Object parsed = JSONValue.parse(pointJson);
            if (parsed instanceof JSONArray arr && arr.size() > 1 && arr.get(1) != null) {
                return Math.max(0L, Long.parseLong(String.valueOf(arr.get(1))));
            }
        } catch (Exception ignored) {
        }
        return 0L;
    }

    public static long extractPetPower(String petJson) {
        if (petJson == null || petJson.isEmpty() || "[]".equals(petJson) || "null".equals(petJson)) {
            return 0L;
        }
        try {
            Object parsed = JSONValue.parse(petJson);
            if (parsed instanceof JSONArray arr && arr.size() > 1 && arr.get(1) != null) {
                Object pt = arr.get(1);
                if (pt instanceof String str) {
                    pt = JSONValue.parse(str);
                }
                if (pt instanceof JSONArray ptArr && ptArr.size() > 1 && ptArr.get(1) != null) {
                    return Math.max(0L, Long.parseLong(String.valueOf(ptArr.get(1))));
                }
            }
        } catch (Exception ignored) {
        }
        return 0L;
    }
}