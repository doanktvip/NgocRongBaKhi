package nro.systems.combine;

import java.util.ArrayList;
import java.util.Map;
import java.util.Set;
import nro.consts.ConstOption;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.player.Player;
import nro.server.managers.CombineRecipeManager;
import nro.server.managers.CombineRecipeTier;
import nro.server.managers.CombineRecipeTier.MaterialSpec;
import nro.server.managers.CombineRecipeTier.ResultSpec;
import nro.server.managers.CombineRecipeTier.RewardOptionSpec;
import nro.services.ItemService;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 */
public class CombineSystem {

    public static final String RECIPE_PHA_LE_HOA = "pha_le_hoa_trang_bi";
    public static final String RECIPE_CUONG_HOA_LO = "cuong_hoa_lo_sao_pha_le";
    public static final String RECIPE_NANG_CAP_SPL = "nang_cap_sao_pha_le";
    public static final String RECIPE_DANH_BONG_SPL = "danh_bong_sao_pha_le";
    public static final String RECIPE_EP_SAO = "ep_sao_trang_bi";
    public static final String RECIPE_TAY_SAO = "tay_sao_trang_bi";
    public static final String RECIPE_NANG_CAP_VAT_PHAM = "nang_cap_vat_pham";
    public static final String RECIPE_GIAI_PHONG_HOA_DA = "giai_phong_hoa_da";
    public static final String RECIPE_NHAP_NGOC_RONG = "nhap_ngoc_rong";

    public static final int ITEM_HEMATITE = 1423;
    public static final int ITEM_DUI_DUC = 1438;
    public static final int ITEM_DA_MAI = 1439;
    public static final int ITEM_BINH_NUOC_PHEP = 226;
    public static final int ITEM_DA_BAO_VE = 987;
    public static final int ITEM_NGOC_RONG_SIEU_CAP = 1015;
    public static final int ITEM_LO_NUOC_PHEP = 1029;

    public static final int OPTION_SAO_DA_EP = 102;
    public static final int OPTION_LO_SAO_PHA_LE = 107;
    public static final int OPTION_DA_NANG_CAP = 218;
    public static final int OPTION_CUONG_HOA_LO = 228;

    /**
     * Anh xa 9 mau Sao Pha Le Cap 1 -> Cap 2 (luu y C2 dao Trang 1826 / Den 1827).
     */
    private static final Map<Integer, Integer> SPL_CAP1_TO_CAP2 = Map.ofEntries(
            Map.entry(441, 1416), // Do
            Map.entry(442, 1417), // Lam
            Map.entry(443, 1418), // Hong
            Map.entry(444, 1419), // Tim
            Map.entry(445, 1420), // Cam
            Map.entry(446, 1421), // Vang
            Map.entry(447, 1422), // Luc
            Map.entry(964, 1827), // Den
            Map.entry(965, 1826)  // Trang
    );

    /**
     * Anh xa 9 mau Sao Pha Le Cap 2 -> Lap lanh (luu y C2 dao Trang 1826 / Den 1827).
     */
    private static final Map<Integer, Integer> SPL_CAP2_TO_LAP_LANH = Map.ofEntries(
            Map.entry(1416, 1426), // Do
            Map.entry(1417, 1427), // Lam
            Map.entry(1418, 1428), // Hong
            Map.entry(1419, 1429), // Tim
            Map.entry(1420, 1430), // Cam
            Map.entry(1421, 1431), // Vang
            Map.entry(1422, 1432), // Luc
            Map.entry(1827, 1433), // Den
            Map.entry(1826, 1434)  // Trang
    );

    private static final Set<Integer> SPL_LAP_LANH_IDS = Set.of(
            1426, 1427, 1428, 1429, 1430, 1431, 1432, 1433, 1434
    );

    private static final Set<Integer> SPL_OPTION_IDS = Set.of(
            ConstOption.HP_PERCENT,            // 8  - Do
            ConstOption.KI_PERCENT,            // 10 - Lam
            ConstOption.PHAN_SAT_THUONG,       // 25 - Hong
            ConstOption.GIAP_PERCENT,          // 14 - Tim
            ConstOption.SUC_DANH_PERCENT,      // 1  - Cam
            ConstOption.VANG_ROI_QUAI_PERCENT, // 54 - Vang
            ConstOption.TNSM_PERCENT,          // 50 - Luc
            ConstOption.NE_DON_PERCENT,        // 15 - Den
            ConstOption.CHI_MANG_PERCENT,      // 2  - Trang
            80,
            81
    );

    private static final Map<Integer, Integer> DA_PHA_LE_OPTIONS = Map.ofEntries(
            // Ngoc Rong (14..20)
            Map.entry(20, ConstOption.HP_PERCENT),
            Map.entry(19, ConstOption.KI_PERCENT),
            Map.entry(18, 80),
            Map.entry(17, 81),
            Map.entry(16, ConstOption.SUC_DANH_PERCENT),
            Map.entry(15, ConstOption.GIAP_PERCENT),
            Map.entry(14, ConstOption.NE_DON_PERCENT),
            // Sao Pha Le Cap 1 (9 mau)
            Map.entry(441, ConstOption.HP_PERCENT),
            Map.entry(442, ConstOption.KI_PERCENT),
            Map.entry(443, ConstOption.PHAN_SAT_THUONG),
            Map.entry(444, ConstOption.GIAP_PERCENT),
            Map.entry(445, ConstOption.SUC_DANH_PERCENT),
            Map.entry(446, ConstOption.VANG_ROI_QUAI_PERCENT),
            Map.entry(447, ConstOption.TNSM_PERCENT),
            Map.entry(964, ConstOption.NE_DON_PERCENT),
            Map.entry(965, ConstOption.CHI_MANG_PERCENT),
            // Sao Pha Le Cap 2 (9 mau)
            Map.entry(1416, ConstOption.HP_PERCENT),
            Map.entry(1417, ConstOption.KI_PERCENT),
            Map.entry(1418, ConstOption.PHAN_SAT_THUONG),
            Map.entry(1419, ConstOption.GIAP_PERCENT),
            Map.entry(1420, ConstOption.SUC_DANH_PERCENT),
            Map.entry(1421, ConstOption.VANG_ROI_QUAI_PERCENT),
            Map.entry(1422, ConstOption.TNSM_PERCENT),
            Map.entry(1827, ConstOption.NE_DON_PERCENT),
            Map.entry(1826, ConstOption.CHI_MANG_PERCENT),
            // Sao Pha Le Lap lanh (9 mau)
            Map.entry(1426, ConstOption.HP_PERCENT),
            Map.entry(1427, ConstOption.KI_PERCENT),
            Map.entry(1428, ConstOption.PHAN_SAT_THUONG),
            Map.entry(1429, ConstOption.GIAP_PERCENT),
            Map.entry(1430, ConstOption.SUC_DANH_PERCENT),
            Map.entry(1431, ConstOption.VANG_ROI_QUAI_PERCENT),
            Map.entry(1432, ConstOption.TNSM_PERCENT),
            Map.entry(1433, ConstOption.NE_DON_PERCENT),
            Map.entry(1434, ConstOption.CHI_MANG_PERCENT)
    );

    private static final Map<Integer, Integer> DA_PHA_LE_PARAMS = Map.ofEntries(
            // Ngoc Rong (14..20)
            Map.entry(20, 5),
            Map.entry(19, 5),
            Map.entry(18, 5),
            Map.entry(17, 5),
            Map.entry(16, 3),
            Map.entry(15, 2),
            Map.entry(14, 2),
            // Sao Pha Le Cap 1 (+5/+5/+4/+3/+3/+5/+5/+2/+1)
            Map.entry(441, 5),
            Map.entry(442, 5),
            Map.entry(443, 4),
            Map.entry(444, 3),
            Map.entry(445, 3),
            Map.entry(446, 5),
            Map.entry(447, 5),
            Map.entry(964, 2),
            Map.entry(965, 1),
            // Sao Pha Le Cap 2 (+7/+7/+6/+5/+5/+8/+8/+3/+2)
            Map.entry(1416, 7),
            Map.entry(1417, 7),
            Map.entry(1418, 6),
            Map.entry(1419, 5),
            Map.entry(1420, 5),
            Map.entry(1421, 8),
            Map.entry(1422, 8),
            Map.entry(1827, 3),
            Map.entry(1826, 2),
            // Sao Pha Le Lap lanh (+9/+9/+8/+7/+7/+10/+10/+4/+3)
            Map.entry(1426, 9),
            Map.entry(1427, 9),
            Map.entry(1428, 8),
            Map.entry(1429, 7),
            Map.entry(1430, 7),
            Map.entry(1431, 10),
            Map.entry(1432, 10),
            Map.entry(1433, 4),
            Map.entry(1434, 3)
    );

    private static final int[] GOLD_PHA_LE_HOA = {
        5_000_000, 10_000_000, 20_000_000, 40_000_000, 60_000_000, 90_000_000, 120_000_000, 200_000_000, 300_000_000
    };
    private static final float[] RATIO_PHA_LE_HOA = {
        50f, 20f, 10f, 5f, 2f, 1f, 1f, 0.5f, 0.3f, 0.5f, 0.2f, 0.1f, 0.1f
    };
    private static final int[] GEM_PHA_LE_HOA = {
        1, 2, 3, 4, 5, 6, 7, 8, 9, 280, 560, 1120, 2240
    };
    private static final long[] GOLD_TAY_SAO = {
        20_000_000L, 40_000_000L, 70_000_000L, 120_000_000L, 200_000_000L,
        320_000_000L, 500_000_000L, 800_000_000L, 1_200_000_000L
    };
    private static final int[] GEM_TAY_SAO = {
        10, 20, 35, 50, 80, 120, 200, 350, 500
    };
    private static final Map<Integer, Integer> ITEM_TYPE_TO_UPGRADE_STONE = Map.of(
            0, 223,
            1, 222,
            2, 224,
            3, 221,
            4, 220
    );
    private static final Map<Integer, Integer> ITEM_TYPE_TO_GUARANTEED_STONE = Map.of(
            0, 543, // Ao - Da Linh Hon
            1, 715, // Quan - Da Hien Thuc
            2, 713, // Gang - Da Suc Manh
            3, 670, // Giay - Da Thoi Gian
            4, 585  // Rada - Da Khong Gian
    );
    private static final Map<Integer, Integer> PHONG_HOA_TO_NGUYEN_BAN = Map.of(
            362, 543, // Da Linh Hon phong hoa -> Da Linh Hon
            569, 585, // Da Khong Gian phong hoa -> Da Khong Gian
            589, 670, // Da Thoi Gian phong hoa -> Da Thoi Gian
            712, 713, // Da Suc Manh phong hoa -> Da Suc Manh
            714, 715  // Da Hien Thuc phong hoa -> Da Hien Thuc
    );
    private static final byte[] DEFAULT_DOWNGRADE_LEVELS = {2, 4, 6};
    private static final int[] COUNT_DA_NANG_CAP = {3, 7, 11, 17, 23, 35, 50, 70};
    private static final int[] GOLD_NANG_CAP = {10_000, 70_000, 300_000, 1_500_000, 7_000_000, 23_000_000, 100_000_000, 250_000_000};
    private static final double[] RATIO_NANG_CAP = {80, 50, 20, 10, 7, 5, 1, 0.3, 5, 1, 0.3, 0.3, 0.3};

    public static boolean isTrangBiPhaLeHoa(Item item) {
        return item != null && item.isNotNullItem() && (item.template.type < 5 || item.template.type == 32);
    }

    public static boolean isSaoPhaLeCap1(int templateId) {
        return SPL_CAP1_TO_CAP2.containsKey(templateId);
    }

    public static boolean isSaoPhaLeCap2(int templateId) {
        return SPL_CAP2_TO_LAP_LANH.containsKey(templateId);
    }

    public static boolean isSaoPhaLeLapLanh(int templateId) {
        return SPL_LAP_LANH_IDS.contains(templateId);
    }

    public static boolean isSaoPhaLe(int templateId) {
        return isSaoPhaLeCap1(templateId) || isSaoPhaLeCap2(templateId) || isSaoPhaLeLapLanh(templateId);
    }

    public static int getSaoPhaLeCap2Id(int cap1Id) {
        return SPL_CAP1_TO_CAP2.getOrDefault(cap1Id, -1);
    }

    public static int getSaoPhaLeLapLanhId(int cap2Id) {
        return SPL_CAP2_TO_LAP_LANH.getOrDefault(cap2Id, -1);
    }

    public static boolean isSaoPhaLeOptionId(int optionId) {
        return SPL_OPTION_IDS.contains(optionId);
    }

    public static boolean isDaPhaLe(Item item) {
        if (item == null || !item.isNotNullItem() || item.template == null) {
            return false;
        }
        int id = item.template.id;
        return item.template.type == 30 || isSaoPhaLe(id) || (id >= 14 && id <= 20);
    }

    public static int getGemEpSao(int star) {
        return (star >= 0 && star <= 8) ? 10 : 0;
    }

    public static int getOptionDaPhaLe(int templateId) {
        return DA_PHA_LE_OPTIONS.getOrDefault(templateId, -1);
    }

    public static int getParamDaPhaLe(int templateId) {
        return DA_PHA_LE_PARAMS.getOrDefault(templateId, -1);
    }

    public static int getOptionDaPhaLe(Item daPhaLe) {
        if (daPhaLe == null || daPhaLe.template == null) {
            return -1;
        }
        if (daPhaLe.itemOptions != null && !daPhaLe.itemOptions.isEmpty()) {
            for (ItemOption io : daPhaLe.itemOptions) {
                if (io != null && io.optionTemplate != null
                        && (daPhaLe.template.type == 30 || isSaoPhaLeOptionId(io.optionTemplate.id))) {
                    return io.optionTemplate.id;
                }
            }
        }
        return getOptionDaPhaLe(daPhaLe.template.id);
    }

    public static int getParamDaPhaLe(Item daPhaLe) {
        if (daPhaLe == null || daPhaLe.template == null) {
            return -1;
        }
        if (daPhaLe.itemOptions != null && !daPhaLe.itemOptions.isEmpty()) {
            for (ItemOption io : daPhaLe.itemOptions) {
                if (io != null && io.optionTemplate != null
                        && (daPhaLe.template.type == 30 || isSaoPhaLeOptionId(io.optionTemplate.id))) {
                    return io.param;
                }
            }
        }
        return getParamDaPhaLe(daPhaLe.template.id);
    }

    /**
     * Tao vien Sao Pha Le co gan dung option chuan: uu tien doc tu CombineRecipeManager,
     * fallback ve bang 9 mau x 3 bac.
     */
    public static Item createSaoPhaLeItem(int templateId, int quantity, String recipeCode) {
        Item item = ItemService.gI().createNewItem((short) templateId, Math.max(1, quantity));
        if (item.itemOptions == null) {
            item.itemOptions = new ArrayList<>();
        }
        item.itemOptions.clear();

        if (recipeCode != null && !recipeCode.isBlank()) {
            CombineRecipeTier tier = CombineRecipeManager.gI().getTier(recipeCode, 1);
            if (tier != null) {
                for (ResultSpec res : tier.getResults()) {
                    if (res.itemId() == templateId && res.options() != null && !res.options().isEmpty()) {
                        for (RewardOptionSpec op : res.options()) {
                            int val = "fixed_range".equals(op.mode())
                                    ? Util.nextInt(op.min(), Math.max(op.min(), op.max()))
                                    : op.value();
                            item.itemOptions.add(new ItemOption(op.optionId(), val));
                        }
                        return item;
                    }
                }
            }
        }

        int optionId = getOptionDaPhaLe(templateId);
        int param = getParamDaPhaLe(templateId);
        if (optionId >= 0 && param > 0) {
            item.itemOptions.add(new ItemOption(optionId, param));
        }
        return item;
    }

    public static int getGoldPhaLeHoa(int star) {
        return (star >= 0 && star < GOLD_PHA_LE_HOA.length) ? GOLD_PHA_LE_HOA[star] : 0;
    }

    public static float getRatioPhaLeHoa(int star) {
        return (star >= 0 && star < RATIO_PHA_LE_HOA.length) ? RATIO_PHA_LE_HOA[star] : 0;
    }

    public static int getGemPhaLeHoa(int star) {
        return (star >= 0 && star < GEM_PHA_LE_HOA.length) ? GEM_PHA_LE_HOA[star] : 0;
    }

    public static long getGoldTaySao(int star) {
        if (star <= 0) {
            return 0L;
        }
        int idx = Math.min(GOLD_TAY_SAO.length - 1, star - 1);
        long fallback = GOLD_TAY_SAO[idx];
        return CombineRecipeManager.getGoldCost(RECIPE_TAY_SAO, idx + 1, fallback);
    }

    public static int getGemTaySao(int star) {
        if (star <= 0) {
            return 0;
        }
        int idx = Math.min(GEM_TAY_SAO.length - 1, star - 1);
        int fallback = GEM_TAY_SAO[idx];
        return CombineRecipeManager.getGemCost(RECIPE_TAY_SAO, idx + 1, fallback);
    }

    public static boolean isCoupleItemNangCapCheck(Item trangBi, Item daNangCap) {
        if (trangBi == null || daNangCap == null || trangBi.template == null || daNangCap.template == null) {
            return false;
        }
        Integer expectedStoneId = ITEM_TYPE_TO_UPGRADE_STONE.get(trangBi.template.type);
        return expectedStoneId != null && expectedStoneId == daNangCap.template.id;
    }

    public static boolean isDaNangCapCoBan(Item item) {
        if (item == null || !item.isNotNullItem() || item.template == null) {
            return false;
        }
        int id = item.template.id;
        return (id >= 220 && id <= 224) || item.template.type == 14;
    }

    public static boolean isDaPhongHoa(int templateId) {
        return PHONG_HOA_TO_NGUYEN_BAN.containsKey(templateId);
    }

    public static int getDaNguyenBanFromPhongHoa(int templateId) {
        return PHONG_HOA_TO_NGUYEN_BAN.getOrDefault(templateId, -1);
    }

    public static boolean isDaNguyenBan(int templateId) {
        return ITEM_TYPE_TO_GUARANTEED_STONE.containsValue(templateId);
    }

    public static boolean isGuaranteedStoneForItem(Item trangBi, Item stone) {
        if (trangBi == null || stone == null || trangBi.template == null || stone.template == null) {
            return false;
        }
        Integer expectedId = ITEM_TYPE_TO_GUARANTEED_STONE.get(trangBi.template.type);
        return expectedId != null && expectedId == stone.template.id;
    }

    public static int getNangCapExtraInt(int level, String key, int defaultValue) {
        CombineRecipeTier tier = CombineRecipeManager.gI().getTier(RECIPE_NANG_CAP_VAT_PHAM, level + 1);
        return tier != null ? tier.getExtraInt(key, defaultValue) : defaultValue;
    }

    public static boolean isDowngradeLevel(int level) {
        CombineRecipeTier tier = CombineRecipeManager.gI().getTier(RECIPE_NANG_CAP_VAT_PHAM, level + 1);
        byte[] levels = tier != null
                ? tier.getExtraByteArray("downgrade_levels", DEFAULT_DOWNGRADE_LEVELS)
                : DEFAULT_DOWNGRADE_LEVELS;
        for (byte lv : levels) {
            if (lv == level) {
                return true;
            }
        }
        return false;
    }

    public static int getCountDaNangCapDo(int level) {
        int fallback = (level >= 0 && level < COUNT_DA_NANG_CAP.length) ? COUNT_DA_NANG_CAP[level] : 0;
        CombineRecipeTier tier = CombineRecipeManager.gI().getTier(RECIPE_NANG_CAP_VAT_PHAM, level + 1);
        if (tier != null) {
            for (MaterialSpec m : tier.getMaterials()) {
                if ("da_nang_cap_co_ban".equals(m.group()) && m.qty() > 0) {
                    return m.qty();
                }
            }
            if (tier.getMaterials().size() >= 2 && tier.getMaterials().get(1).qty() > 0) {
                return tier.getMaterials().get(1).qty();
            }
        }
        return fallback;
    }

    public static int getCountDaBaoVe(int level) {
        return Math.max(1, getNangCapExtraInt(level, "protect_stone_qty", 1));
    }

    public static int getGoldNangCapDo(int level) {
        long fallback = (level >= 0 && level < GOLD_NANG_CAP.length) ? GOLD_NANG_CAP[level] : 0L;
        long gold = CombineRecipeManager.getGoldCost(RECIPE_NANG_CAP_VAT_PHAM, level + 1, fallback);
        return (int) Math.min(Integer.MAX_VALUE, Math.max(0L, gold));
    }

    public static double getTileNangCapDo(int level) {
        double fallback = (level >= 0 && level < RATIO_NANG_CAP.length) ? RATIO_NANG_CAP[level] : 0.0;
        return CombineRecipeManager.getSuccessRateDouble(RECIPE_NANG_CAP_VAT_PHAM, level + 1, fallback);
    }

    private static boolean rollSuccess(Player player, Item.ItemOption optionStar) {
        boolean successCondition = optionStar == null || optionStar.param <= 10 || Util.isTrue(1, 100_000_000);
        return Util.isTrue(player.combineNew.ratioCombine, 100) && successCondition;
    }
}
