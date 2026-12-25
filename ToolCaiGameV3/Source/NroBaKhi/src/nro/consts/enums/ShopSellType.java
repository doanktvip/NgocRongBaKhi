package nro.consts.enums;

/**
 * Loại tiền tệ bán hàng trong Shop — chuẩn hóa giá trị cột `item_shop.type_sell`.
 */
public enum ShopSellType {

    GOLD((byte) 0),
    DEFAULT_GOLD_OR_GEM((byte) 1),
    GEM((byte) 2),
    RUBY((byte) 3),
    ITEM_EXCHANGE((byte) 4);

    public final byte id;

    ShopSellType(byte id) {
        this.id = id;
    }

    public static ShopSellType fromId(int id) {
        for (ShopSellType s : values()) {
            if (s.id == id) {
                return s;
            }
        }
        return GOLD;
    }
}
