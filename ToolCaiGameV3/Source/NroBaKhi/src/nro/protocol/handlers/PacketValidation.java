package nro.protocol.handlers;

import nro.models.player.Player;
import nro.services.Service;
import nro.services.func.TransactionService;

/**
 * Shared input/state guard utilities for packet handlers.
 */
public final class PacketValidation {

    private PacketValidation() {
    }

    public static boolean requireAlive(Player player) {
        if (player == null || player.isDie()) {
            return false;
        }
        return true;
    }

    public static boolean requireNotTrading(Player player) {
        if (player == null) {
            return false;
        }
        if (TransactionService.gI().check(player)) {
            Service.gI().sendThongBao(player, "Không thể thực hiện");
            return false;
        }
        return true;
    }

    public static boolean requireUnlocked(Player player) {
        if (player == null) {
            return false;
        }
        if (player.protection != null && player.protection.isLocked()) {
            Service.gI().sendThongBao(player, "Chức năng bảo vệ đã được bật. Bạn vui lòng kiểm tra lại");
            return false;
        }
        return true;
    }

    public static boolean requireRange(int value, int min, int max) {
        return value >= min && value <= max;
    }
}
