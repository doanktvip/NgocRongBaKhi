package nro.server.managers;

import com.google.gson.JsonObject;
import java.util.Collections;
import java.util.List;
import java.util.NavigableMap;
import java.util.TreeMap;
import nro.server.managers.CombineRecipeTier.MaterialSpec;
import nro.server.managers.CombineRecipeTier.OptionPoolEntry;

/**
 * Bản ghi công thức nâng cấp/chế tạo nạp từ combine_recipes + combine_recipe_tiers (nrobakhi_common).
 */
public final class CombineRecipe {

    private final int id;
    private final String code;
    private final String groupCode;
    private final String recipeType;
    private final String name;
    private final String description;
    private final List<Integer> npcIds;
    private final List<Integer> mapIds;
    private final int planetFilter;
    private final JsonObject requirements;
    private final NavigableMap<Integer, CombineRecipeTier> tiers;

    public CombineRecipe(
            int id,
            String code,
            String groupCode,
            String recipeType,
            String name,
            String description,
            List<Integer> npcIds,
            List<Integer> mapIds,
            int planetFilter,
            JsonObject requirements,
            NavigableMap<Integer, CombineRecipeTier> tiers
    ) {
        this.id = id;
        this.code = code;
        this.groupCode = groupCode == null ? "general" : groupCode;
        this.recipeType = recipeType == null ? "single" : recipeType;
        this.name = name == null ? "" : name;
        this.description = description == null ? "" : description;
        this.npcIds = npcIds == null ? Collections.emptyList() : Collections.unmodifiableList(npcIds);
        this.mapIds = mapIds == null ? Collections.emptyList() : Collections.unmodifiableList(mapIds);
        this.planetFilter = planetFilter;
        this.requirements = requirements;
        this.tiers = tiers == null
                ? Collections.emptyNavigableMap()
                : Collections.unmodifiableNavigableMap(new TreeMap<>(tiers));
    }

    public int getId() {
        return id;
    }

    public String getCode() {
        return code;
    }

    public String getGroupCode() {
        return groupCode;
    }

    public String getRecipeType() {
        return recipeType;
    }

    public String getName() {
        return name;
    }

    public String getDescription() {
        return description;
    }

    public List<Integer> getNpcIds() {
        return npcIds;
    }

    public List<Integer> getMapIds() {
        return mapIds;
    }

    public int getPlanetFilter() {
        return planetFilter;
    }

    public JsonObject getRequirements() {
        return requirements;
    }

    public NavigableMap<Integer, CombineRecipeTier> getTiers() {
        return tiers;
    }

    public CombineRecipeTier getTier(int tier) {
        return tiers.get(tier);
    }

    public CombineRecipeTier getFirstTier() {
        return tiers.isEmpty() ? null : tiers.firstEntry().getValue();
    }

    public long getGoldCost() {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getGoldCost() : 0L;
    }

    public int getGemCost() {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getGemCost() : 0;
    }

    public int getRubyCost() {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getRubyCost() : 0;
    }

    public int getSuccessRate() {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getSuccessRate() : 100;
    }

    public double getSuccessRateDouble() {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getSuccessRateDouble() : 100.0;
    }

    public Integer getResultItemId() {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getFirstResultItemId() : null;
    }

    public Integer getNpcId() {
        return npcIds.isEmpty() ? null : npcIds.get(0);
    }

    public Integer getMapId() {
        return mapIds.isEmpty() ? null : mapIds.get(0);
    }

    public List<MaterialSpec> getMaterials() {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getMaterials() : Collections.emptyList();
    }

    public List<OptionPoolEntry> getOptionPool() {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getOptionPool() : Collections.emptyList();
    }

    public int getMaterialQty(int itemId, int defaultQty) {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getMaterialQty(itemId, defaultQty) : defaultQty;
    }

    public int getMaterialFailQty(int itemId, int defaultFailQty) {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getMaterialFailQty(itemId, defaultFailQty) : defaultFailQty;
    }

    public int getExtraInt(String key, int defaultValue) {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getExtraInt(key, defaultValue) : defaultValue;
    }

    public byte[] getExtraByteArray(String key, byte[] defaultValue) {
        CombineRecipeTier t = getFirstTier();
        return t != null ? t.getExtraByteArray(key, defaultValue) : defaultValue;
    }
}
