package nro.systems.combine;

import nro.consts.ConstNpc;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.services.InventoryService;
import nro.services.Service;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 */
public class CuongHoaLoSaoPhaLe {

    private static final long DEFAULT_COST = 500_000_000L;
    private static final int DEFAULT_GEM = 0;
    private static final double DEFAULT_RATIO = 50.0;
    private static final int DEFAULT_MAT_QTY = 1;

    public static void showInfoCombine(Player player) {
        if (InventoryService.gI().getCountEmptyBag(player) <= 0) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Hành trang cần ít nhất 1 chỗ trống", "Đóng");
            return;
        }
        if (player.combineNew.itemsCombine.size() != 3) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần bỏ đủ trang bị, Đá Hematite và Dùi đục", "Đóng");
            return;
        }

        Item item = null;
        Item hematite = null;
        Item duiDuc = null;
        for (Item i : player.combineNew.itemsCombine) {
            if (CombineSystem.isTrangBiPhaLeHoa(i)) {
                item = i;
            } else if (i.template.id == CombineSystem.ITEM_HEMATITE) {
                hematite = i;
            } else if (i.template.id == CombineSystem.ITEM_DUI_DUC) {
                duiDuc = i;
            }
        }

        if (item == null || hematite == null || duiDuc == null) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 trang bị có từ 7 lỗ sao, Đá Hematite và Dùi đục", "Đóng");
            return;
        }

        int starEmpty = 0;
        ItemOption opt228 = null;
        for (ItemOption io : item.itemOptions) {
            if (io.optionTemplate.id == CombineSystem.OPTION_LO_SAO_PHA_LE) {
                starEmpty = io.param;
            } else if (io.optionTemplate.id == CombineSystem.OPTION_CUONG_HOA_LO) {
                opt228 = io;
            }
        }

        if (starEmpty < 7) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Trang bị phải có ít nhất 7 lỗ sao pha lê mới có thể cường hóa!", "Đóng");
            return;
        }

        int nextSlot;
        int tier;
        if (opt228 == null || opt228.param < 8) {
            nextSlot = 8;
            tier = 1;
        } else if (opt228.param == 8) {
            nextSlot = 9;
            tier = 2;
        } else {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Trang bị đã cường hóa tối đa lỗ thứ 9!", "Đóng");
            return;
        }

        long cost = CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_CUONG_HOA_LO, tier, DEFAULT_COST);
        int gemCost = CombineRecipeManager.getGemCost(CombineSystem.RECIPE_CUONG_HOA_LO, tier, DEFAULT_GEM);
        double ratio = CombineRecipeManager.getSuccessRateDouble(CombineSystem.RECIPE_CUONG_HOA_LO, tier, DEFAULT_RATIO);
        int hematiteQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_CUONG_HOA_LO, tier, CombineSystem.ITEM_HEMATITE, DEFAULT_MAT_QTY);
        int duiDucQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_CUONG_HOA_LO, tier, CombineSystem.ITEM_DUI_DUC, DEFAULT_MAT_QTY);

        if (hematite.quantity < hematiteQty || duiDuc.quantity < duiDucQty) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần " + hematiteQty + " Đá Hematite và " + duiDucQty + " Dùi đục!", "Đóng");
            return;
        }

        player.combineNew.goldCombine = (int) Math.min(Integer.MAX_VALUE, cost);
        player.combineNew.gemCombine = gemCost;
        player.combineNew.ratioCombine = (float) ratio;

        String npcSay = item.template.name + "\n|2|"
                + "Cường hóa ô sao pha lê thứ " + nextSlot + "\n"
                + "Tỉ lệ thành công: " + formatRate(ratio) + "%\n"
                + "|7|Cần " + hematiteQty + " " + hematite.template.name + "\n"
                + "|7|Cần " + duiDucQty + " " + duiDuc.template.name + "\n"
                + "|1|Cần " + Util.numberToMoney(player.combineNew.goldCombine) + " vàng";
        if (gemCost > 0) {
            npcSay += "\n|1|Cần " + Util.numberToMoney(gemCost) + " ngọc";
        }

        if (player.inventory.gold < player.combineNew.goldCombine) {
            npcSay += "\n|7|Còn thiếu " + Util.numberToMoney(player.combineNew.goldCombine - player.inventory.gold) + " vàng";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else if (player.inventory.gem < gemCost) {
            npcSay += "\n|7|Còn thiếu " + Util.numberToMoney(gemCost - player.inventory.gem) + " ngọc";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay, "Cường Hóa", "Từ chối");
        }
    }

    public static void cuongHoaLoSaoPhaLe(Player player) {
        if (InventoryService.gI().getCountEmptyBag(player) == 0) {
            Service.gI().sendThongBao(player, "Cần ít nhất 1 ô trống trong hành trang.");
            return;
        }
        if (player.combineNew.itemsCombine.size() != 3) {
            Service.gI().sendThongBao(player, "Không đủ vật phẩm để cường hóa.");
            return;
        }

        Item item = null;
        Item hematite = null;
        Item duiDuc = null;
        for (Item i : player.combineNew.itemsCombine) {
            if (CombineSystem.isTrangBiPhaLeHoa(i)) {
                item = i;
            } else if (i.template.id == CombineSystem.ITEM_HEMATITE) {
                hematite = i;
            } else if (i.template.id == CombineSystem.ITEM_DUI_DUC) {
                duiDuc = i;
            }
        }

        if (item == null || hematite == null || duiDuc == null) {
            Service.gI().sendThongBao(player, "Thiếu vật phẩm yêu cầu.");
            return;
        }

        int starEmpty = 0;
        ItemOption opt228 = null;
        boolean hasOption218 = false;
        for (ItemOption io : item.itemOptions) {
            if (io.optionTemplate.id == CombineSystem.OPTION_LO_SAO_PHA_LE) {
                starEmpty = io.param;
            } else if (io.optionTemplate.id == CombineSystem.OPTION_CUONG_HOA_LO) {
                opt228 = io;
            } else if (io.optionTemplate.id == CombineSystem.OPTION_DA_NANG_CAP) {
                hasOption218 = true;
            }
        }

        if (starEmpty < 7) {
            Service.gI().sendThongBao(player, "Trang bị cần có ít nhất 7 lỗ sao pha lê để cường hóa.");
            return;
        }

        int nextSlot;
        int tier;
        if (opt228 == null || opt228.param < 8) {
            nextSlot = 8;
            tier = 1;
        } else if (opt228.param == 8) {
            nextSlot = 9;
            tier = 2;
        } else {
            Service.gI().sendThongBao(player, "Trang bị đã cường hóa tối đa lỗ thứ 9.");
            return;
        }

        int goldCost = (int) Math.min(Integer.MAX_VALUE,
                CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_CUONG_HOA_LO, tier, DEFAULT_COST));
        int gemCost = CombineRecipeManager.getGemCost(CombineSystem.RECIPE_CUONG_HOA_LO, tier, DEFAULT_GEM);
        double ratio = CombineRecipeManager.getSuccessRateDouble(CombineSystem.RECIPE_CUONG_HOA_LO, tier, DEFAULT_RATIO);
        int hematiteQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_CUONG_HOA_LO, tier, CombineSystem.ITEM_HEMATITE, DEFAULT_MAT_QTY);
        int duiDucQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_CUONG_HOA_LO, tier, CombineSystem.ITEM_DUI_DUC, DEFAULT_MAT_QTY);
        int hematiteFailQty = CombineRecipeManager.getMaterialFailQty(
                CombineSystem.RECIPE_CUONG_HOA_LO, tier, CombineSystem.ITEM_HEMATITE, hematiteQty);
        int duiDucFailQty = CombineRecipeManager.getMaterialFailQty(
                CombineSystem.RECIPE_CUONG_HOA_LO, tier, CombineSystem.ITEM_DUI_DUC, duiDucQty);

        if (hematite.quantity < hematiteQty || duiDuc.quantity < duiDucQty) {
            Service.gI().sendThongBao(player, "Thiếu nguyên liệu hoặc số lượng không đủ.");
            return;
        }
        if (player.inventory.gold < goldCost) {
            Service.gI().sendThongBao(player, "Con cần thêm vàng để cường hóa...");
            return;
        }
        if (player.inventory.gem < gemCost) {
            Service.gI().sendThongBao(player, "Con cần thêm ngọc để cường hóa...");
            return;
        }

        player.inventory.gold -= goldCost;
        player.inventory.gem -= gemCost;

        boolean success = Util.isTrue((float) ratio, 100L);
        if (success) {
            if (!hasOption218) {
                item.itemOptions.add(new ItemOption(CombineSystem.OPTION_DA_NANG_CAP, 0));
            }
            if (opt228 == null) {
                item.itemOptions.add(new ItemOption(CombineSystem.OPTION_CUONG_HOA_LO, nextSlot));
            } else {
                opt228.param = nextSlot;
            }
            InventoryService.gI().subQuantityItemsBag(player, hematite, hematiteQty);
            InventoryService.gI().subQuantityItemsBag(player, duiDuc, duiDucQty);
            CombineService.gI().sendEffectSuccessCombine(player);
            CombineService.gI().baHatMit.npcChat(player, "Chúc mừng con đã cường hóa thành công lỗ thứ " + nextSlot);
        } else {
            if (hematiteFailQty > 0) {
                InventoryService.gI().subQuantityItemsBag(player, hematite, hematiteFailQty);
            }
            if (duiDucFailQty > 0) {
                InventoryService.gI().subQuantityItemsBag(player, duiDuc, duiDucFailQty);
            }
            CombineService.gI().sendEffectFailCombine(player);
        }

        Service.gI().sendMoney(player);
        InventoryService.gI().sendItemBags(player);
        CombineService.gI().reOpenItemCombine(player);
        CombineService.gI().sendEffectCombineDB(player, item.template.iconID);
    }

    private static String formatRate(double rate) {
        if (rate == Math.rint(rate)) {
            return String.valueOf((int) rate);
        }
        return String.valueOf(rate);
    }
}
