package nro.models.map.timed_map;

import nro.models.map.Zone;
import nro.models.player.Player;
import nro.repositories.PlayerRepository;
import nro.server.Client;
import nro.services.Service;
import nro.utils.TimeUtil;
import nro.utils.Util;

/**
 * Quản lý Sự kiện Ngọc Rồng Sao Đen (Map 85..91) - Mở lúc 20h00 - 21h00
 */
public class BlackBallWarEvent extends AbstractTimedMapEvent {

    public static final int[] EVENT_MAPS = {85, 86, 87, 88, 89, 90, 91};
    public static final int TIME_WIN = 300000; // 5 phút giữ ngọc liên tục để thắng
    public static final int TIME_CAN_PICK_BLACK_BALL_AFTER_DROP = 5000; // 5 giây hồi sau khi ngọc rơi

    // Cấu hình tỷ lệ và chi phí buff vàng tại NPC Rồng 1 Sao
    public static final byte X3 = 3;
    public static final byte X5 = 5;
    public static final byte X7 = 7;
    public static final int COST_X3 = 10000000;
    public static final int COST_X5 = 30000000;
    public static final int COST_X7 = 50000000;

    // Cấu hình khung giờ sự kiện: Mở 20h00, cho nhặt ngọc 20h30, đóng 21h00
    public static final byte HOUR_OPEN = 20;
    public static final byte MIN_OPEN = 0;
    public static final byte SECOND_OPEN = 0;
    public static final byte HOUR_CAN_PICK_DB = 20;
    public static final byte MIN_CAN_PICK_DB = 30;
    public static final byte SECOND_CAN_PICK_DB = 0;
    public static final byte HOUR_CLOSE = 21;
    public static final byte MIN_CLOSE = 0;
    public static final byte SECOND_CLOSE = 0;

    // Số khu vực mở mặc định
    public static final int AVAILABLE = 5;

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
    protected void onEventStart() {
        super.onEventStart();
        // 1. Reset trên RAM cho toàn bộ người chơi đang online lúc 20h00
        for (Player player : Client.gI().getPlayers()) {
            if (player != null && player.rewardBlackBall != null) {
                player.rewardBlackBall.reset();
                if (player.nPoint != null) {
                    player.nPoint.calPoint();
                    Service.gI().point(player);
                }
            }
        }
        // 2. Chạy ngầm Virtual Thread reset toàn bộ DB về [0,0,0,0,0,0,0]
        Thread.ofVirtual().name("BlackBall-DailyReset").start(() -> {
            PlayerRepository.resetAllBlackBallRewards();
        });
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
