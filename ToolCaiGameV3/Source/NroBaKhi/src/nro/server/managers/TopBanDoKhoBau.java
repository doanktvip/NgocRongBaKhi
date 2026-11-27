package nro.server.managers;

import java.util.ArrayList;
import java.util.List;
import lombok.Getter;
import nro.models.player.Player;

/**
 * @author By Mr Blue
 */
public class TopBanDoKhoBau {

    @Getter
    private List<Player> list = new ArrayList<>();
    private static final TopBanDoKhoBau INSTANCE = new TopBanDoKhoBau();

    public static TopBanDoKhoBau getInstance() {
        return INSTANCE;
    }

    public void load() {
        list.clear();
        // Cột thanhTichBang đã được loại bỏ khỏi bảng player trong CSDL chuẩn 46 cột
    }
}
