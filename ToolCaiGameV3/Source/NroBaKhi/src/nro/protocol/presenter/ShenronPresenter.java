package nro.protocol.presenter;

import nro.models.player.Player;
import nro.network.Message;
import nro.services.Service;
import nro.utils.Logger;

/**
 * Presenter đóng gói và gửi các gói tin Rồng Thần (cmd -83, -25).
 */
public final class ShenronPresenter {

    private ShenronPresenter() {
    }

    public static void sendAppearShenron(Player pl, boolean appear, int type, String dragonName, boolean inMapOnly) {
        if (pl == null || pl.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-83);
            msg.writer().writeByte(appear ? 0 : (byte) 1);
            if (appear) {
                msg.writer().writeShort(pl.zone.map.mapId);
                msg.writer().writeShort(pl.zone.map.bgId);
                msg.writer().writeByte(pl.zone.zoneId);
                msg.writer().writeInt((int) pl.id);
                msg.writer().writeUTF(dragonName);
                msg.writer().writeShort(pl.location.x);
                msg.writer().writeShort(pl.location.y);
                msg.writer().writeByte(type);
            }
            if (inMapOnly) {
                Service.gI().sendMessAllPlayerInMap(pl, msg);
            } else {
                Service.gI().sendMessAllPlayer(msg);
            }
        } catch (Exception e) {
            Logger.logException(ShenronPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendSummonNotify(Player ignorePlayer, String text) {
        Message msg = null;
        try {
            msg = new Message(-25);
            msg.writer().writeUTF(text);
            if (ignorePlayer != null) {
                Service.gI().sendMessAllPlayerIgnoreMe(ignorePlayer, msg);
            } else {
                Service.gI().sendMessAllPlayer(msg);
            }
        } catch (Exception e) {
            Logger.logException(ShenronPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
