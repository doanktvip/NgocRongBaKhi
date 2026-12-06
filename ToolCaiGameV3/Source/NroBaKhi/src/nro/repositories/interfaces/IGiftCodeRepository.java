package nro.repositories.interfaces;

import java.util.List;
import nro.models.player.system.GiftCode;

/**
 * Interface cho kho lưu trữ mã quà tặng (bảng giftcode).
 */
public interface IGiftCodeRepository {

    List<GiftCode> loadAll();

    boolean updateCountLeft(int id);
}
