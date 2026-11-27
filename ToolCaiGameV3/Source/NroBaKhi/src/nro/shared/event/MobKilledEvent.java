package nro.shared.event;

/**
 * Sự kiện miền phát sinh khi một quái vật bị tiêu diệt.
 */
public record MobKilledEvent(
        long playerId,
        int mobTempId,
        int mobType,
        int mobLevel,
        int mapId,
        int zoneId,
        long occurredAt) implements DomainEvent {

    @Override
    public long timestamp() {
        return occurredAt;
    }
}
