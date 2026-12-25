package nro.consts.rules;

/**
 * Hằng số vận hành lõi không lưu trong CSDL (giới hạn túi, giao dịch, token Nhiệm vụ KOL...).
 */
public final class GameRules {

    private GameRules() {
    }

    // ==================== HÀNH TRANG & RƯƠNG ====================
    public static final int DEFAULT_BAG_SLOTS = 20;
    public static final int MAX_BAG_SLOTS = 120;
    public static final int DEFAULT_BOX_SLOTS = 20;
    public static final int MAX_STACK_PER_SLOT = 99;

    // ==================== GIAO DỊCH (TRADE) ====================
    public static final int DEFAULT_TIME_TRADE_MS = 180_000;
    public static final int DEFAULT_TIME_DELAY_TRADE_MS = 10_000;
    public static final int DEFAULT_MAX_GOLD_PER_TRADE = 10_000_000;
    public static final int TRADE_QUANTITY_MAX = 2_000_000_000;

    // ==================== NHIỆM VỤ KOL THEO THÁNG ====================
    public static final String TOKEN_MONTHLY_BOX_NORMAL = "MONTHLY_BOX_NORMAL";
    public static final String TOKEN_MONTHLY_BOX_VIP = "MONTHLY_BOX_VIP";
    public static final int KOL_NORMAL_TICKET_ITEM_ID = 1835;
    public static final int KOL_VIP_TICKET_ITEM_ID = 1825;
    public static final int KOL_BADGE_TASK_ID = 9;
    public static final int KOL_BADGE_ITEM_ID = 1297;
    public static final int KOL_BADGE_TARGET_COUNT = 30;
}
