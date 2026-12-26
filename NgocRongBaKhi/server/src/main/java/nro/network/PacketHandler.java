package nro.network;

/**
 * Bộ xử lý một mã lệnh (cmd) tách biệt hoàn toàn khỏi tầng TCP socket.
 */
@FunctionalInterface
public interface PacketHandler {

    void handle(GameSession session, Message message) throws Exception;
}
