package nro.network;

import java.net.Socket;
import nro.interfaces.ISession;

public class SessionFactory {

    private SessionFactory() {
    }

    private static final class Holder {
        private static final SessionFactory INSTANCE = new SessionFactory();
    }

    public static SessionFactory gI() {
        return Holder.INSTANCE;
    }

    public ISession cloneSession(Class clazz, Socket socket) throws Exception {
        return (ISession) clazz.getConstructor(Socket.class).newInstance(socket);
    }
}
