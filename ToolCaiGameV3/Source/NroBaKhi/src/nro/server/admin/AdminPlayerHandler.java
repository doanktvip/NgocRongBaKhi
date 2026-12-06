package nro.server.admin;

import com.google.gson.JsonObject;
import java.util.LinkedHashMap;
import java.util.Map;
import nro.models.player.Player;
import nro.repositories.AccountRepository;
import nro.server.Client;
import nro.server.ServerNotify;
import nro.server.admin.LocalAdminApi.ApiResponse;
import nro.services.Service;

/**
 * Xử lý các endpoint thao tác người chơi & thông báo toàn server.
 */
public final class AdminPlayerHandler {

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

        Map<String, Object> data = new LinkedHashMap<>();
        data.put("account_id", accountId);
        data.put("online", online);
        return ApiResponse.ok("ACCOUNT_SYNCED", data);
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
