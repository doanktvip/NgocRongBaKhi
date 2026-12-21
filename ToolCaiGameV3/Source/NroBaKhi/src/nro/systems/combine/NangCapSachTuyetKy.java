package nro.systems.combine;

import java.util.ArrayList;
import nro.consts.ConstFont;
import nro.consts.ConstNpc;
import nro.consts.ConstOption;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.Service;
import nro.utils.Util;

/**
 * Nang cap Sach Tuyet Ky Cap 1 -> Cap 2 (1044->1278, 1211->1279, 1212->1280).
 * Giu nguyen dong 1 (index 0), chen them #107 vao dong 2 (index 1), giu nguyen #108 va #46.
 */
public class NangCapSachTuyetKy {

    public static final String RECIPE_CODE = "nang_cap_sach_tuyet_ky_c2";

    private static final int KIM_BAM_GIAY_ID = 1285;
    private static final int DEFAULT_REQUIRED_KIM = 10;
    private static final int DEFAULT_FAIL_KIM = 10;
    private static final double DEFAULT_SUCCESS_RATE = 10.0;

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            Service.gI().sendDialogMessage(player, "Cần Sách Tuyệt Kỹ 1 và Kìm bấm giấy.");
            return;
        }

        Item sachTuyetKy = null;
        Item kimBamGiay = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (item == null || !item.isNotNullItem() || item.template == null) {
                continue;
            }
            if (item.isSachTuyetKy()) {
                sachTuyetKy = item;
            } else if (item.template.id == KIM_BAM_GIAY_ID) {
                kimBamGiay = item;
            }
        }

        if (sachTuyetKy == null || kimBamGiay == null) {
            Service.gI().sendDialogMessage(player, "Cần Sách Tuyệt Kỹ 1 và Kìm bấm giấy.");
            return;
        }

        int requiredKim = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, KIM_BAM_GIAY_ID, DEFAULT_REQUIRED_KIM);
        int failKim = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, KIM_BAM_GIAY_ID, DEFAULT_FAIL_KIM);
        double successRate = CombineRecipeManager.getSuccessRateDouble(RECIPE_CODE, 1, DEFAULT_SUCCESS_RATE);

        String statusColor = kimBamGiay.quantity >= requiredKim ? ConstFont.BOLD_BLUE : ConstFont.BOLD_RED;
        String message = String.format(
                "%sNâng cấp Sách Tuyệt Kỹ lên Cấp 2\n%sCần %d Kìm bấm giấy\n%sTỉ lệ thành công: %s%%\n%sThất bại mất %d Kìm bấm giấy, giữ nguyên Sách Cấp 1",
                ConstFont.BOLD_BLUE, statusColor, requiredKim,
                ConstFont.BOLD_BLUE, formatRate(successRate),
                ConstFont.BOLD_RED, failKim
        );

        if (kimBamGiay.quantity < requiredKim) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, message,
                    String.format("Còn thiếu\n%d Kìm bấm giấy", requiredKim - kimBamGiay.quantity));
            return;
        }

        CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, message,
                "Nâng cấp", "Từ chối");
    }

    public static void nangCapSachTuyetKy(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            return;
        }

        Item sachTuyetKy = null;
        Item kimBamGiay = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (item == null || !item.isNotNullItem() || item.template == null) {
                continue;
            }
            if (item.isSachTuyetKy()) {
                sachTuyetKy = item;
            } else if (item.template.id == KIM_BAM_GIAY_ID) {
                kimBamGiay = item;
            }
        }
        if (sachTuyetKy == null || kimBamGiay == null) {
            return;
        }

        int requiredKim = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, KIM_BAM_GIAY_ID, DEFAULT_REQUIRED_KIM);
        int failKim = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, KIM_BAM_GIAY_ID, DEFAULT_FAIL_KIM);
        double successRate = CombineRecipeManager.getSuccessRateDouble(RECIPE_CODE, 1, DEFAULT_SUCCESS_RATE);
        if (kimBamGiay.quantity < requiredKim) {
            return;
        }

        if (Util.isTrue((float) successRate, 100L)) {
            int nextId = switch (sachTuyetKy.template.id) {
                case 1044 -> 1278;
                case 1211 -> 1279;
                case 1212 -> 1280;
                default -> -1;
            };
            if (nextId > 0) {
                sachTuyetKy.template = ItemService.gI().getTemplate(nextId);
                if (sachTuyetKy.itemOptions == null) {
                    sachTuyetKy.itemOptions = new ArrayList<>();
                }
                // Giu nguyen dong 1 (index 0), chen #107 vao dung index 1 (dong 2), giu nguyen #108/#46
                if (sachTuyetKy.itemOptions.isEmpty()) {
                    sachTuyetKy.itemOptions.add(new Item.ItemOption(ConstOption.CHUA_GIAM_DINH, 0));
                    sachTuyetKy.itemOptions.add(new Item.ItemOption(ConstOption.CHUA_GIAM_DINH, 0));
                } else {
                    sachTuyetKy.itemOptions.add(1, new Item.ItemOption(ConstOption.CHUA_GIAM_DINH, 0));
                }
            }
            InventoryService.gI().subQuantityItemsBag(player, kimBamGiay, requiredKim);
            CombineService.gI().sendEffectSuccessCombine(player);
        } else {
            if (failKim > 0) {
                InventoryService.gI().subQuantityItemsBag(player, kimBamGiay, failKim);
            }
            CombineService.gI().sendEffectFailCombine(player);
        }

        InventoryService.gI().sendItemBags(player);
        CombineService.gI().reOpenItemCombine(player);
    }

    private static String formatRate(double rate) {
        return rate == Math.rint(rate) ? String.valueOf((int) rate) : String.valueOf(rate);
    }
}
