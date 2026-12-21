package nro.server.managers;

import com.google.gson.JsonArray;
import com.google.gson.JsonElement;
import com.google.gson.JsonObject;
import java.util.Collections;
import java.util.Map;

/**
 * Bản ghi công thức nâng cấp/chế tạo nạp từ bảng nrobakhi_common.combine_recipes.
 */
public final class CombineRecipe {

    public record MaterialSpec(int itemId, int qty, int failQty, String note) {
    }

    private final String code;
    private final String name;
    private final long goldCost;
    private final int gemCost;
    private final int rubyCost;
    private final int successRate;
    private final Integer resultItemId;
    private final Integer npcId;
    private final Integer mapId;
    private final Map<Integer, MaterialSpec> materials;
    private final JsonObject extra;

    public CombineRecipe(
            String code,
            String name,
            long goldCost,
            int gemCost,
            int rubyCost,
            int successRate,
            Integer resultItemId,
            Integer npcId,
            Integer mapId,
            Map<Integer, MaterialSpec> materials,
            JsonObject extra
    ) {
        this.code = code;
        this.name = name;
        this.goldCost = Math.max(0L, goldCost);
        this.gemCost = Math.max(0, gemCost);
        this.rubyCost = Math.max(0, rubyCost);
        this.successRate = Math.max(0, Math.min(100, successRate));
        this.resultItemId = resultItemId;
        this.npcId = npcId;
        this.mapId = mapId;
        this.materials = materials == null ? Collections.emptyMap() : Collections.unmodifiableMap(materials);
        this.extra = extra;
    }

    public String getCode() {
        return code;
    }

    public String getName() {
        return name;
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

    public int getSuccessRate() {
        return successRate;
    }

    public Integer getResultItemId() {
        return resultItemId;
    }

    public Integer getNpcId() {
        return npcId;
    }

    public Integer getMapId() {
        return mapId;
    }

    public Map<Integer, MaterialSpec> getMaterials() {
        return materials;
    }

    public int getMaterialQty(int itemId, int defaultQty) {
        MaterialSpec spec = materials.get(itemId);
        return spec != null && spec.qty() >= 0 ? spec.qty() : defaultQty;
    }

    public int getMaterialFailQty(int itemId, int defaultFailQty) {
        MaterialSpec spec = materials.get(itemId);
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
