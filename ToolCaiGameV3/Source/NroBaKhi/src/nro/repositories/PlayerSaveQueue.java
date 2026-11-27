package nro.repositories;

import java.util.Map;
import java.util.concurrent.CompletableFuture;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.TimeUnit;
import nro.models.player.Player;
import nro.shared.concurrency.GameScheduler;
import nro.utils.Logger;

/**
 * Asynchronous player save queue backed by immutable PlayerSaveSnapshot
 * and bounded DB I/O pool, keyed by accountId for accurate login-flush synchronization.
 */
public final class PlayerSaveQueue {

    private static final PlayerSaveQueue INSTANCE = new PlayerSaveQueue();
    private final Map<Integer, CompletableFuture<Void>> pendingSaves = new ConcurrentHashMap<>();

    private PlayerSaveQueue() {
    }

    public static PlayerSaveQueue gI() {
        return INSTANCE;
    }

    /**
     * Captures an immutable snapshot synchronously before Player.dispose(),
     * then dispatches the DB write to the bounded DB pool.
     */
    public void enqueue(int accountId, Player player) {
        if (player == null) {
            return;
        }
        PlayerSaveSnapshot snapshot = PlayerRepository.captureSnapshot(accountId, player);
        if (snapshot == null) {
            return;
        }
        CompletableFuture<Void> prev = pendingSaves.get(accountId);
        CompletableFuture<Void> future = new CompletableFuture<>();
        pendingSaves.put(accountId, future);

        GameScheduler.gI().executeDb(() -> {
            try {
                if (prev != null && !prev.isDone()) {
                    try {
                        prev.get(5, TimeUnit.SECONDS);
                    } catch (Exception ignored) {
                        Logger.warning("Timeout or error waiting for prev save on accountId=" + accountId + ": " + ignored.getMessage());
                    }
                }
                PlayerRepository.saveSnapshot(snapshot);
            } catch (Exception e) {
                Logger.logException(PlayerSaveQueue.class, e, "Lỗi async save accountId=" + accountId);
            } finally {
                future.complete(null);
                pendingSaves.remove(accountId, future);
            }
        });
    }

    public void enqueue(Player player) {
        if (player == null) {
            return;
        }
        int accountId = (player.getSession() != null) ? player.getSession().userId : (int) player.id;
        enqueue(accountId, player);
    }

    /**
     * Blocks until any pending async save for this accountId finishes writing to MySQL.
     */
    public void flush(int accountId) {
        CompletableFuture<Void> future = pendingSaves.get(accountId);
        if (future != null) {
            try {
                future.get(5, TimeUnit.SECONDS);
            } catch (Exception e) {
                Logger.warning("Timeout cho flush accountId=" + accountId);
            }
        }
    }

    /**
     * Flushes all pending saves before server shutdown/maintenance.
     */
    public void flushAll() {
        if (pendingSaves.isEmpty()) {
            return;
        }
        try {
            CompletableFuture.allOf(pendingSaves.values().toArray(new CompletableFuture[0]))
                    .get(15, TimeUnit.SECONDS);
        } catch (Exception e) {
            Logger.warning("Timeout cho flushAll PlayerSaveQueue.");
        }
    }
}
