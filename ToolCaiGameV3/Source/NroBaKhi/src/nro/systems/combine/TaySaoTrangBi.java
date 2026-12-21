package nro.systems.combine;

import nro.consts.ConstNpc;
import nro.consts.ConstOption;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.player.Player;
import nro.services.InventoryService;
import nro.services.Service;
import nro.utils.Util;

/**
 * Tinh nang Tay sao trang bi: go sach sao pha le da ep ve 0, giu nguyen so lo da duc (107),
 * trang thai cuong hoa lo 8-9 (228) va chi so goc cua trang bi.
 */
public class TaySaoTrangBi {

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() != 1) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Hãy chọn 1 trang bị đã ép sao pha lê để tẩy sao", "Đóng");
            return;
        }

        Item trangBi = player.combineNew.itemsCombine.get(0);
        if (!CombineSystem.isTrangBiPhaLeHoa(trangBi)) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Vật phẩm này không thể tẩy sao", "Đóng");
            return;
        }

        int star = readCurrentStarCount(trangBi);
        if (star <= 0) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Trang bị này chưa ép sao pha lê nào", "Đóng");
            return;
        }

        int starEmpty = 0;
        int reinforced = 0;
        for (ItemOption io : trangBi.itemOptions) {
            if (io.optionTemplate.id == CombineSystem.OPTION_LO_SAO_PHA_LE) {
                starEmpty = io.param;
            } else if (io.optionTemplate.id == CombineSystem.OPTION_CUONG_HOA_LO) {
                reinforced = io.param;
            }
        }

        long goldCost = CombineSystem.getGoldTaySao(star);
        int gemCost = CombineSystem.getGemTaySao(star);
        player.combineNew.goldCombine = (int) Math.min(Integer.MAX_VALUE, goldCost);
        player.combineNew.gemCombine = gemCost;

        String npcSay = trangBi.template.name + "\n"
                + "|2|Đang ép: " + star + " sao pha lê\n"
                + "|2|Số lỗ đã đục: " + starEmpty + " (được giữ nguyên)\n";
        if (reinforced >= 8) {
            npcSay += "|2|Cường hóa lỗ: tới lỗ " + reinforced + " (được giữ nguyên)\n";
        }
        npcSay += "|7|Lưu ý: Xóa toàn bộ sao về 0, KHÔNG hoàn lại sao cũ\n"
                + "|2|Tỉ lệ thành công: 100%\n"
                + "|1|Cần " + Util.numberToMoney(player.combineNew.goldCombine) + " vàng\n"
                + "|1|Cần " + Util.numberToMoney(gemCost) + " ngọc";

        if (player.inventory.gold < player.combineNew.goldCombine) {
            npcSay += "\n|7|Còn thiếu " + Util.numberToMoney(player.combineNew.goldCombine - player.inventory.gold) + " vàng";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else if (player.inventory.gem < gemCost) {
            npcSay += "\n|7|Còn thiếu " + Util.numberToMoney(gemCost - player.inventory.gem) + " ngọc";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay,
                    "Tẩy sao\n" + Util.numberToMoney(player.combineNew.goldCombine) + " vàng\n"
                    + Util.numberToMoney(gemCost) + " ngọc", "Từ chối");
        }
    }

    public static void taySaoTrangBi(Player player) {
        if (player.combineNew.itemsCombine.size() != 1) {
            return;
        }

        Item trangBi = player.combineNew.itemsCombine.get(0);
        if (!CombineSystem.isTrangBiPhaLeHoa(trangBi)) {
            return;
        }

        int star = readCurrentStarCount(trangBi);
        if (star <= 0) {
            Service.gI().sendThongBao(player, "Trang bị này chưa ép sao pha lê nào");
            return;
        }

        int goldCost = (int) Math.min(Integer.MAX_VALUE, CombineSystem.getGoldTaySao(star));
        int gemCost = CombineSystem.getGemTaySao(star);

        if (player.inventory.gold < goldCost) {
            Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện");
            return;
        }
        if (player.inventory.gem < gemCost) {
            Service.gI().sendThongBao(player, "Không đủ ngọc để thực hiện");
            return;
        }

        player.inventory.gold -= goldCost;
        player.inventory.subGem(gemCost);

        // Xoa sach cac dong chi so sao pha le nam sau marker 102 (khong bao gio cham chi so goc)
        int idx102 = -1;
        for (int i = 0; i < trangBi.itemOptions.size(); i++) {
            ItemOption io = trangBi.itemOptions.get(i);
            if (io != null && io.optionTemplate != null && io.optionTemplate.id == CombineSystem.OPTION_SAO_DA_EP) {
                idx102 = i;
                break;
            }
        }

        if (idx102 >= 0) {
            for (int i = trangBi.itemOptions.size() - 1; i > idx102; i--) {
                ItemOption io = trangBi.itemOptions.get(i);
                if (io != null && io.optionTemplate != null
                        && CombineSystem.isSaoPhaLeOptionId(io.optionTemplate.id)) {
                    trangBi.itemOptions.remove(i);
                }
            }
        }

        // Xoa marker 102 va legacy 45 (duyet nguoc tranh ConcurrentModificationException)
        for (int i = trangBi.itemOptions.size() - 1; i >= 0; i--) {
            ItemOption io = trangBi.itemOptions.get(i);
            if (io != null && io.optionTemplate != null
                    && (io.optionTemplate.id == CombineSystem.OPTION_SAO_DA_EP
                    || io.optionTemplate.id == ConstOption.SAO_PHA_LE)) {
                trangBi.itemOptions.remove(i);
            }
        }

        CombineService.gI().sendEffectSuccessCombine(player);
        CombineService.gI().baHatMit.npcChat(player, "Đã tẩy sạch " + star + " sao pha lê trên trang bị!");
        InventoryService.gI().sendItemBags(player);
        Service.gI().sendMoney(player);
        CombineService.gI().reOpenItemCombine(player);
    }

    private static int readCurrentStarCount(Item trangBi) {
        int star102 = 0;
        int star45 = 0;
        for (ItemOption io : trangBi.itemOptions) {
            if (io != null && io.optionTemplate != null) {
                if (io.optionTemplate.id == CombineSystem.OPTION_SAO_DA_EP) {
                    star102 = io.param;
                } else if (io.optionTemplate.id == ConstOption.SAO_PHA_LE) {
                    star45 = io.param;
                }
            }
        }
        return star102 > 0 ? star102 : star45;
    }
}
