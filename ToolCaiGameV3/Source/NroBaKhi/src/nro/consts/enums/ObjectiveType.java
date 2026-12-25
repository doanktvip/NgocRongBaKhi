package nro.consts.enums;

/**
 * Loại mục tiêu nhiệm vụ — khớp 1-1 với `task_sub_template.objective_type` và `task_kol_template.objective_type`.
 */
public enum ObjectiveType {

    MOVE_POINT,
    ENTER_MAP,
    TALK_NPC,
    OPEN_BOX,
    HARVEST_BEAN,
    KILL_MOB,
    COLLECT_ITEM,
    USE_POTENTIAL,
    REACH_POWER,
    KILL_BOSS,
    ADD_FRIEND,
    KILL_PLAYER,
    JOIN_CLAN,
    WIN_TOURNAMENT,
    CLEAR_DUNGEON,
    REACH_DAMAGE,
    USE_ITEM,
    WAIT_UPDATE,
    COMPLETE_TASK,
    PVP_WIN;

    public static ObjectiveType fromCode(String code) {
        if (code == null || code.isBlank()) {
            return null;
        }
        try {
            return ObjectiveType.valueOf(code.trim().toUpperCase());
        } catch (IllegalArgumentException ex) {
            return null;
        }
    }
}
