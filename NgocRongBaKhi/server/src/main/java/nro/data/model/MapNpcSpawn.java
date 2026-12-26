package nro.data.model;

public record MapNpcSpawn(
        int id,
        int mapId,
        int npcId,
        int x,
        int y,
        boolean active,
        String eventCode,
        int sortOrder
) {
}
