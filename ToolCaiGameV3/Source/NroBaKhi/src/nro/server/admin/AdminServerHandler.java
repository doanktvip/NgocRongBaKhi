package nro.server.admin;

import com.google.gson.JsonObject;
import java.util.LinkedHashMap;
import java.util.Map;
import nro.data.DataGame;
import nro.server.Client;
import nro.server.Maintenance;
import nro.server.Manager;
import nro.server.admin.LocalAdminApi.ApiResponse;

/**
 * Xử lý các endpoint kiểm tra sức khỏe, cấu hình live và bảo trì server.
 */
public final class AdminServerHandler {

    private AdminServerHandler() {
    }

    public static ApiResponse health() {
        Map<String, Object> data = new LinkedHashMap<>();
        data.put("online_players", Client.gI().getPlayers().size());
        data.put("rate_exp_server", (int) Manager.RATE_EXP_SERVER);
        data.put("max_player", Manager.MAX_PLAYER);
        data.put("maintenance_running", Maintenance.isRunning);
        data.put("vs_item", (int) DataGame.vsItem);
        return ApiResponse.ok("HEALTH_OK", data);
    }

    public static ApiResponse updateConfig(JsonObject body) {
        if (body == null) {
            return ApiResponse.error(400, "EMPTY_BODY");
        }
        if (body.has("rate_exp_server")) {
            int exp = body.get("rate_exp_server").getAsInt();
            if (exp < 1 || exp > 127) {
                return ApiResponse.error(400, "INVALID_RATE_EXP_SERVER");
            }
            Manager.RATE_EXP_SERVER = (byte) exp;
        }
        if (body.has("max_player")) {
            int maxPlayer = body.get("max_player").getAsInt();
            if (maxPlayer < 1) {
                return ApiResponse.error(400, "INVALID_MAX_PLAYER");
            }
            Manager.MAX_PLAYER = maxPlayer;
        }
        Map<String, Object> data = new LinkedHashMap<>();
        data.put("rate_exp_server", (int) Manager.RATE_EXP_SERVER);
        data.put("max_player", Manager.MAX_PLAYER);
        return ApiResponse.ok("CONFIG_UPDATED", data);
    }

    public static ApiResponse maintenance(JsonObject body) {
        String action = body != null && body.has("action") ? body.get("action").getAsString() : "";
        if ("now".equalsIgnoreCase(action)) {
            Maintenance.gI().startImmediately();
            return ApiResponse.ok("MAINTENANCE_IMMEDIATE", Map.of("maintenance_running", Maintenance.isRunning));
        }
        if ("start".equalsIgnoreCase(action)) {
            int seconds = body.has("seconds") ? body.get("seconds").getAsInt() : 60;
            if (seconds < 5) {
                seconds = 5;
            }
            Maintenance.gI().startSeconds(seconds);
            return ApiResponse.ok("MAINTENANCE_STARTED", Map.of("seconds", seconds, "maintenance_running", Maintenance.isRunning));
        }
        return ApiResponse.error(400, "INVALID_MAINTENANCE_ACTION");
    }
}
