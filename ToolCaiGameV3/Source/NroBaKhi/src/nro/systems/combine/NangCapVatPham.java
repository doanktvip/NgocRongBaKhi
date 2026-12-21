package nro.systems.combine;

import nro.consts.ConstNpc;
import nro.consts.ConstTaskBadges;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.services.BadgesTaskService;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.Service;
import nro.utils.Util;

import static nro.systems.combine.CombineService.MAX_LEVEL_ITEM;

/**
 *
 * @author By Mr Blue
 */
public class NangCapVatPham {

    private static final int DEFAULT_STAT_UP_PERCENT = 10;
    private static final int DEFAULT_STAT_DOWN_PERCENT = 11;
    private static final int DEFAULT_GUARANTEED_QTY = 1;

    private record UpgradeSelection(Item itemDo, Item itemDNC, Item itemDBV, Item itemDaNguyenBan) {
    }

    private static UpgradeSelection extractSelection(Player player) {
        Item itemDo = null;
        Item itemDNC = null;
        Item itemDBV = null;
        Item itemDaNguyenBan = null;
        for (int j = 0; j < player.combineNew.itemsCombine.size(); j++) {
            Item it = player.combineNew.itemsCombine.get(j);
            if (it == null || !it.isNotNullItem() || it.template == null) {
                continue;
            }
            if (it.template.id == CombineSystem.ITEM_DA_BAO_VE) {
                itemDBV = it;
            } else if (CombineSystem.isDaNguyenBan(it.template.id)) {
                itemDaNguyenBan = it;
            } else if (it.template.type < 5) {
                itemDo = it;
            } else if (CombineSystem.isDaNangCapCoBan(it)) {
                itemDNC = it;
            }
        }
        return new UpgradeSelection(itemDo, itemDNC, itemDBV, itemDaNguyenBan);
    }

    public static void showInfoCombine(Player player) {
        int size = player.combineNew.itemsCombine.size();
        if (size < 2 || size > 3) {
            if (size > 3) {
                CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, "Cất đi con ta không thèm", "Đóng");
                return;
            }
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, "Hãy chọn 1 trang bị và 1 loại đá nâng cấp", "Đóng");
            return;
        }

        UpgradeSelection sel = extractSelection(player);
        if (sel.itemDo() == null) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, "Thiếu đồ nâng cấp", "Đóng");
            return;
        }
        if (sel.itemDNC() == null) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, "Thiếu đá nâng cấp", "Đóng");
            return;
        }
        if (size == 3 && sel.itemDBV() == null && sel.itemDaNguyenBan() == null) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Món thứ 3 phải là Đá bảo vệ (987) hoặc Đá nguyên bản tương ứng", "Đóng");
            return;
        }
        if (sel.itemDaNguyenBan() != null && !CombineSystem.isGuaranteedStoneForItem(sel.itemDo(), sel.itemDaNguyenBan())) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Cần đúng loại đá nguyên bản tương ứng với trang bị", "Đóng");
            return;
        }
        if (!CombineSystem.isCoupleItemNangCapCheck(sel.itemDo(), sel.itemDNC())) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    "Hãy chọn 1 trang bị và 1 loại đá nâng cấp tương ứng", "Đóng");
            return;
        }

        Item itemDo = sel.itemDo();
        Item itemDNC = sel.itemDNC();
        Item itemDBV = sel.itemDBV();
        Item itemGuaranteed = sel.itemDaNguyenBan();

        int level = 0;
        for (Item.ItemOption io : itemDo.itemOptions) {
            if (io != null && io.optionTemplate != null && io.optionTemplate.id == 72) {
                level = io.param;
                break;
            }
        }
        if (level >= MAX_LEVEL_ITEM) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU, "Trang bị của ngươi đã đạt cấp tối đa", "Đóng");
            return;
        }

        boolean useProtected = size == 3 && itemDBV != null;
        boolean useGuaranteed = size == 3 && itemGuaranteed != null;

        int statUpPercent = Math.max(1, CombineSystem.getNangCapExtraInt(level, "stat_up_percent", DEFAULT_STAT_UP_PERCENT));
        int guaranteedQty = Math.max(1, CombineSystem.getNangCapExtraInt(level, "guaranteed_stone_qty", DEFAULT_GUARANTEED_QTY));

        player.combineNew.goldCombine = CombineSystem.getGoldNangCapDo(level);
        player.combineNew.countDaNangCap = CombineSystem.getCountDaNangCapDo(level);
        player.combineNew.countDaBaoVe = (short) CombineSystem.getCountDaBaoVe(level);
        double baseRatio = CombineSystem.getTileNangCapDo(level);
        double displayRatio = useGuaranteed ? 100.0 : baseRatio;
        player.combineNew.ratioCombine = (float) displayRatio;

        String npcSay = "|2|Hiện tại " + itemDo.template.name + " (+" + level + ")\n|0|";
        for (Item.ItemOption io : itemDo.itemOptions) {
            if (io != null && io.optionTemplate != null && io.optionTemplate.id != 72) {
                npcSay += io.getOptionString() + "\n";
            }
        }

        String option = null;
        int param = 0;
        for (Item.ItemOption io : itemDo.itemOptions) {
            if (io == null || io.optionTemplate == null) {
                continue;
            }
            if (io.optionTemplate.id == 47
                    || io.optionTemplate.id == 6
                    || io.optionTemplate.id == 0
                    || io.optionTemplate.id == 7
                    || io.optionTemplate.id == 14
                    || io.optionTemplate.id == 22
                    || io.optionTemplate.id == 23) {
                int tang = (io.param * statUpPercent / 100) < 1 ? 1 : (io.param * statUpPercent / 100);
                int nextParam = io.param + tang;
                if (io.optionTemplate.id == 6 && nextParam >= 65000) {
                    option = ItemService.gI().getItemOptionTemplate(22).name;
                    param = Math.round((float) nextParam / 1000);
                } else if (io.optionTemplate.id == 7 && nextParam >= 65000) {
                    option = ItemService.gI().getItemOptionTemplate(23).name;
                    param = Math.round((float) nextParam / 1000);
                } else {
                    option = io.optionTemplate.name;
                    param = nextParam;
                }
                break;
            }
        }

        npcSay += "|2|Sau khi nâng cấp (+" + (level + 1) + ")\n";
        if (option != null) {
            npcSay += "|7|" + option.replaceAll("#", String.valueOf(param)) + "\n";
        }
        npcSay += "|7|Tỉ lệ thành công: " + formatRate(displayRatio) + "%"
                + (useGuaranteed ? " (chắc chắn lên cấp)" : "") + "\n"
                + (player.combineNew.countDaNangCap > itemDNC.quantity ? "|7|" : "|1|")
                + "Cần " + player.combineNew.countDaNangCap + " " + itemDNC.template.name + "\n"
                + (player.combineNew.goldCombine > player.inventory.gold ? "|7|" : "|1|")
                + "Cần " + Util.numberToMoney(player.combineNew.goldCombine) + " vàng";

        String extraBtn = "";
        if (useProtected) {
            extraBtn = String.format("\nCần tốn %s đá bảo vệ", player.combineNew.countDaBaoVe);
            npcSay += "\n|1|Cần " + player.combineNew.countDaBaoVe + " " + itemDBV.template.name + " (chống rớt cấp)";
        } else if (useGuaranteed) {
            extraBtn = String.format("\nDùng %s %s", guaranteedQty, itemGuaranteed.template.name);
            npcSay += "\n" + (guaranteedQty > itemGuaranteed.quantity ? "|7|" : "|1|")
                    + "Cần " + guaranteedQty + " " + itemGuaranteed.template.name + " (100% thành công)";
        } else if (CombineSystem.isDowngradeLevel(level)) {
            npcSay += "\nNếu thất bại sẽ rớt xuống (+" + (level - 1) + ")";
        }

        if (player.combineNew.countDaNangCap > itemDNC.quantity) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    npcSay, "Còn thiếu\n" + (player.combineNew.countDaNangCap - itemDNC.quantity) + " " + itemDNC.template.name);
        } else if (player.combineNew.goldCombine > player.inventory.gold) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    npcSay, "Còn thiếu\n" + Util.numberToMoney(player.combineNew.goldCombine - player.inventory.gold) + " vàng");
        } else if (useProtected && itemDBV.quantity < player.combineNew.countDaBaoVe) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    npcSay, "Còn thiếu\n" + (player.combineNew.countDaBaoVe - itemDBV.quantity) + " đá bảo vệ");
        } else if (useGuaranteed && itemGuaranteed.quantity < guaranteedQty) {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.IGNORE_MENU,
                    npcSay, "Còn thiếu\n" + (guaranteedQty - itemGuaranteed.quantity) + " " + itemGuaranteed.template.name);
        } else {
            CombineService.gI().baHatMit.createOtherMenu(player, ConstNpc.MENU_START_COMBINE,
                    npcSay, "Nâng cấp\n" + Util.numberToMoney(player.combineNew.goldCombine) + " vàng" + extraBtn, "Từ chối");
        }
    }

    public static void nangCapVatPham(Player player) {
        int size = player.combineNew.itemsCombine.size();
        if (size < 2 || size > 3) {
            return;
        }

        UpgradeSelection sel = extractSelection(player);
        Item itemDo = sel.itemDo();
        Item itemDNC = sel.itemDNC();
        Item itemDBV = sel.itemDBV();
        Item itemGuaranteed = sel.itemDaNguyenBan();

        if (itemDo == null || itemDNC == null) {
            return;
        }
        if (size == 3 && itemDBV == null && itemGuaranteed == null) {
            return;
        }
        if (itemGuaranteed != null && !CombineSystem.isGuaranteedStoneForItem(itemDo, itemGuaranteed)) {
            Service.gI().sendThongBao(player, "Cần đúng loại đá nguyên bản tương ứng với trang bị");
            return;
        }
        if (!CombineSystem.isCoupleItemNangCapCheck(itemDo, itemDNC)) {
            return;
        }

        int level = 0;
        Item.ItemOption optionLevel = null;
        for (Item.ItemOption io : itemDo.itemOptions) {
            if (io != null && io.optionTemplate != null && io.optionTemplate.id == 72) {
                level = io.param;
                optionLevel = io;
                break;
            }
        }
        if (level >= MAX_LEVEL_ITEM) {
            return;
        }

        boolean useProtected = size == 3 && itemDBV != null;
        boolean useGuaranteed = size == 3 && itemGuaranteed != null;

        int gold = CombineSystem.getGoldNangCapDo(level);
        int countDaNangCap = CombineSystem.getCountDaNangCapDo(level);
        short countDaBaoVe = (short) CombineSystem.getCountDaBaoVe(level);
        int guaranteedQty = Math.max(1, CombineSystem.getNangCapExtraInt(level, "guaranteed_stone_qty", DEFAULT_GUARANTEED_QTY));
        int statUpPercent = Math.max(1, CombineSystem.getNangCapExtraInt(level, "stat_up_percent", DEFAULT_STAT_UP_PERCENT));
        int statDownPercent = Math.max(1, CombineSystem.getNangCapExtraInt(level, "stat_down_percent", DEFAULT_STAT_DOWN_PERCENT));
        double baseRatio = CombineSystem.getTileNangCapDo(level);

        if (player.inventory.gold < gold) {
            Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện");
            return;
        }
        if (itemDNC.quantity < countDaNangCap) {
            Service.gI().sendThongBao(player, "Không đủ đá nâng cấp");
            return;
        }
        if (useProtected && itemDBV.quantity < countDaBaoVe) {
            Service.gI().sendThongBao(player, "Không đủ đá bảo vệ");
            return;
        }
        if (useGuaranteed && itemGuaranteed.quantity < guaranteedQty) {
            Service.gI().sendThongBao(player, "Không đủ đá nguyên bản");
            return;
        }

        player.inventory.gold -= gold;

        Item.ItemOption option = null;
        Item.ItemOption option2 = null;
        for (Item.ItemOption io : itemDo.itemOptions) {
            if (io == null || io.optionTemplate == null) {
                continue;
            }
            if (io.optionTemplate.id == 47
                    || io.optionTemplate.id == 6
                    || io.optionTemplate.id == 0
                    || io.optionTemplate.id == 7
                    || io.optionTemplate.id == 14
                    || io.optionTemplate.id == 22
                    || io.optionTemplate.id == 23) {
                option = io;
            } else if (io.optionTemplate.id == 27
                    || io.optionTemplate.id == 28) {
                option2 = io;
            }
        }

        boolean success = useGuaranteed || Util.isTrue((float) baseRatio, 100L);
        if (success) {
            if (option != null) {
                int tang = (option.param * statUpPercent / 100) < 1 ? 1 : (option.param * statUpPercent / 100);
                option.param += tang;
                // Chống tràn số 16-bit: Tự động chuyển Option 6 (HP) -> 22 (k) hoặc 7 (KI) -> 23 (k) khi vượt ngưỡng 65.000
                if (option.optionTemplate.id == 6 && option.param >= 65000) {
                    option.optionTemplate = ItemService.gI().getItemOptionTemplate(22);
                    option.param = Math.round((float) option.param / 1000);
                } else if (option.optionTemplate.id == 7 && option.param >= 65000) {
                    option.optionTemplate = ItemService.gI().getItemOptionTemplate(23);
                    option.param = Math.round((float) option.param / 1000);
                }
            }
            if (option2 != null) {
                option2.param += (option2.param * statUpPercent / 100) < 1 ? 1 : (option2.param * statUpPercent / 100);
            }
            if (optionLevel == null) {
                itemDo.itemOptions.add(new Item.ItemOption(72, 1));
            } else {
                optionLevel.param++;
            }
            CombineService.gI().sendEffectSuccessCombine(player);
            CombineService.gI().baHatMit.npcChat(player, "Chúc mừng con nhé");
            if (level == 7) {
                BadgesTaskService.updateCountBagesTask(player, ConstTaskBadges.THANH_DAP_DO_7, 1);
            }
        } else {
            if (CombineSystem.isDowngradeLevel(level) && !useProtected) {
                if (option != null) {
                    int giam = (option.param * statDownPercent / 100) < 1 ? 1 : (option.param * statDownPercent / 100);
                    option.param = Math.max(1, option.param - giam);
                }
                if (option2 != null) {
                    int giam2 = (option2.param * statDownPercent / 100) < 1 ? 1 : (option2.param * statDownPercent / 100);
                    option2.param = Math.max(1, option2.param - giam2);
                }
                if (optionLevel != null && optionLevel.param > 0) {
                    optionLevel.param--;
                }

                Item.ItemOption downgradeOption = itemDo.itemOptions.stream()
                        .filter(io -> io != null && io.optionTemplate != null && io.optionTemplate.id == 209)
                        .findFirst()
                        .orElse(null);

                if (downgradeOption == null) {
                    itemDo.itemOptions.add(new Item.ItemOption(209, 1));
                } else {
                    downgradeOption.param++;
                }
            }
            CombineService.gI().sendEffectFailCombine(player);
            String[] failMessages = {
                "Lần này xui thôi, đập tiếp đi!",
                "Càng cay, càng phải đập!",
                "Bình tĩnh, chưa lên thì mai lên!",
                "Thất bại là mẹ thành công!",
                "Lại xịt, nhân phẩm đang ngủ à?",
                "Đập thế này thì phá sản sớm thôi!",
                "Ai đó gọi thầy độ chưa?"
            };
            String msg = failMessages[Util.nextInt(failMessages.length)];
            CombineService.gI().baHatMit.npcChat(player, msg);
        }

        if (useProtected) {
            InventoryService.gI().subQuantityItemsBag(player, itemDBV, countDaBaoVe);
        } else if (useGuaranteed) {
            InventoryService.gI().subQuantityItemsBag(player, itemGuaranteed, guaranteedQty);
        }
        InventoryService.gI().subQuantityItemsBag(player, itemDNC, countDaNangCap);
        InventoryService.gI().sendItemBags(player);
        Service.gI().sendMoney(player);
        CombineService.gI().reOpenItemCombine(player);
        player.combineNew.itemsCombine.clear();
    }

    private static String formatRate(double rate) {
        if (rate == Math.rint(rate)) {
            return String.valueOf((int) rate);
        }
        return String.valueOf(rate);
    }
}
