package nro.db;

import com.zaxxer.hikari.HikariConfig;
import com.zaxxer.hikari.HikariDataSource;
import nro.app.ServerConfig;
import nro.data.model.ServerInfo;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.Objects;

/**
 * Quản lý 2 HikariCP pool tách biệt:
 * - commonPool: CSDL dùng chung (nrobakhi_common)
 * - serverPool: CSDL riêng của server hiện tại tra cứu từ bảng `servers` theo `server.sv`
 */
public final class DatabaseManager implements AutoCloseable {

    private static final Logger LOG = LoggerFactory.getLogger(DatabaseManager.class);

    private static final String SQL_FIND_SERVER = """
            SELECT id, name, ip, port, admin_api_host, admin_api_port,
                   db_host, db_port, db_name, db_user, db_pass,
                   exp_rate, max_player, is_active, is_maintenance, sort_order
            FROM servers
            WHERE id = ?
            LIMIT 1
            """;

    private final HikariDataSource commonPool;
    private final HikariDataSource serverPool;
    private final ServerInfo serverInfo;

    public DatabaseManager(ServerConfig config) throws SQLException {
        Objects.requireNonNull(config, "ServerConfig must not be null");
        this.commonPool = buildPool(
                "nrobakhi-common-pool",
                config.dbHost(),
                config.dbPort(),
                config.dbName(),
                config.dbUser(),
                config.dbPass(),
                config.dbMinPool(),
                config.dbMaxPool(),
                config.dbMaxLifetimeMs()
        );
        try {
            this.serverInfo = loadServerInfo(config.serverId());
            this.serverPool = buildPool(
                    "nrobakhi-sv" + config.serverId() + "-pool",
                    serverInfo.dbHost(),
                    serverInfo.dbPort(),
                    serverInfo.dbName(),
                    serverInfo.dbUser(),
                    serverInfo.dbPass(),
                    config.dbMinPool(),
                    config.dbMaxPool(),
                    config.dbMaxLifetimeMs()
            );
            LOG.info("Initialized DatabaseManager: common={}/{}, server={} ({}/{})",
                    config.dbHost(), config.dbName(), serverInfo.name(), serverInfo.dbHost(), serverInfo.dbName());
        } catch (SQLException | RuntimeException e) {
            commonPool.close();
            throw e;
        }
    }

    public Connection getCommonConnection() throws SQLException {
        return commonPool.getConnection();
    }

    public Connection getServerConnection() throws SQLException {
        return serverPool.getConnection();
    }

    public ServerInfo serverInfo() {
        return serverInfo;
    }

    private ServerInfo loadServerInfo(int serverId) throws SQLException {
        try (Connection conn = commonPool.getConnection();
             PreparedStatement ps = conn.prepareStatement(SQL_FIND_SERVER)) {
            ps.setInt(1, serverId);
            try (ResultSet rs = ps.executeQuery()) {
                if (!rs.next()) {
                    throw new SQLException("Server id=" + serverId + " not found in `servers` table");
                }
                return new ServerInfo(
                        rs.getInt("id"),
                        rs.getString("name"),
                        rs.getString("ip"),
                        rs.getInt("port"),
                        rs.getString("admin_api_host"),
                        rs.getInt("admin_api_port"),
                        rs.getString("db_host"),
                        rs.getInt("db_port"),
                        rs.getString("db_name"),
                        rs.getString("db_user"),
                        rs.getString("db_pass"),
                        rs.getInt("exp_rate"),
                        rs.getInt("max_player"),
                        rs.getBoolean("is_active"),
                        rs.getBoolean("is_maintenance"),
                        rs.getInt("sort_order")
                );
            }
        }
    }

    private static HikariDataSource buildPool(
            String poolName,
            String host,
            int port,
            String dbName,
            String user,
            String pass,
            int minIdle,
            int maxPoolSize,
            long maxLifetimeMs) {
        String jdbcUrl = "jdbc:mysql://" + host + ":" + port + "/" + dbName
                + "?useUnicode=true&characterEncoding=utf8&useSSL=false&allowPublicKeyRetrieval=true&serverTimezone=Asia/Ho_Chi_Minh";
        HikariConfig hc = new HikariConfig();
        hc.setPoolName(poolName);
        hc.setJdbcUrl(jdbcUrl);
        hc.setUsername(user);
        hc.setPassword(pass != null ? pass : "");
        hc.setMinimumIdle(minIdle);
        hc.setMaximumPoolSize(maxPoolSize);
        hc.setMaxLifetime(maxLifetimeMs);
        hc.setConnectionTimeout(15_000L);
        hc.addDataSourceProperty("cachePrepStmts", "true");
        hc.addDataSourceProperty("prepStmtCacheSize", "250");
        hc.addDataSourceProperty("prepStmtCacheSqlLimit", "2048");
        return new HikariDataSource(hc);
    }

    @Override
    public void close() {
        closePoolQuietly(serverPool, "serverPool");
        closePoolQuietly(commonPool, "commonPool");
    }

    private static void closePoolQuietly(HikariDataSource pool, String label) {
        if (pool == null || pool.isClosed()) {
            return;
        }
        try {
            pool.close();
            LOG.info("Closed {}", label);
        } catch (RuntimeException e) {
            LOG.warn("Error closing {}", label, e);
        }
    }
}
