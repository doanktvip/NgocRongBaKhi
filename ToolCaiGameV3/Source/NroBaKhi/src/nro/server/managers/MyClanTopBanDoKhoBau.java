package nro.server.managers;

import java.util.ArrayList;
import java.util.List;
import lombok.Getter;
import nro.models.player.Player;

/**
 * @author By Mr Blue
 */
public class MyClanTopBanDoKhoBau {

    @Getter
    private List<Player> list = new ArrayList<>();

    private static final MyClanTopBanDoKhoBau INSTANCE = new MyClanTopBanDoKhoBau();

    public static MyClanTopBanDoKhoBau getInstance() {
        return INSTANCE;
    }

    public void load2(int idLeader) {
        list.clear();
        // Cột thanhTichBang đã được loại bỏ khỏi bảng player trong CSDL chuẩn 46 cột
    }
}
