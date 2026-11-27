package nro.shared.event;

/**
 * Sự kiện miền phát sinh khi người chơi hoàn thành một nhiệm vụ chính.
 */
public record TaskCompletedEvent(
        long playerId,
        int taskId,
        int taskIndex,
        long occurredAt) implements DomainEvent {

    @Override
    public long timestamp() {
        return occurredAt;
    }
}
