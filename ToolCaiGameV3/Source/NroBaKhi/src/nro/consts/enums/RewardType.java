package nro.consts.enums;

/**
 * Loại phần thưởng — khớp 1-1 với `item_box_drop_template.reward_type` (0..3) và `daily_task_reward.reward_type`.
 * Trong đó {@link #CLAN_POINT} dùng để cộng trực tiếp `clan.power_point` (`nrobakhi_sv1.clan`).
 */
public enum RewardType {

    ITEM((byte) 0),
    GOLD((byte) 1),
    GEM((byte) 2),
    RUBY((byte) 3),
    CAPSULE_BANG((byte) 4),
    CLAN_POINT((byte) 5);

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

    public static RewardType fromCode(String code) {
        if (code == null || code.isBlank()) {
            return ITEM;
        }
        try {
            return RewardType.valueOf(code.trim().toUpperCase());
        } catch (IllegalArgumentException ex) {
            return ITEM;
        }
    }
}
