package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;
import java.util.ArrayList;
import java.util.List;
import nro.data.LocalManager;
import nro.models.item.Item;
import nro.models.player.system.GiftCode;
import nro.models.shop.ItemShop;
import nro.models.shop.Shop;
import nro.models.shop.TabShop;
import nro.models.shop.ky_gui.ConsignItem;
import nro.models.shop.ky_gui.ConsignShopManager;
import nro.repositories.interfaces.IShopRepository;
import nro.server.Manager;
import nro.server.managers.GiftCodeManager;
import nro.services.ItemService;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Repository chuyên trách quản lý dữ liệu Cửa hàng, Ký gửi và Mã quà tặng:
 * shop, tab_shop, item_shop, item_shop_option, shop_reload_request,
 * shop_ky_gui, giftcode
 * 
 * Toàn bộ câu lệnh SQL và mapping cột chuẩn hóa 100% theo nrobakhi.sql:
 * shop_ky_gui: id, player_id, tab, item_id, thoi_vang, quantity, itemOption, isUpTop, isBuy
 * 
 * @author NgocRongBaKhi
 */
public class ShopRepository implements IShopRepository {

    private static final ShopRepository INSTANCE = new ShopRepository();
    private long lastReloadId;

    public static ShopRepository gI() {
        return INSTANCE;
    }

    /**
     * Nạp toàn bộ dữ liệu Shop từ cơ sở dữ liệu (shop: 4 cột: id, npc_id, tag_name, type_shop)
     */
    public List<Shop> loadShops(Connection con) {
        List<Shop> shops = new ArrayList<>();
        try {
            // 1. Nạp toàn bộ shop (1 query)
            java.util.Map<Integer, Shop> shopMap = new java.util.LinkedHashMap<>();
            try (PreparedStatement ps = con.prepareStatement("SELECT id, npc_id, tag_name, type_shop FROM shop ORDER BY npc_id ASC");
                 ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    Shop shop = new Shop();
                    shop.id = rs.getInt("id");
                    shop.npcId = rs.getByte("npc_id");
                    shop.tagName = rs.getString("tag_name");
                    shop.typeShop = rs.getByte("type_shop");
                    shops.add(shop);
                    shopMap.put(shop.id, shop);
                }
            }

            // 2. Nạp toàn bộ tab_shop (1 query)
            java.util.Map<Integer, TabShop> tabMap = new java.util.HashMap<>();
            try (PreparedStatement ps = con.prepareStatement("SELECT id, shop_id, NAME FROM tab_shop ORDER BY shop_id ASC, id ASC");
                 ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    int shopId = rs.getInt("shop_id");
                    Shop shop = shopMap.get(shopId);
                    if (shop != null) {
                        TabShop tab = new TabShop();
                        tab.shop = shop;
                        tab.id = rs.getInt("id");
                        tab.name = rs.getString("NAME").replace("<>", "\n");
                        shop.tabShops.add(tab);
                        tabMap.put(tab.id, tab);
                    }
                }
            }

            // 3. Nạp toàn bộ item_shop (1 query)
            java.util.Map<Integer, ItemShop> itemMap = new java.util.HashMap<>();
            try (PreparedStatement ps = con.prepareStatement(
                    "SELECT id, tab_id, temp_id, is_new, is_sell, type_sell, cost, icon_spec, sort_order "
                  + "FROM item_shop WHERE is_sell = 1 ORDER BY tab_id ASC, sort_order ASC, id ASC");
                 ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    int tabId = rs.getInt("tab_id");
                    TabShop tab = tabMap.get(tabId);
                    if (tab != null) {
                        ItemShop item = new ItemShop();
                        item.tabShop = tab;
                        item.id = rs.getInt("id");
                        item.temp = ItemService.gI().getTemplate(rs.getShort("temp_id"));
                        if (item.temp == null) {
                            Logger.error("Unknown item template in shop: " + rs.getInt("temp_id") + "\n");
                            continue;
                        }
                        item.isNew = rs.getBoolean("is_new");
                        item.cost = rs.getInt("cost");
                        item.iconSpec = rs.getInt("icon_spec");
                        item.typeSell = rs.getByte("type_sell");
                        tab.itemShops.add(item);
                        itemMap.put(item.id, item);
                    }
                }
            }

            // 4. Nạp toàn bộ item_shop_option (1 query)
            try (PreparedStatement ps = con.prepareStatement("SELECT item_shop_id, option_id, param FROM item_shop_option ORDER BY item_shop_id ASC");
                 ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    int itemShopId = rs.getInt("item_shop_id");
                    ItemShop item = itemMap.get(itemShopId);
                    if (item != null) {
                        item.options.add(new Item.ItemOption(rs.getInt("option_id"), rs.getInt("param")));
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(ShopRepository.class, e, "Lỗi nạp Shop");
        }
        return shops;
    }

    /**
     * Kiểm tra và nạp lại dữ liệu Shop khi có yêu cầu từ Web Admin (shop_reload_request)
     */
    public void pollReloadRequests() {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("SELECT id FROM shop_reload_request WHERE id > ? ORDER BY id DESC LIMIT 1")) {
            ps.setLong(1, lastReloadId);
            try (ResultSet rs = ps.executeQuery()) {
                if (!rs.next()) {
                    return;
                }
                long requestId = rs.getLong(1);
                List<Shop> shops = loadShops(con);
                Manager.SHOPS = shops;
                try (PreparedStatement ack = con.prepareStatement("UPDATE shop_reload_request SET loaded_at = NOW(), shop_count = ? WHERE id <= ? AND loaded_at IS NULL")) {
                    ack.setInt(1, shops.size());
                    ack.setLong(2, requestId);
                    ack.executeUpdate();
                }
                lastReloadId = requestId;
                Logger.success(Logger.GREEN + "Hot-reloaded " + shops.size() + " shops via ShopRepository\n");
            }
        } catch (SQLException e) {
            if (!"42S02".equals(e.getSQLState())) {
                Logger.logException(ShopRepository.class, e);
            }
        } catch (Exception e) {
            Logger.logException(ShopRepository.class, e);
        }
    }

    /**
     * Nạp toàn bộ vật phẩm ký gửi chuẩn 100% 9 cột trong nrobakhi.sql:
     * id, player_id, tab, item_id, thoi_vang, quantity, itemOption, isUpTop, isBuy
     */
    public void loadConsignItems(Connection con) throws SQLException {
        String sql = "SELECT id, player_id, tab, item_id, thoi_vang, quantity, itemOption, isUpTop, isBuy FROM shop_ky_gui";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            ConsignShopManager.gI().listItem.clear();
            while (rs.next()) {
                int i = rs.getInt("id");
                int idPl = rs.getInt("player_id");
                byte tab = rs.getByte("tab");
                short itemId = rs.getShort("item_id");
                int thoiVang = rs.getInt("thoi_vang"); // Giá bán tính bằng Thỏi Vàng theo nrobakhi.sql
                int quantity = rs.getInt("quantity");
                byte isUp = rs.getByte("isUpTop");
                boolean isBuy = rs.getByte("isBuy") == 1;
                List<Item.ItemOption> op = new ArrayList<>();
                JSONArray jsa2 = (JSONArray) JSONValue.parse(rs.getString("itemOption"));
                if (jsa2 != null) {
                    for (int j = 0; j < jsa2.size(); ++j) {
                        JSONObject jso2 = (JSONObject) jsa2.get(j);
                        int idOptions = Integer.parseInt(jso2.get("id").toString());
                        int param = Integer.parseInt(jso2.get("param").toString());
                        op.add(new Item.ItemOption(idOptions, param));
                    }
                }
                ConsignShopManager.gI().listItem.add(new ConsignItem(i, itemId, idPl, tab, thoiVang, 0, quantity, isUp, op, isBuy));
            }
            Logger.success(Logger.RED + "Successfully loaded Consign Item (" + ConsignShopManager.gI().listItem.size() + ")\n");
        }
    }

    /**
     * Lưu danh sách vật phẩm ký gửi chuẩn 100% 9 cột trong nrobakhi.sql:
     * id, player_id, tab, item_id, thoi_vang, quantity, itemOption, isUpTop, isBuy
     */
    public void saveConsignItems(List<ConsignItem> items) {
        if (items == null) {
            return;
        }
        try (Connection con = LocalManager.getConnection()) {
            boolean autoCommit = con.getAutoCommit();
            con.setAutoCommit(false);
            try (Statement s = con.createStatement();
                 PreparedStatement ps = con.prepareStatement(
                     "INSERT INTO `shop_ky_gui`(`id`, `player_id`, `tab`, `item_id`, `thoi_vang`, `quantity`, `itemOption`, `isUpTop`, `isBuy`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) "
                     + "ON DUPLICATE KEY UPDATE player_id = VALUES(player_id), tab = VALUES(tab), item_id = VALUES(item_id), thoi_vang = VALUES(thoi_vang), quantity = VALUES(quantity), itemOption = VALUES(itemOption), isUpTop = VALUES(isUpTop), isBuy = VALUES(isBuy)")) {
                List<Integer> currentIds = new ArrayList<>();
                for (ConsignItem it : items) {
                    if (it != null) {
                        currentIds.add(it.id);
                        ps.setInt(1, it.id);
                        ps.setInt(2, it.player_sell);
                        ps.setByte(3, it.tab);
                        ps.setShort(4, it.itemId);
                        ps.setInt(5, it.goldSell); // Lưu giá trị thỏi vàng
                        ps.setInt(6, it.quantity);
                        JSONArray optArr = new JSONArray();
                        if (it.options != null) {
                            for (Item.ItemOption option : it.options) {
                                if (option != null && option.optionTemplate != null) {
                                    JSONObject obj = new JSONObject();
                                    obj.put("id", option.optionTemplate.id);
                                    obj.put("param", option.param);
                                    optArr.add(obj);
                                }
                            }
                        }
                        ps.setString(7, optArr.toJSONString());
                        ps.setInt(8, it.isUpTop);
                        ps.setByte(9, (byte) (it.isBuy ? 1 : 0));
                        ps.addBatch();
                    }
                }
                ps.executeBatch();
                if (!currentIds.isEmpty()) {
                    StringBuilder inClause = new StringBuilder();
                    for (int k = 0; k < currentIds.size(); k++) {
                        inClause.append(currentIds.get(k));
                        if (k < currentIds.size() - 1) {
                            inClause.append(",");
                        }
                    }
                    s.executeUpdate("DELETE FROM shop_ky_gui WHERE id NOT IN (" + inClause.toString() + ")");
                } else {
                    s.executeUpdate("DELETE FROM shop_ky_gui");
                }
                con.commit();
            } catch (Exception ex) {
                con.rollback();
                Logger.logException(ShopRepository.class, ex, "Lỗi lưu chợ ký gửi, đã rollback");
            } finally {
                con.setAutoCommit(autoCommit);
            }
        } catch (Exception e) {
            Logger.logException(ShopRepository.class, e, "Lỗi kết nối khi lưu chợ ký gửi");
        }
    }

    /**
     * Nạp toàn bộ danh sách mã quà tặng giftcode (6 cột: id, code, count_left, detail, datecreate, expired)
     */
    public void loadGiftCodes(Connection con) throws SQLException {
        String sql = "SELECT id, code, count_left, detail, datecreate, expired FROM giftcode";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            GiftCodeManager.gI().listGiftCode.clear();
            while (rs.next()) {
                GiftCode giftcode = new GiftCode();
                giftcode.code = rs.getString("code");
                giftcode.id = rs.getInt("id");
                giftcode.countLeft = rs.getInt("count_left");
                if (giftcode.countLeft == -1) {
                    giftcode.countLeft = 999999999;
                }
                giftcode.datecreate = rs.getTimestamp("datecreate");
                giftcode.dateexpired = rs.getTimestamp("expired");
                JSONArray jar = (JSONArray) JSONValue.parse(rs.getString("detail"));
                if (jar != null) {
                    for (int i = 0; i < jar.size(); ++i) {
                        JSONObject jsonObj = (JSONObject) jar.get(i);
                        int id = Integer.parseInt(jsonObj.get("id").toString());
                        int quantity = Integer.parseInt(jsonObj.get("quantity").toString());
                        JSONArray option = (JSONArray) jsonObj.get("options");
                        ArrayList<Item.ItemOption> optionList = new ArrayList<>();
                        if (option != null) {
                            for (int u = 0; u < option.size(); u++) {
                                JSONObject jsonobject = (JSONObject) option.get(u);
                                int optionId = Integer.parseInt(jsonobject.get("id").toString());
                                int param = Integer.parseInt(jsonobject.get("param").toString());
                                optionList.add(new Item.ItemOption(optionId, param));
                            }
                        }
                        giftcode.option.put(id, optionList);
                        giftcode.detail.put(id, quantity);
                    }
                }
                GiftCodeManager.gI().listGiftCode.add(giftcode);
            }
            Logger.success(Logger.RED + "Successfully loaded giftcode (" + GiftCodeManager.gI().listGiftCode.size() + ")\n");
        }
    }

    /**
     * Kiểm tra và nạp lại GiftCode khi có yêu cầu từ Web Admin (giftcode_reload_request)
     */
    public void checkAndReloadGiftCodes() {
        try {
            GiftCodeManager.gI().pollReloadRequests();
        } catch (Exception e) {
            Logger.logException(ShopRepository.class, e, "Lỗi kiểm tra reload giftcode");
        }
    }
}
