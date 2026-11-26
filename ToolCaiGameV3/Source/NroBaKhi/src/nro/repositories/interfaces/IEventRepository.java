package nro.repositories.interfaces;

/**
 * Interface chuẩn cho EventRepository
 */
public interface IEventRepository {
    boolean isEventActive(String eventName);
}
