package nro.consts;

/**
 * Hằng số ánh xạ 1-1 với các cột enum/mã của bảng `boss_template` trong `nrobakhi_common`.
 */
public final class ConstBoss {

    private ConstBoss() {
    }

    // ==================== gender ====================
    // Khớp ConstPlayer: 0 = Trái Đất, 1 = Namec, 2 = Xayda
    public static final byte GENDER_TRAI_DAT = 0;
    public static final byte GENDER_NAMEC = 1;
    public static final byte GENDER_XAYDA = 2;

    // ==================== outfit_json ====================
    // [head, body, leg, flag, aura, eff]
    public static final int OUTFIT_SIZE = 6;

    // ==================== damage_taken_type ====================
    public static final byte DMG_NORMAL = 0;        // Nhận dame bình thường
    public static final byte DMG_CAP_PCT_HP = 1;    // Giới hạn tối đa theo % HP (damage_cap_pct)
    public static final byte DMG_FIXED_PCT_HP = 2;  // Cố định theo % HP (damage_cap_pct)

    // ==================== zone_spawn_mode ====================
    public static final byte ZONE_LOW_ONLY = 0;     // Chỉ khu 0, 1
    public static final byte ZONE_EXCEPT_LOW = 1;   // Tất cả trừ khu 0, 1
    public static final byte ZONE_ALL = 2;          // Tất cả các khu

    // ==================== type_appear ====================
    public static final byte APPEAR_DEFAULT = 0;
    public static final byte APPEAR_WITH_ANOTHER = 1;
    public static final byte APPEAR_ANOTHER_LEVEL = 2;
    public static final byte APPEAR_CALL_BY_ANOTHER = 3;

    // ==================== is_active ====================
    public static final byte INACTIVE = 0;
    public static final byte ACTIVE = 1;

    // ==================== boss_group (21 nhóm trong boss_template) ====================
    public static final String GROUP_MAIN_TASK = "MAIN_TASK";
    public static final String GROUP_WORLD = "WORLD";
    public static final String GROUP_BROLY = "BROLY";
    public static final String GROUP_MINI = "MINI";
    public static final String GROUP_DOANH_TRAI = "DOANH_TRAI";
    public static final String GROUP_BDKB = "BDKB";
    public static final String GROUP_CON_DUONG_RAN_DOC = "CON_DUONG_RAN_DOC";
    public static final String GROUP_KHI_GAS = "KHI_GAS";
    public static final String GROUP_MABU_12H = "MABU_12H";
    public static final String GROUP_MABU_2H = "MABU_2H";
    public static final String GROUP_DHVT = "DHVT";
    public static final String GROUP_VO_DAI_BHM = "VO_DAI_BHM";
    public static final String GROUP_YARDART = "YARDART";
    public static final String GROUP_THAP_KARIN = "THAP_KARIN";
    public static final String GROUP_EVENT = "EVENT";
    public static final String GROUP_EVENT_CHUNHAT = "EVENT_CHUNHAT";
    public static final String GROUP_EVENT_TRUNGTHU = "EVENT_TRUNGTHU";
    public static final String GROUP_EVENT_HALLOWEEN = "EVENT_HALLOWEEN";
    public static final String GROUP_EVENT_HUNGVUONG = "EVENT_HUNGVUONG";
    public static final String GROUP_EVENT_NOEL = "EVENT_NOEL";
    public static final String GROUP_EVENT_TET = "EVENT_TET";
}