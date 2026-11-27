package nro.repositories;

import java.util.Map;
import java.util.concurrent.CompletableFuture;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.TimeUnit;
import nro.models.player.Player;
import nro.shared.concurrency.GameScheduler;
import nro.utils.Logger;

/**
 * Hàng đợi lưu trữ nhân vật bất đồng bộ (Asynchronous Player Save Queue).
 * Tách biệt I/O ghi CSDL ra khỏi khối synchronized của Client.remove(player),
 * có cơ chế flush an toàn chống race condition khi tái đăng nhập nhanh.
 */
public final class PlayerSaveQueue {

    private static final PlayerSaveQueue INSTANCE = new PlayerSaveQueue();
    private final Map<Long, CompletableFuture<Void>> pendingSaves = new ConcurrentHashMap<>();

    private PlayerSaveQueue() {
    }

    public static PlayerSaveQueue gI() {
        return INSTANCE;
    }

    /**
     * Đưa nhân vật vào hàng đợi lưu trữ bất đồng bộ.
     */
    public void enqueue(Player player) {
        if (player == null) {
            return;
        }
        long playerId = player.id;
        CompletableFuture<Void> future = new CompletableFuture<>();
        pendingSaves.put(playerId, future);

        GameScheduler.gI().execute(() -> {
            try {
                PlayerRepository.updatePlayer(player);
            } catch (Exception e) {
                Logger.logException(PlayerSaveQueue.class, e, "Lỗi async save player id=" + playerId);
            } finally {
                future.complete(null);
                pendingSaves.remove(playerId);
            }
        });
    }

    /**
     * Đồng bộ chờ lưu xong nhân vật cụ thể (chống race condition khi vừa logout xong tái login ngay).
     */
    public void flush(long playerId) {
        CompletableFuture<Void> future = pendingSaves.get(playerId);
        if (future != null) {
            try {
                future.get(3, TimeUnit.SECONDS);
            } catch (Exception e) {
                Logger.warning("Timeout cho flush player id=" + playerId);
            }
        }
    }

    /**
     * Đồng bộ chờ lưu xong toàn bộ nhân vật đang chờ (gọi khi bảo trì hoặc tắt server).
     */
    public void flushAll() {
        if (pendingSaves.isEmpty()) {
            return;
        }
        try {
            CompletableFuture.allOf(pendingSaves.values().toArray(new CompletableFuture[0]))
                    .get(10, TimeUnit.SECONDS);
        } catch (Exception e) {
            Logger.warning("Timeout cho flushAll PlayerSaveQueue.");
        }
    }
}
