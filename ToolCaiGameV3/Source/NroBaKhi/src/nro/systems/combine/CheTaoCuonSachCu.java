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
 * Che tao Cuon sach cu (1283) tu Trang sach cu (1281) va Bia sach (1282).
 */
public class CheTaoCuonSachCu {

    public static final String RECIPE_CODE = "che_tao_cuon_sach_cu";

    private static final int TRANG_SACH_CU_ID = 1281;
    private static final int BIA_SACH_ID = 1282;
    private static final int CUON_SACH_CU_ID = 1283;
    private static final int DEFAULT_REQUIRED_TRANG = 999;
    private static final int DEFAULT_REQUIRED_BIA = 1;
    private static final double DEFAULT_SUCCESS_RATE = 100.0;
    private static final int DEFAULT_TRANG_LOSS_ON_FAIL = 0;

    public static void showCombine(Player player) {
        int requiredTrang = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, TRANG_SACH_CU_ID, DEFAULT_REQUIRED_TRANG);
        int requiredBia = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, BIA_SACH_ID, DEFAULT_REQUIRED_BIA);
        double successRate = CombineRecipeManager.getSuccessRateDouble(RECIPE_CODE, 1, DEFAULT_SUCCESS_RATE);
        int lossTrangOnFail = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, TRANG_SACH_CU_ID, DEFAULT_TRANG_LOSS_ON_FAIL);
        int lossBiaOnFail = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, BIA_SACH_ID, 0);

        int quantityTrangSachCu = getItemQuantity(player, TRANG_SACH_CU_ID);
        int quantityBiaSach = getItemQuantity(player, BIA_SACH_ID);
        boolean canCombine = quantityTrangSachCu >= requiredTrang && quantityBiaSach >= requiredBia;

        StringBuilder text = new StringBuilder()
                .append(ConstFont.BOLD_GREEN).append("Chế tạo Cuốn sách cũ\n")
                .append(formatRequirement("Trang sách cũ", quantityTrangSachCu, requiredTrang))
                .append(formatRequirement("Bìa sách", quantityBiaSach, requiredBia))
                .append(canCombine ? ConstFont.BOLD_BLUE : ConstFont.BOLD_RED)
                .append("Tỉ lệ thành công: ").append(formatRate(successRate)).append("%\n");

        if (successRate < 100.0 && (lossTrangOnFail > 0 || lossBiaOnFail > 0)) {
            text.append(ConstFont.BOLD_RED)
                    .append("Thất bại mất ")
                    .append(lossTrangOnFail).append(" trang sách và ")
                    .append(lossBiaOnFail).append(" bìa sách");
        }

        int menuType = canCombine ? ConstNpc.DONG_THANH_SACH_CU : ConstNpc.IGNORE_MENU;
        CombineService.gI().baHatMit.createOtherMenu(player, menuType, text.toString(), "Đồng ý", "Từ chối");
    }

    public static void cheTaoCuonSachCu(Player player) {
        if (!hasSufficientSpace(player)) {
            Service.gI().sendThongBao(player, "Cần 1 ô trống trong hành trang.");
            return;
        }

        int requiredTrang = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, TRANG_SACH_CU_ID, DEFAULT_REQUIRED_TRANG);
        int requiredBia = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, BIA_SACH_ID, DEFAULT_REQUIRED_BIA);
        double successRate = CombineRecipeManager.getSuccessRateDouble(RECIPE_CODE, 1, DEFAULT_SUCCESS_RATE);
        int lossTrangOnFail = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, TRANG_SACH_CU_ID, DEFAULT_TRANG_LOSS_ON_FAIL);
        int lossBiaOnFail = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, BIA_SACH_ID, 0);

        Item trangSachCu = InventoryService.gI().findItemBag(player, TRANG_SACH_CU_ID);
        Item biaSach = InventoryService.gI().findItemBag(player, BIA_SACH_ID);

        if (trangSachCu == null || biaSach == null
                || trangSachCu.quantity < requiredTrang
                || biaSach.quantity < requiredBia) {
            return;
        }

        CombineService.gI().sendAddItemCombine(player, ConstNpc.BA_HAT_MIT, trangSachCu, biaSach);

        if (Util.isTrue((float) successRate, 100L)) {
            processSuccess(player, trangSachCu, biaSach, requiredTrang, requiredBia);
        } else {
            processFailure(player, trangSachCu, biaSach, lossTrangOnFail, lossBiaOnFail);
        }
    }

    private static int getItemQuantity(Player player, int itemId) {
        Item item = InventoryService.gI().findItemBag(player, itemId);
        return item != null ? item.quantity : 0;
    }

    private static String formatRequirement(String itemName, int currentQuantity, int requiredQuantity) {
        String color = currentQuantity >= requiredQuantity ? ConstFont.BOLD_BLUE : ConstFont.BOLD_RED;
        return String.format("%s%s %d/%d\n", color, itemName, currentQuantity, requiredQuantity);
    }

    private static String formatRate(double rate) {
        return rate == Math.rint(rate) ? String.valueOf((int) rate) : String.valueOf(rate);
    }

    private static boolean hasSufficientSpace(Player player) {
        return InventoryService.gI().getCountEmptyBag(player) > 0
                || InventoryService.gI().findItemBag(player, CUON_SACH_CU_ID) != null;
    }

    private static void processSuccess(Player player, Item trangSachCu, Item biaSach, int requiredTrang, int requiredBia) {
        InventoryService.gI().subQuantityItemsBag(player, trangSachCu, requiredTrang);
        InventoryService.gI().subQuantityItemsBag(player, biaSach, requiredBia);

        Item cuonSachCu = ItemService.gI().createNewItem((short) CUON_SACH_CU_ID);
        if (cuonSachCu.itemOptions == null) {
            cuonSachCu.itemOptions = new ArrayList<>();
        }
        cuonSachCu.itemOptions.add(new Item.ItemOption(ConstOption.KHONG_THE_GIAO_DICH, 0));
        InventoryService.gI().addItemBag(player, cuonSachCu);
        InventoryService.gI().sendItemBags(player);

        CombineService.gI().sendEffSuccessVip(player, cuonSachCu.template.iconID);
        Util.setTimeout(() -> {
            Service.gI().sendServerMessage(player, "Bạn nhận được " + cuonSachCu.template.name);
            CombineService.gI().baHatMit.npcChat(player, "Chúc mừng con nhé");
        }, 2000);
    }

    private static void processFailure(Player player, Item trangSachCu, Item biaSach, int lossTrang, int lossBia) {
        if (lossTrang > 0) {
            InventoryService.gI().subQuantityItemsBag(player, trangSachCu, lossTrang);
        }
        if (lossBia > 0) {
            InventoryService.gI().subQuantityItemsBag(player, biaSach, lossBia);
        }
        InventoryService.gI().sendItemBags(player);

        CombineService.gI().sendEffFailVip(player);
        Util.setTimeout(() -> CombineService.gI().baHatMit.npcChat(player,
                "Chúc con may mắn lần sau, đừng buồn con nhé"), 2000);
    }
}
