package nro.network;

import java.io.EOFException;
import java.net.Socket;
import java.net.SocketException;
import java.nio.channels.ClosedChannelException;
import java.io.DataInputStream;
import java.io.IOException;
import nro.interfaces.IMessageHandler;
import nro.interfaces.IMessageSendCollect;
import nro.interfaces.ISession;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

public final class Collector
        implements Runnable {

    private static final Logger log = LoggerFactory.getLogger(Collector.class);

    private ISession session;
    private DataInputStream dis;
    private IMessageSendCollect collect;
    private IMessageHandler messageHandler;

    public Collector(ISession session, Socket socket) {
        this.session = session;
        this.setSocket(socket);
    }

    public Collector setSocket(Socket socket) {
        try {
            this.dis = new DataInputStream(socket.getInputStream());
        } catch (IOException iOException) {
            log.warn("Khong the lay InputStream tu socket {}", session != null ? session.getIP() : "unknown", iOException);
        }
        return this;
    }

    @Override
    public void run() {
        try {
            while (this.session != null && this.session.isConnected()) {
                Message msg = this.collect.readMessage(this.session, this.dis);
                if (msg.command == -27) {
                    this.session.sendKey();
                } else {
                    try {
                        this.messageHandler.onMessage(this.session, msg);
                    } catch (Throwable t) {
                        log.error("Loi onMessage cmd: {}", msg.command, t);
                    }
                }
                msg.cleanup();
            }
        } catch (EOFException | SocketException | ClosedChannelException ignored) {
            // Ngắt kết nối bình thường từ client (tắt game, đóng kết nối)
        } catch (Exception exception) {
            log.error("Loi Collector IP: {}", this.session != null ? this.session.getIP() : "unknown", exception);
        }
        try {
            Network.gI().getAcceptHandler().sessionDisconnect(this.session);
        } catch (Exception exception) {
            log.warn("Loi sessionDisconnect trong Collector cho IP {}", this.session != null ? this.session.getIP() : "unknown", exception);
        }
        if (this.session != null) {
            this.session.disconnect();
        }
    }

    public void setCollect(IMessageSendCollect collect) {
        this.collect = collect;
    }

    public void setMessageHandler(IMessageHandler handler) {
        this.messageHandler = handler;
    }

    public void close() {
        if (this.dis != null) {
            try {
                this.dis.close();
            } catch (IOException iOException) {
                log.debug("Loi dong DataInputStream cua Collector", iOException);
            }
        }
    }

    public void dispose() {
        this.session = null;
        this.dis = null;
        this.collect = null;
    }
}
