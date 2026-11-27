package nro.models.boss.Boss_Manager;

public class TreasureUnderSeaManager extends BossManager {

    private static final class Holder {
        private static final TreasureUnderSeaManager INSTANCE = new TreasureUnderSeaManager();
    }

    public static TreasureUnderSeaManager gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        runManagedLoop(150);
    }
}
