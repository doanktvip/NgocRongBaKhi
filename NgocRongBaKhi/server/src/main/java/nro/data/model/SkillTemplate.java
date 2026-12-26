package nro.data.model;

public record SkillTemplate(
        int nclassId,
        int id,
        String name,
        int maxPoint,
        int manaUseType,
        int type,
        int iconId,
        String damInfo,
        int slot,
        String skillsJson
) {
}
