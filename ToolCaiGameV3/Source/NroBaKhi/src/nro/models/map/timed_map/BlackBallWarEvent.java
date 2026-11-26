package nro.models.map.timed_map;

import nro.models.map.Zone;
import nro.models.player.Player;
import nro.services.Service;
import nro.utils.TimeUtil;
import nro.utils.Util;

/**
 * Quản lý Sự kiện Ngọc Rồng Sao Đen (Map 85..91) - Mở lúc 20h00 - 21h00
 */
public class BlackBallWarEvent extends AbstractTimedMapEvent {

    private static final int[] EVENT_MAPS = {85, 86, 87, 88, 89, 90, 91};
    private static final int TIME_WIN = 300000;

    private static final class Holder {
        private static final BlackBallWarEvent INSTANCE = new BlackBallWarEvent();
    }

    public static BlackBallWarEvent gI() {
        return Holder.INSTANCE;
    }

    @Override
    public int[] getEventMapIds() {
        return EVENT_MAPS;
    }

    @Override
    public boolean isEventOpen() {
        return TimeUtil.isBlackBallWarOpen();
    }

    @Override
    protected void onClosedZoneReset(Zone zone) {
        zone.finishBlackBallWar = false;
    }

    @Override
    protected void updateActivePlayer(Zone zone, Player player) {
        if (player.idMark != null && player.idMark.isHoldBlackBall()) {
            if (Util.canDoWithTime(player.idMark.getLastTimeHoldBlackBall(), TIME_WIN)) {
                win(player);
            } else if (Util.canDoWithTime(player.idMark.getLastTimeNotifyTimeHoldBlackBall(), 10000)) {
                Service.gI().sendThongBao(player, "Cố giữ ngọc thêm "
                        + TimeUtil.getSecondLeft(player.idMark.getLastTimeHoldBlackBall(), TIME_WIN / 1000)
                        + " giây nữa sẽ thắng");
                player.idMark.setLastTimeNotifyTimeHoldBlackBall(System.currentTimeMillis());
            }
        }
    }

    private synchronized void win(Player player) {
        BlackBallWarService.gI().winWar(player);
    }

    @Override
    protected void kickOutPlayer(Player player) {
        TimedMapManager.gI().checkAndKickIfClosed(player);
    }
}
