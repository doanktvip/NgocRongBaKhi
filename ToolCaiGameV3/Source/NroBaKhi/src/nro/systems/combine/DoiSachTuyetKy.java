package nro.systems.combine;

import java.util.ArrayList;
import nro.consts.ConstFont;
import nro.consts.ConstNpc;
import nro.consts.ConstOption;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.Service;
import nro.utils.Util;

/**
 * Doi 10 Cuon sach cu (1283) + 1 Kim bam giay (1285) -> Sach Tuyet Ky Cap 1 (1044/1211/1212).
 * Cau truc chuan C1: [0: #107=0, 1: #108=5, 2: #46=1000, 3: #47=40, 4: #39=0].
 */
public class DoiSachTuyetKy {

    public static final String RECIPE_CODE = "doi_sach_tuyet_ky_c1";

    private static final int CUON_SACH_CU_ID = 1283;
    private static final int KIM_BAM_GIAY_ID = 1285;
    private static final int CON_DAU_ID = 1794;

    private static final int DEFAULT_REQUIRED_CUON = 10;
    private static final int DEFAULT_FAIL_CUON = 5;
    private static final int DEFAULT_REQUIRED_KIM = 1;
    private static final int DEFAULT_FAIL_KIM = 1;
    private static final int DEFAULT_REQUIRED_CON_DAU = 1;
    private static final double DEFAULT_SUCCESS_RATE = 20.0;
    private static final double DEFAULT_SEAL_SUCCESS_RATE = 100.0;
    private static final int DEFAULT_WASH_COUNT = 5;
    private static final int DEFAULT_DURABILITY = 1000;
    private static final int DEFAULT_REQ_POWER_TI = 40;

    private static final short[] SACH_IDS = new short[]{1044, 1211, 1212};

    public static void showCombine(Player player) {
        int reqCuon = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, CUON_SACH_CU_ID, DEFAULT_REQUIRED_CUON);
        int failCuon = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, CUON_SACH_CU_ID, DEFAULT_FAIL_CUON);
        int reqKim = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, KIM_BAM_GIAY_ID, DEFAULT_REQUIRED_KIM);
        int failKim = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, KIM_BAM_GIAY_ID, DEFAULT_FAIL_KIM);
        int sealId = CombineRecipeManager.getExtraInt(RECIPE_CODE, "seal_item_id", CON_DAU_ID);
        int reqConDau = CombineRecipeManager.getExtraInt(RECIPE_CODE, "seal_qty", DEFAULT_REQUIRED_CON_DAU);
        double successRate = CombineRecipeManager.getSuccessRateDouble(RECIPE_CODE, 1, DEFAULT_SUCCESS_RATE);
        double sealRate = CombineRecipeManager.getExtraInt(RECIPE_CODE, "seal_success_rate", (int) DEFAULT_SEAL_SUCCESS_RATE);

        Item cuonSachCu = InventoryService.gI().findItemBag(player, CUON_SACH_CU_ID);
        Item kimBamGiay = InventoryService.gI().findItemBag(player, KIM_BAM_GIAY_ID);
        Item conDau = InventoryService.gI().findItemBag(player, sealId);

        int qtyCuon = cuonSachCu != null ? cuonSachCu.quantity : 0;
        int qtyKim = kimBamGiay != null ? kimBamGiay.quantity : 0;
        int qtyConDau = conDau != null ? conDau.quantity : 0;
        boolean hasAllMaterials = qtyCuon >= reqCuon && qtyKim >= reqKim;

        StringBuilder text = new StringBuilder();
        text.append(ConstFont.BOLD_GREEN).append("Đổi Sách Tuyệt Kỹ Cấp 1\n")
                .append(formatRequirement("Cuốn sách cũ", qtyCuon, reqCuon))
                .append(formatRequirement("Kìm bấm giấy", qtyKim, reqKim))
                .append(hasAllMaterials ? ConstFont.BOLD_BLUE : ConstFont.BOLD_RED)
                .append("Tỉ lệ thành công: ").append(formatRate(successRate)).append("%\n")
                .append(ConstFont.BOLD_RED).append("Thất bại mất ")
                .append(failCuon).append(" Cuốn sách cũ và ").append(failKim).append(" Kìm bấm giấy\n")
                .append(ConstFont.BOLD_RED).append("Dùng kèm ").append(reqConDau)
                .append(" Con dấu tỉ lệ thành công là ").append(formatRate(sealRate)).append("%\n");

        if (!hasAllMaterials) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, text.toString(), "Từ chối");
        } else if (qtyConDau >= reqConDau) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.DOI_SACH_TUYET_KY, text.toString(),
                    "Đồng ý", "Dùng con dấu", "Từ chối");
        } else {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.DOI_SACH_TUYET_KY, text.toString(),
                    "Đồng ý", "Từ chối");
        }
    }

    public static void doiSachTuyetKy(Player player, boolean useConDau) {
        if (InventoryService.gI().getCountEmptyBag(player) == 0) {
            Service.gI().sendThongBao(player, "Cần 1 ô trống trong hành trang.");
            return;
        }

        int reqCuon = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, CUON_SACH_CU_ID, DEFAULT_REQUIRED_CUON);
        int failCuon = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, CUON_SACH_CU_ID, DEFAULT_FAIL_CUON);
        int reqKim = CombineRecipeManager.getMaterialQty(RECIPE_CODE, 1, KIM_BAM_GIAY_ID, DEFAULT_REQUIRED_KIM);
        int failKim = CombineRecipeManager.getMaterialFailQty(RECIPE_CODE, 1, KIM_BAM_GIAY_ID, DEFAULT_FAIL_KIM);
        int sealId = CombineRecipeManager.getExtraInt(RECIPE_CODE, "seal_item_id", CON_DAU_ID);
        int reqConDau = CombineRecipeManager.getExtraInt(RECIPE_CODE, "seal_qty", DEFAULT_REQUIRED_CON_DAU);
        double successRate = CombineRecipeManager.getSuccessRateDouble(RECIPE_CODE, 1, DEFAULT_SUCCESS_RATE);
        double sealRate = CombineRecipeManager.getExtraInt(RECIPE_CODE, "seal_success_rate", (int) DEFAULT_SEAL_SUCCESS_RATE);

        Item cuonSachCu = InventoryService.gI().findItemBag(player, CUON_SACH_CU_ID);
        Item kimBamGiay = InventoryService.gI().findItemBag(player, KIM_BAM_GIAY_ID);
        Item conDau = useConDau ? InventoryService.gI().findItemBag(player, sealId) : null;

        if (cuonSachCu == null || cuonSachCu.quantity < reqCuon
                || kimBamGiay == null || kimBamGiay.quantity < reqKim
                || (useConDau && (conDau == null || conDau.quantity < reqConDau))) {
            Service.gI().sendThongBao(player, "Bạn không đủ nguyên liệu để đổi sách.");
            return;
        }

        CombineService.gI().sendAddItemCombine(player, ConstNpc.BA_HAT_MIT, cuonSachCu, kimBamGiay, conDau);
        double effectiveRate = useConDau ? sealRate : successRate;

        if (Util.isTrue((float) effectiveRate, 100L)) {
            processSuccess(player, cuonSachCu, kimBamGiay, conDau, useConDau, reqCuon, reqKim, reqConDau);
        } else {
            processFailure(player, cuonSachCu, kimBamGiay, conDau, useConDau, failCuon, failKim, reqConDau);
        }
    }

    private static String formatRequirement(String itemName, int current, int required) {
        return (current >= required ? ConstFont.BOLD_BLUE : ConstFont.BOLD_RED)
                + itemName + " " + current + "/" + required + "\n";
    }

    private static String formatRate(double rate) {
        return rate == Math.rint(rate) ? String.valueOf((int) rate) : String.valueOf(rate);
    }

    private static void processSuccess(Player player, Item cuonSachCu, Item kimBamGiay, Item conDau,
            boolean useConDau, int reqCuon, int reqKim, int reqConDau) {
        InventoryService.gI().subQuantityItemsBag(player, cuonSachCu, reqCuon);
        InventoryService.gI().subQuantityItemsBag(player, kimBamGiay, reqKim);
        if (useConDau && conDau != null) {
            InventoryService.gI().subQuantityItemsBag(player, conDau, reqConDau);
        }
        Item sachTuyetKy = createSachCap1();
        InventoryService.gI().addItemBag(player, sachTuyetKy);
        InventoryService.gI().sendItemBags(player);

        CombineService.gI().sendEffSuccessVip(player, sachTuyetKy.template.iconID);
        Util.setTimeout(() -> {
            Service.gI().sendServerMessage(player, "Bạn nhận được " + sachTuyetKy.template.name);
            CombineService.gI().baHatMit.npcChat(player, "Chúc mừng con nhé");
        }, 2000);
    }

    private static void processFailure(Player player, Item cuonSachCu, Item kimBamGiay, Item conDau,
            boolean useConDau, int failCuon, int failKim, int reqConDau) {
        if (failCuon > 0) {
            InventoryService.gI().subQuantityItemsBag(player, cuonSachCu, failCuon);
        }
        if (failKim > 0) {
            InventoryService.gI().subQuantityItemsBag(player, kimBamGiay, failKim);
        }
        if (useConDau && conDau != null && reqConDau > 0) {
            InventoryService.gI().subQuantityItemsBag(player, conDau, reqConDau);
        }
        InventoryService.gI().sendItemBags(player);

        CombineService.gI().sendEffFailVip(player);
        String[] failMessages = {
            "Chúc con may mắn lần sau, đừng buồn con nhé.",
            "Xịt rồi! Lại tốn giấy, tiếc ghê!",
            "Con có chắc là đã cầu nguyện trước khi đập không?",
            "Hên xui mà, biết đâu lần sau ăn luôn!",
            "Không sao, nhân phẩm ngủ quên chút thôi.",
            "Bình tĩnh, rồi cũng lên!",
            "Lại xịt, hay là đi xin vía trước đã?",
            "Làm lại đi, ta tin con sẽ thành công!"
        };
        Util.setTimeout(() -> CombineService.gI().baHatMit.npcChat(player,
                failMessages[Util.nextInt(failMessages.length)]), 2000);
    }

    /**
     * Luon tao dung 1 dong #107 o index 0, tiep theo #108=5, #46=1000, #47=40, #39=0.
     */
    private static Item createSachCap1() {
        short itemId = SACH_IDS[Util.nextInt(SACH_IDS.length)];
        Item sach = ItemService.gI().createNewItem(itemId);
        if (sach.itemOptions == null) {
            sach.itemOptions = new ArrayList<>();
        }
        sach.itemOptions.clear();
        sach.itemOptions.add(new Item.ItemOption(ConstOption.CHUA_GIAM_DINH, 0));
        sach.itemOptions.add(new Item.ItemOption(ConstOption.SO_LAN_TAY, DEFAULT_WASH_COUNT));
        sach.itemOptions.add(new Item.ItemOption(ConstOption.DO_BEN, DEFAULT_DURABILITY));
        sach.itemOptions.add(new Item.ItemOption(ConstOption.YEU_CAU_SUC_MANH_TI, DEFAULT_REQ_POWER_TI));
        sach.itemOptions.add(new Item.ItemOption(ConstOption.KHONG_THE_GIAO_DICH, 0));
        return sach;
    }
}
