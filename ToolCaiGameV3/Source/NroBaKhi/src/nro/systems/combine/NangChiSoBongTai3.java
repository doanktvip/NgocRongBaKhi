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
 * @author MinhDu
 */
public class NangChiSoBongTai3 {
    // Chi phí & tỉ lệ (fallback mặc định nếu combine_recipes chưa có dòng)
    private static final String RECIPE_CODE = "mo_chi_so_bong_tai_c3";
    private static final int GEM_NANG_BT = 1_000;
    private static final int RATIO_NANG_CAP = 30;
    private static final int ITEM_PARAM_INDEX = 31;
    private static final int BONG_TAI_C3_ID = 1819;
    private static final int HON_BONG_TAI_ID = 934;
    private static final int DA_XANH_LAM_ID = 935;
    private static final int REQUIRED_HON_BONG_TAI = 99;
    private static final byte[] UPGRADE_OPTIONS = {77, 80, 81, 103, 50, 94, 5};
    private static final byte PARAM_MIN = 5;
    private static final byte PARAM_MAX = 15;

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() == 3) {
            Item bongTai = null, honBongTai = null, daXanhLam = null;

            for (Item item : player.combineNew.itemsCombine) {
                if (item != null && item.isNotNullItem()) {
                    int id = item.template.id;
                    if (id == BONG_TAI_C3_ID) bongTai = item;
                    else if (id == HON_BONG_TAI_ID) honBongTai = item;
                    else if (id == DA_XANH_LAM_ID) daXanhLam = item;
                }
            }

            if (bongTai != null && honBongTai != null && daXanhLam != null) {
                int gemCost = CombineRecipeManager.getGemCost(RECIPE_CODE, GEM_NANG_BT);
                int ratio = CombineRecipeManager.getSuccessRate(RECIPE_CODE, RATIO_NANG_CAP);
                int reqHon = CombineRecipeManager.getMaterialQty(RECIPE_CODE, HON_BONG_TAI_ID, REQUIRED_HON_BONG_TAI);
                int reqDa = CombineRecipeManager.getMaterialQty(RECIPE_CODE, DA_XANH_LAM_ID, 1);

                player.combineNew.gemCombine = gemCost;
                player.combineNew.ratioCombine = ratio;

                int currentHon = InventoryService.gI().getParam(player, ITEM_PARAM_INDEX, HON_BONG_TAI_ID);

                String npcSay = "|2|Mở chỉ số Bông tai Porata [+3]\n\n";
                npcSay += "|2|Tỉ lệ thành công: " + player.combineNew.ratioCombine + "%\n";

                if (daXanhLam.quantity < reqDa) {
                    npcSay += "|2|Cần " + reqHon + " " + honBongTai.template.name + "\n";
                    npcSay += "|7|Cần " + reqDa + " " + daXanhLam.template.name + "\n";
                    npcSay += "|2|Cần: " + player.combineNew.gemCombine + " ngọc\n";
                    npcSay += "|1|Kết quả: +2 dòng chỉ số ngẫu nhiên (có thể trùng nhau)\n";
                    npcSay += "|2|Còn thiếu " + (reqDa - daXanhLam.quantity) + " " + daXanhLam.template.name;
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
                } else if (currentHon < reqHon) {
                    npcSay += "|7|Cần " + reqHon + " " + honBongTai.template.name + "\n";
                    npcSay += "|2|Cần " + reqDa + " " + daXanhLam.template.name + "\n";
                    npcSay += "|2|Cần: " + player.combineNew.gemCombine + " ngọc\n";
                    npcSay += "|1|Kết quả: +2 dòng chỉ số ngẫu nhiên (có thể trùng nhau)\n";
                    npcSay += "|2|Còn thiếu " + (reqHon - currentHon) + " " + honBongTai.template.name;
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
                } else if (player.inventory.gem < player.combineNew.gemCombine) {
                    npcSay += "|2|Cần " + reqHon + " " + honBongTai.template.name + "\n";
                    npcSay += "|2|Cần " + reqDa + " " + daXanhLam.template.name + "\n";
                    npcSay += "|7|Cần: " + player.combineNew.gemCombine + " ngọc\n";
                    npcSay += "|1|Kết quả: +2 dòng chỉ số ngẫu nhiên (có thể trùng nhau)\n";
                    npcSay += "|2|Còn thiếu " + (player.combineNew.gemCombine - player.inventory.gem) + " ngọc";
                    CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
                } else {
                    npcSay += "|2|Cần " + reqHon + " " + honBongTai.template.name + "\n";
                    npcSay += "|2|Cần " + reqDa + " " + daXanhLam.template.name + "\n";
                    npcSay += "|2|Cần: " + player.combineNew.gemCombine + " ngọc\n";
                    npcSay += "|1|Kết quả: +2 dòng chỉ số ngẫu nhiên (có thể trùng nhau)";
                    CombineService.gI().baHatMit.createOtherMenu(
                            player,
                            ConstNpc.MENU_START_COMBINE,
                            npcSay,
                            "Nâng cấp\n" + player.combineNew.gemCombine + " ngọc",
                            "Từ chối"
                    );
                }
            } else {
                int reqHon = CombineRecipeManager.getMaterialQty(RECIPE_CODE, HON_BONG_TAI_ID, REQUIRED_HON_BONG_TAI);
                int reqDa = CombineRecipeManager.getMaterialQty(RECIPE_CODE, DA_XANH_LAM_ID, 1);
                CombineService.gI().baHatMit.createOtherMenu(
                        player,
                        ConstNpc.IGNORE_MENU,
                        "Cần 1 Bông tai Porata cấp 3, x" + reqHon + " Hồn bông tai và " + reqDa + " Đá xanh lam",
                        "Đóng"
                );
            }
        } else {
            int reqHon = CombineRecipeManager.getMaterialQty(RECIPE_CODE, HON_BONG_TAI_ID, REQUIRED_HON_BONG_TAI);
            int reqDa = CombineRecipeManager.getMaterialQty(RECIPE_CODE, DA_XANH_LAM_ID, 1);
            CombineService.gI().baHatMit.createOtherMenu(
                    player,
                    ConstNpc.IGNORE_MENU,
                    "Cần 1 Bông tai Porata cấp 3, x" + reqHon + " Hồn bông tai và " + reqDa + " Đá xanh lam",
                    "Đóng"
            );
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

            int currentHon = InventoryService.gI().getParam(player, ITEM_PARAM_INDEX, HON_BONG_TAI_ID);
            Item daXanhLam = InventoryService.gI().findItemBag(player, DA_XANH_LAM_ID);

            if (currentHon < reqHon || daXanhLam == null || daXanhLam.quantity < reqDa) {
                Service.gI().sendThongBao(player, "Không đủ vật phẩm để thực hiện.");
                return;
            }
            if (player.inventory.gem < gemCost) {
                Service.gI().sendThongBao(player, "Bạn không đủ ngọc, còn thiếu " + (gemCost - player.inventory.gem) + " ngọc nữa!");
                return;
            }
            player.inventory.gem -= gemCost;
            Item bongTai = player.combineNew.itemsCombine.stream()
                    .filter(it -> it != null && it.isNotNullItem() && it.template != null && it.template.id == BONG_TAI_C3_ID)
                    .findFirst()
                    .orElse(null);

            if (bongTai == null) {
                Service.gI().sendThongBao(player, "Thiếu Bông tai Porata cấp 3.");
                return;
            }

            boolean success = Util.isTrue(ratio, 100);
            if (success) {
                List<OptionPoolEntry> pool = CombineRecipeManager.getOptionPool(RECIPE_CODE);
                byte opt1;
                byte p1;
                byte opt2;
                byte p2;
                if (!pool.isEmpty()) {
                    OptionPoolEntry e1 = pool.get(Util.nextInt(0, pool.size() - 1));
                    OptionPoolEntry e2 = pool.get(Util.nextInt(0, pool.size() - 1));
                    opt1 = (byte) e1.optionId();
                    p1 = (byte) Util.nextInt(e1.min(), e1.max());
                    opt2 = (byte) e2.optionId();
                    p2 = (byte) Util.nextInt(e2.min(), e2.max());
                } else {
                    opt1 = randomOpt(upgradeOptions);
                    opt2 = randomOpt(upgradeOptions);
                    p1 = (byte) Util.nextInt(paramMin, paramMax);
                    p2 = (byte) Util.nextInt(paramMin, paramMax);
                }
                bongTai.itemOptions.clear();
                bongTai.itemOptions.add(new Item.ItemOption(opt1, p1));
                bongTai.itemOptions.add(new Item.ItemOption(opt2, p2));
                bongTai.itemOptions.add(new Item.ItemOption((short) 72, 3));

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

    private static byte randomOpt(byte[] options) {
        return options[Util.nextInt(0, options.length - 1)];
    }
}
