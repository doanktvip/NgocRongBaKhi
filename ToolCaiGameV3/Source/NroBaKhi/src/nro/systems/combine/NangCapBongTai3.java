package nro.systems.combine;

import nro.consts.ConstNpc;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.Service;
import nro.utils.Util;

/**
 *
 * @author MinhDu
 */
public class NangCapBongTai3 {
    
    private static final String RECIPE_CODE = "nang_cap_bong_tai_c3";
    private static final int GOLD_BONG_TAI = 200_000_000;
    private static final int GEM_BONG_TAI = 1_000;
    private static final int RATIO_BONG_TAI = 50;   
    private static final int ITEM_ID_BONG_TAI_C2 = 921;   
    private static final int ITEM_ID_BONG_TAI_C3 = 1819;
    private static final int ITEM_ID_MANH_VO_BT3 = 1820;
    private static final int ITEM_OPTION_ID_CAP = 72;
    private static final int ITEM_OPTION_VALUE_CAP_3 = 3;
    private static final int ITEM_PARAM_INDEX = 31;
    private static final int REQUIRED_MANH_VO_FULL = 20_000;
    private static final int REQUIRED_MANH_VO_FAIL = 200;

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() == 2) {
            Item bongTai = null;
            Item manhVo = null;

            for (Item item : player.combineNew.itemsCombine) {
                if (item.template.id == ITEM_ID_BONG_TAI_C2) {
                    bongTai = item;
                } else if (item.template.id == ITEM_ID_MANH_VO_BT3) {
                    manhVo = item;
                }
            }

            if (bongTai != null && manhVo != null) {
                long goldCost = CombineRecipeManager.getGoldCost(RECIPE_CODE, GOLD_BONG_TAI);
                int gemCost = CombineRecipeManager.getGemCost(RECIPE_CODE, GEM_BONG_TAI);
                int ratio = CombineRecipeManager.getSuccessRate(RECIPE_CODE, RATIO_BONG_TAI);
                int reqFull = CombineRecipeManager.getMaterialQty(RECIPE_CODE, ITEM_ID_MANH_VO_BT3, REQUIRED_MANH_VO_FULL);
                int reqFail = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, ITEM_ID_MANH_VO_BT3, REQUIRED_MANH_VO_FAIL);

                player.combineNew.goldCombine = (int) Math.min(Integer.MAX_VALUE, goldCost);
                player.combineNew.gemCombine = gemCost;
                player.combineNew.ratioCombine = ratio;

                String npcSay = "|2|Bông tai Porata [+3]\n\n";
                npcSay += "|2|Tỉ lệ thành công: " + ratio + "%\n";

                int currentMvp = InventoryService.gI().getParam(player, ITEM_PARAM_INDEX, ITEM_ID_MANH_VO_BT3);

                if (currentMvp < reqFull) {
                    npcSay += "|7|Cần " + reqFull + " " + manhVo.template.name + "\n";
                    npcSay += "|2|Cần: " + Util.numberToMoney(goldCost) + " vàng\n";
                    npcSay += "|2|Cần: " + gemCost + " ngọc\n";
                    npcSay += "|7|Thất bại -" + reqFail + " " + manhVo.template.name + "\n";
                    npcSay += "Còn thiếu " + (reqFull - currentMvp) + " " + manhVo.template.name;
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
                } else if (player.inventory.gem >= gemCost && player.inventory.gold >= goldCost) {
                    npcSay += "|2|Cần " + reqFull + " " + manhVo.template.name + "\n";
                    npcSay += "|2|Cần: " + gemCost + " ngọc\n";
                    npcSay += "|2|Cần: " + Util.numberToMoney(goldCost) + " vàng\n";
                    npcSay += "|7|Thất bại -" + reqFail + " " + manhVo.template.name + "\n";
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay,
                            "Nâng cấp\n"
                                    + Util.numberToMoney(goldCost) + " vàng\n"
                                    + gemCost + " ngọc\n", "Từ chối");
                } else if (player.inventory.gem < gemCost) {
                    npcSay += "|2|Cần " + reqFull + " " + manhVo.template.name + "\n";
                    npcSay += "|7|Cần: " + gemCost + " ngọc xanh\n";
                    npcSay += "|2|Cần: " + Util.numberToMoney(goldCost) + " vàng\n";
                    npcSay += "|7|Thất bại -" + reqFail + " " + manhVo.template.name + "\n";
                    npcSay += "Còn thiếu\n" + (gemCost - player.inventory.gem) + " ngọc xanh";
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
                } else {
                    npcSay += "|2|Cần " + reqFull + " " + manhVo.template.name + "\n";
                    npcSay += "|2|Cần: " + gemCost + " ngọc\n";
                    npcSay += "|7|Cần: " + Util.numberToMoney(goldCost) + " vàng\n";
                    npcSay += "|7|Thất bại -" + reqFail + " " + manhVo.template.name + "\n";
                    npcSay += "Còn thiếu " + Util.powerToString(goldCost - player.inventory.gold) + " vàng";
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
                }

            } else {
                CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                        "Cần 1 Bông tai Porata cấp 2 và Mảnh vỡ bông tai (BT3)", "Đóng");
            }

        } else {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 Bông tai Porata cấp 2 và Mảnh vỡ bông tai (BT3)", "Đóng");
        }
    }

    public static void nangCapBongTai(Player player) {
        if (player.combineNew.itemsCombine.size() == 2) {
            long gold = CombineRecipeManager.getGoldCost(RECIPE_CODE, GOLD_BONG_TAI);
            int gem = CombineRecipeManager.getGemCost(RECIPE_CODE, GEM_BONG_TAI);
            int ratio = CombineRecipeManager.getSuccessRate(RECIPE_CODE, RATIO_BONG_TAI);
            int reqFull = CombineRecipeManager.getMaterialQty(RECIPE_CODE, ITEM_ID_MANH_VO_BT3, REQUIRED_MANH_VO_FULL);
            int reqFail = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, ITEM_ID_MANH_VO_BT3, REQUIRED_MANH_VO_FAIL);

            if (player.inventory.gold < gold) {
                Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện");
                return;
            }
            if (player.inventory.gem < gem) {
                Service.gI().sendThongBao(player, "Không đủ ngọc để thực hiện");
                return;
            }

            Item bongTai = null;
            Item manhVo = null;
            for (Item item : player.combineNew.itemsCombine) {
                if (item.template.id == ITEM_ID_BONG_TAI_C2) {
                    bongTai = item;
                } else if (item.template.id == ITEM_ID_MANH_VO_BT3) {
                    manhVo = item;
                }
            }

            if (bongTai != null && manhVo != null) {
                Item bongTaiCap3 = InventoryService.gI().findItemBag(player, ITEM_ID_BONG_TAI_C3);
                if (bongTaiCap3 != null) {
                    Service.gI().sendThongBao(player, "Ngươi đã có bông tai Porata cấp 3 trong hành trang rồi, không thể nâng cấp nữa.");
                    return;
                }

                // Trừ tiền/ngọc trước khi quay
                player.inventory.gold -= gold;
                player.inventory.gem -= gem;

                if (Util.isTrue(ratio, 100)) {
                    // Thành công: nâng template + set option cấp 3
                    bongTai.template = ItemService.gI().getTemplate(ITEM_ID_BONG_TAI_C3);
                    bongTai.itemOptions.clear();
                    bongTai.itemOptions.add(new ItemOption(ITEM_OPTION_ID_CAP, ITEM_OPTION_VALUE_CAP_3));

                    // Trừ đủ mảnh vỡ yêu cầu
                    InventoryService.gI().subParamItemsBag(player, ITEM_ID_MANH_VO_BT3, ITEM_PARAM_INDEX, reqFull);
                    CombineService.gI().sendEffectSuccessCombine(player);
                } else {
                    // Thất bại: chỉ trừ mảnh vỡ theo mức fail
                    InventoryService.gI().subParamItemsBag(player, ITEM_ID_MANH_VO_BT3, ITEM_PARAM_INDEX, reqFail);
                    CombineService.gI().sendEffectFailCombine(player);
                }

                InventoryService.gI().sendItemBags(player);
                Service.gI().sendMoney(player);
                CombineService.gI().reOpenItemCombine(player);
            }
        }
    }
}
