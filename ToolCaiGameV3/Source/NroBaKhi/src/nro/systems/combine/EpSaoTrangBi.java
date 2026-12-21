package nro.systems.combine;

import nro.consts.ConstNpc;
import nro.consts.ConstOption;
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
 * @author By Mr Blue
 */
public class EpSaoTrangBi {

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 trang bị có lỗ sao pha lê và 1 loại đá pha lê để ép vào", "Đóng");
            return;
        }

        Item trangBi = null;
        Item daPhaLe = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (CombineSystem.isTrangBiPhaLeHoa(item)) {
                trangBi = item;
            } else if (CombineSystem.isDaPhaLe(item)) {
                daPhaLe = item;
            }
        }

        if (trangBi == null || daPhaLe == null) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 trang bị có lỗ sao pha lê và 1 loại đá pha lê để ép vào", "Đóng");
            return;
        }

        int star = readCurrentStarCount(trangBi);
        int starEmpty = 0;
        for (ItemOption io : trangBi.itemOptions) {
            if (io.optionTemplate.id == CombineSystem.OPTION_LO_SAO_PHA_LE) {
                starEmpty = io.param;
            }
        }

        if (starEmpty <= 0 || starEmpty > CombineService.MAX_STAR_ITEM) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 trang bị có lỗ sao pha lê (tối đa 9 lỗ) để ép vào", "Đóng");
            return;
        }
        if (star >= starEmpty) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Trang bị đã ép đầy lỗ sao pha lê", "Đóng");
            return;
        }

        int nextSlot = star + 1;
        if (nextSlot >= 8 && !CombineService.gI().CheckSlot(trangBi, nextSlot)) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần cường hóa lỗ sao pha lê thứ " + nextSlot + " trước", "Đóng");
            return;
        }

        int optionId = CombineSystem.getOptionDaPhaLe(daPhaLe);
        int param = CombineSystem.getParamDaPhaLe(daPhaLe);
        if (optionId < 0 || param <= 0) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Loại đá pha lê này chưa được cấu hình chỉ số", "Đóng");
            return;
        }

        int gem = CombineRecipeManager.getGemCost(
                CombineSystem.RECIPE_EP_SAO, nextSlot, CombineSystem.getGemEpSao(star));
        int gold = (int) Math.min(Integer.MAX_VALUE,
                CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_EP_SAO, nextSlot, 0L));
        player.combineNew.gemCombine = gem;
        player.combineNew.goldCombine = gold;

        String npcSay = trangBi.template.name + "\n|2|";
        for (ItemOption io : trangBi.itemOptions) {
            if (io.optionTemplate.id != CombineSystem.OPTION_SAO_DA_EP && io.optionTemplate.id != ConstOption.SAO_PHA_LE) {
                npcSay += io.getOptionString() + "\n";
            }
        }
        npcSay += "|7|" + ItemService.gI().getItemOptionTemplate(optionId).name
                .replaceAll("#", String.valueOf(param)) + "\n";
        npcSay += "|1|Ô sao thứ " + nextSlot + "/" + starEmpty + "\n";
        if (gold > 0) {
            npcSay += "|1|Cần " + Util.numberToMoney(gold) + " vàng\n";
        }
        npcSay += "|1|Cần " + Util.numberToMoney(gem) + " ngọc";

        String btn = "Nâng cấp\ncần " + gem + " ngọc";
        if (gold > 0) {
            btn = "Nâng cấp\n" + Util.numberToMoney(gold) + " vàng\n" + gem + " ngọc";
        }
        CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay, btn);
    }

    public static void epSaoTrangBi(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            return;
        }

        Item trangBi = null;
        Item daPhaLe = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (CombineSystem.isTrangBiPhaLeHoa(item)) {
                trangBi = item;
            } else if (CombineSystem.isDaPhaLe(item)) {
                daPhaLe = item;
            }
        }
        if (trangBi == null || daPhaLe == null) {
            return;
        }

        ItemOption optionStar = null;
        ItemOption legacyStar45 = null;
        int starEmpty = 0;
        for (ItemOption io : trangBi.itemOptions) {
            if (io.optionTemplate.id == CombineSystem.OPTION_SAO_DA_EP) {
                optionStar = io;
            } else if (io.optionTemplate.id == ConstOption.SAO_PHA_LE) {
                legacyStar45 = io;
            } else if (io.optionTemplate.id == CombineSystem.OPTION_LO_SAO_PHA_LE) {
                starEmpty = io.param;
            }
        }

        int star = optionStar != null ? optionStar.param : (legacyStar45 != null ? legacyStar45.param : 0);
        if (starEmpty <= 0 || star >= starEmpty) {
            Service.gI().sendThongBao(player, "Không thể ép sao cao hơn lỗ");
            return;
        }

        int nextSlot = star + 1;
        if (nextSlot >= 8 && !CombineService.gI().CheckSlot(trangBi, nextSlot)) {
            Service.gI().sendThongBao(player, "Cần cường hóa lỗ sao pha lê thứ " + nextSlot + " trước");
            return;
        }

        int gem = CombineRecipeManager.getGemCost(
                CombineSystem.RECIPE_EP_SAO, nextSlot, CombineSystem.getGemEpSao(star));
        int gold = (int) Math.min(Integer.MAX_VALUE,
                CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_EP_SAO, nextSlot, 0L));

        if (player.inventory.gold < gold) {
            Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện");
            return;
        }
        if (player.inventory.gem < gem) {
            Service.gI().sendThongBao(player, "Không đủ ngọc để thực hiện");
            return;
        }

        int optionId = CombineSystem.getOptionDaPhaLe(daPhaLe);
        int param = CombineSystem.getParamDaPhaLe(daPhaLe);
        if (optionId < 0 || param <= 0) {
            Service.gI().sendThongBao(player, "Loại đá pha lê này chưa được cấu hình chỉ số");
            return;
        }

        player.inventory.gold -= gold;
        player.inventory.subGem(gem);

        // Chuan hoa legacy option 45 -> 102 neu trang bi cu bi lech ID
        if (optionStar == null) {
            optionStar = new ItemOption(CombineSystem.OPTION_SAO_DA_EP, star + 1);
            trangBi.itemOptions.add(optionStar);
            if (legacyStar45 != null) {
                trangBi.itemOptions.remove(legacyStar45);
            }
        } else {
            optionStar.param = star + 1;
            if (legacyStar45 != null) {
                trangBi.itemOptions.remove(legacyStar45);
            }
        }

        // Tach rieng chi so sao pha le o sau marker 102 de TaySaoTrangBi go chinh xac 100%
        int idx102 = trangBi.itemOptions.indexOf(optionStar);
        boolean mergedAfterMarker = false;
        if (idx102 >= 0) {
            for (int i = idx102 + 1; i < trangBi.itemOptions.size(); i++) {
                ItemOption io = trangBi.itemOptions.get(i);
                if (io != null && io.optionTemplate != null && io.optionTemplate.id == optionId) {
                    io.param += param;
                    mergedAfterMarker = true;
                    break;
                }
            }
        }
        if (!mergedAfterMarker) {
            trangBi.itemOptions.add(new ItemOption(optionId, param));
        }

        InventoryService.gI().subQuantityItemsBag(player, daPhaLe, 1);
        CombineService.gI().sendEffectSuccessCombine(player);
        InventoryService.gI().sendItemBags(player);
        Service.gI().sendMoney(player);
        CombineService.gI().reOpenItemCombine(player);
    }

    private static int readCurrentStarCount(Item trangBi) {
        int star102 = 0;
        int star45 = 0;
        for (ItemOption io : trangBi.itemOptions) {
            if (io.optionTemplate.id == CombineSystem.OPTION_SAO_DA_EP) {
                star102 = io.param;
            } else if (io.optionTemplate.id == ConstOption.SAO_PHA_LE) {
                star45 = io.param;
            }
        }
        return star102 > 0 ? star102 : star45;
    }
}
