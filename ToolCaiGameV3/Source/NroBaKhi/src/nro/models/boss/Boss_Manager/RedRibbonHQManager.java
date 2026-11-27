package nro.models.boss.Boss_Manager;

public class RedRibbonHQManager extends BossManager {

    private static final class Holder {
        private static final RedRibbonHQManager INSTANCE = new RedRibbonHQManager();
    }

    public static RedRibbonHQManager gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        runManagedLoop(150);
    }
}
