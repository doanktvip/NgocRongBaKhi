package nro.shared.concurrency;

import java.util.concurrent.Callable;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.Future;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.ScheduledFuture;
import java.util.concurrent.ThreadFactory;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicInteger;
import nro.utils.Logger;

/**
 * Bộ lập lịch và điều phối luồng tập trung cho toàn bộ Server (GameScheduler).
 * Quản lý vòng đời ExecutorService và ScheduledExecutorService, thay thế việc tạo new Thread rải rác.
 * Hỗ trợ Graceful Shutdown và tự động bọc try-catch chống sập luồng lặp.
 * 
 * @author By Antigravity (Modular Monolith Blueprint - Phase 0)
 */
public final class GameScheduler {
    private static final GameScheduler INSTANCE = new GameScheduler();

    private final ScheduledExecutorService scheduler;
    private final ExecutorService asyncWorkerPool;
    private final ExecutorService dbExecutor;
    private volatile boolean isShutdown = false;

    private GameScheduler() {
        // Scheduled pool có tên định danh rõ ràng
        this.scheduler = Executors.newScheduledThreadPool(
                Runtime.getRuntime().availableProcessors() * 2,
                new NamedThreadFactory("GameScheduler-Worker")
        );

        // Async worker pool dùng Virtual Threads (Java 21) thực thụ cho các tác vụ nhẹ
        this.asyncWorkerPool = Executors.newThreadPerTaskExecutor(
                Thread.ofVirtual().name("GameScheduler-Virtual-", 1).factory()
        );

        // Bounded pool cho DB I/O để không làm cạn HikariCP connection pool (max 20)
        this.dbExecutor = Executors.newFixedThreadPool(
                10,
                new NamedThreadFactory("GameScheduler-DB")
        );
        Logger.info("GameScheduler khoi tao thanh cong voi Virtual Thread Executor va Bounded DB Pool.");
    }

    public static GameScheduler gI() {
        return INSTANCE;
    }

    /**
     * Lập lịch tác vụ lặp lại với chu kỳ cố định (Fixed Rate)
     */
    public ScheduledFuture<?> scheduleAtFixedRate(Runnable task, long initialDelay, long period, TimeUnit unit) {
        if (isShutdown) {
            Logger.warningln("Tu choi schedule task vi GameScheduler dang shutdown.");
            return null;
        }
        return scheduler.scheduleAtFixedRate(wrapSafe(task), initialDelay, period, unit);
    }

    /**
     * Lập lịch tác vụ lặp lại sau khi tác vụ trước hoàn thành một khoảng delay (Fixed Delay)
     */
    public ScheduledFuture<?> scheduleWithFixedDelay(Runnable task, long initialDelay, long delay, TimeUnit unit) {
        if (isShutdown) {
            Logger.warningln("Tu choi schedule task vi GameScheduler dang shutdown.");
            return null;
        }
        return scheduler.scheduleWithFixedDelay(wrapSafe(task), initialDelay, delay, unit);
    }

    /**
     * Lập lịch chạy 1 lần sau một khoảng thời gian
     */
    public ScheduledFuture<?> schedule(Runnable task, long delay, TimeUnit unit) {
        if (isShutdown) {
            Logger.warningln("Tu choi schedule task vi GameScheduler dang shutdown.");
            return null;
        }
        return scheduler.schedule(wrapSafe(task), delay, unit);
    }

    /**
     * Đẩy tác vụ bất đồng bộ vào Virtual Thread Pool
     */
    public void execute(Runnable task) {
        if (isShutdown) {
            Logger.warningln("Tu choi execute task vi GameScheduler dang shutdown.");
            return;
        }
        asyncWorkerPool.execute(wrapSafe(task));
    }

    /**
     * Đẩy tác vụ DB I/O bất đồng bộ vào Bounded DB Pool để bảo vệ HikariCP
     */
    public void executeDb(Runnable task) {
        if (isShutdown) {
            Logger.warningln("Tu choi executeDb task vi GameScheduler dang shutdown.");
            return;
        }
        dbExecutor.execute(wrapSafe(task));
    }

    /**
     * Đẩy tác vụ có trả về kết quả vào Worker Pool
     */
    public <T> Future<T> submit(Callable<T> task) {
        if (isShutdown) {
            Logger.warningln("Tu choi submit task vi GameScheduler dang shutdown.");
            return null;
        }
        return asyncWorkerPool.submit(() -> {
            try {
                return task.call();
            } catch (Throwable t) {
                Logger.logException(GameScheduler.class, t, "Loi ngoai le trong GameScheduler callable task:");
                throw t;
            }
        });
    }

    /**
     * Đóng an toàn toàn bộ luồng hệ thống (Graceful Shutdown)
     */
    public synchronized void shutdown() {
        if (isShutdown) {
            return;
        }
        isShutdown = true;
        Logger.info("Dang tat GameScheduler...");
        scheduler.shutdown();
        asyncWorkerPool.shutdown();
        dbExecutor.shutdown();
        try {
            if (!scheduler.awaitTermination(5, TimeUnit.SECONDS)) {
                scheduler.shutdownNow();
            }
            if (!asyncWorkerPool.awaitTermination(5, TimeUnit.SECONDS)) {
                asyncWorkerPool.shutdownNow();
            }
            if (!dbExecutor.awaitTermination(10, TimeUnit.SECONDS)) {
                dbExecutor.shutdownNow();
            }
            Logger.info("GameScheduler da tat hoan toan.");
        } catch (InterruptedException e) {
            scheduler.shutdownNow();
            asyncWorkerPool.shutdownNow();
            dbExecutor.shutdownNow();
            Thread.currentThread().interrupt();
        }
    }

    /**
     * Bọc Runnable chống văng exception làm chết nhịp Schedule
     */
    private Runnable wrapSafe(Runnable runnable) {
        return () -> {
            try {
                runnable.run();
            } catch (Throwable t) {
                Logger.logException(GameScheduler.class, t, "Loi khong duoc bat trong GameScheduler task:");
            }
        };
    }

    /**
     * Factory đặt tên luồng có thứ tự để dễ profiling và debug
     */
    private static class NamedThreadFactory implements ThreadFactory {
        private final String prefix;
        private final AtomicInteger threadNumber = new AtomicInteger(1);

        public NamedThreadFactory(String prefix) {
            this.prefix = prefix;
        }

        @Override
        public Thread newThread(Runnable r) {
            Thread t = new Thread(r, prefix + "-" + threadNumber.getAndIncrement());
            if (t.isDaemon()) {
                t.setDaemon(false);
            }
            if (t.getPriority() != Thread.NORM_PRIORITY) {
                t.setPriority(Thread.NORM_PRIORITY);
            }
            return t;
        }
    }
}
