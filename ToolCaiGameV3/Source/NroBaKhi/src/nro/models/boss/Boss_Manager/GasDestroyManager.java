package nro.models.boss.Boss_Manager;

public class GasDestroyManager extends BossManager {

    private static final class Holder {
        private static final GasDestroyManager INSTANCE = new GasDestroyManager();
    }

    public static GasDestroyManager gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        runManagedLoop(150);
    }
}
