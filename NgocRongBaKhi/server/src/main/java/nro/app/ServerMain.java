package nro.app;

import nro.data.DataRegistry;
import nro.data.DataSnapshot;
import nro.db.DatabaseManager;
import nro.network.KeyHandler;
import nro.network.NetworkServer;
import nro.network.PacketDispatcher;
import nro.network.SessionManager;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.nio.file.Path;
import java.util.concurrent.CountDownLatch;

/**
 * Điểm khởi chạy chính của NgocRongBaKhi Java 21 Server.
 */
public final class ServerMain {

    private static final Logger LOG = LoggerFactory.getLogger(ServerMain.class);

    private ServerMain() {
    }

    public static void main(String[] args) {
        Path configPath = Path.of("Config.properties");
        boolean dryRun = false;

        for (String arg : args) {
            if ("--dry-run".equalsIgnoreCase(arg)) {
                dryRun = true;
            } else if (arg.startsWith("--config=")) {
                configPath = Path.of(arg.substring("--config=".length()));
            }
        }

        try {
            ServerConfig config = ServerConfig.load(configPath);
            LOG.info("Starting {} (sv={}, port={}, maxPerIp={}, maxPlayer={})",
                    config.serverName(), config.serverId(), config.serverPort(),
                    config.maxPerIp(), config.maxPlayer());

            DatabaseManager db = new DatabaseManager(config);
            DataRegistry registry = new DataRegistry(db);
            DataSnapshot snapshot = registry.loadAll();
            LOG.info("Initial data snapshot ready: {}", snapshot.summary());

            if (dryRun) {
                LOG.info("Dry-run completed successfully, shutting down.");
                db.close();
                return;
            }

            SessionManager sessionManager = new SessionManager(config.maxPerIp(), config.maxPlayer());
            PacketDispatcher dispatcher = new PacketDispatcher();
            KeyHandler keyHandler = new KeyHandler();
            NetworkServer networkServer = new NetworkServer(
                    config.serverIp(),
                    config.serverPort(),
                    sessionManager,
                    keyHandler,
                    dispatcher
            );

            CountDownLatch shutdownLatch = new CountDownLatch(1);
            Runtime.getRuntime().addShutdownHook(Thread.ofPlatform().name("server-shutdown").unstarted(() -> {
                LOG.info("Shutdown signal received, stopping server...");
                networkServer.stop();
                db.close();
                shutdownLatch.countDown();
            }));

            networkServer.start();
            shutdownLatch.await();
        } catch (Exception e) {
            LOG.error("Fatal error during server startup", e);
            System.exit(1);
        }
    }
}
