package nro.consts.enums;

/**
 * Hành tinh / Giới tính nhân vật & vật phẩm — khớp 1-1 với cột `gender` / `planet_id` trong DB.
 */
public enum Planet {

    EARTH((byte) 0, "Trái Đất"),
    NAMEK((byte) 1, "Namếc"),
    SAIYAN((byte) 2, "Xayda"),
    ALL((byte) 3, "Chung");

    public final byte id;
    public final String displayName;

    Planet(byte id, String displayName) {
        this.id = id;
        this.displayName = displayName;
    }

    public static Planet fromId(int id) {
        for (Planet p : values()) {
            if (p.id == id) {
                return p;
            }
        }
        return ALL;
    }

    public boolean matches(int playerGender) {
        return this == ALL || this.id == playerGender;
    }
}
