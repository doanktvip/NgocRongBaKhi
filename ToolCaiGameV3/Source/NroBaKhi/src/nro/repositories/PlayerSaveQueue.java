package nro.repositories;

import java.util.Map;
import java.util.concurrent.CompletableFuture;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.TimeUnit;
import nro.models.player.Player;
import nro.shared.concurrency.GameScheduler;
import nro.utils.Logger;

/**
 * Hàng đợi lưu nhân vật bất đồng bộ dựa trên PlayerSaveSnapshot bất biến.
 * Đảm bảo thứ tự ghi DB tuần tự tuyệt đối theo từng accountId (chống stale write)
 * và không phụ thuộc vào MySession.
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
     * Chụp snapshot đồng bộ trên RAM trước khi Player.dispose(),
     * sau đó xếp hàng tuần tự theo accountId để ghi DB trên bounded DB pool.
     */
    public void enqueue(int accountId, Player player) {
        if (accountId <= 0 || player == null) {
            return;
        }
        PlayerSaveSnapshot snapshot = PlayerRepository.captureSnapshot(accountId, player);
        if (snapshot == null) {
            return;
        }

        CompletableFuture<Void> future = new CompletableFuture<>();
        @SuppressWarnings("unchecked")
        CompletableFuture<Void>[] prevHolder = new CompletableFuture[1];

        pendingSaves.compute(accountId, (id, existing) -> {
            prevHolder[0] = existing;
            return future;
        });

        CompletableFuture<Void> prev = prevHolder[0];
        GameScheduler.gI().executeDb(() -> {
            try {
                if (prev != null && !prev.isDone()) {
                    try {
                        prev.get(5, TimeUnit.SECONDS);
                    } catch (InterruptedException ie) {
                        Thread.currentThread().interrupt();
                        Logger.warningln("Bi ngat khi cho prev save accountId=" + accountId);
                    } catch (Exception ex) {
                        Logger.warningln("Timeout hoac loi cho prev save accountId=" + accountId + ": " + ex.getMessage());
                    }
                }
                PlayerRepository.saveSnapshot(snapshot);
            } catch (Throwable t) {
                Logger.logException(PlayerSaveQueue.class, t, "Loi async save accountId=" + accountId);
            } finally {
                future.complete(null);
                pendingSaves.remove(accountId, future);
            }
        });
    }

    /**
     * Chờ mọi tác vụ async save đang chờ của accountId ghi xong xuống MySQL.
     */
    public void flush(int accountId) {
        if (accountId <= 0) {
            return;
        }
        CompletableFuture<Void> future = pendingSaves.get(accountId);
        if (future != null) {
            try {
                future.get(5, TimeUnit.SECONDS);
            } catch (InterruptedException ie) {
                Thread.currentThread().interrupt();
                Logger.warningln("Bi ngat khi flush accountId=" + accountId);
            } catch (Exception e) {
                Logger.warningln("Timeout cho flush accountId=" + accountId + ": " + e.getMessage());
            }
        }
    }

    /**
     * Chờ toàn bộ hàng đợi ghi xong trước khi đóng server / bảo trì.
     */
    public void flushAll() {
        if (pendingSaves.isEmpty()) {
            return;
        }
        try {
            CompletableFuture.allOf(pendingSaves.values().toArray(new CompletableFuture[0]))
                    .get(15, TimeUnit.SECONDS);
        } catch (InterruptedException ie) {
            Thread.currentThread().interrupt();
            Logger.warningln("Bi ngat khi flushAll PlayerSaveQueue.");
        } catch (Exception e) {
            Logger.warningln("Timeout cho flushAll PlayerSaveQueue: " + e.getMessage());
        }
    }
}