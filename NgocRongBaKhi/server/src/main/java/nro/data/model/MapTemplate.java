package nro.data.model;

import java.util.List;

public record MapTemplate(
        int id,
        String name,
        int zones,
        int maxPlayer,
        int type,
        int planetId,
        int bgType,
        int tileId,
        int bgId,
        int genderType,
        boolean active,
        String eventCode,
        List<MapWaypoint> waypoints,
        List<MapMobSpawn> mobs,
        List<MapNpcSpawn> npcs
) {
    public MapTemplate {
        waypoints = waypoints != null ? List.copyOf(waypoints) : List.of();
        mobs = mobs != null ? List.copyOf(mobs) : List.of();
        npcs = npcs != null ? List.copyOf(npcs) : List.of();
    }
}
