package nro.server.managers;

import com.google.gson.JsonArray;
import com.google.gson.JsonElement;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.util.ArrayList;
import java.util.Collections;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.NavigableMap;
import java.util.TreeMap;
import java.util.concurrent.ConcurrentHashMap;
import nro.data.LocalManager;
import nro.server.managers.CombineRecipeTier.FailPenalty;
import nro.server.managers.CombineRecipeTier.MaterialSpec;
import nro.server.managers.CombineRecipeTier.OptionPoolEntry;
import nro.server.managers.CombineRecipeTier.ResultSpec;
import nro.server.managers.CombineRecipeTier.RewardOptionSpec;
import nro.utils.Logger;
import nro.utils.Util;

/**
 * Quản lý cache RAM công thức nâng cấp/chế tạo từ combine_recipes + combine_recipe_tiers.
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
        String headerSql = "SELECT id, code, group_code, recipe_type, name, description, "
                + "npc_ids_json, map_ids_json, planet_filter, requirements_json "
                + "FROM combine_recipes WHERE is_active = 1 ORDER BY sort_order ASC, id ASC";
        String tierSql = "SELECT recipe_id, tier, label, gold_cost, gem_cost, ruby_cost, success_rate, "
                + "materials_json, results_json, fail_penalty_json, extra_json "
                + "FROM combine_recipe_tiers ORDER BY recipe_id ASC, tier ASC";

        ConcurrentHashMap<String, CombineRecipe> fresh = new ConcurrentHashMap<>();
        try (Connection con = LocalManager.getCommonConnection()) {
            Map<Integer, NavigableMap<Integer, CombineRecipeTier>> tiersByRecipeId = new HashMap<>();
            try (PreparedStatement tps = con.prepareStatement(tierSql);
                    ResultSet trs = tps.executeQuery()) {
                while (trs.next()) {
                    int recipeId = trs.getInt("recipe_id");
                    CombineRecipeTier tier = parseTierRow(trs);
                    tiersByRecipeId
                            .computeIfAbsent(recipeId, k -> new TreeMap<>())
                            .put(tier.getTier(), tier);
                }
            }

            try (PreparedStatement ps = con.prepareStatement(headerSql);
                    ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    String code = rs.getString("code");
                    if (code == null || code.isBlank()) {
                        continue;
                    }
                    int id = rs.getInt("id");
                    CombineRecipe recipe = new CombineRecipe(
                            id,
                            code.trim(),
                            rs.getString("group_code"),
                            rs.getString("recipe_type"),
                            rs.getString("name"),
                            rs.getString("description"),
                            parseIntList(rs.getString("npc_ids_json")),
                            parseIntList(rs.getString("map_ids_json")),
                            rs.getInt("planet_filter"),
                            parseJsonObject(rs.getString("requirements_json")),
                            tiersByRecipeId.getOrDefault(id, new TreeMap<>())
                    );
                    fresh.put(recipe.getCode(), recipe);
                }
            }

            this.recipes = fresh;
            Logger.success("Da nap " + fresh.size() + " cong thuc (v2 per-reward) tu combine_recipes.\n");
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

    public CombineRecipeTier getTier(String code, int tier) {
        CombineRecipe r = get(code);
        return r != null ? r.getTier(tier) : null;
    }

    public int size() {
        return this.recipes.size();
    }

    public static long getGoldCost(String code, long defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getGoldCost() : defaultValue;
    }

    public static long getGoldCost(String code, int tier, long defaultValue) {
        CombineRecipeTier t = gI().getTier(code, tier);
        return t != null ? t.getGoldCost() : defaultValue;
    }

    public static int getGemCost(String code, int defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getGemCost() : defaultValue;
    }

    public static int getGemCost(String code, int tier, int defaultValue) {
        CombineRecipeTier t = gI().getTier(code, tier);
        return t != null ? t.getGemCost() : defaultValue;
    }

    public static int getRubyCost(String code, int defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getRubyCost() : defaultValue;
    }

    public static int getRubyCost(String code, int tier, int defaultValue) {
        CombineRecipeTier t = gI().getTier(code, tier);
        return t != null ? t.getRubyCost() : defaultValue;
    }

    public static int getSuccessRate(String code, int defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getSuccessRate() : defaultValue;
    }

    public static double getSuccessRateDouble(String code, int tier, double defaultValue) {
        CombineRecipeTier t = gI().getTier(code, tier);
        return t != null ? t.getSuccessRateDouble() : defaultValue;
    }

    public static int getMaterialQty(String code, int itemId, int defaultQty) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getMaterialQty(itemId, defaultQty) : defaultQty;
    }

    public static int getMaterialQty(String code, int tier, int itemId, int defaultQty) {
        CombineRecipeTier t = gI().getTier(code, tier);
        return t != null ? t.getMaterialQty(itemId, defaultQty) : defaultQty;
    }

    public static int getMaterialFailQty(String code, int itemId, int defaultFailQty) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getMaterialFailQty(itemId, defaultFailQty) : defaultFailQty;
    }

    public static int getMaterialFailQty(String code, int tier, int itemId, int defaultFailQty) {
        CombineRecipeTier t = gI().getTier(code, tier);
        return t != null ? t.getMaterialFailQty(itemId, defaultFailQty) : defaultFailQty;
    }

    public static List<OptionPoolEntry> getOptionPool(String code) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getOptionPool() : Collections.emptyList();
    }

    public static List<OptionPoolEntry> getOptionPool(String code, int tier) {
        CombineRecipeTier t = gI().getTier(code, tier);
        return t != null ? t.getOptionPool() : Collections.emptyList();
    }

    /**
     * Chọn ngẫu nhiên 1 option từ random_options.pool theo trọng số (weight).
     */
    public static OptionPoolEntry pickWeightedOption(String code) {
        return pickWeightedOption(getOptionPool(code));
    }

    public static OptionPoolEntry pickWeightedOption(List<OptionPoolEntry> pool) {
        if (pool == null || pool.isEmpty()) {
            return null;
        }
        int totalWeight = 0;
        for (OptionPoolEntry entry : pool) {
            totalWeight += Math.max(1, entry.weight());
        }
        int roll = Util.nextInt(1, totalWeight);
        int cursor = 0;
        for (OptionPoolEntry entry : pool) {
            cursor += Math.max(1, entry.weight());
            if (roll <= cursor) {
                return entry;
            }
        }
        return pool.get(pool.size() - 1);
    }

    public static int getExtraInt(String code, String key, int defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getExtraInt(key, defaultValue) : defaultValue;
    }

    public static byte[] getExtraByteArray(String code, String key, byte[] defaultValue) {
        CombineRecipe r = gI().get(code);
        return r != null ? r.getExtraByteArray(key, defaultValue) : defaultValue;
    }

    private static CombineRecipeTier parseTierRow(ResultSet rs) throws Exception {
        Map<Integer, MaterialSpec> byItemId = new HashMap<>();
        List<MaterialSpec> materials = parseMaterials(rs.getString("materials_json"), byItemId);
        List<ResultSpec> results = parseResults(rs.getString("results_json"));
        FailPenalty failPenalty = parseFailPenalty(rs.getString("fail_penalty_json"));
        JsonObject extra = parseJsonObject(rs.getString("extra_json"));

        return new CombineRecipeTier(
                rs.getInt("tier"),
                rs.getString("label"),
                rs.getLong("gold_cost"),
                rs.getInt("gem_cost"),
                rs.getInt("ruby_cost"),
                rs.getDouble("success_rate"),
                byItemId,
                materials,
                results,
                failPenalty,
                extra
        );
    }

    private static List<Integer> parseIntList(String raw) {
        List<Integer> list = new ArrayList<>();
        if (raw == null || raw.isBlank()) {
            return list;
        }
        try {
            JsonElement root = new JsonParser().parse(raw);
            if (!root.isJsonArray()) {
                return list;
            }
            for (JsonElement el : root.getAsJsonArray()) {
                if (el != null && !el.isJsonNull()) {
                    list.add(el.getAsInt());
                }
            }
        } catch (RuntimeException e) {
            Logger.logException(CombineRecipeManager.class, e, "Loi parse danh sach ID JSON trong combine_recipes");
        }
        return list;
    }

    private static List<MaterialSpec> parseMaterials(String raw, Map<Integer, MaterialSpec> byItemId) {
        List<MaterialSpec> list = new ArrayList<>();
        if (raw == null || raw.isBlank()) {
            return list;
        }
        try {
            JsonElement root = new JsonParser().parse(raw);
            if (!root.isJsonArray()) {
                return list;
            }
            for (JsonElement el : root.getAsJsonArray()) {
                if (!el.isJsonObject()) {
                    continue;
                }
                JsonObject obj = el.getAsJsonObject();
                Integer itemId = (obj.has("item_id") && !obj.get("item_id").isJsonNull())
                        ? obj.get("item_id").getAsInt() : null;
                String group = null;
                if (obj.has("group") && !obj.get("group").isJsonNull()) {
                    group = obj.get("group").getAsString();
                } else if (obj.has("tag") && !obj.get("tag").isJsonNull()) {
                    group = obj.get("tag").getAsString();
                }
                String label = (obj.has("label") && !obj.get("label").isJsonNull())
                        ? obj.get("label").getAsString() : "";
                int qty = (obj.has("qty") && !obj.get("qty").isJsonNull())
                        ? Math.max(0, obj.get("qty").getAsInt()) : 0;
                int failQty = (obj.has("fail_qty") && !obj.get("fail_qty").isJsonNull())
                        ? Math.max(0, obj.get("fail_qty").getAsInt()) : 0;
                String note = (obj.has("note") && !obj.get("note").isJsonNull())
                        ? obj.get("note").getAsString() : "";

                MaterialSpec spec = new MaterialSpec(itemId, group, label, qty, failQty, note);
                list.add(spec);
                if (itemId != null && itemId >= 0) {
                    byItemId.put(itemId, spec);
                }
            }
        } catch (RuntimeException e) {
            Logger.logException(CombineRecipeManager.class, e, "Loi parse materials_json trong combine_recipe_tiers");
        }
        return list;
    }

    private static List<ResultSpec> parseResults(String raw) {
        List<ResultSpec> list = new ArrayList<>();
        if (raw == null || raw.isBlank()) {
            return list;
        }
        try {
            JsonElement root = new JsonParser().parse(raw);
            if (!root.isJsonArray()) {
                return list;
            }
            for (JsonElement el : root.getAsJsonArray()) {
                if (!el.isJsonObject()) {
                    continue;
                }
                JsonObject obj = el.getAsJsonObject();
                if (!obj.has("item_id") || obj.get("item_id").isJsonNull()) {
                    continue;
                }
                int itemId = obj.get("item_id").getAsInt();
                int qty = (obj.has("qty") && !obj.get("qty").isJsonNull())
                        ? Math.max(1, obj.get("qty").getAsInt()) : 1;
                double rate = (obj.has("rate") && !obj.get("rate").isJsonNull())
                        ? obj.get("rate").getAsDouble() : 100.0;
                String label = (obj.has("label") && !obj.get("label").isJsonNull())
                        ? obj.get("label").getAsString() : "";

                List<RewardOptionSpec> fixedOpts = parseRewardOptions(obj);
                int rollCount = 1;
                List<OptionPoolEntry> pool = Collections.emptyList();
                if (obj.has("random_options") && obj.get("random_options").isJsonObject()) {
                    JsonObject ro = obj.getAsJsonObject("random_options");
                    if (ro.has("roll_count") && !ro.get("roll_count").isJsonNull()) {
                        rollCount = Math.max(1, ro.get("roll_count").getAsInt());
                    }
                    pool = parsePoolArray(ro);
                }

                list.add(new ResultSpec(itemId, qty, rate, label, fixedOpts, rollCount, pool));
            }
        } catch (RuntimeException e) {
            Logger.logException(CombineRecipeManager.class, e, "Loi parse results_json trong combine_recipe_tiers");
        }
        return list;
    }

    private static List<RewardOptionSpec> parseRewardOptions(JsonObject resultObj) {
        List<RewardOptionSpec> out = new ArrayList<>();
        if (!resultObj.has("options") || !resultObj.get("options").isJsonArray()) {
            return Collections.emptyList();
        }
        JsonArray arr = resultObj.getAsJsonArray("options");
        for (JsonElement el : arr) {
            if (!el.isJsonObject()) {
                continue;
            }
            JsonObject o = el.getAsJsonObject();
            if (!o.has("id") || o.get("id").isJsonNull()) {
                continue;
            }
            int optId = o.get("id").getAsInt();
            String mode = (o.has("mode") && !o.get("mode").isJsonNull())
                    ? o.get("mode").getAsString() : "fixed";
            int value = (o.has("value") && !o.get("value").isJsonNull()) ? o.get("value").getAsInt() : 0;
            int min = (o.has("min") && !o.get("min").isJsonNull()) ? o.get("min").getAsInt() : value;
            int max = (o.has("max") && !o.get("max").isJsonNull()) ? o.get("max").getAsInt() : min;
            out.add(new RewardOptionSpec(optId, value, min, Math.max(min, max), mode));
        }
        return Collections.unmodifiableList(out);
    }

    private static List<OptionPoolEntry> parsePoolArray(JsonObject randomOptsObj) {
        List<OptionPoolEntry> list = new ArrayList<>();
        if (!randomOptsObj.has("pool") || !randomOptsObj.get("pool").isJsonArray()) {
            return Collections.emptyList();
        }
        JsonArray opts = randomOptsObj.getAsJsonArray("pool");
        for (JsonElement el : opts) {
            if (!el.isJsonObject()) {
                continue;
            }
            JsonObject o = el.getAsJsonObject();
            if (!o.has("id") || o.get("id").isJsonNull()) {
                continue;
            }
            int optId = o.get("id").getAsInt();
            int min = (o.has("min") && !o.get("min").isJsonNull()) ? o.get("min").getAsInt() : 0;
            int max = (o.has("max") && !o.get("max").isJsonNull()) ? o.get("max").getAsInt() : min;
            int weight = (o.has("weight") && !o.get("weight").isJsonNull())
                    ? Math.max(1, o.get("weight").getAsInt()) : 1;
            list.add(new OptionPoolEntry(optId, min, Math.max(min, max), weight));
        }
        return Collections.unmodifiableList(list);
    }

    private static FailPenalty parseFailPenalty(String raw) {
        JsonObject obj = parseJsonObject(raw);
        if (obj == null) {
            return null;
        }
        boolean keepBase = !obj.has("keep_base_item") || obj.get("keep_base_item").isJsonNull()
                || obj.get("keep_base_item").getAsBoolean();
        Integer downgradeTo = (obj.has("downgrade_to") && !obj.get("downgrade_to").isJsonNull())
                ? obj.get("downgrade_to").getAsInt() : null;
        String note = (obj.has("note") && !obj.get("note").isJsonNull())
                ? obj.get("note").getAsString() : "";
        return new FailPenalty(keepBase, downgradeTo, note);
    }

    private static JsonObject parseJsonObject(String raw) {
        if (raw == null || raw.isBlank()) {
            return null;
        }
        try {
            JsonElement el = new JsonParser().parse(raw);
            return el.isJsonObject() ? el.getAsJsonObject() : null;
        } catch (RuntimeException e) {
            Logger.logException(CombineRecipeManager.class, e, "Loi parse JSON object trong combine_recipes");
            return null;
        }
    }
}
