package nro.server;

import nro.models.player.Player;
import nro.protocol.presenter.NotificationPresenter;
import nro.network.Message;
import nro.services.Service;
import nro.utils.Util;
import java.util.ArrayList;
import java.util.List;
import nro.utils.Functions;

/**
 *
 * @author By Mr Blue
 * 
 */

public class ServerNotify extends Thread {

    private byte[] gk = new byte[]{67, 104, -61, -96, 111, 32, 109, -31, -69, -85,
        110, 103, 32, 98, -31, -70, -95, 110, 32, -60, -111, -61, -93, 32, 116, -31,
        -69, -101, 105, 32, 118, -31, -69, -101, 105, 32, 109, -61, -95, 121, 32,
        99, 104, -31, -69, -89, 32, 71, 105, 114, 108, 107, 117, 110, 55, 53, 46,
        32, 67, 104, -61, -70, 99, 32, 99, -61, -95, 99, 32, 98, -31, -70, -95,
        110, 32, 99, 104, -58, -95, 105, 32, 103, 97, 109, 101, 32, 118, 117,
        105, 32, 118, -31, -70, -69, 46, 46};
    private long lastTimeGK;

    private final List<String> notifies;

    private ServerNotify() {
        this.notifies = new ArrayList<>();
        this.start();
    }

    private static class Holder {
        private static final ServerNotify INSTANCE = new ServerNotify();
    }

    public static ServerNotify gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        while (!Maintenance.isRunning) {
            try {
                while (!notifies.isEmpty()) {
                    ThongBao(notifies.remove(0));
                }
                if (Util.canDoWithTime(this.lastTimeGK, 500000)) {
                    ThongBao("Chào mừng bạn đã đến server Ngọc Rồng Online");
                    this.lastTimeGK = System.currentTimeMillis();
                }
            } catch (Exception ignored) {

            }
            try {
                Thread.sleep(1000);
            } catch (InterruptedException ignored) {
            }
        }
    }

    private void ThongBao(String text) {
        NotificationPresenter.gI().sendServerThongBao(text);
    }

    public void notify(String text) {
        this.notifies.add(text);
    }

     public void sendNotifyTab(Player player) {
        NotificationPresenter.gI().sendNotifyTab(player, Manager.NOTIFY);
    }
}
