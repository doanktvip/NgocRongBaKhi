package nro.systems.combine;

import java.util.Map;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 */
public class CombineSystem {

    private static final Map<Integer, Integer> DA_PHA_LE_OPTIONS = Map.ofEntries(
            Map.entry(20, 77),
            Map.entry(19, 103),
            Map.entry(18, 80),
            Map.entry(17, 81),
            Map.entry(16, 50),
            Map.entry(15, 94),
            Map.entry(14, 108),
            Map.entry(441, 95),
            Map.entry(442, 96),
            Map.entry(443, 97),
            Map.entry(444, 98),
            Map.entry(445, 99),
            Map.entry(446, 100),
            Map.entry(447, 101)
    );

    private static final Map<Integer, Integer> DA_PHA_LE_PARAMS = Map.ofEntries(
            Map.entry(20, 5),
            Map.entry(19, 5),
            Map.entry(18, 5),
            Map.entry(17, 5),
            Map.entry(16, 3),
            Map.entry(15, 2),
            Map.entry(14, 2),
            Map.entry(441, 5),
            Map.entry(442, 5),
            Map.entry(443, 5),
            Map.entry(444, 3),
            Map.entry(445, 3),
            Map.entry(446, 5),
            Map.entry(447, 5)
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
    private static final Map<Integer, Integer> ITEM_TYPE_TO_UPGRADE_STONE = Map.of(
            0, 223,
            1, 222,
            2, 224,
            3, 221,
            4, 220
    );
    private static final int[] COUNT_DA_NANG_CAP = {3, 7, 11, 17, 23, 35, 50, 70};
    private static final int[] GOLD_NANG_CAP = {10_000, 70_000, 300_000, 1_500_000, 7_000_000, 23_000_000, 100_000_000, 250_000_000};
    private static final double[] RATIO_NANG_CAP = {80, 50, 20, 10, 7, 5, 1, 0.3, 5, 1, 0.3, 0.3, 0.3};

    public static boolean isTrangBiPhaLeHoa(Item item) {
        return item != null && item.isNotNullItem() && (item.template.type < 5 || item.template.type == 32);
    }

    public static boolean isDaPhaLe(Item item) {
        return item != null && item.template != null && (item.template.type == 30 || (item.template.id >= 14 && item.template.id <= 20));
    }

    public static int getGemEpSao(int star) {
        return (star >= 0 && star <= 8) ? 10 : 0;
    }

    public static int getOptionDaPhaLe(Item daPhaLe) {
        if (daPhaLe.template.type == 30) {
            return daPhaLe.itemOptions.get(0).optionTemplate.id;
        }
        return DA_PHA_LE_OPTIONS.getOrDefault(daPhaLe.template.id, -1);
    }

    public static int getParamDaPhaLe(Item daPhaLe) {
        if (daPhaLe.template.type == 30) {
            return daPhaLe.itemOptions.get(0).param;
        }
        return DA_PHA_LE_PARAMS.getOrDefault(daPhaLe.template.id, -1);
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

    public static boolean isCoupleItemNangCapCheck(Item trangBi, Item daNangCap) {
        if (trangBi == null || daNangCap == null) {
            return false;
        }
        Integer expectedStoneId = ITEM_TYPE_TO_UPGRADE_STONE.get(trangBi.template.type);
        return expectedStoneId != null && expectedStoneId == daNangCap.template.id;
    }

    public static int getCountDaNangCapDo(int level) {
        return (level >= 0 && level < COUNT_DA_NANG_CAP.length) ? COUNT_DA_NANG_CAP[level] : 0;
    }

    public static int getCountDaBaoVe(int level) {
        return 1;
    }

    public static int getGoldNangCapDo(int level) {
        return (level >= 0 && level < GOLD_NANG_CAP.length) ? GOLD_NANG_CAP[level] : 0;
    }

    public static double getTileNangCapDo(int level) {
        return (level >= 0 && level < RATIO_NANG_CAP.length) ? RATIO_NANG_CAP[level] : 0;
    }

    private static boolean rollSuccess(Player player, Item.ItemOption optionStar) {
        boolean successCondition = optionStar == null || optionStar.param <= 10 || Util.isTrue(1, 100_000_000);
        return Util.isTrue(player.combineNew.ratioCombine, 100) && successCondition;
    }
}
