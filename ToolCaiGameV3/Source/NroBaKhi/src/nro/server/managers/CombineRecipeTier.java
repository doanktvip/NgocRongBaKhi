package nro.server.managers;

import com.google.gson.JsonArray;
import com.google.gson.JsonElement;
import com.google.gson.JsonObject;
import java.util.Collections;
import java.util.List;
import java.util.Map;

/**
 * Một bậc (tier) của công thức nâng cấp/chế tạo trong nrobakhi_common.combine_recipe_tiers.
 */
public final class CombineRecipeTier {

    public record MaterialSpec(Integer itemId, String group, String label, int qty, int failQty, String note) {
    }

    public record ResultSpec(int itemId, int qty, double rate) {
    }

    public record OptionPoolEntry(int optionId, int min, int max) {
    }

    public record FailPenalty(boolean keepBaseItem, Integer downgradeTo, String note) {
    }

    private final int tier;
    private final String label;
    private final long goldCost;
    private final int gemCost;
    private final int rubyCost;
    private final double successRate;
    private final Map<Integer, MaterialSpec> materialsByItemId;
    private final List<MaterialSpec> materials;
    private final List<ResultSpec> results;
    private final int rollCount;
    private final List<OptionPoolEntry> optionPool;
    private final FailPenalty failPenalty;
    private final JsonObject extra;

    public CombineRecipeTier(
            int tier,
            String label,
            long goldCost,
            int gemCost,
            int rubyCost,
            double successRate,
            Map<Integer, MaterialSpec> materialsByItemId,
            List<MaterialSpec> materials,
            List<ResultSpec> results,
            int rollCount,
            List<OptionPoolEntry> optionPool,
            FailPenalty failPenalty,
            JsonObject extra
    ) {
        this.tier = Math.max(1, tier);
        this.label = label == null ? "" : label;
        this.goldCost = Math.max(0L, goldCost);
        this.gemCost = Math.max(0, gemCost);
        this.rubyCost = Math.max(0, rubyCost);
        this.successRate = Math.max(0.0, Math.min(100.0, successRate));
        this.materialsByItemId = materialsByItemId == null ? Collections.emptyMap() : Collections.unmodifiableMap(materialsByItemId);
        this.materials = materials == null ? Collections.emptyList() : Collections.unmodifiableList(materials);
        this.results = results == null ? Collections.emptyList() : Collections.unmodifiableList(results);
        this.rollCount = Math.max(1, rollCount);
        this.optionPool = optionPool == null ? Collections.emptyList() : Collections.unmodifiableList(optionPool);
        this.failPenalty = failPenalty;
        this.extra = extra;
    }

    public int getTier() {
        return tier;
    }

    public String getLabel() {
        return label;
    }

    public long getGoldCost() {
        return goldCost;
    }

    public int getGemCost() {
        return gemCost;
    }

    public int getRubyCost() {
        return rubyCost;
    }

    public double getSuccessRateDouble() {
        return successRate;
    }

    public int getSuccessRate() {
        return (int) Math.round(successRate);
    }

    public Map<Integer, MaterialSpec> getMaterialsByItemId() {
        return materialsByItemId;
    }

    public List<MaterialSpec> getMaterials() {
        return materials;
    }

    public List<ResultSpec> getResults() {
        return results;
    }

    public int getRollCount() {
        return rollCount;
    }

    public List<OptionPoolEntry> getOptionPool() {
        return optionPool;
    }

    public FailPenalty getFailPenalty() {
        return failPenalty;
    }

    public Integer getFirstResultItemId() {
        return results.isEmpty() ? null : results.get(0).itemId();
    }

    public int getMaterialQty(int itemId, int defaultQty) {
        MaterialSpec spec = materialsByItemId.get(itemId);
        return spec != null && spec.qty() >= 0 ? spec.qty() : defaultQty;
    }

    public int getMaterialFailQty(int itemId, int defaultFailQty) {
        MaterialSpec spec = materialsByItemId.get(itemId);
        return spec != null && spec.failQty() >= 0 ? spec.failQty() : defaultFailQty;
    }

    public int getExtraInt(String key, int defaultValue) {
        if (extra == null || key == null || !extra.has(key) || extra.get(key).isJsonNull()) {
            return defaultValue;
        }
        try {
            return extra.get(key).getAsInt();
        } catch (RuntimeException e) {
            return defaultValue;
        }
    }

    public byte[] getExtraByteArray(String key, byte[] defaultValue) {
        if (extra == null || key == null || !extra.has(key) || !extra.get(key).isJsonArray()) {
            return defaultValue;
        }
        JsonArray arr = extra.getAsJsonArray(key);
        if (arr.size() == 0) {
            return defaultValue;
        }
        byte[] out = new byte[arr.size()];
        for (int i = 0; i < arr.size(); i++) {
            JsonElement el = arr.get(i);
            try {
                out[i] = (byte) el.getAsInt();
            } catch (RuntimeException e) {
                return defaultValue;
            }
        }
        return out;
    }
}
