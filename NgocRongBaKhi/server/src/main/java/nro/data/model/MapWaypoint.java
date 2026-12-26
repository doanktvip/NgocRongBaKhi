package nro.data.model;

public record MapWaypoint(
        int id,
        int mapId,
        String name,
        int minX,
        int minY,
        int maxX,
        int maxY,
        boolean enter,
        boolean offline,
        int goMap,
        int goX,
        int goY,
        boolean active,
        String eventCode,
        int sortOrder
) {
}
