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
import nro.models.item.ItemFactory;
import nro.models.player.system.GiftCode;
import nro.models.shop.ItemShop;
import nro.models.shop.Shop;
import nro.models.shop.TabShop;
import nro.models.shop.ky_gui.ConsignItem;
import nro.models.shop.ky_gui.ConsignShopManager;
import nro.repositories.interfaces.IShopRepository;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Repository chuyên trách quản lý dữ liệu Cửa hàng:
 * shop, tab_shop, item_shop.
 */
public class ShopRepository implements IShopRepository {

    public static volatile List<Shop> SHOPS = java.util.Collections.emptyList();
    private static final ShopRepository INSTANCE = new ShopRepository();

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
                        item.temp = ItemFactory.getTemplate(rs.getShort("temp_id"));
                        if (item.temp == null) {
                            Logger.error("Unknown item template in shop: " + rs.getInt("temp_id") + "\n");
                            continue;
                        }
                        item.isNew = rs.getBoolean("is_new");
                        item.cost = rs.getInt("cost");
                        item.iconSpec = rs.getInt("icon_spec");
                        item.typeSell = rs.getByte("type_sell");
                        List<Item.ItemOption> tplOpts = ItemRepository.ITEM_TEMPLATE_OPTIONS.get(item.temp.id);
                        if (tplOpts != null) {
                            for (Item.ItemOption opt : tplOpts) {
                                if (opt != null && opt.optionTemplate != null) {
                                    item.options.add(new Item.ItemOption(opt.optionTemplate.id, opt.param));
                                }
                            }
                        }
                        tab.itemShops.add(item);
                        itemMap.put(item.id, item);
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(ShopRepository.class, e, "Lỗi nạp Shop");
        }
        List<Shop> immutable = List.copyOf(shops);
        SHOPS = immutable;
        nro.server.Manager.SHOPS = immutable;
        return immutable;
    }

    /**
     * Nạp toàn bộ danh sách mã quà tặng giftcode (ủy quyền sang GiftCodeRepository)
     */
    public void loadGiftCodes(Connection con) {
        GiftCodeRepository.gI().loadGiftCodes(con);
    }
}
