package nro.protocol.presenter;

import nro.models.player.Player;
import nro.network.Message;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter responsible for serializing player stats, currency, and speed packets:
 * cmd -42: Full character point update (HP, KI, Dame, Def, Crit, Speed)
 * cmd 6: Wallet update (Gold, Gem, Ruby)
 * cmd -8: Movement speed update
 *
 * @author By Antigravity
 */
public final class PlayerStatsPresenter {

    private static final Logger log = LoggerFactory.getLogger(PlayerStatsPresenter.class);
    private static final PlayerStatsPresenter INSTANCE = new PlayerStatsPresenter();

    private PlayerStatsPresenter() {
    }

    public static PlayerStatsPresenter gI() {
        return INSTANCE;
    }

    /**
     * Sends the full character point update packet (-42) to the player.
     */
    public void point(Player player) {
        if (player == null || player.nPoint == null) {
            return;
        }
        player.nPoint.calPoint();
        Service.gI().Send_Info_NV(player);
        if (!player.isPet && !player.isBot && !player.isBoss && !player.isNewPet) {
            Message msg;
            try {
                msg = new Message(-42);
                msg.writer().writeLong(player.nPoint.hpg);
                msg.writer().writeLong(player.nPoint.mpg);
                msg.writer().writeLong(player.nPoint.dameg);
                msg.writer().writeLong(player.nPoint.hpMax);
                msg.writer().writeLong(player.nPoint.mpMax);
                msg.writer().writeLong(player.nPoint.hp);
                msg.writer().writeLong(player.nPoint.mp);
                msg.writer().writeByte(player.nPoint.speed);
                msg.writer().writeByte(20);
                msg.writer().writeByte(20);
                msg.writer().writeByte(1);
                msg.writer().writeLong(player.nPoint.dame);
                msg.writer().writeInt((int) player.nPoint.def);
                msg.writer().writeByte(player.nPoint.crit);
                msg.writer().writeLong(player.nPoint.tiemNang);
                msg.writer().writeShort(100);
                msg.writer().writeShort((int) player.nPoint.defg);
                msg.writer().writeByte(player.nPoint.critg);
                player.sendMessage(msg);
                msg.cleanup();
            } catch (Exception e) {
                log.warn("Loi gui chi so nhan vat (-42) cho player {}", player.id, e);
            }
        }
    }

    /**
     * Sends player currency balance (cmd 6) with version-aware protocol handling.
     */
    public void sendMoney(Player pl) {
        if (pl == null || pl.inventory == null || pl.getSession() == null) {
            return;
        }
        Message msg;
        try {
            msg = new Message(6);
            if (pl.getSession().version >= 214) {
                msg.writer().writeLong(pl.inventory.gold);
            } else {
                msg.writer().writeInt((int) pl.inventory.gold);
            }
            msg.writer().writeInt(pl.inventory.gem);
            msg.writer().writeInt(pl.inventory.ruby);
            pl.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui tien te (6) cho player {}", pl.id, e);
        }
    }

    /**
     * Sends movement speed adjustment packet (cmd -8).
     */
    public void sendSpeedPlayer(Player pl, int speed) {
        if (pl == null || pl.nPoint == null) {
            return;
        }
        Message msg;
        try {
            msg = Service.gI().messageSubCommand((byte) 8);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeByte(speed != -1 ? speed : pl.nPoint.speed);
            pl.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui toc do di chuyen (-8) cho player {}", pl.id, e);
        }
    }

    public void sendSkillShortCut(Player player, byte[] skillShortCut) {
        if (player == null || skillShortCut == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 61);
            msg.writer().writeUTF("KSkill");
            msg.writer().writeInt(skillShortCut.length);
            msg.writer().write(skillShortCut);
            player.sendMessage(msg);
            msg.cleanup();

            msg = Service.gI().messageSubCommand((byte) 61);
            msg.writer().writeUTF("OSkill");
            msg.writer().writeInt(skillShortCut.length);
            msg.writer().write(skillShortCut);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui skill shortcut cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
