package nro.shared.event;

/**
 * Sự kiện miền phát sinh khi giao dịch người chơi hoàn tất thành công.
 */
public record TradeCompletedEvent(
        long player1Id,
        String player1Name,
        long player2Id,
        String player2Name,
        int goldTrade1,
        int goldTrade2,
        int itemCount1,
        int itemCount2,
        long occurredAt) implements DomainEvent {

    @Override
    public long timestamp() {
        return occurredAt;
    }
}
