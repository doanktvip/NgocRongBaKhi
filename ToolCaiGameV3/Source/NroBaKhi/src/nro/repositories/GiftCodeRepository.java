package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;
import nro.data.LocalManager;
import nro.models.item.Item;
import nro.models.player.system.GiftCode;
import nro.repositories.interfaces.IGiftCodeRepository;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Repository xử lý các thao tác dữ liệu với bảng `giftcode` và `giftcode_reload_request`.
 */
public final class GiftCodeRepository implements IGiftCodeRepository {

    private static final GiftCodeRepository INSTANCE = new GiftCodeRepository();

    private GiftCodeRepository() {
    }

    public static GiftCodeRepository gI() {
        return INSTANCE;
    }

    public void loadGiftCodes(Connection con) {
        nro.server.managers.GiftCodeManager.gI().reload();
    }

    @Override
    public List<GiftCode> loadAll() {
        List<GiftCode> list = new ArrayList<>();
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement("SELECT id, code, count_left, detail, datecreate, expired FROM giftcode");
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                GiftCode giftcode = new GiftCode();
                giftcode.id = rs.getInt("id");
                giftcode.code = rs.getString("code");
                giftcode.countLeft = rs.getInt("count_left");
                if (giftcode.countLeft == -1) {
                    giftcode.countLeft = 999999999;
                }
                giftcode.datecreate = rs.getTimestamp("datecreate");
                giftcode.dateexpired = rs.getTimestamp("expired");
                String detailStr = rs.getString("detail");
                if (detailStr != null && !detailStr.trim().isEmpty()) {
                    JSONArray detail = (JSONArray) JSONValue.parse(detailStr);
                    if (detail != null) {
                        for (Object value : detail) {
                            JSONObject item = (JSONObject) value;
                            int id = Integer.parseInt(item.get("id").toString());
                            int quantity = Integer.parseInt(item.get("quantity").toString());
                            ArrayList<Item.ItemOption> options = new ArrayList<>();
                            JSONArray rawOptions = (JSONArray) item.get("options");
                            if (rawOptions != null) {
                                for (Object rawOption : rawOptions) {
                                    JSONArray option = (JSONArray) rawOption;
                                    options.add(new Item.ItemOption(
                                            Integer.parseInt(option.get(0).toString()),
                                            Integer.parseInt(option.get(1).toString())
                                    ));
                                }
                            }
                            giftcode.option.put(id, options);
                            giftcode.detail.put(id, quantity);
                        }
                    }
                }
                list.add(giftcode);
            }
        } catch (Exception e) {
            Logger.logException(GiftCodeRepository.class, e, "Lỗi nạp danh sách giftcode");
        }
        return list;
    }

    @Override
    public void updateCountLeft(int id, int countLeft) {
        try {
            LocalManager.executeCommonUpdate("UPDATE giftcode SET count_left = ? WHERE id = ?", countLeft, id);
        } catch (Exception e) {
            Logger.logException(GiftCodeRepository.class, e, "Lỗi cập nhật count_left cho giftcode id=" + id);
        }
    }

    @Override
    public long pollLatestRequestId(long lastReloadId) {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("SELECT id FROM giftcode_reload_request WHERE id > ? ORDER BY id DESC LIMIT 1")) {
            ps.setLong(1, lastReloadId);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    return rs.getLong(1);
                }
            }
        } catch (SQLException e) {
            // Web page creates the signal table on first update request
            if (!"42S02".equals(e.getSQLState())) {
                Logger.logException(GiftCodeRepository.class, e);
            }
        } catch (Exception e) {
            Logger.logException(GiftCodeRepository.class, e);
        }
        return -1L;
    }

    @Override
    public void acknowledgeReload(long requestId, int count) {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ack = con.prepareStatement(
                     "UPDATE giftcode_reload_request SET loaded_at = NOW(), code_count = ? WHERE id <= ? AND loaded_at IS NULL")) {
            ack.setInt(1, count);
            ack.setLong(2, requestId);
            ack.executeUpdate();
        } catch (Exception e) {
            Logger.logException(GiftCodeRepository.class, e, "Lỗi acknowledge reload giftcode request: " + requestId);
        }
    }
}
