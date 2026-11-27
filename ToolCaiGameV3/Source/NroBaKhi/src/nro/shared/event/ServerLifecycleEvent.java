package nro.shared.event;

/**
 * Sự kiện vòng đời máy chủ game (khởi động xong hoặc chuẩn bị đóng bảo trì).
 */
public record ServerLifecycleEvent(String phase, long occurredAt) implements DomainEvent {

    @Override
    public long timestamp() {
        return occurredAt;
    }
}
