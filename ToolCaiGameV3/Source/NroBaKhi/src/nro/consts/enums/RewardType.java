package nro.consts.enums;

/**
 * Loại phần thưởng — khớp 1-1 với cột `item_box_drop_template.reward_type` (0..3).
 */
public enum RewardType {

    ITEM((byte) 0),
    GOLD((byte) 1),
    GEM((byte) 2),
    RUBY((byte) 3);

    public final byte id;

    RewardType(byte id) {
        this.id = id;
    }

    public static RewardType fromId(int id) {
        for (RewardType r : values()) {
            if (r.id == id) {
                return r;
            }
        }
        return ITEM;
    }
}
