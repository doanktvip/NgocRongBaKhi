package nro.systems.matches.giai_dau;
import java.util.ArrayList;

import nro.systems.matches.dai_hoi_vo_thuat.The23rdMartialArtCongress;
import nro.utils.Functions;
import nro.utils.Util;
import java.util.List;
import lombok.NonNull;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.server.Maintenance;

public class The23rdMartialArtCongressManager implements Runnable {

    private long lastUpdate;
    private static final List<The23rdMartialArtCongress> list = new ArrayList<>();

    private static final class Holder {
        private static final The23rdMartialArtCongressManager INSTANCE = new The23rdMartialArtCongressManager();
    }

    public static The23rdMartialArtCongressManager gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        while (!Maintenance.isRunning) {
            try {
                long start = System.currentTimeMillis();
                update();
                Functions.sleep(Math.max(1000 - (System.currentTimeMillis() - start), 10));
            } catch (Exception e) {
                e.printStackTrace();
            }
        }
    }

    public void update() {
        if (Util.canDoWithTime(lastUpdate, 1000)) {
            lastUpdate = System.currentTimeMillis();
            for (int i = list.size() - 1; i >= 0; i--) {
                if (i < list.size()) {
                    list.get(i).update();
                }
            }
        }
    }

    public void add(The23rdMartialArtCongress mc) {
        list.add(mc);
    }

    public void remove(The23rdMartialArtCongress mc) {
        list.remove(mc);
    }

    public The23rdMartialArtCongress getMC(@NonNull Zone zone) {
        for (The23rdMartialArtCongress mc : list) {
            if (mc.getZone().equals(zone)) {
                return mc;
            }
        }
        return null;
    }

    public boolean plCheck(Player player) {
        for (The23rdMartialArtCongress mc : list) {
            if (mc.getPlayer().id == player.id) {
                return true;
            }
        }
        return false;
    }
}
