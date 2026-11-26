package nro.server.managers;

import nro.data.LocalManager;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import lombok.Getter;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.text.ParseException;
import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.List;
import nro.models.clan.Clan;
import nro.models.player.Player;
import nro.services.ItemService;

/**
 * @author By Mr Blue
 */
public class TopBanDoKhoBau {

    @Getter
    private List<Player> list = new ArrayList<>();
    private static final TopBanDoKhoBau INSTANCE = new TopBanDoKhoBau();

    public static TopBanDoKhoBau getInstance() {
        return INSTANCE;
    }
    private long timeLoad;

    public void load() {
        list.clear();
        // Cột thanhTichBang đã được loại bỏ khỏi bảng player trong CSDL chuẩn 46 cột
    }

    private Player extractPlayerFromResultSet(ResultSet rs) throws SQLException {
        Player player = new Player();

        player.id = rs.getInt("id");
        player.name = rs.getString("name");
        player.head = rs.getShort("head");
        player.gender = rs.getByte("gender");

        player.nameClan = rs.getString("so1");
        player.levelBDKBDone = rs.getInt("so2");
        player.timeBDKBDone = rs.getLong("so3");

        player.lastTimeUpdateTopBDKB = (System.currentTimeMillis() - rs.getLong("so4")) / 1000;

        extractDataPoint(rs.getString("data_point"), player);
        extractItemsBody(rs.getString("items_body"), player);

        return player;
    }

    private void extractDataPoint(String dataPoint, Player player) {
        JSONValue jv = new JSONValue();
        JSONArray dataArray = (JSONArray) jv.parse(dataPoint);
        player.nPoint.power = Long.parseLong(dataArray.get(11).toString());
        dataArray.clear();
    }

    private void extractItemsBody(String itemsBody, Player player) {
        JSONValue jv = new JSONValue();
        Object parsedData = jv.parse(itemsBody);

        if (parsedData instanceof JSONArray) {
            JSONArray dataArray = (JSONArray) parsedData;

            for (Object itemDataObject : dataArray) {
                if (itemDataObject instanceof String) {
                    Item item = createItemFromDataObject((String) itemDataObject);
                    player.inventory.itemsBody.add(item);
                } else {
                }
            }

            dataArray.clear();
        } else {
        }
    }

    private Item createItemFromDataObject(Object itemData) {
        JSONValue jv = new JSONValue();

        try {
            if (itemData instanceof String str) {
                Object parsed = jv.parse(str);
                if (!(parsed instanceof JSONArray)) {
                    return ItemService.gI().createItemNull();
                }
                itemData = parsed;
            }

            if (!(itemData instanceof JSONArray)) {
                return ItemService.gI().createItemNull();
            }

            JSONArray dataItem = (JSONArray) itemData;
            short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));

            if (tempId == -1) {
                return ItemService.gI().createItemNull();
            }

            int quantity = Integer.parseInt(String.valueOf(dataItem.get(1)));
            Item item = ItemService.gI().createNewItem(tempId, quantity);

            Object optionObj = dataItem.get(2);
            if (optionObj instanceof JSONArray optionsArray) {
                for (Object optObj : optionsArray) {
                    if (optObj instanceof JSONArray opt && opt.size() >= 2) {
                        int optionId = Integer.parseInt(String.valueOf(opt.get(0)));
                        int param = Integer.parseInt(String.valueOf(opt.get(1)));
                        item.itemOptions.add(new ItemOption(optionId, param));
                    }
                }
            }

            item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));

            if (ItemService.gI().isOutOfDateTime(item)) {
                return ItemService.gI().createItemNull();
            }

            return item;
        } catch (Exception e) {
            e.printStackTrace();
            return ItemService.gI().createItemNull();
        }
    }
}
