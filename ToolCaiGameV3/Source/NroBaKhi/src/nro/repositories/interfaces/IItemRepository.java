package nro.repositories.interfaces;

import java.sql.Connection;
import java.sql.SQLException;

/**
 * Interface chuẩn cho ItemRepository
 */
public interface IItemRepository {
    void loadAll(Connection con) throws Exception;
    void loadItemOptionTemplates(Connection con) throws SQLException;
    void loadItemTemplateOptions(Connection con) throws SQLException;
    void loadItemTemplates(Connection con) throws SQLException;
    void loadBgItemTemplates(Connection con) throws SQLException;
    void loadHeadAvatars(Connection con) throws SQLException;
    void loadFlagBags(Connection con) throws SQLException;
}
