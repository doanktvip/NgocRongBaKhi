package nro.systems.combine;

import nro.consts.ConstNpc;
import nro.consts.ConstOption;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.services.InventoryService;
import nro.services.Service;
import nro.utils.Util;

/**
 * Hoi phuc do ben (#46) cua Sach Tuyet Ky C1/C2 ve 1000.
 * Phi dong tu extra_json: missing * (1.000.000 vang + 1 ngoc).
 */
public class HoiPhucSach {

    public static final String RECIPE_CODE = "hoi_phuc_sach_tuyet_ky";

    private static final int DEFAULT_MAX_DURABILITY = 1000;
    private static final int DEFAULT_GOLD_PER_POINT = 1_000_000;
    private static final int DEFAULT_GEM_PER_POINT = 1;

    public static void showInfoCombine(Player player) {
        if (player.combineNew.itemsCombine.size() != 1) {
            Service.gI().sendDialogMessage(player, "Cần 1 Sách Tuyệt Kỹ bị giảm độ bền để phục hồi.");
            return;
        }
        Item sach = player.combineNew.itemsCombine.get(0);
        if (sach == null || !sach.isNotNullItem() || sach.template == null
                || (!sach.isSachTuyetKy() && !sach.isSachTuyetKy2())) {
            Service.gI().sendDialogMessage(player, "Cần Sách Tuyệt Kỹ để phục hồi.");
            return;
        }

        int maxDurability = CombineRecipeManager.getExtraInt(RECIPE_CODE, "max_durability", DEFAULT_MAX_DURABILITY);
        int doBen = sach.getOptionParam(ConstOption.DO_BEN);
        if (doBen >= maxDurability) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Độ bền của sách đang ở mức tối đa (" + maxDurability + ").", "Đóng");
            return;
        }

        int missing = maxDurability - Math.max(0, doBen);
        long goldPerPoint = CombineRecipeManager.getExtraInt(RECIPE_CODE, "gold_per_point", DEFAULT_GOLD_PER_POINT);
        int gemPerPoint = CombineRecipeManager.getExtraInt(RECIPE_CODE, "gem_per_point", DEFAULT_GEM_PER_POINT);
        long goldCost = missing * goldPerPoint;
        int gemCost = missing * gemPerPoint;

        StringBuilder text = new StringBuilder();
        text.append("Phục hồi ").append(sach.template.name).append("?\n")
                .append(missing).append(" điểm độ bền cần hồi phục\n")
                .append("Cần ").append(Util.numberToMoney(goldCost)).append(" vàng\n")
                .append("Cần ").append(Util.numberToMoney(gemCost)).append(" ngọc");

        if (player.inventory.gold < goldCost) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, text.toString(),
                    "Còn thiếu\n" + Util.numberToMoney(goldCost - player.inventory.gold) + " vàng");
            return;
        }
        if (player.inventory.getGem() < gemCost) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, text.toString(),
                    "Còn thiếu\n" + Util.numberToMoney(gemCost - player.inventory.getGem()) + " ngọc");
            return;
        }

        CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, text.toString(),
                "Đồng ý", "Từ chối");
    }

    public static void hoiPhucSach(Player player) {
        if (player.combineNew.itemsCombine.size() != 1) {
            return;
        }
        Item sach = player.combineNew.itemsCombine.get(0);
        if (sach == null || !sach.isNotNullItem() || sach.template == null
                || (!sach.isSachTuyetKy() && !sach.isSachTuyetKy2())) {
            return;
        }

        int maxDurability = CombineRecipeManager.getExtraInt(RECIPE_CODE, "max_durability", DEFAULT_MAX_DURABILITY);
        int doBen = sach.getOptionParam(ConstOption.DO_BEN);
        if (doBen >= maxDurability) {
            return;
        }

        int missing = maxDurability - Math.max(0, doBen);
        long goldPerPoint = CombineRecipeManager.getExtraInt(RECIPE_CODE, "gold_per_point", DEFAULT_GOLD_PER_POINT);
        int gemPerPoint = CombineRecipeManager.getExtraInt(RECIPE_CODE, "gem_per_point", DEFAULT_GEM_PER_POINT);
        long goldCost = missing * goldPerPoint;
        int gemCost = missing * gemPerPoint;

        if (player.inventory.gold < goldCost) {
            Service.gI().sendThongBao(player, "Không đủ vàng để phục hồi sách.");
            return;
        }
        if (player.inventory.getGem() < gemCost) {
            Service.gI().sendThongBao(player, "Không đủ ngọc để phục hồi sách.");
            return;
        }

        player.inventory.gold -= goldCost;
        player.inventory.subGem(gemCost);

        boolean updated = false;
        if (sach.itemOptions != null) {
            for (Item.ItemOption io : sach.itemOptions) {
                if (io != null && io.optionTemplate != null && io.optionTemplate.id == ConstOption.DO_BEN) {
                    io.param = maxDurability;
                    updated = true;
                    break;
                }
            }
        }
        if (!updated && sach.itemOptions != null) {
            sach.itemOptions.add(new Item.ItemOption(ConstOption.DO_BEN, maxDurability));
        }

        CombineService.gI().sendEffectSuccessCombine(player);
        Service.gI().sendMoney(player);
        InventoryService.gI().sendItemBags(player);
        CombineService.gI().reOpenItemCombine(player);
    }
}
