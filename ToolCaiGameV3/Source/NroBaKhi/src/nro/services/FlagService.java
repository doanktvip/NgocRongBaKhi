package nro.services;

import nro.models.player.Player;
import nro.network.Message;
import nro.services.map.MapService;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import nro.utils.Util;

/**
 * Service chuyên trách hệ thống Cờ PK (Flag UI, Đổi Cờ, Đồng Bộ Cờ)
 * Tách độc lập từ Service.java - Triệt tiêu các hàm xử lý cờ PK cmd -103
 */
public class FlagService {

    public static final int[] flagTempId = {363, 364, 365, 366, 367, 368, 369, 370, 371, 519, 520, 747};
    public static final int[] flagIconId = {2761, 2330, 2323, 2327, 2326, 2324, 2329, 2328, 2331, 4386, 4385, 2325};

    private FlagService() {
    }

    private static final class Holder {
        private static final FlagService INSTANCE = new FlagService();
    }

    public static FlagService gI() {
        return Holder.INSTANCE;
    }

    public void openFlagUI(Player pl) {
        if (pl == null) return;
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
            Logger.logException(FlagService.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void changeFlag(Player pl, int index) {
        if (pl == null || index < 0 || index >= flagIconId.length) return;
        try {
            pl.cFlag = (byte) index;
            Message msg = new Message(-103);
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
                pl.pet.cFlag = (byte) index;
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
            if (pl.idMark != null) {
                pl.idMark.setLastTimeChangeFlag(System.currentTimeMillis());
            }
        } catch (Exception e) {
            Logger.logException(FlagService.class, e);
        }
    }

    public void sendFlagPlayerToMe(Player me, Player pl) {
        if (me == null || pl == null) return;
        Message msg = null;
        try {
            msg = new Message(-103);
            msg.writer().writeByte(2);
            msg.writer().writeByte(pl.cFlag);
            msg.writer().writeShort(flagIconId[pl.cFlag]);
            me.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(FlagService.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void chooseFlag(Player pl, int index) {
        if (pl == null || index < 0) {
            return;
        }
        if (pl.zone != null && pl.zone.map != null) {
            if (MapService.gI().isMapBlackBallWar(pl.zone.map.mapId) || MapService.gI().isMapMaBu(pl.zone.map.mapId)) {
                Service.gI().sendThongBao(pl, "Không được đổi cờ lúc này");
                return;
            }
        }
        if (pl.idMark != null && Util.canDoWithTime(pl.idMark.getLastTimeChangeFlag(), 60000)) {
            changeFlag(pl, index);
        } else if (pl.idMark != null) {
            Service.gI().sendThongBao(pl, "Chỉ được đổi cờ sau " + TimeUtil.getTimeLeft(pl.idMark.getLastTimeChangeFlag(), 60) + " nữa");
        }
    }
}
