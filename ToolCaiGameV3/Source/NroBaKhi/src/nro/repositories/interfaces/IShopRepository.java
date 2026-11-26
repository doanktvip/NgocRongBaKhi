package nro.repositories.interfaces;

import java.sql.Connection;
import java.sql.SQLException;
import java.util.List;
import nro.models.shop.Shop;
import nro.models.shop.ky_gui.ConsignItem;

/**
 * Interface chuẩn cho ShopRepository
 */
public interface IShopRepository {
    List<Shop> loadShops(Connection con);
    void pollReloadRequests();
    void checkAndReloadGiftCodes();
    void saveConsignItems(List<ConsignItem> items);
    void loadGiftCodes(Connection con) throws SQLException;
}
