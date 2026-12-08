package nro.protocol.presenter;

import nro.models.player.Player;
import nro.network.Message;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói các gói tin Cờ PK (cmd -103).
 */
public final class FlagPresenter {

    private static final Logger log = LoggerFactory.getLogger(FlagPresenter.class);

    private FlagPresenter() {
    }

    private static final class Holder {
        private static final FlagPresenter INSTANCE = new FlagPresenter();
    }

    public static FlagPresenter gI() {
        return Holder.INSTANCE;
    }

    public void openFlagUI(Player pl, int[] flagTempId) {
        if (pl == null || flagTempId == null) return;
        Message msg = null;
        try {
            msg = new Message(-103);
            msg.writer().writeByte(0);
            msg.writer().writeByte(flagTempId.length);
            for (int i = 0; i < flagTempId.length; i++) {
                msg.writer().writeShort(flagTempId[i]);
                msg.writer().writeByte(1);
                switch (flagTempId[i]) {
                    case 363:
                        msg.writer().writeByte(73);
                        msg.writer().writeShort(0);
                        break;
                    case 371:
                        msg.writer().writeByte(88);
                        msg.writer().writeShort(10);
                        break;
                    default:
                        msg.writer().writeByte(88);
                        msg.writer().writeShort(5);
                        break;
                }
            }
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui openFlagUI (-103) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void changeFlag(Player pl, int index, int[] flagIconId) {
        if (pl == null || flagIconId == null || index < 0 || index >= flagIconId.length) return;
        Message msg = null;
        try {
            msg = new Message(-103);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeByte(index);
            Service.gI().sendMessAllPlayerInMap(pl, msg);
            msg.cleanup();

            msg = new Message(-103);
            msg.writer().writeByte(2);
            msg.writer().writeByte(index);
            msg.writer().writeShort(flagIconId[index]);
            Service.gI().sendMessAllPlayerInMap(pl, msg);
            msg.cleanup();

            if (pl.pet != null) {
                msg = new Message(-103);
                msg.writer().writeByte(1);
                msg.writer().writeInt((int) pl.pet.id);
                msg.writer().writeByte(index);
                Service.gI().sendMessAllPlayerInMap(pl.pet, msg);
                msg.cleanup();

                msg = new Message(-103);
                msg.writer().writeByte(2);
                msg.writer().writeByte(index);
                msg.writer().writeShort(index > -1 ? flagIconId[index] : index);
                Service.gI().sendMessAllPlayerInMap(pl.pet, msg);
                msg.cleanup();
            }
        } catch (Exception e) {
            log.warn("Loi gui changeFlag (-103) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendFlagPlayerToMe(Player me, Player pl, int[] flagIconId) {
        if (me == null || pl == null || flagIconId == null) return;
        Message msg = null;
        try {
            msg = new Message(-103);
            msg.writer().writeByte(2);
            msg.writer().writeByte(pl.cFlag);
            msg.writer().writeShort(flagIconId[pl.cFlag]);
            me.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendFlagPlayerToMe (-103) cho player {}", me.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
