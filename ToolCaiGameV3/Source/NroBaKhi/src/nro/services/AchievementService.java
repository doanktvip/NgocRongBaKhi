package nro.services;

import nro.consts.ConstAchievement;
import nro.models.mob.Mob;
import nro.models.player.system.Template.AchievementTemplate;
import nro.network.Message;
import nro.models.player.Player;
import nro.server.Manager;
import nro.server.Client;
import nro.models.skill.Skill;
import nro.shared.event.MobKilledEvent;
import nro.shared.event.TradeCompletedEvent;
import nro.utils.Logger;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 *
 */
public class AchievementService {

    private AchievementService() {
    }

    private static final class Holder {
        private static final AchievementService INSTANCE = new AchievementService();
    }

    public static AchievementService gI() {
        return Holder.INSTANCE;
    }

    public void openAchievementUI(Player player) {
        Message msg = null;
        try {
            msg = new Message(-76);
            msg.writer().writeByte(0);
            msg.writer().writeByte(Manager.ACHIEVEMENT_TEMPLATE.size());
            for (int i = 0; i < Manager.ACHIEVEMENT_TEMPLATE.size(); i++) {
                AchievementTemplate at = Manager.ACHIEVEMENT_TEMPLATE.get(i);
                msg.writer().writeUTF(at.info1); // info 1
                msg.writer().writeUTF(regex(player, at.info2) + " (" + numberToString(player.achievement.getCompleted(i)) + "/" + numberToString(at.maxCount) + ")"); // info 2
                msg.writer().writeShort(at.money); // money
                msg.writer().writeBoolean(player.achievement.isFinish(i, at.maxCount));// isFinish
                msg.writer().writeBoolean(player.achievement.isRecieve(i)); // isRecieve
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(AchievementService.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void confirmAchievement(Player player, byte select) {
        if (player.achievement == null) {
            return;
        }
        if (InventoryService.gI().getCountEmptyBag(player) > 0) {
            int money = Manager.ACHIEVEMENT_TEMPLATE.get(select).money;
            player.achievement.reward(select);
            player.inventory.gem += money;
            InventoryService.gI().sendItemBags(player);
            Service.gI().sendMoney(player);
            Service.gI().sendThongBao(player, "Bạn vừa nhận được " + money + " ngọc.");
        } else {
            Service.gI().sendThongBao(player, "Cần tối thiểu 1 ô trống hành trang để nhận thưởng");
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-76);
            msg.writer().writeByte(1);
            msg.writer().writeByte(select);
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(AchievementService.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public String numberToString(long num) {
        return num <= 10000 ? num + "" : Util.numberToMoney(num);
    }

    public String regex(Player player, String text) {
        int gen = player.gender;
        return text.replaceAll("%1", gen == 0 ? "Siêu nhân" : gen == 1 ? "Siêu Namếc" : "Siêu Xayda").replaceAll("%2", gen == 0 ? "Bunma" : gen == 1 ? "Dende" : "Appule");
    }

    public void checkDoneTask(Player player, int aId) {
        if (player.isPl() && player.achievement != null) {
            switch (aId) {
                case ConstAchievement.LAN_DAU_NAP_NGOC ->
                    player.achievement.doneNotAdd(aId, player.getSession().tongnap);
                default ->
                    player.achievement.done(aId, 1);
            }
        }
    }

    public void checkDoneTaskKillMob(Player player, Mob mob) {
        try {
            if (mob.lvMob > 0) {
                checkDoneTask(player, ConstAchievement.DANH_BAI_SIEU_QUAI);
            }
            if (mob.type == 4) {
                checkDoneTask(player, ConstAchievement.THO_SAN_THIEN_XA);
            }
            if (mob.tempId == 0) {
                checkDoneTask(player, ConstAchievement.TAP_LUYEN_BAI_BAN);
            }
        } catch (Exception e) {
            Logger.logException(AchievementService.class, e);
        }
    }

    public void checkDoneTaskUseSkill(Player player) {
        if (player.isPl()) {
            switch (player.playerSkill.skillSelect.template.id) {
                case Skill.KAMEJOKO, Skill.MASENKO, Skill.ANTOMIC -> {
                    checkDoneTask(player, ConstAchievement.NOI_CONG_CAO_CUONG);
                }
                case Skill.DRAGON, Skill.DEMON, Skill.GALICK, Skill.LIEN_HOAN, Skill.KAIOKEN, Skill.DICH_CHUYEN_TUC_THOI -> {
                }
                default ->
                    checkDoneTask(player, ConstAchievement.KY_NANG_THANH_THAO);
            }
        }
    }

    public void checkDoneTaskFly(Player player, int length) {
        if (player.isPl() && player.achievement != null) {
            length = Math.abs(length / 10);
            if (length < 10) {
                player.achievement.done(ConstAchievement.KHINH_CONG_THANH_THAO, length);
            }
        }
    }

    public void onMobKilled(MobKilledEvent evt) {
        Player player = Client.gI().getPlayer(evt.playerId());
        if (player != null && player.isPl() && player.achievement != null) {
            if (evt.mobLevel() > 0) {
                checkDoneTask(player, ConstAchievement.DANH_BAI_SIEU_QUAI);
            }
            if (evt.mobType() == 4) {
                checkDoneTask(player, ConstAchievement.THO_SAN_THIEN_XA);
            }
            if (evt.mobTempId() == 0) {
                checkDoneTask(player, ConstAchievement.TAP_LUYEN_BAI_BAN);
            }
        }
    }

    public void onTradeCompleted(TradeCompletedEvent evt) {
        Player p1 = Client.gI().getPlayer(evt.player1Id());
        if (p1 != null && p1.isPl() && p1.achievement != null) {
            checkDoneTask(p1, ConstAchievement.HOAT_DONG_CHAM_CHI);
        }
        Player p2 = Client.gI().getPlayer(evt.player2Id());
        if (p2 != null && p2.isPl() && p2.achievement != null) {
            checkDoneTask(p2, ConstAchievement.HOAT_DONG_CHAM_CHI);
        }
    }

}
