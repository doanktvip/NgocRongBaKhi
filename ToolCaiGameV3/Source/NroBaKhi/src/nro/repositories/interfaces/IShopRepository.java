package nro.repositories.interfaces;

import java.sql.Connection;
import java.sql.SQLException;
import java.util.List;
import nro.models.shop.Shop;

/**
 * Interface chuẩn cho ShopRepository
 */
public interface IShopRepository {
    List<Shop> loadShops(Connection con);
    void loadGiftCodes(Connection con) throws SQLException;
}
