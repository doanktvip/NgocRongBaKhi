package nro.systems.combine;

import java.util.List;
import java.util.Map;
import nro.consts.ConstNpc;
import nro.consts.ConstOption;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.player.Player;
import nro.models.player.system.Template.ItemTemplate;
import nro.server.managers.CombineRecipeManager;
import nro.server.managers.CombineRecipeTier;
import nro.server.managers.CombineRecipeTier.OptionPoolEntry;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.Service;
import nro.utils.Util;

/**
 * Che tao Trang bi Thien Su (che_tao_trang_bi_thien_su) tai NPC Whis (Map 154).
 * Dong bo 100% thong so tu combine_recipes + combine_recipe_tiers (Tier 1: Thuong, Tier 2: VIP).
 */
public class CheTaoTrangBiThienSu {

    public static final String RECIPE_CODE = "che_tao_trang_bi_thien_su";

    private static final int DEFAULT_REQUIRED_SHARDS = 999;
    private static final int DEFAULT_FAIL_SHARD_LOSS = 99;
    private static final long DEFAULT_GOLD_COST = 1_000_000_000L;
    private static final int DEFAULT_GEM_COST = 1_000;
    private static final int DEFAULT_RUBY_COST = 100;
    private static final double DEFAULT_NORMAL_RATE = 15.0;
    private static final double DEFAULT_VIP_RATE = 25.0;
    private static final int DEFAULT_LUCKY_BASE_RATE = 5;

    private static final Map<Integer, Integer> DEFAULT_UPGRADE_BONUS = Map.of(
            1074, 5,
            1075, 10,
            1076, 15,
            1077, 20,
            1078, 25
    );

    private static final Map<Integer, Integer> DEFAULT_LUCKY_BONUS = Map.of(
            1079, 10,
            1080, 20,
            1081, 30,
            1082, 40,
            1083, 50
    );

    private static final List<OptionPoolEntry> DEFAULT_BONUS_POOL = List.of(
            new OptionPoolEntry(ConstOption.SUC_DANH_PERCENT, 3, 8, 1),
            new OptionPoolEntry(ConstOption.CHI_MANG_PERCENT, 1, 4, 1),
            new OptionPoolEntry(ConstOption.SUC_DANH_CHI_MANG_PERCENT, 3, 8, 1),
            new OptionPoolEntry(ConstOption.HP_PERCENT, 5, 12, 1),
            new OptionPoolEntry(ConstOption.KI_PERCENT, 5, 12, 1),
            new OptionPoolEntry(ConstOption.GIAP_PERCENT, 3, 8, 1),
            new OptionPoolEntry(ConstOption.NE_DON_PERCENT, 2, 5, 1)
    );

    private static final short[][] ANGEL_ITEM_IDS = {
        {1048, 1051, 1054, 1057, 1060}, // Trai Dat (0)
        {1049, 1052, 1055, 1058, 1061}, // Namec (1)
        {1050, 1053, 1056, 1059, 1062}  // Xayda (2)
    };

    private record AngelSelection(Item formula, Item shard, Item upgradeStone, Item luckyStone, String error) {
    }

    private static boolean isNormalFormula(int id) {
        return id >= 1071 && id <= 1073;
    }

    private static boolean isVipFormula(int id) {
        return id >= 1084 && id <= 1086;
    }

    private static AngelSelection extractSelection(Player player) {
        int size = player.combineNew.itemsCombine.size();
        if (size < 2 || size > 4) {
            return new AngelSelection(null, null, null, null,
                    "Cần bỏ từ 2 đến 4 món: 1 Công thức, 999 Mảnh Thiên Sứ, tùy chọn Đá nâng cấp và Đá may mắn.");
        }

        Item formula = null;
        Item shard = null;
        Item upgradeStone = null;
        Item luckyStone = null;

        for (Item item : player.combineNew.itemsCombine) {
            if (item == null || !item.isNotNullItem() || item.template == null) {
                return new AngelSelection(null, null, null, null, "Có vật phẩm không hợp lệ trong khung chế tạo.");
            }
            int id = item.template.id;
            if (isNormalFormula(id) || isVipFormula(id)) {
                if (formula != null) {
                    return new AngelSelection(null, null, null, null, "Chỉ được bỏ đúng 1 Công thức.");
                }
                formula = item;
            } else if (item.isManhTS()) {
                if (shard != null) {
                    return new AngelSelection(null, null, null, null, "Chỉ được bỏ đúng 1 loại Mảnh Thiên Sứ.");
                }
                shard = item;
            } else if (item.isDaNangCap1()) {
                if (upgradeStone != null) {
                    return new AngelSelection(null, null, null, null, "Chỉ được bỏ tối đa 1 Đá nâng cấp.");
                }
                upgradeStone = item;
            } else if (item.isDaMayMan()) {
                if (luckyStone != null) {
                    return new AngelSelection(null, null, null, null, "Chỉ được bỏ tối đa 1 Đá may mắn.");
                }
                luckyStone = item;
            } else {
                return new AngelSelection(null, null, null, null,
                        "Vật phẩm " + item.template.name + " không dùng để chế tạo Trang bị Thiên Sứ.");
            }
        }

        if (formula == null) {
            return new AngelSelection(null, null, null, null, "Thiếu Công thức (Thường 1071-1073 hoặc VIP 1084-1086).");
        }
        if (shard == null) {
            return new AngelSelection(null, null, null, null, "Thiếu Mảnh Thiên Sứ (1066-1070).");
        }

        return new AngelSelection(formula, shard, upgradeStone, luckyStone, null);
    }

    /**
     * CHI kiem tra dieu kien va hien thi hop thoai xac nhan qua NPC Whis.
     * Tuyet doi khong tru tien, khong xoa do, khong tao do tai day.
     */
    public static void showInfoCombine(Player player) {
        if (CombineService.gI().whis == null) {
            Service.gI().sendThongBao(player, "Không tìm thấy NPC Whis.");
            return;
        }

        AngelSelection sel = extractSelection(player);
        if (sel.error() != null) {
            CombineService.gI().whis.createOtherMenu(player, ConstNpc.IGNORE_MENU, sel.error(), "Đóng");
            return;
        }

        Item formula = sel.formula();
        Item shard = sel.shard();
        Item upgradeStone = sel.upgradeStone();
        Item luckyStone = sel.luckyStone();

        boolean isVip = isVipFormula(formula.template.id);
        int tierNum = isVip ? 2 : 1;
        CombineRecipeTier tier = CombineRecipeManager.gI().getTier(RECIPE_CODE, tierNum);

        int reqShard = DEFAULT_REQUIRED_SHARDS;
        int failShardLoss = tier != null ? tier.getExtraInt("fail_shard_loss", DEFAULT_FAIL_SHARD_LOSS) : DEFAULT_FAIL_SHARD_LOSS;
        long goldCost = tier != null ? tier.getGoldCost() : DEFAULT_GOLD_COST;
        int gemCost = tier != null ? tier.getGemCost() : DEFAULT_GEM_COST;
        int rubyCost = tier != null ? tier.getRubyCost() : DEFAULT_RUBY_COST;
        double baseRate = tier != null ? tier.getSuccessRateDouble() : (isVip ? DEFAULT_VIP_RATE : DEFAULT_NORMAL_RATE);
        int upgradeBonus = getUpgradeBonus(tier, upgradeStone);
        double totalSuccessRate = Math.min(100.0, baseRate + upgradeBonus);
        int luckyBase = tier != null ? tier.getExtraInt("lucky_base_rate", DEFAULT_LUCKY_BASE_RATE) : DEFAULT_LUCKY_BASE_RATE;
        int luckyBonus = getLuckyBonus(tier, luckyStone);
        double totalLuckyRate = Math.min(100.0, luckyBase + luckyBonus);

        int targetId = resolveTargetItemId(player, formula, shard);
        ItemTemplate targetTpl = ItemService.gI().getTemplate(targetId);
        String targetName = targetTpl != null ? targetTpl.name : ("Trang bị Thiên Sứ #" + targetId);

        StringBuilder npcSay = new StringBuilder();
        npcSay.append("|2|Chế tạo ").append(targetName).append("\n")
                .append("|2|Loại công thức: ").append(isVip ? "VIP" : "Thường").append("\n")
                .append(shard.quantity >= reqShard ? "|1|" : "|7|")
                .append(shard.template.name).append(": ").append(shard.quantity).append("/").append(reqShard).append("\n")
                .append("|1|Tỉ lệ thành công: ").append(formatRate(totalSuccessRate)).append("%")
                .append(" (gốc ").append(formatRate(baseRate)).append("%");
        if (upgradeBonus > 0) {
            npcSay.append(" + Đá NC ").append(upgradeBonus).append("%");
        }
        npcSay.append(")\n")
                .append("|1|Tỉ lệ ra 1 dòng chỉ số phụ: ").append(formatRate(totalLuckyRate)).append("%\n")
                .append(player.inventory.gold >= goldCost ? "|1|" : "|7|")
                .append("Cần ").append(Util.numberToMoney(goldCost)).append(" vàng\n")
                .append(player.inventory.gem >= gemCost ? "|1|" : "|7|")
                .append("Cần ").append(Util.numberToMoney(gemCost)).append(" ngọc xanh\n")
                .append(player.inventory.ruby >= rubyCost ? "|1|" : "|7|")
                .append("Cần ").append(Util.numberToMoney(rubyCost)).append(" Hồng Ngọc\n")
                .append("|7|Thất bại mất ").append(failShardLoss).append(" mảnh, Công thức, đá phụ trợ (nếu dùng) và toàn bộ chi phí");

        if (InventoryService.gI().getCountEmptyBag(player) <= 0) {
            CombineService.gI().whis.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    npcSay + "\n|7|Hành trang cần ít nhất 1 ô trống", "Đóng");
            return;
        }
        if (shard.quantity < reqShard) {
            CombineService.gI().whis.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    npcSay.toString(), "Còn thiếu\n" + (reqShard - shard.quantity) + " mảnh");
            return;
        }
        if (player.inventory.gold < goldCost) {
            CombineService.gI().whis.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    npcSay.toString(), "Thiếu\n" + Util.numberToMoney(goldCost - player.inventory.gold) + " vàng");
            return;
        }
        if (player.inventory.gem < gemCost) {
            CombineService.gI().whis.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    npcSay.toString(), "Thiếu\n" + Util.numberToMoney(gemCost - player.inventory.gem) + " ngọc");
            return;
        }
        if (player.inventory.ruby < rubyCost) {
            CombineService.gI().whis.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    npcSay.toString(), "Thiếu\n" + Util.numberToMoney(rubyCost - player.inventory.ruby) + " Hồng Ngọc");
            return;
        }

        // Mo menu dung index CombineService.CHE_TAO_TRANG_BI_THIEN_SU ma Whis.java dang lang nghe
        CombineService.gI().whis.createOtherMenu(player, CombineService.CHE_TAO_TRANG_BI_THIEN_SU,
                npcSay.toString(), "Đồng ý", "Từ chối");
    }

    public static void CheTaoTS(Player player) {
        AngelSelection sel = extractSelection(player);
        if (sel.error() != null) {
            Service.gI().sendThongBao(player, sel.error());
            return;
        }
        if (InventoryService.gI().getCountEmptyBag(player) <= 0) {
            Service.gI().sendThongBao(player, "Bạn phải có ít nhất 1 ô trống hành trang");
            return;
        }

        Item formula = sel.formula();
        Item shard = sel.shard();
        Item upgradeStone = sel.upgradeStone();
        Item luckyStone = sel.luckyStone();

        boolean isVip = isVipFormula(formula.template.id);
        int tierNum = isVip ? 2 : 1;
        CombineRecipeTier tier = CombineRecipeManager.gI().getTier(RECIPE_CODE, tierNum);

        int reqShard = DEFAULT_REQUIRED_SHARDS;
        int failShardLoss = tier != null ? tier.getExtraInt("fail_shard_loss", DEFAULT_FAIL_SHARD_LOSS) : DEFAULT_FAIL_SHARD_LOSS;
        long goldCost = tier != null ? tier.getGoldCost() : DEFAULT_GOLD_COST;
        int gemCost = tier != null ? tier.getGemCost() : DEFAULT_GEM_COST;
        int rubyCost = tier != null ? tier.getRubyCost() : DEFAULT_RUBY_COST;
        double baseRate = tier != null ? tier.getSuccessRateDouble() : (isVip ? DEFAULT_VIP_RATE : DEFAULT_NORMAL_RATE);
        int upgradeBonus = getUpgradeBonus(tier, upgradeStone);
        double totalSuccessRate = Math.min(100.0, baseRate + upgradeBonus);
        int luckyBase = tier != null ? tier.getExtraInt("lucky_base_rate", DEFAULT_LUCKY_BASE_RATE) : DEFAULT_LUCKY_BASE_RATE;
        int luckyBonus = getLuckyBonus(tier, luckyStone);
        double totalLuckyRate = Math.min(100.0, luckyBase + luckyBonus);

        if (shard.quantity < reqShard) {
            Service.gI().sendThongBao(player, "Không đủ " + reqShard + " Mảnh Thiên Sứ");
            return;
        }
        if (player.inventory.gold < goldCost) {
            Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện");
            return;
        }
        if (player.inventory.gem < gemCost) {
            Service.gI().sendThongBao(player, "Không đủ ngọc xanh để thực hiện");
            return;
        }
        if (player.inventory.ruby < rubyCost) {
            Service.gI().sendThongBao(player, "Không đủ Hồng Ngọc để thực hiện");
            return;
        }

        player.inventory.gold -= goldCost;
        player.inventory.subGem(gemCost);
        player.inventory.subRuby(rubyCost);

        if (Util.isTrue((float) totalSuccessRate, 100L)) {
            int targetId = resolveTargetItemId(player, formula, shard);
            int gender = formula.template.gender > 2 ? player.gender : formula.template.gender;
            Item itemTS = ItemService.gI().DoThienSu(targetId, gender);

            if (Util.isTrue((float) totalLuckyRate, 100L)) {
                List<OptionPoolEntry> pool = tier != null ? tier.getOptionPool() : null;
                if (pool == null || pool.isEmpty()) {
                    pool = DEFAULT_BONUS_POOL;
                }
                OptionPoolEntry picked = CombineRecipeManager.pickWeightedOption(pool);
                if (picked != null) {
                    int val = Util.nextInt(picked.min(), Math.max(picked.min(), picked.max()));
                    itemTS.itemOptions.add(new ItemOption(picked.optionId(), val));
                }
            }

            InventoryService.gI().subQuantityItemsBag(player, shard, reqShard);
            InventoryService.gI().subQuantityItemsBag(player, formula, 1);
            if (upgradeStone != null) {
                InventoryService.gI().subQuantityItemsBag(player, upgradeStone, 1);
            }
            if (luckyStone != null) {
                InventoryService.gI().subQuantityItemsBag(player, luckyStone, 1);
            }

            InventoryService.gI().addItemBag(player, itemTS);
            CombineService.gI().sendEffectSuccessCombine(player);
            Service.gI().sendThongBao(player, "Bạn đã chế tạo thành công " + itemTS.template.name);
            if (CombineService.gI().whis != null) {
                CombineService.gI().whis.npcChat(player, "Chúc mừng con đã chế tạo thành công " + itemTS.template.name + "!");
            }
        } else {
            InventoryService.gI().subQuantityItemsBag(player, shard, Math.max(0, failShardLoss));
            InventoryService.gI().subQuantityItemsBag(player, formula, 1);
            if (upgradeStone != null) {
                InventoryService.gI().subQuantityItemsBag(player, upgradeStone, 1);
            }
            if (luckyStone != null) {
                InventoryService.gI().subQuantityItemsBag(player, luckyStone, 1);
            }

            CombineService.gI().sendEffectFailCombine(player);
            if (CombineService.gI().whis != null) {
                CombineService.gI().whis.npcChat(player, "Chế tạo thất bại rồi, đừng nản lòng nhé!");
            }
        }

        InventoryService.gI().sendItemBags(player);
        Service.gI().sendMoney(player);
        player.combineNew.itemsCombine.clear();
        CombineService.gI().reOpenItemCombine(player);
    }

    private static int resolveTargetItemId(Player player, Item formula, Item shard) {
        int genderIdx = formula.template.gender > 2 ? player.gender : formula.template.gender;
        if (genderIdx < 0 || genderIdx >= ANGEL_ITEM_IDS.length) {
            genderIdx = 0;
        }
        int manhIdx = shard.typeIdManh();
        if (manhIdx < 0 || manhIdx >= ANGEL_ITEM_IDS[genderIdx].length) {
            manhIdx = 0;
        }
        return ANGEL_ITEM_IDS[genderIdx][manhIdx];
    }

    private static int getUpgradeBonus(CombineRecipeTier tier, Item upgradeStone) {
        if (upgradeStone == null || upgradeStone.template == null) {
            return 0;
        }
        int id = upgradeStone.template.id;
        int fallback = DEFAULT_UPGRADE_BONUS.getOrDefault(id, 0);
        return tier != null ? tier.getExtraNestedInt("upgrade_stone_bonus", String.valueOf(id), fallback) : fallback;
    }

    private static int getLuckyBonus(CombineRecipeTier tier, Item luckyStone) {
        if (luckyStone == null || luckyStone.template == null) {
            return 0;
        }
        int id = luckyStone.template.id;
        int fallback = DEFAULT_LUCKY_BONUS.getOrDefault(id, 0);
        return tier != null ? tier.getExtraNestedInt("lucky_stone_bonus", String.valueOf(id), fallback) : fallback;
    }

    private static String formatRate(double rate) {
        return rate == Math.rint(rate) ? String.valueOf((int) rate) : String.valueOf(rate);
    }
}
