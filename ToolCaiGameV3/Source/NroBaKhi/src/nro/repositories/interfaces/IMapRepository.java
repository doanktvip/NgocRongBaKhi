package nro.repositories.interfaces;

import java.sql.Connection;
import java.sql.SQLException;

/**
 * Interface chuẩn cho MapRepository
 */
public interface IMapRepository {
    void loadAll(Connection con) throws Exception;
    void loadMobTemplates(Connection con) throws SQLException;
    void loadNpcTemplates(Connection con) throws SQLException;
    void loadMapTemplates(Connection con) throws SQLException;
}
