package nro.consts;

/**
 * Hằng số mặc định cho hệ thống giao dịch người chơi (Trade & Transaction).
 */
public final class ConstTrade {

    private ConstTrade() {
    }

    public static final int DEFAULT_TIME_TRADE_MS = 180_000;
    public static final int QUANTITY_MAX = 2_000_000_000;
    public static final int DEFAULT_MAX_GOLD_PER_TRADE = 10_000_000;
    public static final int DEFAULT_TIME_DELAY_TRADE_MS = 10_000;
    public static final int MAX_STACK_PER_SLOT = 99;
}
