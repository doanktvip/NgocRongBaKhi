package nro.systems.combine;

import java.util.ArrayList;
import java.util.Locale;
import nro.consts.ConstNpc;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.models.player.system.Template.ItemTemplate;
import nro.server.managers.CombineRecipeManager;
import nro.server.managers.CombineRecipeTier;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.Service;
import nro.utils.Util;

/**
 * Nhap Ngoc Rong (7 sao -> 1 sao) va ghep Ngoc Rong Sieu Cap (1015).
 * Doc cau hinh tu CombineRecipeManager ("nhap_ngoc_rong", tier 1..7) co fallback mac dinh.
 *
 * @author By Mr Blue
 */
public class NhapNgocRong {

    private static final int ITEM_NR_1_SAO = 14;
    private static final int ITEM_NR_2_SAO = 15;
    private static final int ITEM_NR_7_SAO = 20;
    private static final int TIER_SIEU_CAP = 7;

    private static final int DEFAULT_DB_QTY = 7;
    private static final int DEFAULT_POTION_QTY = 1;
    private static final int DEFAULT_SUPER_FAIL_DB_QTY = 1;
    private static final int DEFAULT_SUPER_FAIL_POTION_QTY = 1;
    private static final double DEFAULT_NORMAL_RATE = 100.0;
    private static final double DEFAULT_SUPER_RATE = 50.0;

    private static final String ERR_INVALID_ITEMS =
            "Cần 7 viên Ngọc Rồng từ 2 sao đến 7 sao, hoặc 7 viên Ngọc Rồng 1 sao + 1 Lọ nước phép";

    private record DragonBallSelection(
            boolean isSuper,
            int tierNum,
            Item dragonBall,
            Item potion,
            int targetItemId,
            int dbQty,
            int dbFailQty,
            int potionQty,
            int potionFailQty,
            long goldCost,
            int gemCost,
            int rubyCost,
            double successRate
    ) {
    }

    public static void showInfoCombine(Player player) {
        if (player == null || player.combineNew == null || player.inventory == null) {
            return;
        }
        if (InventoryService.gI().getCountEmptyBag(player) <= 0) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Hành trang cần ít nhất 1 chỗ trống", "Đóng");
            return;
        }

        DragonBallSelection sel = resolveSelection(player);
        if (sel == null) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, ERR_INVALID_ITEMS, "Đóng");
            return;
        }

        if (sel.dragonBall().quantity < sel.dbQty()) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần " + sel.dbQty() + " " + sel.dragonBall().template.name, "Đóng");
            return;
        }
        if (sel.isSuper() && sel.potion().quantity < sel.potionQty()) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần " + sel.potionQty() + " " + sel.potion().template.name, "Đóng");
            return;
        }

        ItemTemplate targetTpl = ItemService.gI().getTemplate((short) sel.targetItemId());
        String targetName = targetTpl != null ? targetTpl.name : ("Vật phẩm #" + sel.targetItemId());

        StringBuilder npcSay = new StringBuilder();
        npcSay.append("|2|Con có muốn biến ").append(sel.dbQty()).append(" ").append(sel.dragonBall().template.name);
        if (sel.isSuper()) {
            npcSay.append(" và ").append(sel.potionQty()).append(" ").append(sel.potion().template.name);
        }
        npcSay.append(" thành\n1 viên ").append(targetName).append("\n")
                .append("|2|Tỉ lệ thành công: ").append(formatRate(sel.successRate())).append("%\n")
                .append("|1|Cần ").append(sel.dbQty()).append(" ").append(sel.dragonBall().template.name);
        if (sel.isSuper()) {
            npcSay.append("\n|1|Cần ").append(sel.potionQty()).append(" ").append(sel.potion().template.name);
        }

        if (sel.goldCost() > 0) {
            npcSay.append(player.inventory.gold >= sel.goldCost() ? "\n|1|" : "\n|7|")
                    .append("Cần: ").append(Util.numberToMoney(sel.goldCost())).append(" vàng");
        }
        if (sel.gemCost() > 0) {
            npcSay.append(player.inventory.gem >= sel.gemCost() ? "\n|1|" : "\n|7|")
                    .append("Cần: ").append(Util.numberToMoney(sel.gemCost())).append(" ngọc xanh");
        }
        if (sel.rubyCost() > 0) {
            npcSay.append(player.inventory.ruby >= sel.rubyCost() ? "\n|1|" : "\n|7|")
                    .append("Cần: ").append(Util.numberToMoney(sel.rubyCost())).append(" Hồng Ngọc");
        }

        if (sel.successRate() < 100.0) {
            if (sel.isSuper()) {
                npcSay.append("\n|7|Thất bại mất ").append(sel.dbFailQty()).append(" ")
                        .append(sel.dragonBall().template.name)
                        .append(" và ").append(sel.potionFailQty()).append(" ")
                        .append(sel.potion().template.name);
            } else if (sel.dbFailQty() > 0) {
                npcSay.append("\n|7|Thất bại mất ").append(sel.dbFailQty()).append(" ")
                        .append(sel.dragonBall().template.name);
            }
        }

        if (sel.goldCost() > 0 && player.inventory.gold < sel.goldCost()) {
            npcSay.append("\n|7|Còn thiếu ").append(Util.numberToMoney(sel.goldCost() - player.inventory.gold)).append(" vàng");
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay.toString(), "Đóng");
            return;
        }
        if (sel.gemCost() > 0 && player.inventory.gem < sel.gemCost()) {
            npcSay.append("\n|7|Còn thiếu ").append(Util.numberToMoney(sel.gemCost() - player.inventory.gem)).append(" ngọc xanh");
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay.toString(), "Đóng");
            return;
        }
        if (sel.rubyCost() > 0 && player.inventory.ruby < sel.rubyCost()) {
            npcSay.append("\n|7|Còn thiếu ").append(Util.numberToMoney(sel.rubyCost() - player.inventory.ruby)).append(" Hồng Ngọc");
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, npcSay.toString(), "Đóng");
            return;
        }

        player.combineNew.goldCombine = (int) Math.min(Integer.MAX_VALUE, sel.goldCost());
        player.combineNew.gemCombine = sel.gemCost();
        player.combineNew.ratioCombine = (float) sel.successRate();
        CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE, npcSay.toString(), "Làm phép", "Từ chối");
    }

    public static void nhapNgocRong(Player player) {
        if (player == null || player.combineNew == null || player.inventory == null) {
            return;
        }
        if (InventoryService.gI().getCountEmptyBag(player) <= 0) {
            Service.gI().sendThongBao(player, "Hành trang cần ít nhất 1 chỗ trống");
            return;
        }

        DragonBallSelection sel = resolveSelection(player);
        if (sel == null) {
            Service.gI().sendThongBao(player, ERR_INVALID_ITEMS);
            return;
        }
        if (sel.dragonBall().quantity < sel.dbQty()) {
            Service.gI().sendThongBao(player, "Không đủ " + sel.dbQty() + " " + sel.dragonBall().template.name);
            return;
        }
        if (sel.isSuper() && sel.potion().quantity < sel.potionQty()) {
            Service.gI().sendThongBao(player, "Không đủ " + sel.potionQty() + " " + sel.potion().template.name);
            return;
        }
        if (sel.goldCost() > 0 && player.inventory.gold < sel.goldCost()) {
            Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện");
            return;
        }
        if (sel.gemCost() > 0 && player.inventory.gem < sel.gemCost()) {
            Service.gI().sendThongBao(player, "Không đủ ngọc xanh để thực hiện");
            return;
        }
        if (sel.rubyCost() > 0 && player.inventory.ruby < sel.rubyCost()) {
            Service.gI().sendThongBao(player, "Không đủ Hồng Ngọc để thực hiện");
            return;
        }

        if (sel.goldCost() > 0) {
            player.inventory.gold -= sel.goldCost();
        }
        if (sel.gemCost() > 0) {
            player.inventory.subGem(sel.gemCost());
        }
        if (sel.rubyCost() > 0) {
            player.inventory.subRuby(sel.rubyCost());
        }

        boolean isSuccess = sel.successRate() >= 100.0 || Util.isTrue((float) sel.successRate(), 100L);
        if (isSuccess) {
            Item nr = ItemService.gI().createNewItem((short) sel.targetItemId());
            if (nr.itemOptions == null) {
                nr.itemOptions = new ArrayList<>();
            }
            short effectIcon = nr.template != null ? nr.template.iconID : sel.dragonBall().template.iconID;
            CombineService.gI().sendEffectCombineDB(player, effectIcon);
            InventoryService.gI().addItemBag(player, nr);
            InventoryService.gI().subQuantityItemsBag(player, sel.dragonBall(), sel.dbQty());
            if (sel.isSuper()) {
                InventoryService.gI().subQuantityItemsBag(player, sel.potion(), sel.potionQty());
            }
        } else {
            int lostDb = Math.min(sel.dragonBall().quantity, Math.max(0, sel.dbFailQty()));
            if (lostDb > 0) {
                InventoryService.gI().subQuantityItemsBag(player, sel.dragonBall(), lostDb);
            }
            if (sel.isSuper()) {
                int lostPotion = Math.min(sel.potion().quantity, Math.max(0, sel.potionFailQty()));
                if (lostPotion > 0) {
                    InventoryService.gI().subQuantityItemsBag(player, sel.potion(), lostPotion);
                }
            }
            CombineService.gI().sendEffectFailCombine(player);
        }

        InventoryService.gI().sendItemBags(player);
        Service.gI().sendMoney(player);
        CombineService.gI().reOpenItemCombine(player);
    }

    private static DragonBallSelection resolveSelection(Player player) {
        if (player.combineNew.itemsCombine == null) {
            return null;
        }
        int size = player.combineNew.itemsCombine.size();
        if (size == 1) {
            Item item = player.combineNew.itemsCombine.get(0);
            if (item == null || !item.isNotNullItem() || item.template == null) {
                return null;
            }
            int itemId = item.template.id;
            if (itemId < ITEM_NR_2_SAO || itemId > ITEM_NR_7_SAO) {
                return null;
            }
            int tierNum = 21 - itemId;
            CombineRecipeTier tier = CombineRecipeManager.gI().getTier(CombineSystem.RECIPE_NHAP_NGOC_RONG, tierNum);
            int defaultTarget = itemId - 1;
            int targetId = tier != null && tier.getFirstResultItemId() != null ? tier.getFirstResultItemId() : defaultTarget;
            int dbQty = tier != null ? tier.getMaterialQty(itemId, DEFAULT_DB_QTY) : DEFAULT_DB_QTY;
            int dbFailQty = tier != null ? tier.getMaterialFailQty(itemId, 0) : 0;
            long goldCost = tier != null ? tier.getGoldCost() : 0L;
            int gemCost = tier != null ? tier.getGemCost() : 0;
            int rubyCost = tier != null ? tier.getRubyCost() : 0;
            double rate = tier != null ? tier.getSuccessRateDouble() : DEFAULT_NORMAL_RATE;
            return new DragonBallSelection(false, tierNum, item, null, targetId, dbQty, dbFailQty, 0, 0, goldCost, gemCost, rubyCost, rate);
        }

        if (size == 2) {
            Item dragonBall = null;
            Item potion = null;
            for (Item item : player.combineNew.itemsCombine) {
                if (item == null || !item.isNotNullItem() || item.template == null) {
                    return null;
                }
                if (item.template.id == ITEM_NR_1_SAO && dragonBall == null) {
                    dragonBall = item;
                } else if (item.template.id == CombineSystem.ITEM_LO_NUOC_PHEP && potion == null) {
                    potion = item;
                } else {
                    return null;
                }
            }
            if (dragonBall == null || potion == null) {
                return null;
            }
            CombineRecipeTier tier = CombineRecipeManager.gI().getTier(CombineSystem.RECIPE_NHAP_NGOC_RONG, TIER_SIEU_CAP);
            int targetId = tier != null && tier.getFirstResultItemId() != null
                    ? tier.getFirstResultItemId()
                    : CombineSystem.ITEM_NGOC_RONG_SIEU_CAP;
            int dbQty = tier != null ? tier.getMaterialQty(ITEM_NR_1_SAO, DEFAULT_DB_QTY) : DEFAULT_DB_QTY;
            int dbFailQty = tier != null ? tier.getMaterialFailQty(ITEM_NR_1_SAO, DEFAULT_SUPER_FAIL_DB_QTY) : DEFAULT_SUPER_FAIL_DB_QTY;
            int potionQty = tier != null
                    ? tier.getMaterialQty(CombineSystem.ITEM_LO_NUOC_PHEP, DEFAULT_POTION_QTY)
                    : DEFAULT_POTION_QTY;
            int potionFailQty = tier != null
                    ? tier.getMaterialFailQty(CombineSystem.ITEM_LO_NUOC_PHEP, DEFAULT_SUPER_FAIL_POTION_QTY)
                    : DEFAULT_SUPER_FAIL_POTION_QTY;
            long goldCost = tier != null ? tier.getGoldCost() : 0L;
            int gemCost = tier != null ? tier.getGemCost() : 0;
            int rubyCost = tier != null ? tier.getRubyCost() : 0;
            double rate = tier != null ? tier.getSuccessRateDouble() : DEFAULT_SUPER_RATE;
            return new DragonBallSelection(true, TIER_SIEU_CAP, dragonBall, potion, targetId, dbQty, dbFailQty, potionQty, potionFailQty, goldCost, gemCost, rubyCost, rate);
        }

        return null;
    }

    private static String formatRate(double rate) {
        if (rate == Math.rint(rate)) {
            return String.valueOf((long) rate);
        }
        String s = String.format(Locale.ROOT, "%.2f", rate);
        while (s.endsWith("0")) {
            s = s.substring(0, s.length() - 1);
        }
        return s.endsWith(".") ? s.substring(0, s.length() - 1) : s;
    }
}
