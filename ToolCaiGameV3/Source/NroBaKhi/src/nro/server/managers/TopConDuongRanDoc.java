package nro.server.managers;

/**
 * @author By Mr Blue
 */
public class TopConDuongRanDoc extends AbstractClanTopManager {

    private static final class Holder {
        private static final TopConDuongRanDoc INSTANCE = new TopConDuongRanDoc();
    }

    public static TopConDuongRanDoc getInstance() {
        return Holder.INSTANCE;
    }

    @Override
    public void load() {
        setList(null);
        // Cột thanhTichCDRD đã được loại bỏ khỏi bảng player trong CSDL chuẩn 46 cột
    }
}
