package nro.models.bot;

import java.util.ArrayList;
import java.util.List;
import nro.server.ServerManager;

public class BotManager implements Runnable {

    public List<Bot> bot = new ArrayList<>();

    private BotManager() {
    }

    private static class Holder {
        private static final BotManager INSTANCE = new BotManager();
    }

    public static BotManager gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        while (ServerManager.isRunning) {
            try {
                long st = System.currentTimeMillis();

                for (Bot bot : new ArrayList<>(this.bot)) {
                    if (bot != null) {
                        bot.update();
                    }
                }

                long timeLeft = 150 - (System.currentTimeMillis() - st);
                if (timeLeft > 0) {
                    Thread.sleep(timeLeft);
                }
            } catch (Exception e) {
                e.printStackTrace();
            }
        }
    }

}
