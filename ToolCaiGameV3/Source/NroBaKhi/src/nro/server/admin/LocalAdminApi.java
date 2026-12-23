package nro.server.admin;

import com.google.gson.Gson;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpServer;
import java.io.IOException;
import java.io.OutputStream;
import java.net.InetSocketAddress;
import java.nio.charset.StandardCharsets;
import java.util.LinkedHashMap;
import java.util.Map;
import java.util.concurrent.Executors;
import nro.server.Manager;
import nro.utils.Logger;

/**
 * HTTP Admin API nội bộ cho WebBaKhi giao tiếp trực tiếp với Java Server.
 */
public final class LocalAdminApi {

    private static final Gson GSON = new Gson();
    private static final LocalAdminApi INSTANCE = new LocalAdminApi();

    private volatile HttpServer server;

    private LocalAdminApi() {
    }

    public static LocalAdminApi gI() {
        return INSTANCE;
    }

    public synchronized void start() {
        if (!Manager.ADMIN_API_ENABLED || server != null) {
            return;
        }
        try {
            InetSocketAddress addr = new InetSocketAddress(Manager.ADMIN_API_HOST, Manager.ADMIN_API_PORT);
            HttpServer http = HttpServer.create(addr, 0);
            http.setExecutor(Executors.newVirtualThreadPerTaskExecutor());

            http.createContext("/api/admin/", this::handleRequest);
            http.start();
            this.server = http;
            Logger.success("LocalAdminApi dang lang nghe tai http://" + Manager.ADMIN_API_HOST + ":" + Manager.ADMIN_API_PORT + "\n");
        } catch (Exception e) {
            Logger.logException(LocalAdminApi.class, e, "Khong the khoi dong LocalAdminApi");
        }
    }

    public synchronized void stop() {
        if (server != null) {
            server.stop(1);
            server = null;
            Logger.log(Logger.YELLOW, "LocalAdminApi da dung.\n");
        }
    }

    private void handleRequest(HttpExchange ex) throws IOException {
        long startNs = System.nanoTime();
        String method = ex.getRequestMethod();
        String path = ex.getRequestURI().getPath();

        try {
            byte[] bodyBytes = ex.getRequestBody().readAllBytes();
            String rawBody = new String(bodyBytes, StandardCharsets.UTF_8);

            AdminAuthGuard.AuthResult auth = AdminAuthGuard.verify(ex.getRequestHeaders(), rawBody);
            if (!auth.allowed) {
                sendEnvelope(ex, auth.httpCode, false, auth.message, null, startNs);
                return;
            }

            JsonObject bodyJson = parseJsonObject(rawBody);
            ApiResponse res = route(method, path, bodyJson);
            sendEnvelope(ex, res.httpCode, res.ok, res.message, res.data, startNs);
        } catch (Exception e) {
            Logger.logException(LocalAdminApi.class, e, "Loi xu ly LocalAdminApi: " + path);
            sendEnvelope(ex, 500, false, "INTERNAL_ERROR: " + e.getMessage(), null, startNs);
        } finally {
            ex.close();
        }
    }

    private ApiResponse route(String method, String path, JsonObject body) {
        if ("GET".equalsIgnoreCase(method) && "/api/admin/health".equals(path)) {
            return AdminServerHandler.health();
        }
        if (!"POST".equalsIgnoreCase(method)) {
            return ApiResponse.error(405, "METHOD_NOT_ALLOWED");
        }
        return switch (path) {
            case "/api/admin/reload/item-options" -> AdminReloadHandler.reloadItemOptions();
            case "/api/admin/reload/items" -> AdminReloadHandler.reloadItems(body);
            case "/api/admin/reload/shops" -> AdminReloadHandler.reloadShops();
            case "/api/admin/reload/giftcodes" -> AdminReloadHandler.reloadGiftCodes();
            case "/api/admin/reload/events" -> AdminReloadHandler.reloadEvents();
            case "/api/admin/reload/notifies" -> AdminReloadHandler.reloadNotifies();
            case "/api/admin/reload/tasks" -> AdminReloadHandler.reloadTasks();
            case "/api/admin/reload/recipes" -> AdminReloadHandler.reloadRecipes();
            case "/api/admin/reload/bosses" -> AdminReloadHandler.reloadBosses();
            case "/api/admin/reload/npcs" -> AdminReloadHandler.reloadNpcs();
            case "/api/admin/reload/mob-drops" -> AdminReloadHandler.reloadMobDrops();
            case "/api/admin/server/config" -> AdminServerHandler.updateConfig(body);
            case "/api/admin/server/maintenance" -> AdminServerHandler.maintenance(body);
            case "/api/admin/player/kick" -> AdminPlayerHandler.kick(body);
            case "/api/admin/player/sync-account" -> AdminPlayerHandler.syncAccount(body);
            case "/api/admin/player/send-gift" -> AdminPlayerHandler.sendGift(body);
            case "/api/admin/broadcast" -> AdminPlayerHandler.broadcast(body);
            default -> ApiResponse.error(404, "ENDPOINT_NOT_FOUND");
        };
    }

    private static JsonObject parseJsonObject(String raw) {
        if (raw == null || raw.isBlank()) {
            return new JsonObject();
        }
        try {
            var el = new JsonParser().parse(raw);
            return el.isJsonObject() ? el.getAsJsonObject() : new JsonObject();
        } catch (Exception e) {
            return new JsonObject();
        }
    }

    private static void sendEnvelope(HttpExchange ex, int httpCode, boolean ok, String message, Object data, long startNs)
            throws IOException {
        long elapsedMs = (System.nanoTime() - startNs) / 1_000_000L;
        Map<String, Object> envelope = new LinkedHashMap<>();
        envelope.put("ok", ok);
        envelope.put("code", httpCode);
        envelope.put("message", message);
        envelope.put("server_id", (int) Manager.SERVER);
        envelope.put("elapsed_ms", elapsedMs);
        envelope.put("data", data);

        byte[] out = GSON.toJson(envelope).getBytes(StandardCharsets.UTF_8);
        ex.getResponseHeaders().set("Content-Type", "application/json; charset=UTF-8");
        ex.sendResponseHeaders(httpCode, out.length);
        try (OutputStream os = ex.getResponseBody()) {
            os.write(out);
        }
    }

    public static final class ApiResponse {
        public final int httpCode;
        public final boolean ok;
        public final String message;
        public final Object data;

        private ApiResponse(int httpCode, boolean ok, String message, Object data) {
            this.httpCode = httpCode;
            this.ok = ok;
            this.message = message;
            this.data = data;
        }

        public static ApiResponse ok(String message, Object data) {
            return new ApiResponse(200, true, message, data);
        }

        public static ApiResponse error(int httpCode, String message) {
            return new ApiResponse(httpCode, false, message, null);
        }
    }
}
