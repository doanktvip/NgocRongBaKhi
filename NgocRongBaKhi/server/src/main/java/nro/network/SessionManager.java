package nro.network;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.util.Collection;
import java.util.Collections;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.ConcurrentMap;
import java.util.concurrent.atomic.AtomicInteger;

/**
 * Quản lý tập GameSession đang kết nối thread-safe, thực thi giới hạn maxPerIp và maxPlayers.
 */
public final class SessionManager {

    private static final Logger LOG = LoggerFactory.getLogger(SessionManager.class);

    private final int maxPerIp;
    private final int maxPlayers;
    private final ConcurrentMap<Long, GameSession> sessions = new ConcurrentHashMap<>();
    private final ConcurrentMap<String, AtomicInteger> ipCounts = new ConcurrentHashMap<>();
    private final Object admissionLock = new Object();

    public SessionManager(int maxPerIp, int maxPlayers) {
        if (maxPerIp <= 0 || maxPlayers <= 0) {
            throw new IllegalArgumentException("maxPerIp and maxPlayers must be > 0");
        }
        this.maxPerIp = maxPerIp;
        this.maxPlayers = maxPlayers;
    }

    public boolean tryRegister(GameSession session) {
        if (session == null) {
            return false;
        }
        synchronized (admissionLock) {
            if (sessions.size() >= maxPlayers) {
                LOG.warn("Rejected session={} ({}): server maxPlayers={} reached",
                        session.id(), session.remoteIp(), maxPlayers);
                return false;
            }
            String ip = session.remoteIp();
            AtomicInteger counter = ipCounts.computeIfAbsent(ip, k -> new AtomicInteger(0));
            if (counter.get() >= maxPerIp) {
                LOG.warn("Rejected session={} ({}): maxPerIp={} reached",
                        session.id(), ip, maxPerIp);
                return false;
            }
            if (sessions.putIfAbsent(session.id(), session) != null) {
                return false;
            }
            counter.incrementAndGet();
            return true;
        }
    }

    public void unregister(GameSession session) {
        if (session == null) {
            return;
        }
        synchronized (admissionLock) {
            GameSession removed = sessions.remove(session.id());
            if (removed == null) {
                return;
            }
            String ip = removed.remoteIp();
            AtomicInteger counter = ipCounts.get(ip);
            if (counter != null && counter.decrementAndGet() <= 0) {
                ipCounts.remove(ip, counter);
            }
        }
    }

    public int activeCount() {
        return sessions.size();
    }

    public int countForIp(String ip) {
        AtomicInteger counter = ipCounts.get(ip);
        return counter != null ? counter.get() : 0;
    }

    public Collection<GameSession> snapshot() {
        return Collections.unmodifiableCollection(sessions.values());
    }

    public void closeAll() {
        for (GameSession session : sessions.values()) {
            session.disconnect();
        }
    }
}
