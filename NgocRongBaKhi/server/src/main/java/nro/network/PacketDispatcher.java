package nro.network;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.util.Objects;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.ConcurrentMap;

/**
 * Định tuyến packet theo byte cmd sang PacketHandler tương ứng.
 */
public final class PacketDispatcher {

    private static final Logger LOG = LoggerFactory.getLogger(PacketDispatcher.class);

    private final ConcurrentMap<Byte, PacketHandler> handlers = new ConcurrentHashMap<>();

    public void register(int cmd, PacketHandler handler) {
        register((byte) cmd, handler);
    }

    public void register(byte cmd, PacketHandler handler) {
        Objects.requireNonNull(handler, "handler must not be null");
        handlers.put(cmd, handler);
    }

    public boolean hasHandler(byte cmd) {
        return handlers.containsKey(cmd);
    }

    public int handlerCount() {
        return handlers.size();
    }

    public void dispatch(GameSession session, Message message) {
        if (session == null || message == null) {
            return;
        }
        byte cmd = message.command();
        PacketHandler handler = handlers.get(cmd);
        if (handler == null) {
            LOG.warn("Unhandled packet cmd={} from session={} ({})", cmd, session.id(), session.remoteIp());
            return;
        }
        try {
            handler.handle(session, message);
        } catch (Exception e) {
            LOG.error("Error handling packet cmd={} from session={} ({})", cmd, session.id(), session.remoteIp(), e);
        }
    }
}
