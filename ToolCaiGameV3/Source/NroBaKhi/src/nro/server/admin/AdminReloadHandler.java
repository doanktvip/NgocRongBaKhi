package nro.server.admin;

import com.google.gson.JsonObject;
import java.sql.Connection;
import java.util.LinkedHashMap;
import java.util.Map;
import nro.data.DataGame;
import nro.data.LocalManager;
import nro.repositories.EventRepository;
import nro.repositories.ItemRepository;
import nro.repositories.ShopRepository;
import nro.repositories.SkillAndClassRepository;
import nro.server.admin.LocalAdminApi.ApiResponse;
import nro.server.managers.GiftCodeManager;

/**
 * Xử lý các endpoint hot-reload dữ liệu từ nrobakhi_common.
 */
public final class AdminReloadHandler {

    private AdminReloadHandler() {
    }

    public static ApiResponse reloadItemOptions() {
        try (Connection con = LocalManager.getCommonConnection()) {
            int optCount = ItemRepository.gI().reloadItemTemplateOptions(con);
            int shopCount = ShopRepository.gI().loadShops(con).size();
            Map<String, Object> data = new LinkedHashMap<>();
            data.put("item_template_options", optCount);
            data.put("shops", shopCount);
            return ApiResponse.ok("RELOADED_ITEM_OPTIONS", data);
        } catch (Exception e) {
            return ApiResponse.error(500, "RELOAD_FAILED: " + e.getMessage());
        }
    }

    public static ApiResponse reloadItems(JsonObject body) {
        boolean bumpVsItem = body != null && body.has("bump_vs_item") && body.get("bump_vs_item").getAsBoolean();
        try (Connection con = LocalManager.getCommonConnection()) {
            int itemCount = ItemRepository.gI().reloadAllItems(con);
            int shopCount = ShopRepository.gI().loadShops(con).size();
            if (bumpVsItem) {
                DataGame.vsItem = (byte) ((DataGame.vsItem + 1) & 0x7F);
            }
            Map<String, Object> data = new LinkedHashMap<>();
            data.put("items", itemCount);
            data.put("shops", shopCount);
            data.put("vs_item", (int) DataGame.vsItem);
            return ApiResponse.ok("RELOADED_ITEMS", data);
        } catch (Exception e) {
            return ApiResponse.error(500, "RELOAD_FAILED: " + e.getMessage());
        }
    }

    public static ApiResponse reloadShops() {
        try (Connection con = LocalManager.getCommonConnection()) {
            int shopCount = ShopRepository.gI().loadShops(con).size();
            return ApiResponse.ok("RELOADED_SHOPS", Map.of("shops", shopCount));
        } catch (Exception e) {
            return ApiResponse.error(500, "RELOAD_FAILED: " + e.getMessage());
        }
    }

    public static ApiResponse reloadParts(JsonObject body) {
        boolean bumpVsData = body == null || !body.has("bump_vs_data") || body.get("bump_vs_data").getAsBoolean();
        try {
            int partCount = ItemRepository.gI().loadPart();
            if (bumpVsData) {
                DataGame.vsData = (byte) ((DataGame.vsData + 1) & 0x7F);
            }
            Map<String, Object> data = new LinkedHashMap<>();
            data.put("parts", partCount);
            data.put("vs_data", (int) DataGame.vsData);
            return ApiResponse.ok("RELOADED_PARTS", data);
        } catch (Exception e) {
            return ApiResponse.error(500, "RELOAD_FAILED: " + e.getMessage());
        }
    }

    public static ApiResponse reloadGiftCodes() {
        int count = GiftCodeManager.gI().reload();
        return ApiResponse.ok("RELOADED_GIFTCODES", Map.of("giftcodes", count));
    }

    public static ApiResponse reloadEvents() {
        try (Connection con = LocalManager.getCommonConnection()) {
            int count = EventRepository.gI().reloadFromDatabase(con);
            return ApiResponse.ok("RELOADED_EVENTS", Map.of("events", count));
        } catch (Exception e) {
            return ApiResponse.error(500, "RELOAD_FAILED: " + e.getMessage());
        }
    }

    public static ApiResponse reloadNotifies() {
        try (Connection con = LocalManager.getCommonConnection()) {
            int count = SkillAndClassRepository.gI().reloadNotifies(con);
            return ApiResponse.ok("RELOADED_NOTIFIES", Map.of("notifies", count));
        } catch (Exception e) {
            return ApiResponse.error(500, "RELOAD_FAILED: " + e.getMessage());
        }
    }
}
