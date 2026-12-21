package nro.systems.combine;

import nro.consts.ConstNpc;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.services.InventoryService;
import nro.services.Service;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 */
public class DanhBongSaoPhaLe {

    private static final long DEFAULT_GOLD = 100_000_000L;
    private static final int DEFAULT_GEM = 0;
    private static final double DEFAULT_RATIO = 100.0;
    private static final int DEFAULT_SPL_QTY = 2;
    private static final int DEFAULT_DA_MAI_QTY = 1;

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần x2 Sao Pha Lê cấp 2 cùng màu và 1 đá mài", "Đóng");
            return;
        }

        Item saoPhaLe = null;
        Item daMai = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (CombineSystem.isSaoPhaLeCap2(item.template.id)) {
                saoPhaLe = item;
            } else if (item.template.id == CombineSystem.ITEM_DA_MAI) {
                daMai = item;
            }
        }

        if (saoPhaLe == null || daMai == null || saoPhaLe.quantity < DEFAULT_SPL_QTY) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần x2 Sao Pha Lê cấp 2 cùng màu (9 màu) và 1 đá mài", "Đóng");
            return;
        }

        long gold = CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_DANH_BONG_SPL, 1, DEFAULT_GOLD);
        int gem = CombineRecipeManager.getGemCost(CombineSystem.RECIPE_DANH_BONG_SPL, 1, DEFAULT_GEM);
        double ratio = CombineRecipeManager.getSuccessRateDouble(CombineSystem.RECIPE_DANH_BONG_SPL, 1, DEFAULT_RATIO);
        int daMaiQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_DANH_BONG_SPL, 1, CombineSystem.ITEM_DA_MAI, DEFAULT_DA_MAI_QTY);
        int daMaiFailQty = CombineRecipeManager.getMaterialFailQty(
                CombineSystem.RECIPE_DANH_BONG_SPL, 1, CombineSystem.ITEM_DA_MAI, daMaiQty);

        if (daMai.quantity < daMaiQty) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần " + daMaiQty + " đá mài", "Đóng");
            return;
        }

        player.combineNew.goldCombine = (int) Math.min(Integer.MAX_VALUE, gold);
        player.combineNew.gemCombine = gem;
        player.combineNew.ratioCombine = (float) ratio;

        String npcSay = "|2|Đánh bóng " + saoPhaLe.template.name + " lên Sao Pha Lê lấp lánh\n";
        npcSay += "|2|Tỉ lệ thành công: " + formatRate(ratio) + "%\n";
        npcSay += "|2|Cần " + daMaiQty + " đá mài\n";
        npcSay += "|2|Cần: " + Util.numberToMoney(player.combineNew.goldCombine) + " vàng\n";
        if (gem > 0) {
            npcSay += "|2|Cần: " + Util.numberToMoney(gem) + " ngọc\n";
        }
        npcSay += "|7|Thất bại -" + daMaiFailQty + " đá mài\n";

        if (player.inventory.gold < player.combineNew.goldCombine) {
            npcSay += "|7|Còn thiếu " + Util.powerToString(player.combineNew.goldCombine - player.inventory.gold) + " vàng\n";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else if (player.inventory.gem < gem) {
            npcSay += "|7|Còn thiếu " + (gem - player.inventory.gem) + " ngọc xanh\n";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else {
            String btn = "Đánh bóng\n" + Util.numberToMoney(player.combineNew.goldCombine) + " vàng";
            if (gem > 0) {
                btn += "\n" + Util.numberToMoney(gem) + " ngọc";
            }
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay, btn, "Từ chối");
        }
    }

    public static void danhBongSaoPhaLe(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            return;
        }
        if (InventoryService.gI().getCountEmptyBag(player) <= 0) {
            Service.gI().sendThongBao(player, "Hành trang cần ít nhất 1 chỗ trống");
            return;
        }

        Item saoPhaLe = null;
        Item daMai = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (CombineSystem.isSaoPhaLeCap2(item.template.id)) {
                saoPhaLe = item;
            } else if (item.template.id == CombineSystem.ITEM_DA_MAI) {
                daMai = item;
            }
        }
        if (saoPhaLe == null || daMai == null || saoPhaLe.quantity < DEFAULT_SPL_QTY) {
            return;
        }

        int targetId = CombineSystem.getSaoPhaLeLapLanhId(saoPhaLe.template.id);
        if (targetId <= 0) {
            Service.gI().sendThongBao(player, "Không tìm thấy Sao Pha Lê lấp lánh tương ứng");
            return;
        }

        int gold = (int) Math.min(Integer.MAX_VALUE,
                CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_DANH_BONG_SPL, 1, DEFAULT_GOLD));
        int gem = CombineRecipeManager.getGemCost(CombineSystem.RECIPE_DANH_BONG_SPL, 1, DEFAULT_GEM);
        double ratio = CombineRecipeManager.getSuccessRateDouble(CombineSystem.RECIPE_DANH_BONG_SPL, 1, DEFAULT_RATIO);
        int daMaiQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_DANH_BONG_SPL, 1, CombineSystem.ITEM_DA_MAI, DEFAULT_DA_MAI_QTY);
        int daMaiFailQty = CombineRecipeManager.getMaterialFailQty(
                CombineSystem.RECIPE_DANH_BONG_SPL, 1, CombineSystem.ITEM_DA_MAI, daMaiQty);

        if (daMai.quantity < daMaiQty) {
            Service.gI().sendThongBao(player, "Không đủ đá mài");
            return;
        }
        if (player.inventory.gold < gold) {
            Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện");
            return;
        }
        if (player.inventory.gem < gem) {
            Service.gI().sendThongBao(player, "Không đủ ngọc để thực hiện");
            return;
        }

        player.inventory.gold -= gold;
        player.inventory.gem -= gem;

        if (Util.isTrue((float) ratio, 100L)) {
            Item newItem = CombineSystem.createSaoPhaLeItem(targetId, 1, CombineSystem.RECIPE_DANH_BONG_SPL);
            InventoryService.gI().addItemBag(player, newItem);
            InventoryService.gI().subQuantityItemsBag(player, saoPhaLe, DEFAULT_SPL_QTY);
            InventoryService.gI().subQuantityItemsBag(player, daMai, daMaiQty);
            CombineService.gI().sendEffectSuccessCombine(player);
        } else {
            if (daMaiFailQty > 0) {
                InventoryService.gI().subQuantityItemsBag(player, daMai, daMaiFailQty);
            }
            CombineService.gI().sendEffectFailCombine(player);
        }

        InventoryService.gI().sendItemBags(player);
        Service.gI().sendMoney(player);
        CombineService.gI().reOpenItemCombine(player);
    }

    private static String formatRate(double rate) {
        if (rate == Math.rint(rate)) {
            return String.valueOf((int) rate);
        }
        return String.valueOf(rate);
    }
}
