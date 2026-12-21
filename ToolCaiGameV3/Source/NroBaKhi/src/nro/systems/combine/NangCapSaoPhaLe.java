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
public class NangCapSaoPhaLe {

    private static final long DEFAULT_GOLD = 200_000_000L;
    private static final int DEFAULT_GEM = 10;
    private static final double DEFAULT_RATIO = 50.0;
    private static final int DEFAULT_HEMATITE_QTY = 1;

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 Sao Pha Lê cấp 1 và 1 đá Hematite", "Đóng");
            return;
        }

        Item saoPhaLe = null;
        Item hematite = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (CombineSystem.isSaoPhaLeCap1(item.template.id)) {
                saoPhaLe = item;
            } else if (item.template.id == CombineSystem.ITEM_HEMATITE) {
                hematite = item;
            }
        }

        if (saoPhaLe == null || hematite == null) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 Sao Pha Lê cấp 1 (9 màu) và 1 đá Hematite", "Đóng");
            return;
        }

        long gold = CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_NANG_CAP_SPL, 1, DEFAULT_GOLD);
        int gem = CombineRecipeManager.getGemCost(CombineSystem.RECIPE_NANG_CAP_SPL, 1, DEFAULT_GEM);
        double ratio = CombineRecipeManager.getSuccessRateDouble(CombineSystem.RECIPE_NANG_CAP_SPL, 1, DEFAULT_RATIO);
        int hematiteQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_NANG_CAP_SPL, 1, CombineSystem.ITEM_HEMATITE, DEFAULT_HEMATITE_QTY);
        int hematiteFailQty = CombineRecipeManager.getMaterialFailQty(
                CombineSystem.RECIPE_NANG_CAP_SPL, 1, CombineSystem.ITEM_HEMATITE, hematiteQty);

        if (hematite.quantity < hematiteQty) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần " + hematiteQty + " đá Hematite", "Đóng");
            return;
        }

        player.combineNew.goldCombine = (int) Math.min(Integer.MAX_VALUE, gold);
        player.combineNew.gemCombine = gem;
        player.combineNew.ratioCombine = (float) ratio;

        String npcSay = "|2|Nâng cấp " + saoPhaLe.template.name + " lên cấp 2\n";
        npcSay += "|2|Tỉ lệ thành công: " + formatRate(ratio) + "%\n";
        npcSay += "|2|Cần " + hematiteQty + " đá Hematite\n";
        npcSay += "|2|Cần: " + Util.numberToMoney(player.combineNew.gemCombine) + " ngọc\n";
        npcSay += "|2|Cần: " + Util.numberToMoney(player.combineNew.goldCombine) + " vàng\n";
        npcSay += "|7|Thất bại -" + hematiteFailQty + " đá Hematite\n";

        if (player.inventory.getGem() < player.combineNew.gemCombine) {
            npcSay += "|7|Còn thiếu " + (player.combineNew.gemCombine - player.inventory.gem) + " ngọc xanh\n";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else if (player.inventory.gold < player.combineNew.goldCombine) {
            npcSay += "|7|Còn thiếu " + Util.powerToString(player.combineNew.goldCombine - player.inventory.gold) + " vàng\n";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay,
                    "Nâng cấp\n" + Util.numberToMoney(player.combineNew.goldCombine) + " vàng\n"
                    + Util.numberToMoney(player.combineNew.gemCombine) + " ngọc\n", "Từ chối");
        }
    }

    public static void nangCapSaoPhaLe(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            return;
        }
        if (InventoryService.gI().getCountEmptyBag(player) <= 0) {
            Service.gI().sendThongBao(player, "Hành trang cần ít nhất 1 chỗ trống");
            return;
        }

        Item saoPhaLe = null;
        Item hematite = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (CombineSystem.isSaoPhaLeCap1(item.template.id)) {
                saoPhaLe = item;
            } else if (item.template.id == CombineSystem.ITEM_HEMATITE) {
                hematite = item;
            }
        }
        if (saoPhaLe == null || hematite == null) {
            return;
        }

        int targetId = CombineSystem.getSaoPhaLeCap2Id(saoPhaLe.template.id);
        if (targetId <= 0) {
            Service.gI().sendThongBao(player, "Không tìm thấy Sao Pha Lê cấp 2 tương ứng");
            return;
        }

        int gold = (int) Math.min(Integer.MAX_VALUE,
                CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_NANG_CAP_SPL, 1, DEFAULT_GOLD));
        int gem = CombineRecipeManager.getGemCost(CombineSystem.RECIPE_NANG_CAP_SPL, 1, DEFAULT_GEM);
        double ratio = CombineRecipeManager.getSuccessRateDouble(CombineSystem.RECIPE_NANG_CAP_SPL, 1, DEFAULT_RATIO);
        int hematiteQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_NANG_CAP_SPL, 1, CombineSystem.ITEM_HEMATITE, DEFAULT_HEMATITE_QTY);
        int hematiteFailQty = CombineRecipeManager.getMaterialFailQty(
                CombineSystem.RECIPE_NANG_CAP_SPL, 1, CombineSystem.ITEM_HEMATITE, hematiteQty);

        if (hematite.quantity < hematiteQty) {
            Service.gI().sendThongBao(player, "Không đủ đá Hematite");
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
            Item newItem = CombineSystem.createSaoPhaLeItem(targetId, 1, CombineSystem.RECIPE_NANG_CAP_SPL);
            InventoryService.gI().addItemBag(player, newItem);
            InventoryService.gI().subQuantityItemsBag(player, saoPhaLe, 1);
            InventoryService.gI().subQuantityItemsBag(player, hematite, hematiteQty);
            CombineService.gI().sendEffectSuccessCombine(player);
        } else {
            if (hematiteFailQty > 0) {
                InventoryService.gI().subQuantityItemsBag(player, hematite, hematiteFailQty);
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
