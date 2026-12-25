package nro.consts.enums;

/**
 * Nhóm Boss — khớp 1-1 với cột `boss_template.boss_group` trong `nrobakhi_common`.
 */
public enum BossGroup {

    MAIN_TASK,
    WORLD,
    BROLY,
    MINI,
    DOANH_TRAI,
    BDKB,
    CON_DUONG_RAN_DOC,
    KHI_GAS,
    MABU_12H,
    MABU_2H,
    DHVT,
    VO_DAI_BHM,
    YARDART,
    THAP_KARIN,
    EVENT,
    OTHER;

    public static BossGroup fromCode(String code) {
        if (code == null || code.isBlank()) {
            return OTHER;
        }
        try {
            return BossGroup.valueOf(code.trim().toUpperCase());
        } catch (IllegalArgumentException ex) {
            return OTHER;
        }
    }
}
