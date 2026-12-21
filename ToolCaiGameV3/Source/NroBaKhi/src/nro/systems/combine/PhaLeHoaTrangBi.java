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
public class PhaLeHoaTrangBi {

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() != 1) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, "Hãy chọn 1 vật phẩm để pha lê hóa", "Đóng");
            return;
        }

        Item item = player.combineNew.itemsCombine.get(0);
        if (!CombineSystem.isTrangBiPhaLeHoa(item)) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, "Vật phẩm này không thể đục lỗ", "Đóng");
            return;
        }

        int star = 0;
        for (Item.ItemOption io : item.itemOptions) {
            if (io.optionTemplate.id == CombineSystem.OPTION_LO_SAO_PHA_LE) {
                star = io.param;
            }
        }
        if (star >= CombineService.MAX_STAR_ITEM) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, "Vật phẩm đã đạt tối đa sao pha lê", "Đóng");
            return;
        }

        showMenu(player, item, star);
    }

    private static void showMenu(Player player, Item item, int star) {
        int tier = star + 1;
        long gold = CombineRecipeManager.getGoldCost(
                CombineSystem.RECIPE_PHA_LE_HOA, tier, CombineSystem.getGoldPhaLeHoa(star));
        int gem = CombineRecipeManager.getGemCost(
                CombineSystem.RECIPE_PHA_LE_HOA, tier, CombineSystem.getGemPhaLeHoa(star));
        double ratio = CombineRecipeManager.getSuccessRateDouble(
                CombineSystem.RECIPE_PHA_LE_HOA, tier, CombineSystem.getRatioPhaLeHoa(star));

        player.combineNew.goldCombine = (int) Math.min(Integer.MAX_VALUE, gold);
        player.combineNew.gemCombine = gem;
        player.combineNew.ratioCombine = (float) ratio;

        String npcSay = item.template.name + "\n|2|";
        for (Item.ItemOption io : item.itemOptions) {
            if (io.optionTemplate.id != CombineSystem.OPTION_SAO_DA_EP) {
                npcSay += io.getOptionString() + "\n";
            }
        }
        npcSay += "|7|Tỉ lệ thành công: " + formatRate(ratio) + "%" + "\n";

        if (player.combineNew.goldCombine <= player.inventory.gold) {
            npcSay += "|1|Cần " + Util.numberToMoney(player.combineNew.goldCombine) + " vàng";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay,
                    "Nâng cấp\ncần " + player.combineNew.gemCombine + " ngọc", "Nâng cấp 10 lần", "Nâng cấp 100 lần");
        } else {
            npcSay += "Còn thiếu " + Util.numberToMoney(player.combineNew.goldCombine - player.inventory.gold) + " vàng";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        }
    }

    public static float getRatio(int star) {
        int tier = star + 1;
        double rate = CombineRecipeManager.getSuccessRateDouble(
                CombineSystem.RECIPE_PHA_LE_HOA, tier, CombineSystem.getRatioPhaLeHoa(star));
        return (float) rate;
    }

    private static String formatRate(double rate) {
        if (rate == Math.rint(rate)) {
            return String.valueOf((int) rate);
        }
        return String.valueOf(rate);
    }

    public static void phaLeHoa(Player player, int... numm) {
        if (player.idMark != null && !Util.canDoWithTime(player.idMark.getLastTimeCombine(), 500)) {
            return;
        }
        if (player.idMark != null) {
            player.idMark.setLastTimeCombine(System.currentTimeMillis());
        }
        int n = numm.length > 0 ? numm[0] : 1;

        if (!player.combineNew.itemsCombine.isEmpty()) {
            Item item = player.combineNew.itemsCombine.get(0);
            if (!CombineSystem.isTrangBiPhaLeHoa(item)) {
                return;
            }

            int star = 0;
            Item.ItemOption optionStar = null;
            for (Item.ItemOption io : item.itemOptions) {
                if (io.optionTemplate.id == CombineSystem.OPTION_LO_SAO_PHA_LE) {
                    star = io.param;
                    optionStar = io;
                    break;
                }
            }
            if (star >= CombineService.MAX_STAR_ITEM) {
                Service.gI().sendThongBao(player, "Vật phẩm đã đạt tối đa sao pha lê");
                return;
            }

            int firstTier = star + 1;
            int firstGold = (int) Math.min(Integer.MAX_VALUE, CombineRecipeManager.getGoldCost(
                    CombineSystem.RECIPE_PHA_LE_HOA, firstTier, CombineSystem.getGoldPhaLeHoa(star)));
            int firstGem = CombineRecipeManager.getGemCost(
                    CombineSystem.RECIPE_PHA_LE_HOA, firstTier, CombineSystem.getGemPhaLeHoa(star));
            if (player.inventory.gold < firstGold) {
                Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện");
                return;
            } else if (player.inventory.gem < firstGem) {
                Service.gI().sendThongBao(player, "Không đủ ngọc để thực hiện");
                return;
            }

            boolean success = false;
            boolean executed = false;

            for (int i = 0; i < n; i++) {
                if (star >= CombineService.MAX_STAR_ITEM) {
                    break;
                }
                int tier = star + 1;
                int gold = (int) Math.min(Integer.MAX_VALUE, CombineRecipeManager.getGoldCost(
                        CombineSystem.RECIPE_PHA_LE_HOA, tier, CombineSystem.getGoldPhaLeHoa(star)));
                int gem = CombineRecipeManager.getGemCost(
                        CombineSystem.RECIPE_PHA_LE_HOA, tier, CombineSystem.getGemPhaLeHoa(star));
                double baseRatio = CombineRecipeManager.getSuccessRateDouble(
                        CombineSystem.RECIPE_PHA_LE_HOA, tier, CombineSystem.getRatioPhaLeHoa(star));

                if (player.inventory.gem < gem || player.inventory.gold < gold) {
                    break;
                }

                player.combineNew.goldCombine = gold;
                player.combineNew.gemCombine = gem;
                player.combineNew.ratioCombine = (float) baseRatio;

                player.inventory.gold -= gold;
                player.inventory.gem -= gem;
                executed = true;

                if (Util.isTrue((float) baseRatio, 100L)) {
                    success = true;
                    break;
                }
            }

            if (!executed) {
                return;
            }

            if (success) {
                star++;
                if (optionStar == null) {
                    item.itemOptions.add(new Item.ItemOption(CombineSystem.OPTION_LO_SAO_PHA_LE, star));
                } else {
                    optionStar.param = star;
                }
                CombineService.gI().sendEffectSuccessCombine(player);
                CombineService.gI().baHatMit.npcChat(player, "Chúc mừng con nhé");
            } else {
                CombineService.gI().sendEffectFailCombine(player);

                String[] failMessages = {
                    "Tay run à, đập kiểu gì thế?",
                    "Lại xịt rồi, hahaha...",
                    "Ngon bắt được con lợn béo rồi...!",
                    "Làm lại đi, biết đâu lần sau đỏ!",
                    "Lần sau nhớ khấn trước khi đập!",
                    "Kỹ năng quá kém?",
                    "Hên xui thôi mà, đừng cay!",
                    "Còn vàng còn ngọc, đập tiếp đi!"
                };
                String msg = failMessages[Util.nextInt(failMessages.length)];
                CombineService.gI().baHatMit.npcChat(player, msg);
            }

            InventoryService.gI().sendItemBags(player);
            Service.gI().sendMoney(player);
            CombineService.gI().reOpenItemCombine(player);
        }
    }
}
