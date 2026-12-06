package nro.data;

import com.zaxxer.hikari.HikariConfig;
import com.zaxxer.hikari.HikariDataSource;
import java.io.FileInputStream;
import java.io.IOException;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.Properties;
import nro.utils.Logger;

public class LocalManager {

    private static String DRIVER;
    private static String DB_HOST;
    private static String DB_PORT;
    private static String DB_NAME;
    private static String DB_USER;
    private static String DB_PASSWORD;
    private static int MIN_CONN;
    private static int MAX_CONN;
    private static long MAX_LIFE_TIME;
    private static int SERVER_ID = 1;
    public static boolean LOG_QUERY;

    private static HikariDataSource commonDs;
    private static HikariDataSource serverDs;

    static {
        loadProperties();
        commonDs = new HikariDataSource(createCommonConfig("CommonPool", DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD));
        serverDs = initServerDataSource();
    }

    private LocalManager() {
    }

    private static final class Holder {
        private static final LocalManager INSTANCE = new LocalManager();
    }

    public static LocalManager gI() {
        return Holder.INSTANCE;
    }

    /**
     * Kết nối tới DB dùng chung (nrobakhi_common: account, servers, dữ liệu tĩnh).
     */
    public static Connection getCommonConnection() throws SQLException {
        return commonDs.getConnection();
    }

    /**
     * Kết nối tới DB riêng của Server hiện tại (nrobakhi_sv1, nrobakhi_sv2...).
     */
    public static Connection getConnection() throws SQLException {
        return serverDs.getConnection();
    }

    public void release(Connection con) {
    }

    public static void close() {
        if (serverDs != null && serverDs != commonDs) {
            serverDs.close();
        }
        if (commonDs != null) {
            commonDs.close();
        }
    }

    private static HikariDataSource initServerDataSource() {
        String sql = "SELECT db_host, db_port, db_name, db_user, db_pass FROM servers WHERE id = ? LIMIT 1";
        try (Connection con = commonDs.getConnection();
             PreparedStatement ps = con.prepareStatement(sql)) {
            ps.setInt(1, SERVER_ID);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    String svHost = rs.getString("db_host");
                    String svPort = String.valueOf(rs.getInt("db_port"));
                    String svDb   = rs.getString("db_name");
                    String svUser = rs.getString("db_user");
                    String svPass = rs.getString("db_pass");
                    if (svDb != null && !svDb.trim().isEmpty() && !svDb.equalsIgnoreCase(DB_NAME)) {
                        Logger.log(Logger.GREEN, "Init ServerPool [sv=" + SERVER_ID + "] -> " + svDb + "\n");
                        return new HikariDataSource(createServerConfig(
                                "ServerPool-" + SERVER_ID,
                                svHost != null && !svHost.isEmpty() ? svHost : DB_HOST,
                                !"0".equals(svPort) ? svPort : DB_PORT,
                                svDb.trim(),
                                svUser != null && !svUser.isEmpty() ? svUser : DB_USER,
                                svPass != null ? svPass : DB_PASSWORD
                        ));
                    }
                    throw new IllegalStateException("Cấu hình bảng `servers` cho sv=" + SERVER_ID + " không hợp lệ hoặc trùng DB common (" + svDb + ").");
                }
                throw new IllegalStateException("Không tìm thấy cấu hình server id=" + SERVER_ID + " trong bảng `servers`.");
            }
        } catch (SQLException e) {
            throw new IllegalStateException("Không đọc được bảng `servers` cho sv=" + SERVER_ID + ": " + e.getMessage(), e);
        }
    }

    private static void loadProperties() {
        Properties properties = new Properties();
        try (FileInputStream fis = new FileInputStream("Config.properties")) {
            properties.load(fis);
            Object value;
            if ((value = properties.get("server.sv")) != null) {
                SERVER_ID = Integer.parseInt(String.valueOf(value).trim());
            }
            if ((value = properties.get("database.driver")) != null) {
                LocalManager.DRIVER = String.valueOf(value);
            }
            if ((value = properties.get("database.host")) != null) {
                LocalManager.DB_HOST = String.valueOf(value);
            }
            if ((value = properties.get("database.port")) != null) {
                LocalManager.DB_PORT = String.valueOf(value);
            }
            if ((value = properties.get("database.name")) != null) {
                LocalManager.DB_NAME = String.valueOf(value);
            }
            if ((value = properties.get("database.user")) != null) {
                LocalManager.DB_USER = String.valueOf(value);
            }
            if ((value = properties.get("database.pass")) != null) {
                LocalManager.DB_PASSWORD = String.valueOf(value);
            }
            if ((value = properties.get("database.min")) != null) {
                LocalManager.MIN_CONN = Integer.parseInt(String.valueOf(value));
            }
            if ((value = properties.get("database.max")) != null) {
                LocalManager.MAX_CONN = Integer.parseInt(String.valueOf(value));
            }
            if ((value = properties.get("database.lifetime")) != null) {
                LocalManager.MAX_LIFE_TIME = Integer.parseInt(String.valueOf(value));
            }
            if ((value = properties.get("database.log")) != null) {
                LocalManager.LOG_QUERY = Boolean.parseBoolean(String.valueOf(value));
            }
            Logger.log(Logger.RED, "Successfully loaded file properties!\n");
        } catch (final IOException | NumberFormatException ex) {
            Logger.log(Logger.RED, "Không thể load file properties!\n");
        } finally {
            properties.clear();
        }
    }

    public static LocalResultSet executeCommonQuery(final String query) throws Exception {
        return executeQueryOn(commonDs, query);
    }

    public static LocalResultSet executeCommonQuery(final String query, final Object... objs) throws Exception {
        return executeQueryOn(commonDs, query, objs);
    }

    public static int executeCommonUpdate(final String query) throws Exception {
        return executeUpdateOn(commonDs, query);
    }

    public static int executeCommonUpdate(String query, final Object... objs) throws Exception {
        return executeUpdateOn(commonDs, query, objs);
    }

    public static LocalResultSet executeQuery(final String query) throws Exception {
        return executeQueryOn(serverDs, query);
    }

    public static LocalResultSet executeQuery(final String query, final Object... objs) throws Exception {
        return executeQueryOn(serverDs, query, objs);
    }

    public static int executeUpdate(final String query) throws Exception {
        return executeUpdateOn(serverDs, query);
    }

    public static int executeUpdate(String query, final Object... objs) throws Exception {
        return executeUpdateOn(serverDs, query, objs);
    }

    private static LocalResultSet executeQueryOn(HikariDataSource targetDs, final String query, final Object... objs) throws Exception {
        try (final Connection con = targetDs.getConnection();
             final PreparedStatement ps = con.prepareStatement(query)) {
            for (int i = 0; i < objs.length; ++i) {
                ps.setObject(i + 1, objs[i]);
            }
            try (ResultSet rs = ps.executeQuery()) {
                if (LocalManager.LOG_QUERY) {
                    Logger.log(Logger.GREEN, "Thực thi thành công câu lệnh: " + ps.toString() + "\n");
                }
                return new ResultSetImpl(rs);
            }
        } catch (final Exception ex) {
            Logger.log(Logger.RED, "Có lỗi xảy ra khi thực thi câu lệnh: " + query + "\n");
            throw ex;
        }
    }

    private static int executeUpdateOn(HikariDataSource targetDs, String query, final Object... objs) throws Exception {
        if (objs.length > 0 && query.indexOf("insert") == 0 && query.lastIndexOf("()") == query.length() - 2) {
            final StringBuilder sb = new StringBuilder("(");
            for (int i = 0; i < objs.length; ++i) {
                sb.append("?").append(i < objs.length - 1 ? "," : ")");
            }
            query = query.replace("()", sb.toString());
        }
        try (final Connection con = targetDs.getConnection();
             final PreparedStatement ps = con.prepareStatement(query)) {
            for (int j = 0; j < objs.length; ++j) {
                ps.setObject(j + 1, objs[j]);
            }
            if (LocalManager.LOG_QUERY) {
                Logger.log(Logger.GREEN, "Thực thi thành công câu lệnh: " + ps.toString() + "\n");
            }
            return ps.executeUpdate();
        } catch (final Exception ex) {
            Logger.log(Logger.RED, "Có lỗi xảy ra khi thực thi câu lệnh: " + query + "\n");
            throw ex;
        }
    }

    private static HikariConfig createCommonConfig(String poolName, String host, String port, String databaseName, String user, String password) {
        int commonMin = Math.max(1, Math.min(2, MIN_CONN));
        int commonMax = Math.max(4, Math.min(8, MAX_CONN));
        HikariConfig config = createBaseConfig(poolName, host, port, databaseName, user, password, commonMin, commonMax);
        return config;
    }

    private static HikariConfig createServerConfig(String poolName, String host, String port, String databaseName, String user, String password) {
        int serverMin = Math.max(2, MIN_CONN);
        int serverMax = Math.max(serverMin, MAX_CONN);
        HikariConfig config = createBaseConfig(poolName, host, port, databaseName, user, password, serverMin, serverMax);
        config.addDataSourceProperty("rewriteBatchedStatements", "true");
        return config;
    }

    private static HikariConfig createBaseConfig(String poolName, String host, String port, String databaseName, String user, String password, int minIdle, int maxPoolSize) {
        HikariConfig config = new HikariConfig();
        config.setDriverClassName(DRIVER);
        config.setJdbcUrl(String.format("jdbc:mysql://%s:%s/%s?useUnicode=yes&characterEncoding=UTF-8",
                host, port, databaseName));
        config.setUsername(user);
        config.setPassword(password);
        config.setMinimumIdle(minIdle);
        config.setMaximumPoolSize(maxPoolSize);
        config.setMaxLifetime(MAX_LIFE_TIME);
        config.setConnectionTimeout(10000);
        config.setLeakDetectionThreshold(30000);
        config.setPoolName(poolName);
        config.setIdleTimeout(60000);
        config.addDataSourceProperty("cachePrepStmts", "true");
        config.addDataSourceProperty("prepStmtCacheSize", "250");
        config.addDataSourceProperty("prepStmtCacheSqlLimit", "2048");
        config.addDataSourceProperty("useServerPrepStmts", "true");
        return config;
    }
}
