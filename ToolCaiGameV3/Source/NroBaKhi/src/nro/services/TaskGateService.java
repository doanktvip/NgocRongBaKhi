package nro.services;

import nro.consts.ConstMob;
import nro.consts.ConstNpc;
import nro.consts.ConstTask;
import nro.models.player.Player;
import nro.models.task.SubTaskMain;
import nro.models.task.TaskMain;

/**
 * Cổng kiểm tra duy nhất cho toàn bộ điều kiện mở khoá / hiển thị theo nhiệm vụ chính.
 *
 * Mọi class gameplay (ChangeMapService, ClanService, Calick, Cui, NpcManager, Zone,
 * Mob, TauPayPay, PlayerAppearanceService, Player, Controller) CHỈ gọi các hàm ngữ nghĩa
 * ở đây — KHÔNG import ConstTask và KHÔNG tự so sánh TASK_X_Y.
 *
 * Khi cần đổi mốc nhiệm vụ cho map, NPC hay tính năng, chỉ sửa tại duy nhất file này.
 */
public final class TaskGateService {

    private TaskGateService() {
    }

    // ==================== HELPER NỘI BỘ ====================

    private static TaskMain currentTask(Player player) {
        if (player == null || player.playerTask == null) {
            return null;
        }
        return player.playerTask.taskMain;
    }

    private static int currentTaskId(Player player) {
        TaskMain tm = currentTask(player);
        return tm != null ? tm.id : -1;
    }

    private static int currentStep(Player player) {
        TaskMain tm = currentTask(player);
        return tm != null ? tm.index : -1;
    }

    private static boolean isAtOrAfter(Player player, int taskId) {
        return currentTaskId(player) >= taskId;
    }

    private static boolean isExactly(Player player, int taskId, int step) {
        return currentTaskId(player) == taskId && currentStep(player) == step;
    }

    // ==================== KHOÁ MAP (ChangeMapService) ====================

    public static boolean canEnterMap(Player player, int mapId) {
        return switch (mapId) {
            case 8, 15 -> isAtOrAfter(player, ConstTask.MAIN_01_TRAIN);            // Đồi nấm tím, Đồi hoang
            case 43, 44 -> isAtOrAfter(player, ConstTask.MAIN_02_FOOD);            // Vách Moori, Vách Kakarot
            case 9, 16 -> isAtOrAfter(player, ConstTask.MAIN_03_METEOR);           // Thị trấn Moori, Làng Plane
            case 25, 26 -> isAtOrAfter(player, ConstTask.MAIN_04_CHALLENGE);       // Trạm tàu vũ trụ Namec/Xayda
            case 11, 17 -> isAtOrAfter(player, ConstTask.MAIN_07_KARIN_TAUPAYPAY); // Thung lũng Maima, Rừng nguyên sinh
            case 35, 36 -> isAtOrAfter(player, ConstTask.MAIN_13_CLAN_FIRST);      // Rừng cọ, Rừng đá
            case 34, 38 -> isAtOrAfter(player, ConstTask.MAIN_15_CLAN_SECOND);     // Đông nam Guru, Bờ vực đen
            case 10, 19 -> isAtOrAfter(player, ConstTask.MAIN_16_TURTLE);          // Thung lũng Namec, Thành phố Vegeta
            case 64, 65 -> isAtOrAfter(player, ConstTask.MAIN_18_SUPER_DIVINE_WATER); // Núi dây leo, Núi cây quỷ
            case 76, 77, 83, 79 -> isAtOrAfter(player, ConstTask.MAIN_21_FIDE_HENCHMEN); // Núi đá, Rừng đá, Hang/Núi khỉ
            case 80 -> isAtOrAfter(player, ConstTask.MAIN_22_FIDE_MINIONS);        // Núi khỉ vàng
            case 94, 96 -> isAtOrAfter(player, ConstTask.MAIN_23_GINYU_FORCE);     // Đảo Balê, Cao nguyên
            case 99, 100 -> isAtOrAfter(player, ConstTask.MAIN_24_FIDE_BOSS);      // Thung lũng phía bắc, Thị trấn Ginder
            case 103 -> isAtOrAfter(player, ConstTask.MAIN_32_CELL_GAMES);         // Võ đài Xên
            case 109, 110 -> isAtOrAfter(player, ConstTask.MAIN_34_COLD_SWEEP);    // Rừng băng, Hang băng
            case 154 -> isAtOrAfter(player, ConstTask.MAIN_41_BILL_PLANET);        // Hành tinh Bill
            default -> true;
        };
    }

    // ==================== BANG HỘI & TƯƠNG LAI ====================

    public static boolean canJoinClan(Player player) {
        return isAtOrAfter(player, ConstTask.MAIN_12_CLAN_JOIN);
    }

    public static boolean canTravelFuture(Player player) {
        return isAtOrAfter(player, ConstTask.MAIN_26_FUTURE_TRUNKS);
    }

    // ==================== NPC & HIỂN THỊ ====================

    public static boolean canSeeNpc(Player player, int npcTempId) {
        if (npcTempId == ConstNpc.CALICK) {
            return isAtOrAfter(player, ConstTask.MAIN_26_FUTURE_TRUNKS);
        }
        return true;
    }

    public static boolean canSeeGroundItem(Player player, int itemTemplateId) {
        if (itemTemplateId == 78) {
            // Đứa bé chỉ hiện đúng bước tìm/bế đứa bé
            return isExactly(player, ConstTask.MAIN_03_METEOR, 1);
        }
        if (itemTemplateId == 74) {
            // Vật phẩm nhiệm vụ sao băng từ MAIN_03 trở đi
            return isAtOrAfter(player, ConstTask.MAIN_03_METEOR);
        }
        return true;
    }

    public static boolean isCarryingBaby(Player player) {
        return isExactly(player, ConstTask.MAIN_03_METEOR, 2);
    }

    // ==================== BOSS & MENU NHIỆM VỤ ====================

    public static boolean canDealFullDamageToTauPayPay(Player player) {
        return currentTaskId(player) == ConstTask.MAIN_07_KARIN_TAUPAYPAY;
    }

    /**
     * Trả về bước tìm boss Nappa cho menu NPC Cui:
     * 0 = Kuku, 1 = Mập Đầu Đinh, 2 = Rambo, -1 = không thuộc bước tìm boss.
     */
    public static int getNappaBossMenuStep(Player player) {
        if (currentTaskId(player) != ConstTask.MAIN_21_FIDE_HENCHMEN) {
            return -1;
        }
        int step = currentStep(player);
        return (step >= 0 && step <= 2) ? step : -1;
    }

    // ==================== RƠI VẬT PHẨM NHIỆM VỤ (Mob.java) ====================

    /**
     * Xác định vật phẩm nhiệm vụ cần rơi khi người chơi hạ gục quái.
     * Trả về -1 nếu không cần rơi.
     * Ưu tiên đọc từ dữ liệu bước hiện tại (by_planet.item_id) nếu là COLLECT_ITEM.
     */
    public static int getMobQuestDropItemId(Player player, int mobTempId) {
        SubTaskMain sub = MainTaskEngine.getCurrentSubTask(player);
        if (sub == null) {
            return -1;
        }
        int taskId = currentTaskId(player);

        // Nếu DB mới khai báo COLLECT_ITEM và có item_id trong by_planet -> dùng trực tiếp
        if ("COLLECT_ITEM".equals(sub.objectiveType)) {
            int itemId = sub.resolveIntParam("item_id", player.gender, -1);
            if (itemId == 73 && (mobTempId == ConstMob.LON_LOI || mobTempId == ConstMob.QUY_DAT)) {
                return 73; // Đùi gà (T2.0)
            }
            if (itemId == 20 && (mobTempId == ConstMob.QUY_BAY_ME || mobTempId == ConstMob.PHI_LONG_ME
                    || (player.gender == 0 && mobTempId == 11)
                    || (player.gender == 1 && mobTempId == 12)
                    || (player.gender == 2 && mobTempId == 10))) {
                return 20; // Ngọc rồng 7 sao
            }
            return -1;
        }

        // Trường hợp nhiệm vụ tìm ngọc ở bước đánh quái đặc biệt
        if (taskId == ConstTask.MAIN_06_DRAGONBALL_7 || taskId == ConstTask.MAIN_08_PILAF) {
            if (mobTempId == ConstMob.QUY_BAY_ME || mobTempId == ConstMob.PHI_LONG_ME) {
                return 20;
            }
        }
        return -1;
    }

    // ==================== TÂN THỦ (Player.java, Controller.java) ====================

    public static boolean shouldShowLoginTutorial(Player player) {
        return isExactly(player, ConstTask.MAIN_00_FIRST, 0);
    }

    public static void handleHomeArrival(Player player) {
        if (player == null || !player.isPl() || player.zone == null || player.zone.map == null) {
            return;
        }
        if (player.zone.map.mapId == player.gender + 21
                && (isExactly(player, ConstTask.MAIN_00_FIRST, 0)
                        || isExactly(player, ConstTask.MAIN_00_FIRST, 1))) {
            player.playerTask.taskMain.index = 2;
            TaskService.gI().sendTaskMain(player);
        }
    }
}