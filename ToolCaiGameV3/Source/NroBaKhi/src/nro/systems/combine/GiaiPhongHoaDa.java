package nro.systems.combine;

import java.util.ArrayList;
import nro.consts.ConstNpc;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.models.player.system.Template.ItemTemplate;
import nro.server.managers.CombineRecipeManager;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.Service;
import nro.utils.Util;

/**
 * Giai phong hoa 1 trong 5 loai Da phong hoa (362, 569, 589, 712, 714) bang Binh nuoc phep (226)
 * thanh Da nguyen ban tuong ung (543, 585, 670, 713, 715).
 */
public class GiaiPhongHoaDa {

    private static final long DEFAULT_GOLD = 50_000_000L;
    private static final int DEFAULT_GEM = 10;
    private static final double DEFAULT_RATIO = 50.0;
    private static final int DEFAULT_NUOC_PHEP_QTY = 1;

    public static void showInfoCombine(Player player) {
        if (InventoryService.gI().getCountEmptyBag(player) <= 0) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Hành trang cần ít nhất 1 chỗ trống", "Đóng");
            return;
        }
        if (player.combineNew.itemsCombine.size() != 2) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 Đá phong hóa và 1 Bình nước phép", "Đóng");
            return;
        }

        Item daPhongHoa = null;
        Item nuocPhep = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (item == null || !item.isNotNullItem() || item.template == null) {
                continue;
            }
            if (CombineSystem.isDaPhongHoa(item.template.id)) {
                daPhongHoa = item;
            } else if (item.template.id == CombineSystem.ITEM_BINH_NUOC_PHEP) {
                nuocPhep = item;
            }
        }

        if (daPhongHoa == null || nuocPhep == null) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần 1 Đá phong hóa (362, 569, 589, 712, 714) và 1 Bình nước phép", "Đóng");
            return;
        }

        int targetId = CombineSystem.getDaNguyenBanFromPhongHoa(daPhongHoa.template.id);
        ItemTemplate targetTpl = ItemService.gI().getTemplate(targetId);
        if (targetId <= 0 || targetTpl == null) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Không tìm thấy Đá nguyên bản tương ứng", "Đóng");
            return;
        }

        long gold = CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, DEFAULT_GOLD);
        int gem = CombineRecipeManager.getGemCost(CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, DEFAULT_GEM);
        double ratio = CombineRecipeManager.getSuccessRateDouble(CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, DEFAULT_RATIO);
        int nuocPhepQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, CombineSystem.ITEM_BINH_NUOC_PHEP, DEFAULT_NUOC_PHEP_QTY);
        int nuocPhepFailQty = CombineRecipeManager.getMaterialFailQty(
                CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, CombineSystem.ITEM_BINH_NUOC_PHEP, nuocPhepQty);

        if (nuocPhep.quantity < nuocPhepQty) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần " + nuocPhepQty + " Bình nước phép", "Đóng");
            return;
        }

        player.combineNew.goldCombine = (int) Math.min(Integer.MAX_VALUE, gold);
        player.combineNew.gemCombine = gem;
        player.combineNew.ratioCombine = (float) ratio;

        String npcSay = "|2|" + daPhongHoa.template.name + " -> " + targetTpl.name + "\n"
                + "|2|Tỉ lệ thành công: " + formatRate(ratio) + "%\n"
                + "|2|Cần " + nuocPhepQty + " " + nuocPhep.template.name + "\n"
                + "|1|Cần: " + Util.numberToMoney(player.combineNew.goldCombine) + " vàng\n"
                + "|1|Cần: " + Util.numberToMoney(gem) + " ngọc\n"
                + "|7|Thất bại -" + nuocPhepFailQty + " Bình nước phép, giữ nguyên Đá phong hóa";

        if (player.inventory.gold < player.combineNew.goldCombine) {
            npcSay += "\n|7|Còn thiếu " + Util.numberToMoney(player.combineNew.goldCombine - player.inventory.gold) + " vàng";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else if (player.inventory.gem < gem) {
            npcSay += "\n|7|Còn thiếu " + Util.numberToMoney(gem - player.inventory.gem) + " ngọc";
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay, "Đóng");
        } else {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay,
                    "Giải phong hóa\n" + Util.numberToMoney(player.combineNew.goldCombine) + " vàng\n"
                    + Util.numberToMoney(gem) + " ngọc", "Từ chối");
        }
    }

    public static void giaiPhongHoaDa(Player player) {
        if (player.combineNew.itemsCombine.size() != 2) {
            return;
        }
        if (InventoryService.gI().getCountEmptyBag(player) <= 0) {
            Service.gI().sendThongBao(player, "Hành trang cần ít nhất 1 chỗ trống");
            return;
        }

        Item daPhongHoa = null;
        Item nuocPhep = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (item == null || !item.isNotNullItem() || item.template == null) {
                continue;
            }
            if (CombineSystem.isDaPhongHoa(item.template.id)) {
                daPhongHoa = item;
            } else if (item.template.id == CombineSystem.ITEM_BINH_NUOC_PHEP) {
                nuocPhep = item;
            }
        }
        if (daPhongHoa == null || nuocPhep == null) {
            return;
        }

        int targetId = CombineSystem.getDaNguyenBanFromPhongHoa(daPhongHoa.template.id);
        if (targetId <= 0) {
            Service.gI().sendThongBao(player, "Không tìm thấy Đá nguyên bản tương ứng");
            return;
        }

        int gold = (int) Math.min(Integer.MAX_VALUE,
                CombineRecipeManager.getGoldCost(CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, DEFAULT_GOLD));
        int gem = CombineRecipeManager.getGemCost(CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, DEFAULT_GEM);
        double ratio = CombineRecipeManager.getSuccessRateDouble(CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, DEFAULT_RATIO);
        int nuocPhepQty = CombineRecipeManager.getMaterialQty(
                CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, CombineSystem.ITEM_BINH_NUOC_PHEP, DEFAULT_NUOC_PHEP_QTY);
        int nuocPhepFailQty = CombineRecipeManager.getMaterialFailQty(
                CombineSystem.RECIPE_GIAI_PHONG_HOA_DA, 1, CombineSystem.ITEM_BINH_NUOC_PHEP, nuocPhepQty);

        if (nuocPhep.quantity < nuocPhepQty) {
            Service.gI().sendThongBao(player, "Không đủ Bình nước phép");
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
        player.inventory.subGem(gem);

        if (Util.isTrue((float) ratio, 100L)) {
            Item newItem = ItemService.gI().createNewItem((short) targetId, 1);
            if (newItem.itemOptions == null) {
                newItem.itemOptions = new ArrayList<>();
            }
            InventoryService.gI().addItemBag(player, newItem);
            InventoryService.gI().subQuantityItemsBag(player, daPhongHoa, 1);
            InventoryService.gI().subQuantityItemsBag(player, nuocPhep, nuocPhepQty);
            CombineService.gI().sendEffectSuccessCombine(player);
            CombineService.gI().baHatMit.npcChat(player, "Chúc mừng con đã giải phong hóa thành công " + newItem.template.name + "!");
        } else {
            if (nuocPhepFailQty > 0) {
                InventoryService.gI().subQuantityItemsBag(player, nuocPhep, nuocPhepFailQty);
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
