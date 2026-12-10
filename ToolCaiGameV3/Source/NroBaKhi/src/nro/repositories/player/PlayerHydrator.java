package nro.repositories.player;

import com.google.gson.Gson;
import java.util.ArrayList;
import java.util.List;
import nro.consts.ConstPlayer;
import nro.data.LocalResultSet;
import nro.models.clan.Clan;
import nro.models.clan.ClanMember;
import nro.models.player.Enemy;
import nro.models.player.Friend;
import nro.models.player.KOLProgressData;
import nro.models.player.Player;
import nro.models.radar.Card;
import nro.models.radar.OptionCard;
import nro.models.skill.Skill;
import nro.models.skill.SkillUtil;
import nro.repositories.ClanRepository;
import nro.repositories.SuperRankRepository;
import nro.utils.Logger;
import nro.utils.Util;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Chuyển đổi 1 bản ghi LocalResultSet từ bảng `player` thành đối tượng Player hoàn chỉnh.
 */
public final class PlayerHydrator {

    private static final Gson GSON = new Gson();

    private PlayerHydrator() {
    }

    public static Player hydrate(LocalResultSet rs, boolean isOffline) {
        Player player = null;
        long playerId = 0;
        try {
            player = new Player();

            // 1. Thông tin cơ bản
            playerId = rs.getInt("id");
            player.id = (int) playerId;
            player.name = rs.getString("name");
            player.head = rs.getShort("head");
            player.gender = rs.getByte("gender");
            if (player.head == -1) {
                player.head = switch (player.gender) {
                    case 0 -> 64;
                    case 1 -> 9;
                    default -> 6;
                };
            }
            player.haveTennisSpaceShip = rs.getBoolean("have_tennis_space_ship");

            // 2. Bang hội
            int clanId = rs.getInt("clan_id");
            if (clanId != -1) {
                try {
                    Clan clan = ClanRepository.gI().getClanById(clanId);
                    if (clan != null) {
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
                    }
                } catch (Exception e) {
                    player.clan = null;
                }
            }

            // 3. Tọa độ, chỉ số, cây đậu thần
            PlayerPointDAO.loadAll(player, rs);

            player.event.luotNhanNgocMienPhi = 1;
            player.event.luotNhanCapsuleBang = 1;
            player.lastCheckIn = null;

            if (player.rewardBlackBall != null) {
                player.rewardBlackBall.loadData(rs.getString("data_black_ball"));
            }

            // 4. Hành trang & đồ đạc
            PlayerInventoryDAO.loadInventory(player, rs);

            // 5. Bạn bè & Kẻ thù
            loadFriends(player, rs.getString("friends"));
            loadEnemies(player, rs.getString("enemies"));

            // 6. Nội tại, hiệu ứng thời gian, bùa ngải
            PlayerItemTimeDAO.loadAll(player, rs);

            // 7. Nhiệm vụ chính & phụ
            PlayerTaskDAO.loadMainTask(player, rs.getString("data_task"));
            PlayerTaskDAO.loadSideTask(player, rs.getString("data_side_task"));

            // 8. Trứng ấp
            PlayerPetDAO.loadMabuEgg(player, rs.getString("data_mabu_egg"));
            PlayerPetDAO.loadDuaHauEgg(player, rs.getString("data_duahau_egg"));

            // 9. Kỹ năng & phím tắt
            loadSkills(player, rs.getString("skills"), rs.getString("skills_shortcut"));

            player.notify = rs.getString("notify");

            // 10. Đệ tử
            PlayerPetDAO.loadPet(player, rs.getString("pet"));

            // 11. Bảo vệ tài khoản, Radar Card, Rương gỗ, VĐST, Luyện tập
            if (player.protection != null) {
                player.protection.parse(rs.getString("baovetaikhoan"));
            }
            loadRadarCards(player, rs.getString("data_card"));

            resetRuntimeSessionFlags(player);

            if (player.woodChest != null) {
                player.woodChest.parse(rs.getString("ruonggo"));
            }
            if (player.vdst != null) {
                player.vdst.parse(rs.getString("vodaisinhtu"));
            }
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

            // 12. Nhiệm vụ bang, Siêu hạng, Thành tựu, Giftcode, Danh hiệu, KOL
            PlayerTaskDAO.loadClanTask(player, rs.getString("data_clan_task"));
            SuperRankRepository.loadData(player);
            if (Util.isAfterMidnight(player.superRank.lastPKTime)) {
                if (player.superRank.ticket < 3) {
                    player.superRank.ticket++;
                }
                player.superRank.lastPKTime = System.currentTimeMillis();
            }

            PlayerTaskDAO.loadAchievements(player, rs.getString("data_achievement"));
            loadGiftCodes(player, rs.getString("giftcode"));

            try {
                player.firstTimeLogin = rs.getTimestamp("firstTimeLogin");
                player.powerUpdatedAt = rs.getLong("power_updated_at");
            } catch (Exception e) {
                Logger.logException(PlayerHydrator.class, e, "Loi parse firstTimeLogin/power_updated_at player=" + player.name);
            }

            player.BoughtSkill.clear();
            player.dataBadges.clear();
            PlayerTaskDAO.loadBadgesTask(player, rs.getString("dataTaskBadges"));
            loadKolProgress(player, rs.getString("nhiem_vu_kol"));

            player.idMark.setLoadedAllDataPlayer(true);
        } catch (Exception e) {
            if (player != null) {
                player.dispose();
                player = null;
            }
            Logger.logException(PlayerHydrator.class, e, "Loi hydrate player id=" + playerId);
        }
        return player;
    }

    private static void loadFriends(Player player, String json) {
        JSONArray dataArray = (JSONArray) JSONValue.parse(json);
        if (dataArray == null) {
            return;
        }
        for (Object feObj : dataArray) {
            JSONArray dataFE = parseSubArray(feObj);
            if (dataFE == null || dataFE.size() < 7) {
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
    }

    private static void loadEnemies(Player player, String json) {
        JSONArray dataArray = (JSONArray) JSONValue.parse(json);
        if (dataArray == null) {
            return;
        }
        for (Object feObj : dataArray) {
            JSONArray dataFE = parseSubArray(feObj);
            if (dataFE == null || dataFE.size() < 7) {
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
    }

    private static JSONArray parseSubArray(Object obj) {
        if (obj == null) {
            return null;
        }
        if (obj instanceof JSONArray arr) {
            return arr;
        }
        return (JSONArray) JSONValue.parse(String.valueOf(obj));
    }

    private static void loadSkills(Player player, String skillsJson, String shortcutJson) {
        JSONArray dataArray = (JSONArray) JSONValue.parse(skillsJson);
        if (dataArray != null) {
            for (Object obj : dataArray) {
                JSONArray dataSkill = (JSONArray) JSONValue.parse(String.valueOf(obj));
                int tempId = Integer.parseInt(String.valueOf(dataSkill.get(0)));
                byte point = Byte.parseByte(String.valueOf(dataSkill.get(1)));
                Skill skill = (point != 0) ? SkillUtil.createSkill(tempId, point) : SkillUtil.createSkillLevel0(tempId);
                skill.lastTimeUseThisSkill = Long.parseLong(String.valueOf(dataSkill.get(2)));
                if (dataSkill.size() > 3) {
                    skill.currLevel = Short.parseShort(String.valueOf(dataSkill.get(3)));
                }
                player.playerSkill.skills.add(skill);
            }
        }

        JSONArray shortcutArr = (JSONArray) JSONValue.parse(shortcutJson);
        if (shortcutArr != null) {
            for (int i = 0; i < shortcutArr.size() && i < player.playerSkill.skillShortCut.length; i++) {
                player.playerSkill.skillShortCut[i] = Byte.parseByte(String.valueOf(shortcutArr.get(i)));
            }
        }
        for (int i : player.playerSkill.skillShortCut) {
            Skill sk = player.playerSkill.getSkillbyId(i);
            if (sk != null && sk.damage > 0) {
                player.playerSkill.skillSelect = sk;
                break;
            }
        }
        if (player.playerSkill.skillSelect == null) {
            int defaultSkillId = player.gender == ConstPlayer.TRAI_DAT
                    ? Skill.DRAGON
                    : (player.gender == ConstPlayer.NAMEC ? Skill.DEMON : Skill.GALICK);
            player.playerSkill.skillSelect = player.playerSkill.getSkillbyId(defaultSkillId);
        }
    }

    private static void loadRadarCards(Player player, String json) {
        JSONArray dataArray = (JSONArray) JSONValue.parse(json);
        if (dataArray == null) {
            return;
        }
        for (Object item : dataArray) {
            JSONObject obj = (JSONObject) item;
            player.Cards.add(new Card(
                    Short.parseShort(obj.get("id").toString()),
                    Byte.parseByte(obj.get("amount").toString()),
                    Byte.parseByte(obj.get("max").toString()),
                    Byte.parseByte(obj.get("level").toString()),
                    loadOptionCard((JSONArray) JSONValue.parse(obj.get("option").toString())),
                    Byte.parseByte(obj.get("used").toString())));
        }
    }

    public static List<OptionCard> loadOptionCard(JSONArray json) {
        List<OptionCard> ops = new ArrayList<>();
        if (json == null) {
            return ops;
        }
        try {
            for (Object o : json) {
                JSONObject ob = (JSONObject) o;
                if (ob != null) {
                    ops.add(new OptionCard(
                            Integer.parseInt(ob.get("id").toString()),
                            Integer.parseInt(ob.get("param").toString()),
                            Byte.parseByte(ob.get("active").toString())));
                }
            }
        } catch (NumberFormatException e) {
            Logger.logException(PlayerHydrator.class, e, "Loi parse option card");
        }
        return ops;
    }

    private static void loadGiftCodes(Player player, String giftcodeStr) {
        if (giftcodeStr == null || giftcodeStr.trim().isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(giftcodeStr);
            if (dataArray != null) {
                for (Object code : dataArray) {
                    player.giftCode.add((String) code);
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerHydrator.class, e, "Loi parse giftcode player=" + player.name);
        }
    }

    private static void loadKolProgress(Player player, String kolJson) {
        try {
            if (kolJson != null && !kolJson.isEmpty()) {
                KOLProgressData kolData = GSON.fromJson(kolJson, KOLProgressData.class);
                if (kolData != null) {
                    player.kolQuestStage = kolData.kolQuestStage;
                    player.kolVIPQuestStage = kolData.kolVIPQuestStage;
                    player.destronGas70CompletionCount = kolData.destronGas70CompletionCount;
                    player.martialArtsTournamentWins = kolData.martialArtsTournamentWins;
                    player.dailySuperHardQuestCompletionCount = kolData.dailySuperHardQuestCompletionCount;
                    player.bossBabyDefeatParticipationCount = kolData.bossBabyDefeatParticipationCount;
                    player.monsterKillCountAutoTrain = (int) kolData.monsterKillCountAutoTrain;
                    return;
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerHydrator.class, e, "Loi doc du lieu KOL player=" + player.name);
            player.kolQuestStage = 1;
            player.kolVIPQuestStage = 1;
            player.destronGas70CompletionCount = 0;
            player.martialArtsTournamentWins = 0;
            player.dailySuperHardQuestCompletionCount = 0;
            player.bossBabyDefeatParticipationCount = 0;
            player.monsterKillCountAutoTrain = 0;
        }
    }

    private static void resetRuntimeSessionFlags(Player player) {
        player.lastPkCommesonTime = 0;
        player.timesPerDayBDKB = 0;
        player.lastTimeJoinBDKB = System.currentTimeMillis();
        player.lastTimeJoinDT = 0;
        player.joinCDRD = false;
        player.lastTimeJoinCDRD = 0;
        player.talkToThuongDe = false;
        player.talkToThanMeo = false;
        player.doesNotAttack = false;
        player.lastTimePlayerNotAttack = System.currentTimeMillis();
        player.danhanthoivang = false;
        player.lastRewardGoldBarTime = 0;
        player.winSTT = false;
        player.lastTimeWinSTT = 0;
        player.callBossPocolo = false;
        player.lastTimeShenronAppeared = 0;
        player.event.setEventPoint(0);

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
        if (player.vipState != null) {
            player.vipState.resetAll();
        }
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
    }
}