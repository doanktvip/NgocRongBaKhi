package nro.services;

import nro.models.player.Player;
import nro.protocol.presenter.FlagPresenter;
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
        FlagPresenter.gI().openFlagUI(pl, flagTempId);
    }

    public void changeFlag(Player pl, int index) {
        if (pl == null || index < 0 || index >= flagIconId.length) return;
        pl.cFlag = (byte) index;
        if (pl.pet != null) {
            pl.pet.cFlag = (byte) index;
        }
        FlagPresenter.gI().changeFlag(pl, index, flagIconId);
        if (pl.idMark != null) {
            pl.idMark.setLastTimeChangeFlag(System.currentTimeMillis());
        }
    }

    public void sendFlagPlayerToMe(Player me, Player pl) {
        FlagPresenter.gI().sendFlagPlayerToMe(me, pl, flagIconId);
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
