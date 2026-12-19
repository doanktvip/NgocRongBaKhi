package nro.consts;

/**
 * Enum ánh xạ 1-1 với cột `boss_template.type_appear` (0..3) trong `nrobakhi_common`.
 * Thứ tự enum giữ nguyên để tương thích cả `ordinal()` lẫn giá trị `value` trong DB.
 */
public enum AppearType {

    DEFAULT_APPEAR((byte) 0),       // 0: xuất hiện mặc định
    APPEAR_WITH_ANOTHER((byte) 1),  // 1: xuất hiện cùng boss khác
    ANOTHER_LEVEL((byte) 2),        // 2: dạng biến hình / cấp khác
    CALL_BY_ANOTHER((byte) 3);      // 3: được boss khác gọi ra

    public final byte value;

    AppearType(byte value) {
        this.value = value;
    }

    public static AppearType fromValue(int value) {
        for (AppearType type : values()) {
            if (type.value == value) {
                return type;
            }
        }
        return DEFAULT_APPEAR;
    }
}