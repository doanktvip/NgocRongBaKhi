package nro.data.model;

public record NpcTemplate(
        int id,
        String name,
        int head,
        int body,
        int leg,
        int layerMode,
        int avatar,
        String iconIdsJson,
        String renderType,
        String spawnScope,
        String eventCode,
        String note
) {
}
