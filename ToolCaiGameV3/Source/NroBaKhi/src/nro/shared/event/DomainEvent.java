package nro.shared.event;

/**
 * Interface đánh dấu cho các sự kiện miền (Domain Event Marker Interface).
 * Mọi Event chuyển phát qua EventBus đều phải triển khai interface này.
 * 
 * @author By Antigravity (Modular Monolith Blueprint - Phase 0)
 */
public interface DomainEvent {

    default long timestamp() {
        return System.currentTimeMillis();
    }
}
