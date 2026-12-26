package nro.app;

import org.junit.jupiter.api.Test;

import java.io.IOException;
import java.nio.file.Path;
import java.util.Properties;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.junit.jupiter.api.Assertions.assertTrue;

class ServerConfigTest {

    @Test
    void loadsExampleConfigSuccessfully() throws IOException {
        ServerConfig config = ServerConfig.load(Path.of("Config.properties.example"));

        assertEquals(1, config.serverId());
        assertEquals("Ba Khi S1", config.serverName());
        assertEquals("127.0.0.1", config.serverIp());
        assertEquals(14445, config.serverPort());
        assertEquals(5, config.maxPerIp());
        assertEquals(1000, config.maxPlayer());
        assertEquals("nrobakhi_common", config.dbName());
        assertEquals(3306, config.dbPort());
        assertFalse(config.local());
        assertTrue(config.adminApiEnabled());
    }

    @Test
    void throwsClearErrorWhenRequiredKeyIsMissing() {
        Properties props = validProperties();
        props.remove("database.name");

        IllegalArgumentException ex = assertThrows(
                IllegalArgumentException.class,
                () -> ServerConfig.fromProperties(props)
        );
        assertTrue(ex.getMessage().contains("database.name"));
    }

    @Test
    void throwsClearErrorWhenPortIsOutOfRange() {
        Properties props = validProperties();
        props.setProperty("server.port", "70000");

        IllegalArgumentException ex = assertThrows(
                IllegalArgumentException.class,
                () -> ServerConfig.fromProperties(props)
        );
        assertTrue(ex.getMessage().contains("server.port"));
    }

    private static Properties validProperties() {
        Properties p = new Properties();
        p.setProperty("server.sv", "1");
        p.setProperty("server.name", "Test S1");
        p.setProperty("server.ip", "127.0.0.1");
        p.setProperty("server.port", "14445");
        p.setProperty("server.maxperip", "5");
        p.setProperty("server.maxplayer", "500");
        p.setProperty("database.host", "127.0.0.1");
        p.setProperty("database.port", "3306");
        p.setProperty("database.name", "nrobakhi_common");
        p.setProperty("database.user", "root");
        return p;
    }
}
