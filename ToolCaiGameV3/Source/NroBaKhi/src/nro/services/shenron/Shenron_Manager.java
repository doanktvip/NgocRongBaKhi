package nro.services.shenron;

import nro.services.shenron.Shenron_Event;
import nro.utils.Functions;
import nro.utils.Util;
import java.util.ArrayList;
import java.util.List;
import nro.server.Maintenance;
import nro.server.Maintenance;

/**
 *
 * @author By Mr Blue
 * 
 */

public class Shenron_Manager implements Runnable {

    private long lastUpdate;
    private static final List<Shenron_Event> list = new ArrayList<>();

    private Shenron_Manager() {
    }

    private static class Holder {
        private static final Shenron_Manager INSTANCE = new Shenron_Manager();
    }

    public static Shenron_Manager gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        while (!Maintenance.isRunning) {
            try {
                long start = System.currentTimeMillis();
                update();
                long timeUpdate = System.currentTimeMillis() - start;
                Functions.sleep(Math.max(1000 - timeUpdate, 10));
            } catch (Exception ex) {
            }
        }
    }

    public void update() {
        if (Util.canDoWithTime(lastUpdate, 1000)) {
            lastUpdate = System.currentTimeMillis();
            List<Shenron_Event> listCopy = new ArrayList<>(list);

            for (Shenron_Event se : listCopy) {
                try {
                    se.update();
                } catch (Exception e) {
                    e.printStackTrace();
                }
            }
            listCopy.clear();
        }
    }

    public void add(Shenron_Event se) {
        list.add(se);
    }

    public void remove(Shenron_Event se) {
        list.remove(se);
    }

}
