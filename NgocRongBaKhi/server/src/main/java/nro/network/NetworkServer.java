package nro.network;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.io.IOException;
import java.net.InetAddress;
import java.net.InetSocketAddress;
import java.net.ServerSocket;
import java.net.Socket;
import java.net.SocketException;
import java.util.Objects;
import java.util.concurrent.atomic.AtomicBoolean;
import java.util.concurrent.atomic.AtomicLong;

/**
 * Vòng lặp ServerSocket accept gọn nhẹ, hỗ trợ start()/stop() sạch sẽ.
 */
public final class NetworkServer implements AutoCloseable {

    private static final Logger LOG = LoggerFactory.getLogger(NetworkServer.class);

    private final String bindHost;
    private final int port;
    private final SessionManager sessionManager;
    private final KeyHandler keyHandler;
    private final PacketDispatcher dispatcher;
    private final AtomicBoolean running = new AtomicBoolean(false);
    private final AtomicLong sessionIdSeq = new AtomicLong(1L);

    private ServerSocket serverSocket;
    private Thread acceptThread;

    public NetworkServer(
            String bindHost,
            int port,
            SessionManager sessionManager,
            KeyHandler keyHandler,
            PacketDispatcher dispatcher) {
        this.bindHost = bindHost != null ? bindHost.trim() : "";
        this.port = port;
        this.sessionManager = Objects.requireNonNull(sessionManager, "sessionManager must not be null");
        this.keyHandler = Objects.requireNonNull(keyHandler, "keyHandler must not be null");
        this.dispatcher = Objects.requireNonNull(dispatcher, "dispatcher must not be null");
    }

    public void start() throws IOException {
        if (!running.compareAndSet(false, true)) {
            return;
        }
        serverSocket = new ServerSocket();
        serverSocket.setReuseAddress(true);
        if (bindHost.isEmpty() || "0.0.0.0".equals(bindHost)) {
            serverSocket.bind(new InetSocketAddress(port));
        } else {
            serverSocket.bind(new InetSocketAddress(InetAddress.getByName(bindHost), port));
        }
        acceptThread = Thread.ofVirtual()
                .name("network-acceptor-" + port)
                .start(this::acceptLoop);
        LOG.info("NetworkServer listening on {}:{}", bindHost.isEmpty() ? "0.0.0.0" : bindHost, port);
    }

    public boolean isRunning() {
        return running.get();
    }

    private void acceptLoop() {
        while (running.get()) {
            try {
                Socket client = serverSocket.accept();
                handleIncoming(client);
            } catch (SocketException e) {
                if (running.get()) {
                    LOG.warn("ServerSocket error: {}", e.getMessage());
                }
            } catch (IOException e) {
                if (running.get()) {
                    LOG.error("Error accepting client connection", e);
                }
            }
        }
    }

    private void handleIncoming(Socket client) {
        long sid = sessionIdSeq.getAndIncrement();
        GameSession session = new GameSession(
                sid,
                client,
                SessionKey.generateRandom(),
                keyHandler,
                dispatcher,
                sessionManager::unregister
        );
        if (!sessionManager.tryRegister(session)) {
            closeSocketQuietly(client);
            return;
        }
        try {
            session.start();
        } catch (IOException e) {
            LOG.warn("Failed to start session={}: {}", sid, e.getMessage());
            sessionManager.unregister(session);
            closeSocketQuietly(client);
        }
    }

    public void stop() {
        if (!running.compareAndSet(true, false)) {
            return;
        }
        if (serverSocket != null && !serverSocket.isClosed()) {
            try {
                serverSocket.close();
            } catch (IOException e) {
                LOG.debug("Error closing ServerSocket", e);
            }
        }
        sessionManager.closeAll();
        if (acceptThread != null) {
            acceptThread.interrupt();
        }
        LOG.info("NetworkServer stopped");
    }

    @Override
    public void close() {
        stop();
    }

    private static void closeSocketQuietly(Socket socket) {
        try {
            socket.close();
        } catch (IOException e) {
            LOG.debug("Error closing rejected socket", e);
        }
    }
}
