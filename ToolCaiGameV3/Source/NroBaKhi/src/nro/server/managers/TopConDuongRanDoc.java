package nro.server.managers;

import java.util.ArrayList;
import java.util.List;
import lombok.Getter;
import nro.models.player.Player;

/**
 * @author By Mr Blue
 */
public class TopConDuongRanDoc {

    @Getter
    private List<Player> list = new ArrayList<>();
    private static final TopConDuongRanDoc INSTANCE = new TopConDuongRanDoc();

    public static TopConDuongRanDoc getInstance() {
        return INSTANCE;
    }

    public void load() {
        list.clear();
        // Cột thanhTichCDRD đã được loại bỏ khỏi bảng player trong CSDL chuẩn 46 cột
    }
}
