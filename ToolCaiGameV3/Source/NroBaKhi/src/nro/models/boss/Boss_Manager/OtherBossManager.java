package nro.models.boss.Boss_Manager;

public class OtherBossManager extends BossManager {

    private static final class Holder {
        private static final OtherBossManager INSTANCE = new OtherBossManager();
    }

    public static OtherBossManager gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        runManagedLoop(150);
    }
}
