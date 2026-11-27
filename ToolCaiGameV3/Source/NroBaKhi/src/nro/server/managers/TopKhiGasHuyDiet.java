package nro.server.managers;

/**
 * @author By Mr Blue
 */
public class TopKhiGasHuyDiet extends AbstractClanTopManager {

    private static final class Holder {
        private static final TopKhiGasHuyDiet INSTANCE = new TopKhiGasHuyDiet();
    }

    public static TopKhiGasHuyDiet getInstance() {
        return Holder.INSTANCE;
    }

    @Override
    public void load() {
        setList(null);
        // Cột thanhTichKhiGas đã được loại bỏ khỏi bảng player trong CSDL chuẩn 46 cột
    }
}
