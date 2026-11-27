package nro.server.managers;

/**
 * @author By Mr Blue
 */
public class TopBanDoKhoBau extends AbstractClanTopManager {

    private static final class Holder {
        private static final TopBanDoKhoBau INSTANCE = new TopBanDoKhoBau();
    }

    public static TopBanDoKhoBau getInstance() {
        return Holder.INSTANCE;
    }

    @Override
    public void load() {
        setList(null);
        // Cột thanhTichBang đã được loại bỏ khỏi bảng player trong CSDL chuẩn 46 cột
    }
}
