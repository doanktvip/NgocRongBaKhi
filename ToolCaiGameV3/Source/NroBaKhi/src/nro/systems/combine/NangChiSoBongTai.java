package nro.systems.combine;

import java.util.List;
import nro.consts.ConstNpc;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.server.managers.CombineRecipeTier.OptionPoolEntry;
import nro.services.InventoryService;
import nro.services.Service;
import nro.utils.Util;

/**
 *
 * @author By Minh Du
 */
public class NangChiSoBongTai {
    private static final String RECIPE_CODE = "mo_chi_so_bong_tai_c2";
    private static final int GEM_NANG_BT = 1_000;
    private static final int RATIO_NANG_CAP = 45;
    private static final int ITEM_PARAM_INDEX = 31; 
    private static final int BONG_TAI_ID = 921;
    private static final int HON_BONG_TAI_ID = 934;
    private static final int DA_XANH_LAM_ID = 935;
    private static final int REQUIRED_HON_BONG_TAI = 200; 

    private static final byte[] UPGRADE_OPTIONS = {77, 80, 81, 103, 50, 94, 5};
    private static final byte PARAM_MIN = 5;
    private static final byte PARAM_MAX = 15;

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() == 3) {
            Item bongTai = null;
            Item honBongTai = null;
            Item daXanhLam = null;
            for (Item item : player.combineNew.itemsCombine) {
                if (item.isNotNullItem()) {
                    switch (item.template.id) {
                        case BONG_TAI_ID -> bongTai = item;
                        case HON_BONG_TAI_ID -> honBongTai = item;
                        case DA_XANH_LAM_ID -> daXanhLam = item;
                    }
                }
            }
            if (bongTai != null && honBongTai != null && daXanhLam != null) {
                int gemCost = CombineRecipeManager.getGemCost(RECIPE_CODE, GEM_NANG_BT);
                int ratio = CombineRecipeManager.getSuccessRate(RECIPE_CODE, RATIO_NANG_CAP);
                int reqHon = CombineRecipeManager.getMaterialQty(RECIPE_CODE, HON_BONG_TAI_ID, REQUIRED_HON_BONG_TAI);
                int reqDa = CombineRecipeManager.getMaterialQty(RECIPE_CODE, DA_XANH_LAM_ID, 1);

                player.combineNew.gemCombine = gemCost;
                player.combineNew.ratioCombine = ratio;

                // Lấy số lượng Mảnh hồn bông tai từ param (option 31)
                int currentHonSoLuong = InventoryService.gI().getParam(player, ITEM_PARAM_INDEX, HON_BONG_TAI_ID);

                String npcSay = "|2|Mở chỉ số Bông tai Porata [+2]" + "\n\n";
                npcSay += "|2|Tỉ lệ thành công: " + player.combineNew.ratioCombine + "%" + "\n";

                if (daXanhLam.quantity < reqDa) {
                    npcSay += "|2|Cần " + reqHon + " " + honBongTai.template.name + "\n";
                    npcSay += "|7|Cần " + reqDa + " " + daXanhLam.template.name + "\n";
                    npcSay += "|2|Cần: " + player.combineNew.gemCombine + " ngọc\n";
                    npcSay += "|1|+1 Chỉ số ngẫu nhiên\n";
                    npcSay += "|2|Còn thiếu " + (reqDa - daXanhLam.quantity) + " " + daXanhLam.template.name;
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
                } else if (currentHonSoLuong < reqHon) {
                    npcSay += "|7|Cần " + reqHon + " " + honBongTai.template.name + "\n";
                    npcSay += "|2|Cần " + reqDa + " " + daXanhLam.template.name + "\n";
                    npcSay += "|2|Cần: " + player.combineNew.gemCombine + " ngọc\n";
                    npcSay += "|1|+1 Chỉ số ngẫu nhiên\n";
                    npcSay += "|2|Còn thiếu " + (reqHon - currentHonSoLuong) + " " + honBongTai.template.name;
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
                } else if (player.inventory.gem < player.combineNew.gemCombine) {
                    npcSay += "|2|Cần " + reqHon + " " + honBongTai.template.name + "\n";
                    npcSay += "|2|Cần " + reqDa + " " + daXanhLam.template.name + "\n";
                    npcSay += "|7|Cần: " + player.combineNew.gemCombine + " ngọc\n";
                    npcSay += "|1|+1 Chỉ số ngẫu nhiên\n";
                    npcSay += "|2|Còn thiếu " + (player.combineNew.gemCombine - player.inventory.gem) + " ngọc";
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
                } else {
                    npcSay += "|2|Cần " + reqHon + " " + honBongTai.template.name + "\n";
                    npcSay += "|2|Cần " + reqDa + " " + daXanhLam.template.name + "\n";
                    npcSay += "|2|Cần: " + player.combineNew.gemCombine + " ngọc\n";
                    npcSay += "|1|+1 Chỉ số ngẫu nhiên";
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay,
                            "Nâng cấp\n" + player.combineNew.gemCombine + " ngọc", "Từ chối");
                }
            } else {
                int reqHon = CombineRecipeManager.getMaterialQty(RECIPE_CODE, HON_BONG_TAI_ID, REQUIRED_HON_BONG_TAI);
                int reqDa = CombineRecipeManager.getMaterialQty(RECIPE_CODE, DA_XANH_LAM_ID, 1);
                CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                        "Cần 1 Bông tai Porata cấp 2, X" + reqHon + " Mảnh hồn bông tai và " + reqDa + " Đá xanh lam", "Đóng");
            }
        } else {
            int reqHon = CombineRecipeManager.getMaterialQty(RECIPE_CODE, HON_BONG_TAI_ID, REQUIRED_HON_BONG_TAI);
            int reqDa = CombineRecipeManager.getMaterialQty(RECIPE_CODE, DA_XANH_LAM_ID, 1);
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 Bông tai Porata cấp 2, X" + reqHon + " Mảnh hồn bông tai và " + reqDa + " Đá xanh lam", "Đóng");
        }
    }

    public static void nangChiSoBongTai(Player player) {
        try {
            int gemCost = CombineRecipeManager.getGemCost(RECIPE_CODE, GEM_NANG_BT);
            int ratio = CombineRecipeManager.getSuccessRate(RECIPE_CODE, RATIO_NANG_CAP);
            int reqHon = CombineRecipeManager.getMaterialQty(RECIPE_CODE, HON_BONG_TAI_ID, REQUIRED_HON_BONG_TAI);
            int reqDa = CombineRecipeManager.getMaterialQty(RECIPE_CODE, DA_XANH_LAM_ID, 1);
            int paramMin = CombineRecipeManager.getExtraInt(RECIPE_CODE, "param_min", PARAM_MIN);
            int paramMax = Math.max(paramMin, CombineRecipeManager.getExtraInt(RECIPE_CODE, "param_max", PARAM_MAX));
            byte[] upgradeOptions = CombineRecipeManager.getExtraByteArray(RECIPE_CODE, "upgrade_options", UPGRADE_OPTIONS);

            int currentHonSoLuong = InventoryService.gI().getParam(player, ITEM_PARAM_INDEX, HON_BONG_TAI_ID);
            Item daXanhLam = InventoryService.gI().findItemBag(player, DA_XANH_LAM_ID);

            if (currentHonSoLuong < reqHon || daXanhLam == null || daXanhLam.quantity < reqDa) {
                Service.gI().sendThongBao(player, "Không đủ vật phẩm để thực hiện.");
                return;
            }
            if (player.inventory.gem < gemCost) {
                Service.gI().sendThongBao(player, "Bạn không đủ ngọc, còn thiếu " + (gemCost - player.inventory.gem) + " ngọc nữa!");
                return;
            }

            player.inventory.gem -= gemCost;

            Item bongTai = player.combineNew.itemsCombine.stream().filter(item -> item.template.id == BONG_TAI_ID).findFirst().orElse(null);

            if (Util.isTrue(ratio, 100)) {
                List<OptionPoolEntry> pool = CombineRecipeManager.getOptionPool(RECIPE_CODE);
                byte optionId;
                byte param;
                if (!pool.isEmpty()) {
                    OptionPoolEntry entry = pool.get(Util.nextInt(0, pool.size() - 1));
                    optionId = (byte) entry.optionId();
                    param = (byte) Util.nextInt(entry.min(), entry.max());
                } else {
                    optionId = upgradeOptions[Util.nextInt(0, upgradeOptions.length - 1)];
                    param = (byte) Util.nextInt(paramMin, paramMax);
                }

                bongTai.itemOptions.clear();
                bongTai.itemOptions.add(new Item.ItemOption(optionId, param));
                bongTai.itemOptions.add(new Item.ItemOption(72, 2)); // Option cấp 2

                CombineService.gI().sendEffectSuccessCombine(player);
            } else {
                CombineService.gI().sendEffectFailCombine(player);
            }

            InventoryService.gI().subParamItemsBag(player, HON_BONG_TAI_ID, ITEM_PARAM_INDEX, reqHon);
            InventoryService.gI().subQuantityItemsBag(player, daXanhLam, reqDa);
            
            Service.gI().sendMoney(player);
            InventoryService.gI().sendItemBags(player);
            CombineService.gI().reOpenItemCombine(player);

        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}
