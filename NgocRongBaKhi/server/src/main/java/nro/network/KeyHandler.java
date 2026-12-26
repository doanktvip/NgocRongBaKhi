package nro.network;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.io.IOException;

/**
 * Xử lý bắt tay gửi khóa XOR (cmd -27) khớp Session_ME.cs::getKey().
 */
public final class KeyHandler {

    private static final Logger LOG = LoggerFactory.getLogger(KeyHandler.class);

    private final String secondaryIp;
    private final int secondaryPort;
    private final boolean connectSecondary;

    public KeyHandler() {
        this("", 0, false);
    }

    public KeyHandler(String secondaryIp, int secondaryPort, boolean connectSecondary) {
        this.secondaryIp = secondaryIp != null ? secondaryIp : "";
        this.secondaryPort = secondaryPort;
        this.connectSecondary = connectSecondary;
    }

    public void sendKey(GameSession session) {
        if (session == null || session.isKeySent()) {
            return;
        }
        byte[] encodedKey = session.sessionKey().encodeForHandshake();
        try (Message msg = new Message(SessionKey.HANDSHAKE_CMD)) {
            msg.writer().writeByte(encodedKey.length);
            msg.writer().write(encodedKey);
            msg.writer().writeUTF(secondaryIp);
            msg.writer().writeInt(secondaryPort);
            msg.writer().writeByte(connectSecondary ? 1 : 0);
            session.sendHandshakeNow(msg);
            session.markKeySent();
        } catch (IOException e) {
            LOG.warn("Failed to send handshake key to session={}", session.id(), e);
            session.disconnect();
        }
    }
}
