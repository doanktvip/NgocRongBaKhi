package nro.shared.event;

import java.util.List;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.CopyOnWriteArrayList;
import java.util.function.Consumer;
import nro.shared.concurrency.GameScheduler;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Bộ chuyển phát sự kiện miền trong bộ nhớ (In-Memory Domain Event Bus).
 * Tách rời tác vụ chính (combat, nhặt đồ, giao dịch) khỏi các tác vụ phụ (nhiệm vụ, thành tựu, danh hiệu, audit log).
 * Hỗ trợ chuyển phát đồng bộ (publishSync) và bất đồng bộ (publishAsync qua GameScheduler).
 * 
 * @author By Antigravity (Modular Monolith Blueprint - Phase 0)
 */
public final class InMemoryEventBus {

    private static final Logger log = LoggerFactory.getLogger(InMemoryEventBus.class);
    private static final InMemoryEventBus INSTANCE = new InMemoryEventBus();

    private final Map<Class<?>, List<Consumer<DomainEvent>>> listeners = new ConcurrentHashMap<>();

    private InMemoryEventBus() {
    }

    public static InMemoryEventBus gI() {
        return INSTANCE;
    }

    /**
     * Đăng ký lắng nghe một loại sự kiện cụ thể
     */
    @SuppressWarnings("unchecked")
    public <T extends DomainEvent> void subscribe(Class<T> eventType, Consumer<T> listener) {
        listeners.computeIfAbsent(eventType, k -> new CopyOnWriteArrayList<>())
                .add(e -> {
                    try {
                        listener.accept((T) e);
                    } catch (Throwable t) {
                        log.error("Loi khi thuc thi listener cho event " + eventType.getSimpleName() + ": ", t);
                    }
                });
    }

    /**
     * Phát sự kiện đồng bộ trên luồng hiện tại (dùng cho cập nhật nhẹ trên RAM như Task/Achievement)
     */
    public void publishSync(DomainEvent event) {
        if (event == null) {
            return;
        }
        List<Consumer<DomainEvent>> eventListeners = listeners.get(event.getClass());
        if (eventListeners == null || eventListeners.isEmpty()) {
            return;
        }
        for (Consumer<DomainEvent> listener : eventListeners) {
            try {
                listener.accept(event);
            } catch (Throwable t) {
                log.error("Loi khi publishSync event " + event.getClass().getSimpleName() + ": ", t);
            }
        }
    }

    /**
     * Phát sự kiện bất đồng bộ qua GameScheduler (dùng cho tác vụ I/O, audit log, lưu DB)
     */
    public void publishAsync(DomainEvent event) {
        if (event == null) {
            return;
        }
        GameScheduler.gI().execute(() -> publishSync(event));
    }

    /**
     * Xóa toàn bộ listeners (phục vụ reset khi bảo trì/test)
     */
    public void clear() {
        listeners.clear();
    }
}
