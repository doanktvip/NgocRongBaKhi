package nro.systems.combine;

import java.util.List;
import nro.consts.ConstFont;
import nro.consts.ConstNpc;
import nro.consts.ConstOption;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.server.managers.CombineRecipeTier.OptionPoolEntry;
import nro.services.InventoryService;
import nro.services.Service;
import nro.utils.Util;

/**
 * Giam dinh doc lap Dong 1 (index 0) va Dong 2 (index 1) cua Sach Tuyet Ky.
 * Dong 1: giam_dinh_sach_tuyet_ky_c1 (C1 hoac C2).
 * Dong 2: giam_dinh_sach_tuyet_ky_c2 (chi C2).
 */
public class GiamDinhSach {

    public static final String RECIPE_SLOT_1 = "giam_dinh_sach_tuyet_ky_c1";
    public static final String RECIPE_SLOT_2 = "giam_dinh_sach_tuyet_ky_c2";

    private static final int BUA_GIAM_DINH_ID = 1284;
    private static final int DEFAULT_BUA_QTY = 1;

    private static final List<OptionPoolEntry> DEFAULT_POOL_C1 = List.of(
            new OptionPoolEntry(ConstOption.SUC_DANH_PERCENT, 1, 5, 1),
            new OptionPoolEntry(ConstOption.CHI_MANG_PERCENT, 1, 3, 1),
            new OptionPoolEntry(ConstOption.HP_PERCENT, 3, 8, 1),
            new OptionPoolEntry(ConstOption.KI_PERCENT, 3, 8, 1),
            new OptionPoolEntry(ConstOption.GIAP_PERCENT, 2, 5, 1),
            new OptionPoolEntry(ConstOption.NE_DON_PERCENT, 2, 5, 1),
            new OptionPoolEntry(ConstOption.TNSM_PERCENT, 5, 15, 1)
    );

    private static final List<OptionPoolEntry> DEFAULT_POOL_C2 = List.of(
            new OptionPoolEntry(ConstOption.SUC_DANH_PERCENT, 3, 8, 1),
            new OptionPoolEntry(ConstOption.CHI_MANG_PERCENT, 2, 5, 1),
            new OptionPoolEntry(ConstOption.HP_PERCENT, 5, 12, 1),
            new OptionPoolEntry(ConstOption.KI_PERCENT, 5, 12, 1),
            new OptionPoolEntry(ConstOption.GIAP_PERCENT, 4, 8, 1),
            new OptionPoolEntry(ConstOption.NE_DON_PERCENT, 4, 8, 1),
            new OptionPoolEntry(ConstOption.TNSM_PERCENT, 10, 25, 1)
    );

    public static void showInfoCombine(Player player) {
        showInfoCombineSlot(player, 0);
    }

    public static void showInfoCombine2(Player player) {
        showInfoCombineSlot(player, 1);
    }

    public static void giamDinhSach(Player player) {
        giamDinhSlot(player, 0);
    }

    public static void giamDinhSach2(Player player) {
        giamDinhSlot(player, 1);
    }

    private static void showInfoCombineSlot(Player player, int slotIndex) {
        String recipeCode = slotIndex == 0 ? RECIPE_SLOT_1 : RECIPE_SLOT_2;
        if (player.combineNew.itemsCombine.size() != 2) {
            Service.gI().sendDialogMessage(player, "Cần Sách Tuyệt Kỹ và Bùa giám định.");
            return;
        }

        Item sach = null;
        Item bua = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (item == null || !item.isNotNullItem() || item.template == null) {
                continue;
            }
            if (slotIndex == 0 && (item.isSachTuyetKy() || item.isSachTuyetKy2())) {
                sach = item;
            } else if (slotIndex == 1 && item.isSachTuyetKy2()) {
                sach = item;
            } else if (item.template.id == BUA_GIAM_DINH_ID) {
                bua = item;
            }
        }

        if (sach == null || bua == null) {
            String msg = slotIndex == 0
                    ? "Cần Sách Tuyệt Kỹ (C1 hoặc C2) và Bùa giám định."
                    : "Cần Sách Tuyệt Kỹ Cấp 2 và Bùa giám định.";
            Service.gI().sendDialogMessage(player, msg);
            return;
        }

        if (sach.itemOptions == null || sach.itemOptions.size() <= slotIndex
                || sach.itemOptions.get(slotIndex) == null
                || sach.itemOptions.get(slotIndex).optionTemplate == null
                || sach.itemOptions.get(slotIndex).optionTemplate.id != ConstOption.CHUA_GIAM_DINH) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Dòng " + (slotIndex + 1) + " đã được giám định hoặc không thể giám định.", "Đóng");
            return;
        }

        int reqBua = CombineRecipeManager.getMaterialQty(recipeCode, 1, BUA_GIAM_DINH_ID, DEFAULT_BUA_QTY);
        String text = ConstFont.BOLD_GREEN
                + "Giám định Dòng " + (slotIndex + 1) + " của " + sach.template.name + "?\n"
                + (bua.quantity >= reqBua ? ConstFont.BOLD_BLUE : ConstFont.BOLD_RED)
                + "Bùa giám định " + bua.quantity + "/" + reqBua;

        if (bua.quantity < reqBua) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, text, "Đóng");
            return;
        }

        CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, text,
                "Giám định Dòng " + (slotIndex + 1), "Từ chối");
    }

    private static void giamDinhSlot(Player player, int slotIndex) {
        String recipeCode = slotIndex == 0 ? RECIPE_SLOT_1 : RECIPE_SLOT_2;
        if (player.combineNew.itemsCombine.size() != 2) {
            return;
        }

        Item sach = null;
        Item bua = null;
        for (Item item : player.combineNew.itemsCombine) {
            if (item == null || !item.isNotNullItem() || item.template == null) {
                continue;
            }
            if (slotIndex == 0 && (item.isSachTuyetKy() || item.isSachTuyetKy2())) {
                sach = item;
            } else if (slotIndex == 1 && item.isSachTuyetKy2()) {
                sach = item;
            } else if (item.template.id == BUA_GIAM_DINH_ID) {
                bua = item;
            }
        }

        int reqBua = CombineRecipeManager.getMaterialQty(recipeCode, 1, BUA_GIAM_DINH_ID, DEFAULT_BUA_QTY);
        if (sach == null || bua == null || bua.quantity < reqBua) {
            Service.gI().sendThongBao(player, "Không đủ vật phẩm để giám định.");
            return;
        }

        if (sach.itemOptions == null || sach.itemOptions.size() <= slotIndex
                || sach.itemOptions.get(slotIndex) == null
                || sach.itemOptions.get(slotIndex).optionTemplate == null
                || sach.itemOptions.get(slotIndex).optionTemplate.id != ConstOption.CHUA_GIAM_DINH) {
            Service.gI().sendServerMessage(player, "Dòng " + (slotIndex + 1) + " không ở trạng thái chưa giám định.");
            return;
        }

        List<OptionPoolEntry> pool = CombineRecipeManager.getOptionPool(recipeCode);
        if (pool == null || pool.isEmpty()) {
            pool = slotIndex == 0 ? DEFAULT_POOL_C1 : DEFAULT_POOL_C2;
        }

        OptionPoolEntry picked = CombineRecipeManager.pickWeightedOption(pool);
        if (picked == null) {
            return;
        }
        int rolledValue = Util.nextInt(picked.min(), Math.max(picked.min(), picked.max()));

        // Chi tac dong dung index 0 (dong 1) hoac index 1 (dong 2), khong anh huong dong con lai
        sach.itemOptions.set(slotIndex, new Item.ItemOption(picked.optionId(), rolledValue));

        CombineService.gI().sendEffectSuccessCombine(player);
        InventoryService.gI().subQuantityItemsBag(player, bua, reqBua);
        InventoryService.gI().sendItemBags(player);
        CombineService.gI().reOpenItemCombine(player);
    }
}
