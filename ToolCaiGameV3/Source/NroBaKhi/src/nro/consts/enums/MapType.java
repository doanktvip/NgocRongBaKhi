package nro.consts.enums;

/**
 * Loại bản đồ — khớp 1-1 với cột `map_template.type` (0..5) trong `nrobakhi_common`.
 */
public enum MapType {

    NORMAL((byte) 0),
    OFFLINE((byte) 1),
    CLAN((byte) 2),
    EVENT((byte) 3),
    CLAN_DUNGEON((byte) 4),
    SOLO_DUNGEON((byte) 5);

    public final byte id;

    MapType(byte id) {
        this.id = id;
    }

    public static MapType fromId(int id) {
        for (MapType t : values()) {
            if (t.id == id) {
                return t;
            }
        }
        return NORMAL;
    }
}
