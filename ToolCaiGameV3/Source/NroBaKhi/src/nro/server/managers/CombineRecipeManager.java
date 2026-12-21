package nro.server.managers;

import com.google.gson.JsonArray;
import com.google.gson.JsonElement;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.util.HashMap;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import nro.data.LocalManager;
import nro.server.managers.CombineRecipe.MaterialSpec;
import nro.utils.Logger;

/**
 * Quản lý cache RAM công thức nâng cấp/chế tạo từ nrobakhi_common.combine_recipes.
 * Thread-safe khi hot-reload bằng cách nạp map mới rồi swap tham chiếu volatile.
 */
public final class CombineRecipeManager {

    private static final class Holder {
        private static final CombineRecipeManager INSTANCE = new CombineRecipeManager();
    }

    private volatile ConcurrentHashMap<String, CombineRecipe> recipes = new ConcurrentHashMap<>();

    private CombineRecipeManager() {
    }

    public static CombineRecipeManager gI() {
        return Holder.INSTANCE;
    }

    public synchronized int reload() {
        String sql = "SELECT code, name, gold_cost, gem_cost, ruby_cost, success_rate, "
                + "materials_json, result_item_id, npc_id, map_id, extra_json "
                + "FROM combine_recipes WHERE is_active = 1";
        ConcurrentHashMap<String, CombineRecipe> fresh = new ConcurrentHashMap<>();
        try (Connection con = LocalManager.getCommonConnection();
                PreparedStatement ps = con.prepareStatement(sql);
                ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                String code = rs.getString("code");
                if (code == null || code.isBlank()) {
                    continue;
                }
                Map<Integer, MaterialSpec> materials = parseMaterials(rs.getString("materials_json"));
                JsonObject extra = parseExtra(rs.getString("extra_json"));

                Integer resultItemId = getNullableInt(rs, "result_item_id");
                Integer npcId = getNullableInt(rs, "npc_id");
                Integer mapId = getNullableInt(rs, "map_id");

                CombineRecipe recipe = new CombineRecipe(
                        code.trim(),
                        rs.getString("name"),
                        rs.getLong("gold_cost"),
                        rs.getInt("gem_cost"),
                        rs.getInt("ruby_cost"),
                        rs.getInt("success_rate"),
                        resultItemId,
                        npcId,
                        mapId,
                        materials,
                        extra
                );
                fresh.put(recipe.getCode(), recipe);
            }
            this.recipes = fresh;
            Logger.success("Da nap " + fresh.size() + " cong thuc tu combine_recipes.\n");
            return fresh.size();
        } catch (Exception e) {
            Logger.logException(CombineRecipeManager.class, e,
                    "Khong the nap combine_recipes (giu nguyen cache cu / fallback hang so)");
            return this.recipes.size();
        }
    }

    public CombineRecipe get(String code) {
        if (code == null) {
            return null;
        }
        return this.recipes.get(code);
    }

    public int size() {
        return this.recipes.size();
    }

    public static long getGoldCost(String code, long defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getGoldCost() : defaultValue;
    }

    public static int getGemCost(String code, int defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getGemCost() : defaultValue;
    }

    public static int getRubyCost(String code, int defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getRubyCost() : defaultValue;
    }

    public static int getSuccessRate(String code, int defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getSuccessRate() : defaultValue;
    }

    public static int getMaterialQty(String code, int itemId, int defaultQty) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getMaterialQty(itemId, defaultQty) : defaultQty;
    }

    public static int getMaterialFailQty(String code, int itemId, int defaultFailQty) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getMaterialFailQty(itemId, defaultFailQty) : defaultFailQty;
    }

    public static int getExtraInt(String code, String key, int defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getExtraInt(key, defaultValue) : defaultValue;
    }

    public static byte[] getExtraByteArray(String code, String key, byte[] defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getExtraByteArray(key, defaultValue) : defaultValue;
    }

    private static Integer getNullableInt(ResultSet rs, String col) throws Exception {
        int val = rs.getInt(col);
        return rs.wasNull() ? null : val;
    }

    private static Map<Integer, MaterialSpec> parseMaterials(String raw) {
        Map<Integer, MaterialSpec> map = new HashMap<>();
        if (raw == null || raw.isBlank()) {
            return map;
        }
        try {
            JsonElement root = new JsonParser().parse(raw);
            if (!root.isJsonArray()) {
                return map;
            }
            JsonArray arr = root.getAsJsonArray();
            for (JsonElement el : arr) {
                if (!el.isJsonObject()) {
                    continue;
                }
                JsonObject obj = el.getAsJsonObject();
                if (!obj.has("item_id")) {
                    continue;
                }
                int itemId = obj.get("item_id").getAsInt();
                int qty = obj.has("qty") && !obj.get("qty").isJsonNull() ? obj.get("qty").getAsInt() : 0;
                int failQty = obj.has("fail_qty") && !obj.get("fail_qty").isJsonNull()
                        ? obj.get("fail_qty").getAsInt() : 0;
                String note = obj.has("note") && !obj.get("note").isJsonNull()
                        ? obj.get("note").getAsString() : "";
                map.put(itemId, new MaterialSpec(itemId, Math.max(0, qty), Math.max(0, failQty), note));
            }
        } catch (RuntimeException e) {
            Logger.logException(CombineRecipeManager.class, e, "Loi parse materials_json trong combine_recipes");
        }
        return map;
    }

    private static JsonObject parseExtra(String raw) {
        if (raw == null || raw.isBlank()) {
            return null;
        }
        try {
            JsonElement el = new JsonParser().parse(raw);
            return el.isJsonObject() ? el.getAsJsonObject() : null;
        } catch (RuntimeException e) {
            Logger.logException(CombineRecipeManager.class, e, "Loi parse extra_json trong combine_recipes");
            return null;
        }
    }
}
