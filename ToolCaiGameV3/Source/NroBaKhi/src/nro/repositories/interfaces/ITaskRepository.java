package nro.repositories.interfaces;

import java.sql.Connection;
import java.sql.SQLException;

/**
 * Interface chuẩn cho TaskRepository
 */
public interface ITaskRepository {
    void loadAll(Connection con) throws Exception;
    void loadMainTasks(Connection con) throws SQLException;
    void loadSideTasks(Connection con) throws SQLException;
    void loadClanTasks(Connection con) throws SQLException;
    void loadBadgesTasks(Connection con) throws SQLException;
    void loadDataBadges(Connection con) throws SQLException;
    void loadKolTasks(Connection con) throws SQLException;
    void loadAchievements(Connection con) throws SQLException;
}
