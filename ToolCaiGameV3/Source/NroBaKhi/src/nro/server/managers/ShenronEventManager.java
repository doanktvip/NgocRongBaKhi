package nro.server.managers;

import nro.utils.Functions;
import nro.utils.Util;
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import nro.server.Maintenance;
import nro.utils.Logger;

public class ShenronEventManager implements Runnable {

    private long lastUpdate;
    private static final List<ShenronEvent> list = new ArrayList<>();
    private boolean isRunning;
    private final ExecutorService executor = Executors.newSingleThreadExecutor();

    private static final class Holder {
        private static final ShenronEventManager INSTANCE = new ShenronEventManager();
    }

    public static ShenronEventManager gI() {
        return Holder.INSTANCE;
    }

    private ShenronEventManager() {
        isRunning = true;
        executor.submit(this);
    }

    @Override
    public void run() {
        while (isRunning && !Maintenance.isRunning) {
            try {
                long start = System.currentTimeMillis();
                update();
                long timeUpdate = System.currentTimeMillis() - start;
                Functions.sleep(Math.max(1000 - timeUpdate, 10));
            } catch (Exception ex) {
                Logger.logException(ShenronEventManager.class, ex);
            }
        }
    }

    public void update() {
        if (Util.canDoWithTime(lastUpdate, 1000)) {
            lastUpdate = System.currentTimeMillis();
            List<ShenronEvent> listCopy = new ArrayList<>(list);
            for (ShenronEvent se : listCopy) {
                try {
                    se.update();
                } catch (Exception e) {
                    Logger.logException(ShenronEventManager.class, e);
                }
            }
            listCopy.clear();
        }
    }

    public void add(ShenronEvent se) {
        list.add(se);
    }

    public void remove(ShenronEvent se) {
        list.remove(se);
    }

    public void stop() {
        isRunning = false;
        executor.shutdownNow();
    }
}
