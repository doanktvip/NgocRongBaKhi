package nro.repositories.interfaces;

import java.util.List;
import nro.models.player.system.GiftCode;

/**
 * Interface cho kho lưu trữ mã quà tặng (bảng giftcode và giftcode_reload_request).
 */
public interface IGiftCodeRepository {

    List<GiftCode> loadAll();

    void updateCountLeft(int id, int countLeft);

    long pollLatestRequestId(long lastReloadId);

    void acknowledgeReload(long requestId, int count);
}
