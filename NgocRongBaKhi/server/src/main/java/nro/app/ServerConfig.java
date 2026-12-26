package nro.app;

import java.io.IOException;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.Objects;
import java.util.Properties;

/**
 * Cấu hình khởi động máy chủ đọc từ Config.properties (UTF-8).
 */
public record ServerConfig(
        boolean local,
        boolean test,
        boolean daoAutoUpdater,
        int serverId,
        String serverName,
        String serverIp,
        int serverPort,
        int waitLoginSeconds,
        int maxPerIp,
        int maxPlayer,
        int expServer,
        String dbDriver,
        String dbHost,
        int dbPort,
        String dbName,
        String dbUser,
        String dbPass,
        int dbMinPool,
        int dbMaxPool,
        long dbMaxLifetimeMs,
        long tradeTimeMs,
        long tradeMaxGold,
        long tradeDelayMs,
        String restartCmd,
        boolean adminApiEnabled,
        String adminApiHost,
        int adminApiPort,
        String adminApiSecret
) {

    public static ServerConfig load(Path path) throws IOException {
        Objects.requireNonNull(path, "Config path must not be null");
        if (!Files.isRegularFile(path)) {
            throw new IOException("Config file not found: " + path.toAbsolutePath());
        }
        Properties props = new Properties();
        try (InputStream in = Files.newInputStream(path);
             InputStreamReader reader = new InputStreamReader(in, StandardCharsets.UTF_8)) {
            props.load(reader);
        }
        return fromProperties(props);
    }

    public static ServerConfig fromProperties(Properties props) {
        Objects.requireNonNull(props, "Properties must not be null");

        int serverId = requirePositiveInt(props, "server.sv");
        String serverName = requireNonBlank(props, "server.name");
        String serverIp = requireNonBlank(props, "server.ip");
        int serverPort = requirePort(props, "server.port");
        int maxPerIp = requirePositiveInt(props, "server.maxperip");
        int maxPlayer = requirePositiveInt(props, "server.maxplayer");

        String dbHost = requireNonBlank(props, "database.host");
        int dbPort = requirePort(props, "database.port");
        String dbName = requireNonBlank(props, "database.name");
        String dbUser = requireNonBlank(props, "database.user");
        String dbPass = props.getProperty("database.pass", "");

        int dbMinPool = parsePositiveInt(props, "database.min", 4);
        int dbMaxPool = Math.max(dbMinPool, parsePositiveInt(props, "database.max", 20));
        long dbMaxLifetimeMs = parsePositiveLong(props, "database.lifetime", 1_800_000L);

        boolean adminApiEnabled = parseBoolean(props, "admin.api.enabled", false);
        String adminApiHost = props.getProperty("admin.api.host", "127.0.0.1").trim();
        int adminApiPort = parsePositiveInt(props, "admin.api.port", 14446);
        String adminApiSecret = props.getProperty("admin.api.secret", "").trim();

        return new ServerConfig(
                parseBoolean(props, "server.local", false),
                parseBoolean(props, "server.test", false),
                parseBoolean(props, "server.daoautoupdater", false),
                serverId,
                serverName,
                serverIp,
                serverPort,
                parsePositiveInt(props, "server.waitlogin", 3),
                maxPerIp,
                maxPlayer,
                parsePositiveInt(props, "server.expserver", 1),
                props.getProperty("database.driver", "com.mysql.cj.jdbc.Driver").trim(),
                dbHost,
                dbPort,
                dbName,
                dbUser,
                dbPass,
                dbMinPool,
                dbMaxPool,
                dbMaxLifetimeMs,
                parsePositiveLong(props, "trade.timems", 180_000L),
                parsePositiveLong(props, "trade.maxgold", 10_000_000L),
                parsePositiveLong(props, "trade.delayms", 10_000L),
                props.getProperty("server.restartcmd", "").trim(),
                adminApiEnabled,
                adminApiHost,
                adminApiPort,
                adminApiSecret
        );
    }

    private static String requireNonBlank(Properties props, String key) {
        String value = props.getProperty(key);
        if (value == null || value.trim().isEmpty()) {
            throw new IllegalArgumentException("Missing required config key: " + key);
        }
        return value.trim();
    }

    private static int requirePositiveInt(Properties props, String key) {
        String raw = requireNonBlank(props, key);
        try {
            int parsed = Integer.parseInt(raw);
            if (parsed <= 0) {
                throw new IllegalArgumentException("Config key " + key + " must be > 0, got: " + raw);
            }
            return parsed;
        } catch (NumberFormatException e) {
            throw new IllegalArgumentException("Invalid integer for config key " + key + ": " + raw, e);
        }
    }

    private static int requirePort(Properties props, String key) {
        int port = requirePositiveInt(props, key);
        if (port > 65_535) {
            throw new IllegalArgumentException("Config key " + key + " must be in 1..65535, got: " + port);
        }
        return port;
    }

    private static int parsePositiveInt(Properties props, String key, int defaultValue) {
        String raw = props.getProperty(key);
        if (raw == null || raw.trim().isEmpty()) {
            return defaultValue;
        }
        try {
            int parsed = Integer.parseInt(raw.trim());
            return parsed > 0 ? parsed : defaultValue;
        } catch (NumberFormatException e) {
            throw new IllegalArgumentException("Invalid integer for config key " + key + ": " + raw, e);
        }
    }

    private static long parsePositiveLong(Properties props, String key, long defaultValue) {
        String raw = props.getProperty(key);
        if (raw == null || raw.trim().isEmpty()) {
            return defaultValue;
        }
        try {
            long parsed = Long.parseLong(raw.trim());
            return parsed > 0 ? parsed : defaultValue;
        } catch (NumberFormatException e) {
            throw new IllegalArgumentException("Invalid long for config key " + key + ": " + raw, e);
        }
    }

    private static boolean parseBoolean(Properties props, String key, boolean defaultValue) {
        String raw = props.getProperty(key);
        if (raw == null || raw.trim().isEmpty()) {
            return defaultValue;
        }
        return Boolean.parseBoolean(raw.trim());
    }
}
