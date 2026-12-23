package nro.server.admin;

import com.google.gson.JsonArray;
import com.google.gson.JsonElement;
import com.google.gson.JsonObject;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import nro.data.LocalManager;
import nro.models.item.Item;
import nro.models.player.Inventory;
import nro.models.player.Player;
import nro.repositories.AccountRepository;
import nro.repositories.player.PlayerInventoryDAO;
import nro.server.Client;
import nro.server.ServerNotify;
import nro.server.admin.LocalAdminApi.ApiResponse;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.Service;
import nro.shared.concurrency.PlayerLockManager;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Xử lý các endpoint thao tác người chơi & thông báo toàn server.
 */
public final class AdminPlayerHandler {

    private static final long IDEMPOTENCY_TTL_MS = 24L * 60L * 60L * 1000L;
    private static final int IDEMPOTENCY_MAX_SIZE = 10_000;
    private static final ConcurrentHashMap<String, Long> APPLIED_SYNC_KEYS = new ConcurrentHashMap<>();

    private AdminPlayerHandler() {
    }

    public static ApiResponse kick(JsonObject body) {
        int accountId = body != null && body.has("account_id") ? body.get("account_id").getAsInt() : 0;
        if (accountId <= 0) {
            return ApiResponse.error(400, "INVALID_ACCOUNT_ID");
        }
        String reason = body.has("reason") ? body.get("reason").getAsString() : "Bạn đã bị ngắt kết nối bởi Quản trị viên.";
        Player player = Client.gI().getPlayerByUser(accountId);
        if (player == null || player.getSession() == null) {
            return ApiResponse.ok("PLAYER_OFFLINE", Map.of("online", false, "kicked", false));
        }
        Service.gI().sendThongBao(player, reason);
        Client.gI().kickSession(player.getSession());
        return ApiResponse.ok("PLAYER_KICKED", Map.of("online", true, "kicked", true));
    }

    public static ApiResponse syncAccount(JsonObject body) {
        int accountId = body != null && body.has("account_id") ? body.get("account_id").getAsInt() : 0;
        if (accountId <= 0) {
            return ApiResponse.error(400, "INVALID_ACCOUNT_ID");
        }

        String rawIdemKey = body.has("idempotency_key") ? body.get("idempotency_key").getAsString().trim() : "";
        final String idemKey = rawIdemKey.length() > 128 ? rawIdemKey.substring(0, 128) : rawIdemKey;

        return PlayerLockManager.gI().withAccountLock(accountId, () -> {
            long now = System.currentTimeMillis();
            if (!idemKey.isEmpty()) {
                Long appliedAt = APPLIED_SYNC_KEYS.get(idemKey);
                if (appliedAt != null && (now - appliedAt) < IDEMPOTENCY_TTL_MS) {
                    Player cur = Client.gI().getPlayerByUser(accountId);
                    Map<String, Object> dupData = new LinkedHashMap<>();
                    dupData.put("account_id", accountId);
                    dupData.put("online", cur != null && cur.getSession() != null);
                    dupData.put("already_applied", true);
                    return ApiResponse.ok("ALREADY_APPLIED", dupData);
                }
            }

            Player player = Client.gI().getPlayerByUser(accountId);
            boolean online = player != null && player.getSession() != null;

            if (body.has("active")) {
                int active = body.get("active").getAsInt() == 1 ? 1 : 0;
                AccountRepository.gI().updateActiveStatus(accountId, active);
                if (online) {
                    player.getSession().actived = active == 1;
                }
            }
            if (body.has("vnd_delta")) {
                int delta = body.get("vnd_delta").getAsInt();
                if (delta != 0) {
                    if (!AccountRepository.gI().adjustVnd(accountId, delta)) {
                        return ApiResponse.error(400, "ADJUST_VND_FAILED");
                    }
                    if (online) {
                        player.getSession().vnd = Math.max(0, player.getSession().vnd + delta);
                    }
                }
            }

            if (!idemKey.isEmpty()) {
                if (APPLIED_SYNC_KEYS.size() >= IDEMPOTENCY_MAX_SIZE) {
                    APPLIED_SYNC_KEYS.entrySet().removeIf(e -> (now - e.getValue()) >= IDEMPOTENCY_TTL_MS);
                }
                APPLIED_SYNC_KEYS.put(idemKey, now);
            }

            Map<String, Object> data = new LinkedHashMap<>();
            data.put("account_id", accountId);
            data.put("online", online);
            data.put("already_applied", false);
            return ApiResponse.ok("ACCOUNT_SYNCED", data);
        });
    }

    public static ApiResponse sendGift(JsonObject body) {
        if (body == null) {
            return ApiResponse.error(400, "EMPTY_BODY");
        }
        int accountId = body.has("account_id") ? body.get("account_id").getAsInt() : 0;
        if (accountId <= 0) {
            return ApiResponse.error(400, "INVALID_ACCOUNT_ID");
        }

        long gold = body.has("gold") ? Math.max(0L, Math.min(Inventory.LIMIT_GOLD_MAX, body.get("gold").getAsLong())) : 0L;
        int gem = body.has("gem") ? Math.max(0, Math.min(Inventory.LIMIT_RESOURCE_MAX, body.get("gem").getAsInt())) : 0;
        int ruby = body.has("ruby") ? Math.max(0, Math.min(Inventory.LIMIT_RESOURCE_MAX, body.get("ruby").getAsInt())) : 0;
        String message = body.has("message") ? body.get("message").getAsString().trim() : "";
        if (message.length() > 300) {
            message = message.substring(0, 300);
        }

        List<Item> giftItems = new ArrayList<>();
        if (body.has("items") && body.get("items").isJsonArray()) {
            JsonArray arr = body.getAsJsonArray("items");
            for (JsonElement el : arr) {
                if (!el.isJsonObject()) {
                    continue;
                }
                JsonObject obj = el.getAsJsonObject();
                int itemId = obj.has("item_id") ? obj.get("item_id").getAsInt() : -1;
                int qty = obj.has("quantity") ? Math.max(1, Math.min(99999, obj.get("quantity").getAsInt())) : 1;
                if (itemId < 0) {
                    continue;
                }
                Item item = ItemService.gI().createNewItem((short) itemId, qty);
                if (item == null || !item.isNotNullItem()) {
                    return ApiResponse.error(400, "INVALID_ITEM_ID_" + itemId);
                }
                if (item.itemOptions == null) {
                    item.itemOptions = new ArrayList<>();
                }
                if (obj.has("options") && obj.get("options").isJsonArray()) {
                    JsonArray opts = obj.getAsJsonArray("options");
                    for (JsonElement optEl : opts) {
                        if (!optEl.isJsonObject()) {
                            continue;
                        }
                        JsonObject optObj = optEl.getAsJsonObject();
                        int optId = optObj.has("id") ? optObj.get("id").getAsInt() : -1;
                        int param = optObj.has("param") ? optObj.get("param").getAsInt() : 0;
                        if (optId >= 0) {
                            item.itemOptions.add(new Item.ItemOption(optId, param));
                        }
                    }
                }
                giftItems.add(item);
            }
        }

        if (gold <= 0 && gem <= 0 && ruby <= 0 && giftItems.isEmpty()) {
            return ApiResponse.error(400, "EMPTY_GIFT_PAYLOAD");
        }

        final String finalMessage = message;
        return PlayerLockManager.gI().withAccountLock(accountId, () -> {
            Player player = Client.gI().getPlayerByUser(accountId);
            if (player != null && player.getSession() != null && player.inventory != null) {
                return deliverGiftOnline(player, gold, gem, ruby, giftItems, finalMessage);
            }
            return deliverGiftOffline(accountId, gold, gem, ruby, giftItems, finalMessage);
        });
    }

    private static ApiResponse deliverGiftOnline(
            Player player,
            long gold,
            int gem,
            int ruby,
            List<Item> giftItems,
            String message
    ) {
        int[] counts = new int[2]; // [0] = bag, [1] = luckyBox
        PlayerLockManager.gI().withPlayerLock(player.id, () -> {
            if (gold > 0) {
                player.inventory.addGold(gold);
            }
            if (gem > 0) {
                player.inventory.addGem(gem);
            }
            if (ruby > 0) {
                player.inventory.addRuby(ruby);
            }
            for (Item item : giftItems) {
                if (InventoryService.gI().getCountEmptyBag(player) > 0
                        && InventoryService.gI().addItemBag(player, item)) {
                    counts[0]++;
                } else {
                    player.inventory.itemsBoxLuckyRound.add(item);
                    counts[1]++;
                }
            }
            if (!giftItems.isEmpty()) {
                InventoryService.gI().sendItemBags(player);
            }
            if (gold > 0 || gem > 0 || ruby > 0) {
                Service.gI().sendMoney(player);
            }
        });

        StringBuilder notice = new StringBuilder();
        notice.append(message.isEmpty() ? "Bạn vừa nhận được quà đền bù từ Quản trị viên." : message);
        if (counts[1] > 0) {
            notice.append(" (").append(counts[1]).append(" vật phẩm được gửi vào Rương phụ Thượng Đế do hành trang đầy)");
        }
        Service.gI().sendThongBao(player, notice.toString());

        Map<String, Object> data = new LinkedHashMap<>();
        data.put("account_id", player.getSession().userId);
        data.put("player_name", player.name);
        data.put("online", true);
        data.put("delivered_bag", counts[0]);
        data.put("delivered_lucky_box", counts[1]);
        return ApiResponse.ok("GIFT_SENT_ONLINE", data);
    }

    @SuppressWarnings("unchecked")
    private static ApiResponse deliverGiftOffline(
            int accountId,
            long gold,
            int gem,
            int ruby,
            List<Item> giftItems,
            String message
    ) {
        try (Connection con = LocalManager.getConnection()) {
            boolean prevAutoCommit = con.getAutoCommit();
            con.setAutoCommit(false);
            try {
                int playerId = 0;
                String playerName = "";
                String dataInvRaw = "[]";
                String luckyBoxRaw = "[]";
                String notifyRaw = "";

                try (PreparedStatement ps = con.prepareStatement(
                        "SELECT id, name, data_inventory, items_box_lucky_round, notify FROM player WHERE account_id = ? LIMIT 1 FOR UPDATE")) {
                    ps.setInt(1, accountId);
                    try (ResultSet rs = ps.executeQuery()) {
                        if (!rs.next()) {
                            con.rollback();
                            return ApiResponse.error(404, "PLAYER_NOT_FOUND");
                        }
                        playerId = rs.getInt("id");
                        playerName = rs.getString("name");
                        dataInvRaw = rs.getString("data_inventory");
                        luckyBoxRaw = rs.getString("items_box_lucky_round");
                        notifyRaw = rs.getString("notify");
                    }
                }

                // 1. Cập nhật data_inventory [gold, gem, ruby, coupon, pointBoss]
                JSONArray invArr = parseJsonArraySafe(dataInvRaw);
                while (invArr.size() < 5) {
                    invArr.add(0L);
                }
                long curGold = parseLongSafe(invArr.get(0));
                int curGem = (int) parseLongSafe(invArr.get(1));
                int curRuby = (int) parseLongSafe(invArr.get(2));

                long nextGold = (gold >= Inventory.LIMIT_GOLD_MAX - curGold) ? Inventory.LIMIT_GOLD_MAX : (curGold + gold);
                int nextGem = (gem >= Inventory.LIMIT_RESOURCE_MAX - curGem) ? Inventory.LIMIT_RESOURCE_MAX : (curGem + gem);
                int nextRuby = (ruby >= Inventory.LIMIT_RESOURCE_MAX - curRuby) ? Inventory.LIMIT_RESOURCE_MAX : (curRuby + ruby);

                invArr.set(0, nextGold);
                invArr.set(1, nextGem);
                invArr.set(2, nextRuby);

                // 2. Nối vật phẩm vào items_box_lucky_round (Rương phụ Thượng Đế)
                JSONArray luckyArr = parseJsonArraySafe(luckyBoxRaw);
                if (!giftItems.isEmpty()) {
                    JSONArray serializedGiftArr = parseJsonArraySafe(PlayerInventoryDAO.serializeItems(giftItems));
                    for (Object entry : serializedGiftArr) {
                        luckyArr.add(entry);
                    }
                }

                String nextNotify = notifyRaw != null ? notifyRaw : "";
                if (!message.isEmpty()) {
                    nextNotify = nextNotify.isBlank() ? message : (nextNotify + "\n" + message);
                }

                try (PreparedStatement upd = con.prepareStatement(
                        "UPDATE player SET data_inventory = ?, items_box_lucky_round = ?, notify = ? WHERE id = ?")) {
                    upd.setString(1, invArr.toJSONString());
                    upd.setString(2, luckyArr.toJSONString());
                    upd.setString(3, nextNotify);
                    upd.setInt(4, playerId);
                    upd.executeUpdate();
                }

                con.commit();

                Map<String, Object> data = new LinkedHashMap<>();
                data.put("account_id", accountId);
                data.put("player_name", playerName);
                data.put("online", false);
                data.put("delivered_bag", 0);
                data.put("delivered_lucky_box", giftItems.size());
                return ApiResponse.ok("GIFT_SENT_OFFLINE", data);
            } catch (Exception e) {
                con.rollback();
                throw e;
            } finally {
                con.setAutoCommit(prevAutoCommit);
            }
        } catch (Exception e) {
            Logger.logException(AdminPlayerHandler.class, e, "Loi sendGift offline account=" + accountId);
            return ApiResponse.error(500, "SEND_GIFT_OFFLINE_FAILED");
        }
    }

    private static JSONArray parseJsonArraySafe(String raw) {
        if (raw == null || raw.isBlank()) {
            return new JSONArray();
        }
        Object parsed = JSONValue.parse(raw);
        return (parsed instanceof JSONArray arr) ? arr : new JSONArray();
    }

    private static long parseLongSafe(Object val) {
        if (val instanceof Number n) {
            return n.longValue();
        }
        if (val == null) {
            return 0L;
        }
        try {
            return Long.parseLong(String.valueOf(val).trim());
        } catch (NumberFormatException e) {
            return 0L;
        }
    }

    public static ApiResponse broadcast(JsonObject body) {
        String mode = body != null && body.has("mode") ? body.get("mode").getAsString() : "popup";
        String message = body != null && body.has("message") ? body.get("message").getAsString().trim() : "";
        if (message.isEmpty()) {
            return ApiResponse.error(400, "EMPTY_MESSAGE");
        }
        if ("ticker".equalsIgnoreCase(mode)) {
            ServerNotify.gI().notify(message);
            return ApiResponse.ok("BROADCAST_TICKER_SENT", Map.of("mode", "ticker"));
        }
        Service.gI().sendThongBaoAllPlayer(message);
        return ApiResponse.ok("BROADCAST_POPUP_SENT", Map.of("mode", "popup"));
    }
}
