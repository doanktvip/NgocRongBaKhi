package nro.repositories;

import java.sql.ResultSet;
import java.text.ParseException;
import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.List;
import nro.data.LocalManager;
import nro.data.LocalResultSet;
import nro.models.item.Item;
import nro.models.player.Inventory;
import nro.models.player.Player;
import nro.services.ItemService;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Sub-DAO chuyên trách nạp và tuần tự hóa (serialize) dữ liệu Hành trang & Vật phẩm của người chơi:
 * - data_inventory: vàng, ngọc, hồng ngọc, coupon, điểm săn boss
 * - items_body: 15 ô trang bị trên người
 * - items_bag: các ô hành trang túi đồ
 * - items_box: các ô rương đồ tại nhà
 * - items_box_caitrang: rương cải trang
 * - items_box_lucky_round: rương vòng quay may mắn
 * - items_daban: danh sách đồ đã bán chuộc lại
 */
public class PlayerInventoryDAO {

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
        long gold = (inv != null) ? (inv.gold > maxGold ? maxGold : (inv.gold < 0 ? 0 : inv.gold)) : 0L;
        arr.add(gold);
        arr.add((inv != null && inv.gem >= 0) ? inv.gem : 0);
        arr.add((inv != null && inv.ruby >= 0) ? inv.ruby : 0);
        arr.add((inv != null && inv.coupon >= 0) ? inv.coupon : 0);
        arr.add((inv != null) ? (inv.pointBoss > 0 ? inv.pointBoss : (inv.event >= 0 ? inv.event : 0)) : 0);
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

    public static String serializeItemsBoxCaiTrang(List<Item> items) {
        return serializeItems(items);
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
            Logger.logException(PlayerInventoryDAO.class, e, "Lỗi nạp data_inventory player=" + player.name);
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
                    Item item;
                    JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                    short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                    if (tempId != -1) {
                        item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                        JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                        for (int j = 0; j < options.size(); j++) {
                            JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                            item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                    Integer.parseInt(String.valueOf(opt.get(1)))));
                        }
                        item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                        if (ItemService.gI().isOutOfDateTime(item)) {
                            item = ItemService.gI().createItemNull();
                        }
                    } else {
                        item = ItemService.gI().createItemNull();
                    }
                    player.inventory.itemsBody.add(item);
                }
            }
            while (player.inventory.itemsBody.size() < 15) {
                player.inventory.itemsBody.add(ItemService.gI().createItemNull());
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Lỗi nạp items_body player=" + player.name);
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
                    Item item;
                    JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                    short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                    if (tempId != -1) {
                        item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                        JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                        for (int j = 0; j < options.size(); j++) {
                            JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                            item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                    Integer.parseInt(String.valueOf(opt.get(1)))));
                        }
                        item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                        if (ItemService.gI().isOutOfDateTime(item)) {
                            item = ItemService.gI().createItemNull();
                        }
                    } else {
                        item = ItemService.gI().createItemNull();
                    }
                    player.inventory.itemsBag.add(item);
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Lỗi nạp items_bag player=" + player.name);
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
                    Item item;
                    JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                    short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                    if (tempId != -1) {
                        item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                        JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                        for (int j = 0; j < options.size(); j++) {
                            JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                            item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                    Integer.parseInt(String.valueOf(opt.get(1)))));
                        }
                        item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                        if (item.template.id == 2132) {
                            SimpleDateFormat formatter = new SimpleDateFormat("dd/MM/yyyy");
                            try {
                                Date currentDate = new Date(item.createTime);
                                Date startDate = formatter.parse("15/03/2024");
                                Date endDate = formatter.parse("28/03/2024");
                                if (currentDate.compareTo(startDate) >= 0 && currentDate.compareTo(endDate) <= 0) {
                                    Logger.warning("Thu hồi cải trang rồng lộn bug player=" + player.name);
                                    item = ItemService.gI().createItemNull();
                                }
                            } catch (ParseException e) {
                                Logger.logException(PlayerInventoryDAO.class, e, "Lỗi parse HSD item box player=" + player.name);
                            }
                        }
                        if (ItemService.gI().isOutOfDateTime(item)) {
                            item = ItemService.gI().createItemNull();
                        }
                    } else {
                        item = ItemService.gI().createItemNull();
                    }
                    player.inventory.itemsBox.add(item);
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Lỗi nạp items_box player=" + player.name);
        }
    }

    public static void loadItemsBoxCaiTrang(Player player, String strBoxCaiTrang) {
        if (strBoxCaiTrang == null || strBoxCaiTrang.isEmpty()) {
            while (player.inventory.itemsBoxCaiTrang.size() < Inventory.MIN_ITEMS_BOX_CAI_TRANG) {
                player.inventory.itemsBoxCaiTrang.add(ItemService.gI().createItemNull());
            }
            if (player.inventory.wardrobe != null) {
                player.inventory.wardrobe.syncFromFlatList(player.inventory.itemsBoxCaiTrang);
            }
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
                    if (parsedElement instanceof JSONArray) {
                        JSONArray tabArr = (JSONArray) parsedElement;
                        if (!tabArr.isEmpty() && (tabArr.get(0) instanceof String)) {
                            // Cấu trúc 2 chiều: tabArr là 1 Tab chứa danh sách các slot
                            for (int slot = 0; slot < tabArr.size(); slot++) {
                                Item item;
                                JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(tabArr.get(slot)));
                                short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                                if (tempId != -1) {
                                    item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                                    JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                                    for (int j = 0; j < options.size(); j++) {
                                        JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                                        item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                                Integer.parseInt(String.valueOf(opt.get(1)))));
                                    }
                                    item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                                    if (ItemService.gI().isOutOfDateTime(item)) {
                                        item = ItemService.gI().createItemNull();
                                    }
                                } else {
                                    item = ItemService.gI().createItemNull();
                                }
                                player.inventory.itemsBoxCaiTrang.add(item);
                            }
                        } else {
                            // Fallback nếu dữ liệu cũ là mảng phẳng 1 chiều (tabArr chính là 1 item)
                            Item item;
                            short tempId = Short.parseShort(String.valueOf(tabArr.get(0)));
                            if (tempId != -1) {
                                item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(tabArr.get(1))));
                                JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(tabArr.get(2)).replaceAll("\"", ""));
                                for (int j = 0; j < options.size(); j++) {
                                    JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                                    item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                            Integer.parseInt(String.valueOf(opt.get(1)))));
                                }
                                item.createTime = Long.parseLong(String.valueOf(tabArr.get(3)));
                                if (ItemService.gI().isOutOfDateTime(item)) {
                                    item = ItemService.gI().createItemNull();
                                }
                            } else {
                                item = ItemService.gI().createItemNull();
                            }
                            player.inventory.itemsBoxCaiTrang.add(item);
                        }
                    }
                }
            }
            while (player.inventory.itemsBoxCaiTrang.size() < Inventory.MIN_ITEMS_BOX_CAI_TRANG) {
                player.inventory.itemsBoxCaiTrang.add(ItemService.gI().createItemNull());
            }
            if (player.inventory.wardrobe != null) {
                player.inventory.wardrobe.syncFromFlatList(player.inventory.itemsBoxCaiTrang);
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Lỗi nạp items_box_caitrang player=" + player.name);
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
                    Item item;
                    JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                    short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                    if (tempId != -1) {
                        item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                        JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                        for (int j = 0; j < options.size(); j++) {
                            JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                            item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                    Integer.parseInt(String.valueOf(opt.get(1)))));
                        }
                        player.inventory.itemsBoxLuckyRound.add(item);
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Lỗi nạp items_box_lucky_round player=" + player.name);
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
                    Item item;
                    JSONArray dataItem = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                    short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                    if (tempId != -1) {
                        item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                        JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                        for (int j = 0; j < options.size(); j++) {
                            JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                            item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                    Integer.parseInt(String.valueOf(opt.get(1)))));
                        }
                        item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                        if (item.template.id == 2322) {
                            SimpleDateFormat formatter = new SimpleDateFormat("dd/MM/yyyy");
                            try {
                                Date currentDate = new Date(item.createTime);
                                Date startDate = formatter.parse("06/02/2025");
                                Date endDate = formatter.parse("28/06/2025");
                                if (currentDate.compareTo(startDate) >= 0 && currentDate.compareTo(endDate) <= 0) {
                                    Logger.warning("Thu hồi đệ tử dám mặc ván bay player=" + player.name);
                                    item = ItemService.gI().createItemNull();
                                }
                            } catch (ParseException e) {
                                Logger.logException(PlayerInventoryDAO.class, e, "Lỗi parse HSD item daban player=" + player.name);
                            }
                        }
                        if (!ItemService.gI().isOutOfDateTime(item)) {
                            player.inventory.itemsDaBan.add(item);
                        }
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerInventoryDAO.class, e, "Lỗi nạp items_daban player=" + player.name);
        }
    }

    /**
     * Nạp toàn bộ dữ liệu Hành trang & Đồ đạc từ ResultSet
     */
    public static void loadInventory(Player player, ResultSet rs) throws Exception {
        loadInventoryData(player, rs.getString("data_inventory"));
        loadItemsBody(player, rs.getString("items_body"));
        loadItemsBag(player, rs.getString("items_bag"));
        loadItemsBox(player, rs.getString("items_box"));
        loadItemsBoxCaiTrang(player, rs.getString("items_box_caitrang"));
        loadItemsBoxLuckyRound(player, rs.getString("items_box_lucky_round"));
        loadItemsDaBan(player, rs.getString("items_daban"));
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

    /**
     * Cập nhật tiền tệ hành trang data_inventory chuẩn ranh giới dữ liệu và chống tràn vàng
     */
    public static void updateInventory(Player player) {
        if (player != null && player.idMark != null && player.idMark.isLoadedAllDataPlayer()) {
            try {
                String inventory = serializeInventory(player.inventory);
                LocalManager.executeUpdate("UPDATE player SET data_inventory = ? WHERE id = ?", inventory, player.id);
            } catch (Exception e) {
                Logger.logException(PlayerInventoryDAO.class, e, "Lỗi updateInventory player=" + player.name);
            }
        }
    }
}
