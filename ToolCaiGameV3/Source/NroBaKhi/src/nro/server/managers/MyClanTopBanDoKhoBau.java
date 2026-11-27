package nro.server.managers;

/**
 * @author By Mr Blue
 */
public class MyClanTopBanDoKhoBau extends AbstractClanTopManager {

    private static final class Holder {
        private static final MyClanTopBanDoKhoBau INSTANCE = new MyClanTopBanDoKhoBau();
    }

    public static MyClanTopBanDoKhoBau getInstance() {
        return Holder.INSTANCE;
    }

    @Override
    public void load() {
        setList(null);
    }

    public void load2(int idLeader) {
        setList(null);
        // Cột thanhTichBang đã được loại bỏ khỏi bảng player trong CSDL chuẩn 46 cột
    }
}
