package nro.models.boss.Boss_Manager;

public class SnakeWayManager extends BossManager {

    private static final class Holder {
        private static final SnakeWayManager INSTANCE = new SnakeWayManager();
    }

    public static SnakeWayManager gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        runManagedLoop(150);
    }
}
