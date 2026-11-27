package nro.server.managers;

import java.util.ArrayList;
import java.util.List;
import lombok.Getter;
import nro.models.player.Player;

/**
 * @author By Mr Blue
 */
public class TopKhiGasHuyDiet {

    @Getter
    private List<Player> list = new ArrayList<>();
    private static final TopKhiGasHuyDiet INSTANCE = new TopKhiGasHuyDiet();

    public static TopKhiGasHuyDiet getInstance() {
        return INSTANCE;
    }

    public void load() {
        list.clear();
        // Cột thanhTichKhiGas đã được loại bỏ khỏi bảng player trong CSDL chuẩn 46 cột
    }
}
