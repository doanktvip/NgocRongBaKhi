package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.util.concurrent.ConcurrentHashMap;
import lombok.Getter;
import lombok.Setter;
import nro.data.LocalManager;
import nro.models.event.EventManager;
import nro.repositories.interfaces.IEventRepository;
import nro.utils.Logger;

/**
 * Repository chuyên trách quản lý dữ liệu sự kiện: table `event`
 * Toàn bộ câu lệnh SQL và mapping cột chuẩn hóa 100% theo nrobakhi.sql:
 * id, name, title, is_active
 * 
 * @author NgocRongBaKhi
 */
public class EventRepository implements IEventRepository {

    private static final EventRepository INSTANCE = new EventRepository();

    private volatile ConcurrentHashMap<String, Boolean> activeEvents = new ConcurrentHashMap<>();

    @Setter
    @Getter
    private static long remainingTimeToIncreasePotentialAndPower = 0;
    @Setter
    @Getter
    private static long remainingTimeToIncreaseHP = 0;
    @Setter
    @Getter
    private static long remainingTimeToIncreaseMP = 0;
    @Setter
    @Getter
    private static long remainingTimeToIncreaseDame = 0;

    public static EventRepository gI() {
        return INSTANCE;
    }

    public int reloadFromDatabase(Connection con) {
        int count = 0;
        ConcurrentHashMap<String, Boolean> fresh = new ConcurrentHashMap<>();
        String sql = "SELECT id, name, title, is_active FROM event";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                String name = rs.getString("name");
                boolean active = rs.getBoolean("is_active");
                if (name == null) {
                    continue;
                }
                String key = name.trim();
                fresh.put(key, active);
                count++;
                switch (key) {
                    case "international_womens_day" -> EventManager.INTERNATIONAL_WOMANS_DAY = active;
                    case "luna_new_year" -> EventManager.LUNNAR_NEW_YEAR = active;
                    case "christ_mas" -> EventManager.CHRISTMAS = active;
                    case "hung_vuong" -> EventManager.HUNG_VUONG = active;
                    case "trung_thu" -> EventManager.TRUNG_THU = active;
                    default -> {
                    }
                }
            }
            this.activeEvents = fresh;
            Logger.success("Successfully loaded events (" + count + ")\n");
        } catch (Exception e) {
            Logger.logException(EventRepository.class, e, "Loi reloadFromDatabase");
        }
        return count;
    }

    /**
     * Nạp trạng thái sự kiện Ngày Quốc Tế Phụ Nữ chuẩn theo cột `is_active` trong nrobakhi.sql
     */
    public static void loadInternationalWomensDayEvent() {
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement("SELECT is_active FROM `event` WHERE `name` = 'international_womens_day'")) {
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    boolean isActive = rs.getInt("is_active") == 1;
                    if (isActive) {
                        remainingTimeToIncreaseDame = 24 * 3600 * 1000L;
                        remainingTimeToIncreaseHP = 24 * 3600 * 1000L;
                        remainingTimeToIncreaseMP = 24 * 3600 * 1000L;
                        remainingTimeToIncreasePotentialAndPower = 24 * 3600 * 1000L;
                    }
                }
            }
        } catch (Exception ex) {
            Logger.logException(EventRepository.class, ex);
        }
    }

    /**
     * Lưu trạng thái bật/tắt sự kiện vào cột `is_active` trong nrobakhi.sql
     */
    public static void save() {
        try {
            boolean active = remainingTimeToIncreaseDame > 0;
            LocalManager.executeCommonUpdate("UPDATE `event` SET `is_active` = ? WHERE `name` = 'international_womens_day'", active ? 1 : 0);
        } catch (Exception e) {
            Logger.logException(EventRepository.class, e, "Lỗi save Event Data\n");
        }
    }

    /**
     * Kiểm tra trạng thái kích hoạt của một sự kiện từ RAM (EventManager)
     */
    public boolean isEventActive(String eventName) {
        if (eventName == null || eventName.isBlank()) {
            return false;
        }
        String key = eventName.trim();
        Boolean loaded = this.activeEvents.get(key);
        if (loaded != null) {
            return loaded;
        }
        return switch (key) {
            case "international_womens_day" -> EventManager.INTERNATIONAL_WOMANS_DAY;
            case "luna_new_year" -> EventManager.LUNNAR_NEW_YEAR;
            case "christ_mas" -> EventManager.CHRISTMAS;
            case "hung_vuong" -> EventManager.HUNG_VUONG;
            case "trung_thu" -> EventManager.TRUNG_THU;
            default -> false;
        };
    }
}
