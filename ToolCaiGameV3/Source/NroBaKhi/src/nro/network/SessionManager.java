package nro.network;

import java.util.List;
import java.util.concurrent.CopyOnWriteArrayList;
import java.util.concurrent.TimeUnit;
import nro.interfaces.ISession;
import nro.shared.concurrency.GameScheduler;

public class SessionManager {

    private final List<ISession> sessions = new CopyOnWriteArrayList<>();

    private SessionManager() {
    }

    private static final class Holder {
        private static final SessionManager INSTANCE = new SessionManager();
    }

    public static SessionManager gI() {
        return Holder.INSTANCE;
    }

    public void putSession(ISession session) {
        sessions.add(session);
    }

    public void removeSession(ISession session) {
        sessions.remove(session);
    }

    public List<ISession> getSessions() {
        return sessions;
    }

    public void cleanupSessions() {
        for (ISession session : sessions) {
            if (!session.isConnected()) {
                sessions.remove(session);
                session.dispose();
            }
        }
    }

    public void startCleanupThread() {
        GameScheduler.gI().scheduleWithFixedDelay(this::cleanupSessions, 10, 10, TimeUnit.SECONDS);
    }

    public ISession findByID(long id) throws Exception {
        for (ISession session : sessions) {
            if (session.getID() == id) {
                return session;
            }
        }
        throw new Exception("Session " + id + " does not exist");
    }

    public int getNumSession() {
        return sessions.size();
    }
}
