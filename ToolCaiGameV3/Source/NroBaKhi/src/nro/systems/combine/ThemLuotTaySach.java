package nro.systems.combine;

import nro.consts.ConstFont;
import nro.consts.ConstNpc;
import nro.consts.ConstOption;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.services.InventoryService;
import nro.services.Service;
import nro.utils.Util;

/**
 * Them luot tay (#108) cho Sach Tuyet Ky C1/C2 (toi da 5).
 * Mac dinh: 99 Trang sach cu (1281) + 100 Hong Ngoc -> +1 luot tay.
 */
public class ThemLuotTaySach {

    public static final String RECIPE_CODE = "them_luot_tay_sach";

    private static final int TRANG_SACH_CU_ID = 1281;
    private static final int DEFAULT_REQUIRED_TRANG = 99;
    private static final int DEFAULT_RUBY_COST = 100;
    private static final int DEFAULT_MAX_WASH = 5;
    private static final int DEFAULT_ADD_WASH = 1;

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            Service.gI().sendDialogMessage(player, "Cần 1 Sách Tuyệt Kỹ và Trang sách cũ.");
            return;
        }

        Item sach = null;
        Item trangSach = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (item == null || !item.isNotNullItem() || item.template == null) {
                continue;
            }
            if (item.isSachTuyetKy() || item.isSachTuyetKy2()) {
                sach = item;
            } else if (item.template.id == TRANG_SACH_CU_ID) {
                trangSach = item;
            }
        }

        if (sach == null || trangSach == null) {
            Service.gI().sendDialogMessage(player, "Cần 1 Sách Tuyệt Kỹ và Trang sách cũ (1281).");
            return;
        }

        int maxWash = CombineRecipeManager.getExtraInt(RECIPE_CODE, "max_wash_count", DEFAULT_MAX_WASH);
        int addWash = Math.max(1, CombineRecipeManager.getExtraInt(RECIPE_CODE, "add_wash_count", DEFAULT_ADD_WASH));
        int currentWash = sach.getOptionParam(ConstOption.SO_LAN_TAY);
        if (currentWash >= maxWash) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Sách đã đạt tối đa " + maxWash + " lượt tẩy.", "Đóng");
            return;
        }

        int reqTrang = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, TRANG_SACH_CU_ID, DEFAULT_REQUIRED_TRANG);
        int rubyCost = CombineRecipeManager.getRubyCost(RECIPE_CODE, 1, DEFAULT_RUBY_COST);
        long goldCost = CombineRecipeManager.getGoldCost(RECIPE_CODE, 1, 0L);
        int gemCost = CombineRecipeManager.getGemCost(RECIPE_CODE, 1, 0);

        StringBuilder text = new StringBuilder();
        text.append(ConstFont.BOLD_GREEN).append("Thêm lượt tẩy cho ").append(sach.template.name).append("\n")
                .append(ConstFont.BOLD_BLUE).append("Lượt tẩy hiện tại: ").append(currentWash).append("/").append(maxWash)
                .append(" (+").append(addWash).append(")\n")
                .append(trangSach.quantity >= reqTrang ? ConstFont.BOLD_BLUE : ConstFont.BOLD_RED)
                .append("Trang sách cũ: ").append(trangSach.quantity).append("/").append(reqTrang).append("\n")
                .append(player.inventory.ruby >= rubyCost ? ConstFont.BOLD_BLUE : ConstFont.BOLD_RED)
                .append("Cần ").append(Util.numberToMoney(rubyCost)).append(" Hồng Ngọc");
        if (goldCost > 0) {
            text.append("\nCần ").append(Util.numberToMoney(goldCost)).append(" vàng");
        }
        if (gemCost > 0) {
            text.append("\nCần ").append(Util.numberToMoney(gemCost)).append(" ngọc");
        }

        if (trangSach.quantity < reqTrang) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, text.toString(),
                    "Còn thiếu\n" + (reqTrang - trangSach.quantity) + " Trang sách cũ");
            return;
        }
        if (player.inventory.ruby < rubyCost) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, text.toString(),
                    "Còn thiếu\n" + (rubyCost - player.inventory.ruby) + " Hồng Ngọc");
            return;
        }
        if (player.inventory.gold < goldCost || player.inventory.gem < gemCost) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, text.toString(), "Đóng");
            return;
        }

        CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, text.toString(),
                "Thêm lượt tẩy", "Từ chối");
    }

    public static void themLuotTay(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            return;
        }

        Item sach = null;
        Item trangSach = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (item == null || !item.isNotNullItem() || item.template == null) {
                continue;
            }
            if (item.isSachTuyetKy() || item.isSachTuyetKy2()) {
                sach = item;
            } else if (item.template.id == TRANG_SACH_CU_ID) {
                trangSach = item;
            }
        }
        if (sach == null || trangSach == null) {
            return;
        }

        int maxWash = CombineRecipeManager.getExtraInt(RECIPE_CODE, "max_wash_count", DEFAULT_MAX_WASH);
        int addWash = Math.max(1, CombineRecipeManager.getExtraInt(RECIPE_CODE, "add_wash_count", DEFAULT_ADD_WASH));
        int currentWash = sach.getOptionParam(ConstOption.SO_LAN_TAY);
        if (currentWash >= maxWash) {
            Service.gI().sendThongBao(player, "Sách đã đạt tối đa " + maxWash + " lượt tẩy.");
            return;
        }

        int reqTrang = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, TRANG_SACH_CU_ID, DEFAULT_REQUIRED_TRANG);
        int rubyCost = CombineRecipeManager.getRubyCost(RECIPE_CODE, 1, DEFAULT_RUBY_COST);
        long goldCost = CombineRecipeManager.getGoldCost(RECIPE_CODE, 1, 0L);
        int gemCost = CombineRecipeManager.getGemCost(RECIPE_CODE, 1, 0);

        if (trangSach.quantity < reqTrang) {
            Service.gI().sendThongBao(player, "Không đủ Trang sách cũ.");
            return;
        }
        if (player.inventory.ruby < rubyCost) {
            Service.gI().sendThongBao(player, "Không đủ Hồng Ngọc.");
            return;
        }
        if (player.inventory.gold < goldCost || player.inventory.gem < gemCost) {
            Service.gI().sendThongBao(player, "Không đủ vàng hoặc ngọc.");
            return;
        }

        player.inventory.subRuby(rubyCost);
        if (goldCost > 0) {
            player.inventory.gold -= goldCost;
        }
        if (gemCost > 0) {
            player.inventory.subGem(gemCost);
        }

        int newWash = Math.min(maxWash, currentWash + addWash);
        boolean updated = false;
        if (sach.itemOptions != null) {
            for (Item.ItemOption io : sach.itemOptions) {
                if (io != null && io.optionTemplate != null && io.optionTemplate.id == ConstOption.SO_LAN_TAY) {
                    io.param = newWash;
                    updated = true;
                    break;
                }
            }
        }
        if (!updated && sach.itemOptions != null) {
            sach.itemOptions.add(new Item.ItemOption(ConstOption.SO_LAN_TAY, newWash));
        }

        InventoryService.gI().subQuantityItemsBag(player, trangSach, reqTrang);
        CombineService.gI().sendEffectSuccessCombine(player);
        Service.gI().sendMoney(player);
        InventoryService.gI().sendItemBags(player);
        CombineService.gI().reOpenItemCombine(player);
    }
}
