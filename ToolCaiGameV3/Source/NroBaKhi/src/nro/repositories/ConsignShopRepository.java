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
import nro.models.shop.ky_gui.ConsignItem;
import nro.models.shop.ky_gui.ConsignShopManager;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Repository phụ trách bảng shop_ky_gui (nrobakhi_sv1).
 */
public class ConsignShopRepository {

    private static final ConsignShopRepository INSTANCE = new ConsignShopRepository();

    public static ConsignShopRepository gI() {
        return INSTANCE;
    }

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
                int thoiVang = rs.getInt("thoi_vang");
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
                        ps.setInt(5, it.goldSell);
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
                Logger.logException(ConsignShopRepository.class, ex, "Lỗi lưu chợ ký gửi, đã rollback");
            } finally {
                con.setAutoCommit(autoCommit);
            }
        } catch (Exception e) {
            Logger.logException(ConsignShopRepository.class, e, "Lỗi kết nối khi lưu chợ ký gửi");
        }
    }
}
