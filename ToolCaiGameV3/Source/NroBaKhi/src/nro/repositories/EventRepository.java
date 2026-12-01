package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import lombok.Getter;
import lombok.Setter;
import nro.data.LocalManager;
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
     * Kiểm tra trạng thái kích hoạt của một sự kiện
     */
    public boolean isEventActive(String eventName) {
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement("SELECT is_active FROM `event` WHERE `name` = ?")) {
            ps.setString(1, eventName);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    return rs.getInt("is_active") == 1;
                }
            }
        } catch (Exception e) {
            Logger.logException(EventRepository.class, e, "Lỗi kiểm tra event active: " + eventName);
        }
        return false;
    }
}
