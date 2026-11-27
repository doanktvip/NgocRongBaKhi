package nro.repositories;

import java.util.ArrayList;
import java.util.List;
import nro.models.player.Player;
import nro.systems.matches.TOP;

/**
 * Repository tập trung quản lý và truy vấn các bảng xếp hạng (Leaderboards/Tops).
 */
public final class LeaderboardRepository {

    private static final LeaderboardRepository INSTANCE = new LeaderboardRepository();

    private LeaderboardRepository() {
    }

    public static LeaderboardRepository gI() {
        return INSTANCE;
    }

    /**
     * Nạp bảng xếp hạng tổng quát (an toàn, không crash khi thiếu cột cũ).
     */
    public List<TOP> getRealTop(String query) {
        // CSDL chuẩn 46 cột hiện tại không lưu các cột điểm xếp hạng tách rời trực tiếp
        return new ArrayList<>();
    }

    public List<TOP> loadTopMayDam() {
        return getRealTop("point_maydam");
    }

    public List<TOP> loadTopSuKien() {
        return getRealTop("point_sukien");
    }

    public List<TOP> loadTopSuKien1() {
        return getRealTop("point_sukien1");
    }

    public List<TOP> loadTopSuKien2() {
        return getRealTop("point_sukien2");
    }

    public List<TOP> loadTopWhis() {
        return getRealTop("thachdauwhis");
    }

    /**
     * Nạp bảng xếp hạng Bản Đồ Kho Báu.
     */
    public List<Player> loadTopBDKB() {
        return new ArrayList<>();
    }

    /**
     * Nạp bảng xếp hạng Con Đường Rắn Độc.
     */
    public List<Player> loadTopCDRD() {
        return new ArrayList<>();
    }

    /**
     * Nạp bảng xếp hạng Khí Gas Hủy Diệt.
     */
    public List<Player> loadTopKhiGas() {
        return new ArrayList<>();
    }
}
