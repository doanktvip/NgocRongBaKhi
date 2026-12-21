package nro.systems.combine;

import nro.consts.ConstFont;
import nro.consts.ConstNpc;
import nro.consts.ConstOption;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.services.InventoryService;
import nro.services.Service;

/**
 * Tay doc lap Dong 1 (index 0) va Dong 2 (index 1) cua Sach Tuyet Ky.
 * Tru 1 luot tay (#108) va dua dung dong duoc chon ve #107 (Chua giam dinh).
 */
public class TaySach {

    public static final String RECIPE_SLOT_1 = "tay_sach_tuyet_ky_c1";
    public static final String RECIPE_SLOT_2 = "tay_sach_tuyet_ky_c2";

    public static void showInfoCombine(Player player) {
        showInfoCombineSlot(player, 0);
    }

    public static void showInfoCombine2(Player player) {
        showInfoCombineSlot(player, 1);
    }

    public static void taySach(Player player) {
        taySlot(player, 0);
    }

    public static void taySach2(Player player) {
        taySlot(player, 1);
    }

    private static void showInfoCombineSlot(Player player, int slotIndex) {
        if (player.combineNew.itemsCombine.size() != 1) {
            Service.gI().sendDialogMessage(player, "Cần 1 Sách Tuyệt Kỹ để tẩy.");
            return;
        }
        Item sach = player.combineNew.itemsCombine.get(0);
        boolean validType = sach != null && sach.isNotNullItem() && sach.template != null
                && (slotIndex == 0 ? (sach.isSachTuyetKy() || sach.isSachTuyetKy2()) : sach.isSachTuyetKy2());
        if (!validType) {
            String msg = slotIndex == 0
                    ? "Cần Sách Tuyệt Kỹ (C1 hoặc C2) để tẩy Dòng 1."
                    : "Cần Sách Tuyệt Kỹ Cấp 2 để tẩy Dòng 2.";
            Service.gI().sendDialogMessage(player, msg);
            return;
        }

        int washCount = sach.getOptionParam(ConstOption.SO_LAN_TAY);
        if (washCount <= 0) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Sách đã hết lượt tẩy (#108). Hãy chọn Thêm lượt tẩy sách.", "Đóng");
            return;
        }

        if (!isSlotAppraised(sach, slotIndex)) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Dòng " + (slotIndex + 1) + " đang chưa giám định, không cần tẩy.", "Đóng");
            return;
        }

        String recipeCode = slotIndex == 0 ? RECIPE_SLOT_1 : RECIPE_SLOT_2;
        long goldCost = CombineRecipeManager.getGoldCost(recipeCode, 1, 0L);
        int gemCost = CombineRecipeManager.getGemCost(recipeCode, 1, 0);
        int rubyCost = CombineRecipeManager.getRubyCost(recipeCode, 1, 0);

        StringBuilder text = new StringBuilder();
        text.append(ConstFont.BOLD_BLUE)
                .append("Tẩy Dòng ").append(slotIndex + 1).append(" của ").append(sach.template.name).append("?\n")
                .append("Còn ").append(washCount).append(" lượt tẩy (sẽ trừ 1 lượt)\n")
                .append("Dòng ").append(slotIndex + 1).append(" sẽ trở về Chưa giám định");
        if (goldCost > 0) {
            text.append("\nCần ").append(goldCost).append(" vàng");
        }
        if (gemCost > 0) {
            text.append("\nCần ").append(gemCost).append(" ngọc");
        }
        if (rubyCost > 0) {
            text.append("\nCần ").append(rubyCost).append(" hồng ngọc");
        }

        CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE,
                text.toString(), "Tẩy Dòng " + (slotIndex + 1), "Từ chối");
    }

    private static void taySlot(Player player, int slotIndex) {
        if (player.combineNew.itemsCombine.size() != 1) {
            return;
        }
        Item sach = player.combineNew.itemsCombine.get(0);
        boolean validType = sach != null && sach.isNotNullItem() && sach.template != null
                && (slotIndex == 0 ? (sach.isSachTuyetKy() || sach.isSachTuyetKy2()) : sach.isSachTuyetKy2());
        if (!validType) {
            return;
        }

        int washCount = sach.getOptionParam(ConstOption.SO_LAN_TAY);
        if (washCount <= 0 || !isSlotAppraised(sach, slotIndex)) {
            Service.gI().sendServerMessage(player, "Không thể thực hiện tẩy Dòng " + (slotIndex + 1));
            return;
        }

        String recipeCode = slotIndex == 0 ? RECIPE_SLOT_1 : RECIPE_SLOT_2;
        long goldCost = CombineRecipeManager.getGoldCost(recipeCode, 1, 0L);
        int gemCost = CombineRecipeManager.getGemCost(recipeCode, 1, 0);
        int rubyCost = CombineRecipeManager.getRubyCost(recipeCode, 1, 0);

        if (player.inventory.gold < goldCost || player.inventory.gem < gemCost || player.inventory.ruby < rubyCost) {
            Service.gI().sendThongBao(player, "Không đủ tài nguyên để tẩy sách.");
            return;
        }

        if (goldCost > 0) {
            player.inventory.gold -= goldCost;
        }
        if (gemCost > 0) {
            player.inventory.subGem(gemCost);
        }
        if (rubyCost > 0) {
            player.inventory.subRuby(rubyCost);
        }

        // Chi dua dung index 0 (dong 1) hoac index 1 (dong 2) ve #107
        sach.itemOptions.set(slotIndex, new Item.ItemOption(ConstOption.CHUA_GIAM_DINH, 0));
        sach.subOptionParam(ConstOption.SO_LAN_TAY, 1);

        CombineService.gI().sendEffectSuccessCombine(player);
        Service.gI().sendMoney(player);
        InventoryService.gI().sendItemBags(player);
        CombineService.gI().reOpenItemCombine(player);
    }

    private static boolean isSlotAppraised(Item sach, int slotIndex) {
        if (sach.itemOptions == null || sach.itemOptions.size() <= slotIndex) {
            return false;
        }
        Item.ItemOption io = sach.itemOptions.get(slotIndex);
        if (io == null || io.optionTemplate == null) {
            return false;
        }
        int id = io.optionTemplate.id;
        return id != ConstOption.CHUA_GIAM_DINH
                && id != ConstOption.SO_LAN_TAY
                && id != ConstOption.DO_BEN
                && id != ConstOption.YEU_CAU_SUC_MANH_TI
                && id != ConstOption.KHONG_THE_GIAO_DICH;
    }
}
