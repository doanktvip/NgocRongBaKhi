package nro.protocol.router;

import nro.network.Message;
import nro.network.MySession;
import nro.protocol.handlers.PacketHandlers;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * High-performance O(1) direct-indexed packet router.
 * Dispatches incoming network packets to dedicated PacketHandlers.
 * Falls back to legacy Controller if no handler is registered for an opcode.
 */
public final class PacketRouter {

    private static final Logger log = LoggerFactory.getLogger(PacketRouter.class);
    private static final PacketRouter INSTANCE = new PacketRouter();

    // 256 entries for byte opcodes (-128 to 127 mapped to 0..255)
    private final PacketHandler[] handlers = new PacketHandler[256];

    private PacketRouter() {
        PacketHandlers.registerAll(this);
    }

    public static PacketRouter gI() {
        return INSTANCE;
    }

    /**
     * Registers a packet handler for its declared command ID.
     *
     * @param handler the handler instance
     */
    public void register(PacketHandler handler) {
        int idx = handler.commandId() & 0xFF;
        if (handlers[idx] != null) {
            throw new IllegalStateException("Duplicate packet handler registered for opcode: " + handler.commandId());
        }
        handlers[idx] = handler;
        log.debug("Registered packet handler [{}] for opcode {}", handler.getClass().getSimpleName(), handler.commandId());
    }

    /**
     * Registers a functional packet handler for the given opcode.
     */
    public void register(byte cmd, boolean requiresPlayer, PacketConsumer consumer) {
        register(new PacketHandler() {
            @Override
            public byte commandId() {
                return cmd;
            }

            @Override
            public boolean requiresPlayer() {
                return requiresPlayer;
            }

            @Override
            public void handle(MySession session, Message msg) throws Exception {
                consumer.handle(session, msg);
            }
        });
    }

    /**
     * Dispatches a message to its registered handler if present.
     *
     * @param session the connection session
     * @param msg     the network message
     * @return true if the packet was handled by a registered handler; false to fall back to legacy Controller
     * @throws Exception if processing fails
     */
    public boolean dispatch(MySession session, Message msg) throws Exception {
        if (msg == null) {
            return false;
        }
        int idx = msg.command & 0xFF;
        PacketHandler handler = handlers[idx];
        if (handler == null) {
            return false; // Fallback to legacy Controller switch
        }
        if (handler.requiresPlayer() && (session == null || session.player == null)) {
            return true; // Drop packet safely if player context is required but missing
        }
        handler.handle(session, msg);
        return true;
    }
}
