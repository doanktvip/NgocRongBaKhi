package nro.shared.concurrency;

import java.util.concurrent.locks.ReentrantLock;
import java.util.function.Supplier;
import nro.models.map.Zone;

/**
 * Strict Lock Ordering (NEVER reverse to prevent deadlocks):
 *   accountLock -> playerLock -> zoneLock
 */
public final class PlayerLockManager {

    private static final int STRIPE_COUNT = 1024;
    private static final int STRIPE_MASK = STRIPE_COUNT - 1;

    private static final PlayerLockManager INSTANCE = new PlayerLockManager();

    private final ReentrantLock[] playerLocks = new ReentrantLock[STRIPE_COUNT];
    private final ReentrantLock[] accountLocks = new ReentrantLock[STRIPE_COUNT];
    private final ReentrantLock[] zoneLocks = new ReentrantLock[STRIPE_COUNT];

    private PlayerLockManager() {
        for (int i = 0; i < STRIPE_COUNT; i++) {
            playerLocks[i] = new ReentrantLock();
            accountLocks[i] = new ReentrantLock();
            zoneLocks[i] = new ReentrantLock();
        }
    }

    public static PlayerLockManager gI() {
        return INSTANCE;
    }

    private static int stripeIndex(long id) {
        return (int) ((id ^ (id >>> 32)) & STRIPE_MASK);
    }

    public void withPlayerLock(long playerId, Runnable action) {
        ReentrantLock lock = playerLocks[stripeIndex(playerId)];
        lock.lock();
        try {
            action.run();
        } finally {
            lock.unlock();
        }
    }

    public <T> T withPlayerLock(long playerId, Supplier<T> action) {
        ReentrantLock lock = playerLocks[stripeIndex(playerId)];
        lock.lock();
        try {
            return action.get();
        } finally {
            lock.unlock();
        }
    }

    public void withOrderedPlayerLocks(long id1, long id2, Runnable action) {
        int idx1 = stripeIndex(id1);
        int idx2 = stripeIndex(id2);
        withOrderedStripes(playerLocks, idx1, idx2, action);
    }

    public <T> T withAccountLock(int accountId, Supplier<T> action) {
        ReentrantLock lock = accountLocks[stripeIndex(accountId)];
        lock.lock();
        try {
            return action.get();
        } finally {
            lock.unlock();
        }
    }

    public void withAccountLock(int accountId, Runnable action) {
        ReentrantLock lock = accountLocks[stripeIndex(accountId)];
        lock.lock();
        try {
            action.run();
        } finally {
            lock.unlock();
        }
    }

    public void withOrderedZoneLocks(Zone z1, Zone z2, Runnable action) {
        if (z1 == null && z2 == null) {
            action.run();
            return;
        }
        if (z1 == null) {
            withSingleStripe(zoneLocks, stripeIndex(System.identityHashCode(z2)), action);
            return;
        }
        if (z2 == null || z1 == z2) {
            withSingleStripe(zoneLocks, stripeIndex(System.identityHashCode(z1)), action);
            return;
        }
        int idx1 = stripeIndex(System.identityHashCode(z1));
        int idx2 = stripeIndex(System.identityHashCode(z2));
        withOrderedStripes(zoneLocks, idx1, idx2, action);
    }

    private static void withSingleStripe(ReentrantLock[] table, int idx, Runnable action) {
        ReentrantLock lock = table[idx];
        lock.lock();
        try {
            action.run();
        } finally {
            lock.unlock();
        }
    }

    private static void withOrderedStripes(ReentrantLock[] table, int idx1, int idx2, Runnable action) {
        if (idx1 == idx2) {
            withSingleStripe(table, idx1, action);
            return;
        }
        int first = Math.min(idx1, idx2);
        int second = Math.max(idx1, idx2);
        ReentrantLock lock1 = table[first];
        ReentrantLock lock2 = table[second];
        lock1.lock();
        try {
            lock2.lock();
            try {
                action.run();
            } finally {
                lock2.unlock();
            }
        } finally {
            lock1.unlock();
        }
    }
}
