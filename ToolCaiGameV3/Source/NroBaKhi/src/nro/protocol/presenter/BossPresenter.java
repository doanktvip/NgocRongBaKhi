package nro.protocol.presenter;

import java.util.List;
import nro.consts.BossStatus;
import nro.models.boss.Boss;
import nro.models.player.Player;
import nro.network.Message;
import nro.services.Service;
import nro.services.map.MapService;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói toàn bộ các gói tin liên quan đến Boss:
 * cmd -96: Danh sách Boss cho Admin
 * cmd -45: Gồng kỹ năng đặc biệt (tự sát, laze)
 * cmd -60: Bắn chưởng / Laze Boss
 */
public final class BossPresenter {

    private static final Logger log = LoggerFactory.getLogger(BossPresenter.class);
    private static final BossPresenter INSTANCE = new BossPresenter();

    private BossPresenter() {
    }

    public static BossPresenter gI() {
        return INSTANCE;
    }

    public void showListBoss(Player player, List<Boss> bosses) {
        if (player == null || !player.isAdmin() || bosses == null) {
            return;
        }
        player.idMark.setMenuType(3);
        Message msg = null;
        try {
            msg = new Message(-96);
            msg.writer().writeByte(0);
            msg.writer().writeUTF("Boss");
            msg.writer().writeByte((int) bosses.stream().filter(boss -> !MapService.gI().isMapBossFinal(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapHuyDiet(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapCadic(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapYardart(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapMaBu(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapBlackBallWar(boss.data[0].getMapJoin()[0])).count());
            for (int i = 0; i < bosses.size(); i++) {
                Boss boss = bosses.get(i);
                if (MapService.gI().isMapBossFinal(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapCadic(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapYardart(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapHuyDiet(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapMaBu(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapBlackBallWar(boss.data[0].getMapJoin()[0])) {
                    continue;
                }
                msg.writer().writeInt(i);
                msg.writer().writeInt(i);
                msg.writer().writeShort(boss.data[0].getOutfit()[0]);
                if (player.getSession().version >= 214) {
                    msg.writer().writeShort(-1);
                }
                msg.writer().writeShort(boss.data[0].getOutfit()[1]);
                msg.writer().writeShort(boss.data[0].getOutfit()[2]);
                msg.writer().writeUTF(boss.data[0].getName());
                if (boss.zone != null) {
                    msg.writer().writeUTF(boss.bossStatus.toString());
                    msg.writer().writeUTF(boss.zone.map.mapName + "(" + boss.zone.map.mapId + ") khu " + boss.zone.zoneId + "");
                } else {
                    msg.writer().writeUTF(boss.bossStatus.toString());
                    msg.writer().writeUTF("=))");
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui danh sach boss cho admin {}", player.name, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPrepareSkill(Player boss, byte skillType, short iconId, short delay) {
        if (boss == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-45);
            msg.writer().writeByte(skillType);
            msg.writer().writeInt((int) boss.id);
            msg.writer().writeShort(iconId);
            msg.writer().writeShort(delay);
            Service.gI().sendMessAllPlayerInMap(boss, msg);
        } catch (Exception e) {
            log.warn("Loi gui prepare skill -45 cho boss {}", boss.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendSpecialLaser(Player attacker, Player target, byte skillId, int dame, boolean isDie, boolean isCrit) {
        if (attacker == null || target == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-60);
            msg.writer().writeInt((int) attacker.id);
            msg.writer().writeByte(skillId);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) target.id);
            msg.writer().writeByte(1);
            msg.writer().writeByte(1);
            msg.writer().writeLong(dame);
            msg.writer().writeBoolean(isDie);
            msg.writer().writeBoolean(isCrit);
            Service.gI().sendMessAllPlayerInMap(attacker, msg);
        } catch (Exception e) {
            log.warn("Loi gui special laser -60 tu {} toi {}", attacker.id, target.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
