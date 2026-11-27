package nro.protocol.router;

import nro.network.Message;
import nro.network.MySession;

/**
 * Functional interface cho xử lý gói tin mạng.
 */
@FunctionalInterface
public interface PacketConsumer {

    void handle(MySession session, Message msg) throws Exception;
}
