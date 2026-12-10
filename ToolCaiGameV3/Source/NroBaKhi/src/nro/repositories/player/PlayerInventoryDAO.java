package nro.repositories.player;

import java.time.LocalDate;
import java.time.ZoneId;
import java.util.List;
import nro.data.LocalResultSet;
import nro.models.item.Item;
import nro.models.item.ItemFactory;
import nro.models.player.Inventory;
import nro.models.player.Player;
import nro.models.player.equipment.BodyEquipment;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Codec chuyển đổi JSON <-> Object cho Hành trang & Vật phẩm của người chơi:
 * - data_inventory, items_body, items_bag, items_box,
 *   items_box_caitrang, items_box_lucky_round, items_daban
 */
public final class PlayerInventoryDAO {

    private static final ZoneId ZONE = ZoneId.systemDefault();
    private static final long RECALL_2132_START = LocalDate.of(2024, 3, 15).atStartOfDay(ZONE).toInstant().toEpochMilli();
    private static final long RECALL_2132_END = LocalDate.of(2024, 3, 28).atStartOfDay(ZONE).toInstant().toEpochMilli();
    private static final long RECALL_2322_START = LocalDate.of(2025, 2, 6).atStartOfDay(ZONE).toInstant().toEpochMilli();
    private static final long RECALL_2322_END = LocalDate.of(2025, 6, 28).atStartOfDay(ZONE).toInstant().toEpochMilli();

    private PlayerInventoryDAO() {
    }

    public static String serializeInventory(Inventory inv) {
        if (inv != null && inv.wallet != null) {
            inv.wallet.gold = inv.gold;
            inv.wallet.gem = inv.gem;
            inv.wallet.ruby = inv.ruby;
            inv.wallet.coupon = inv.coupon;
            inv.wallet.pointBoss = inv.pointBoss;
            inv.wallet.event = inv.event;
            inv.wallet.limitGold = inv.getLimitGold();
            return inv.wallet.toJson();
        }
        JSONArray arr = new JSONArray();
        long maxGold = inv != null ? inv.getLimitGold() : Inventory.LIMIT_GOLD_DEFAULT;
        long gold = (inv != null) ? Math.min(Math.max(inv.gold, 0L), maxGold) : 0L;
        arr.add(gold);
        arr.add((inv != null && inv.gem >= 0) ? inv.gem : 0);
        arr.add((inv != null && inv.ruby >= 0) ? inv.ruby : 0);
        arr.add((inv != null && inv.coupon >= 0) ? inv.coupon : 0);
        arr.add((inv != null) ? (inv.pointBoss > 0 ? inv.pointBoss : Math.max(inv.event, 0)) : 0);
        return arr.toJSONString();
    }

    public static String serializeItems(List<Item> items) {
        JSONArray arr = new JSONArray();
        if (items != null) {
            for (Item item : items) {
                JSONArray dataItem = new JSONArray();
                JSONArray opt = new JSONArray();
                if (item != null && item.isNotNullItem()) {
                    dataItem.add(item.template.id);
                    dataItem.add(item.quantity);
                    JSONArray options = new JSONArray();
                    if (item.itemOptions != null) {
                        for (Item.ItemOption io : item.itemOptions) {
                            opt.add(io.optionTemplate.id);
                            opt.add(io.param);
                            options.add(opt.toJSONString());
                            opt.clear();
                        }
                    }
                    dataItem.add(options.toJSONString());
                } else {
                    dataItem.add(-1);
                    dataItem.add(0);
                    dataItem.add(opt.toJSONString());
                }
                dataItem.add(item != null ? item.createTime : System.currentTimeMillis());
                arr.add(dataItem.toJSONString());
            }
        }
        return arr.toJSONString();
    }

    /**
     * Hàm dùng chung parse 1 Item từ JSONArray [templateId, quantity, optionsJson, createTime].
     */
    public static Item parseItemFromJson(JSONArray dataItem, boolean readCreateTime, boolean checkExpired, boolean checkRecall2132, String playerName) {
        if (dataItem == null || dataItem.size() < 3) {
            return ItemFactory.createItemNull();
        }
        short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
        if (tempId == -1) {
            return ItemFactory.createItemNull();
        }
        Item item = ItemFactory.createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
        JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
        if (options != null) {
            for (int j = 0; j < options.size(); j++) {
                JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                if (opt != null && opt.size() >= 2) {
                    item.itemOptions.add(new Item.ItemOption(
                            Integer.parseInt(String.valueOf(opt.get(0))),
                            Integer.parseInt(String.valueOf(opt.get(1)))));
                }
            }
        }
        if (readCreateTime && dataItem.size() > 3) {
            item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
            if (checkRecall2132 && item.template.id == 2132
                    && item.createTime >= RECALL_2132_START && item.createTime <= RECALL_2132_END) {
                Logger.warningln("Thu hoi cai trang rong lon bug player=" + playerName);
                return ItemFactory.createItemNull();
            }
        }
        if (checkExpired && ItemFactory.isOutOfDateTime(item)) {
            return ItemFactory.createItemNull();
        }
        return item;
    }

    public static void loadInventoryData(Player player, String jsonInventory) {
        if (player == null || jsonInventory == null || jsonInventory.isEmpty()) {
            return;
        }
        try {
            if (player.inventory.wallet != null) {
                player.inventory.wallet.limitGold = player.inventory.getLimitGold();
                player.inventory.wallet.parse(jsonInventory);
                player.inventory.gold = player.inventory.wallet.gold;
                player.inventory.gem = player.inventory.wallet.gem;
                player.inventory.ruby = player.inventory.wallet.ruby;
                player.inventory.coupon = player.inventory.wallet.coupon;
                player.inventory.event = player.inventory.wallet.event;
                player.inventory.pointBoss = player.inventory.wallet.pointBoss;
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Loi nap data_inventory player=" + player.name);
        }
    }

    public static void loadItemsBody(Player player, String jsonBody) {
        if (jsonBody == null || jsonBody.isEmpty()) {
            return;
        }
        try {
            player.inventory.itemsBody.clear();
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonBody);
            if (dataArray != null) {
                for (int i = 0; i < dataArray.size(); i++) {
                    JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(dataArray.get(i)));
                    player.inventory.itemsBody.add(parseItemFromJson(dataItem, true, true, false, player.name));
                }
            }
            while (player.inventory.itemsBody.size() < BodyEquipment.MAX_SLOTS) {
                player.inventory.itemsBody.add(ItemFactory.createItemNull());
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Loi nap items_body player=" + player.name);
        }
    }

    public static void loadItemsBag(Player player, String jsonBag) {
        if (jsonBag == null || jsonBag.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonBag);
            if (dataArray != null) {
                for (int i = 0; i < dataArray.size(); i++) {
                    JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(dataArray.get(i)));
                    player.inventory.itemsBag.add(parseItemFromJson(dataItem, true, true, false, player.name));
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Loi nap items_bag player=" + player.name);
        }
    }

    public static void loadItemsBox(Player player, String jsonBox) {
        if (jsonBox == null || jsonBox.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonBox);
            if (dataArray != null) {
                for (int i = 0; i < dataArray.size(); i++) {
                    JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(dataArray.get(i)));
                    player.inventory.itemsBox.add(parseItemFromJson(dataItem, true, true, true, player.name));
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Loi nap items_box player=" + player.name);
        }
    }

    public static void loadItemsBoxCaiTrang(Player player, String strBoxCaiTrang) {
        player.inventory.itemsBoxCaiTrang.clear();
        if (strBoxCaiTrang == null || strBoxCaiTrang.isEmpty()) {
            padAndSyncWardrobe(player);
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(strBoxCaiTrang);
            if (dataArray != null) {
                for (int i = 0; i < dataArray.size(); i++) {
                    Object element = dataArray.get(i);
                    if (element == null) {
                        continue;
                    }
                    Object parsedElement = JSONValue.parse(element.toString());
                    if (parsedElement instanceof JSONArray tabArr) {
                        if (!tabArr.isEmpty() && (tabArr.get(0) instanceof String)) {
                            for (int slot = 0; slot < tabArr.size(); slot++) {
                                JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(tabArr.get(slot)));
                                player.inventory.itemsBoxCaiTrang.add(parseItemFromJson(dataItem, true, true, false, player.name));
                            }
                        } else {
                            player.inventory.itemsBoxCaiTrang.add(parseItemFromJson(tabArr, true, true, false, player.name));
                        }
                    }
                }
            }
            padAndSyncWardrobe(player);
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Loi nap items_box_caitrang player=" + player.name);
        }
    }

    private static void padAndSyncWardrobe(Player player) {
        while (player.inventory.itemsBoxCaiTrang.size() < Inventory.MIN_ITEMS_BOX_CAI_TRANG) {
            player.inventory.itemsBoxCaiTrang.add(ItemFactory.createItemNull());
        }
        if (player.inventory.wardrobe != null) {
            player.inventory.wardrobe.syncFromFlatList(player.inventory.itemsBoxCaiTrang);
        }
    }

    public static void loadItemsBoxLuckyRound(Player player, String jsonLucky) {
        if (jsonLucky == null || jsonLucky.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonLucky);
            if (dataArray != null) {
                for (int i = 0; i < dataArray.size(); i++) {
                    JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(dataArray.get(i)));
                    Item item = parseItemFromJson(dataItem, false, false, false, player.name);
                    if (item.isNotNullItem()) {
                        player.inventory.itemsBoxLuckyRound.add(item);
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Loi nap items_box_lucky_round player=" + player.name);
        }
    }

    public static void loadItemsDaBan(Player player, String jsonDaBan) {
        if (jsonDaBan == null || jsonDaBan.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonDaBan);
            if (dataArray != null) {
                for (int i = 0; i < dataArray.size() && i < 20; i++) {
                    JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(dataArray.get(i)));
                    Item item = parseItemFromJson(dataItem, true, false, false, player.name);
                    if (!item.isNotNullItem()) {
                        continue;
                    }
                    if (item.template.id == 2322
                            && item.createTime >= RECALL_2322_START && item.createTime <= RECALL_2322_END) {
                        Logger.warningln("Thu hoi de tu mac van bay player=" + player.name);
                        continue;
                    }
                    if (!ItemFactory.isOutOfDateTime(item)) {
                        player.inventory.itemsDaBan.add(item);
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Loi nap items_daban player=" + player.name);
        }
    }

    public static void loadInventory(Player player, LocalResultSet rs) throws Exception {
        loadInventoryData(player, rs.getString("data_inventory"));
        loadItemsBody(player, rs.getString("items_body"));
        loadItemsBag(player, rs.getString("items_bag"));
        loadItemsBox(player, rs.getString("items_box"));
        loadItemsBoxCaiTrang(player, rs.getString("items_box_caitrang"));
        loadItemsBoxLuckyRound(player, rs.getString("items_box_lucky_round"));
        loadItemsDaBan(player, rs.getString("items_daban"));
    }
}