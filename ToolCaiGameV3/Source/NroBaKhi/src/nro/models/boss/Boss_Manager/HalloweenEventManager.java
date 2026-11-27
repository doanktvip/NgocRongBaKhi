package nro.models.boss.Boss_Manager;

public class HalloweenEventManager extends BossManager {

    private static final class Holder {
        private static final HalloweenEventManager INSTANCE = new HalloweenEventManager();
    }

    public static HalloweenEventManager gI() {
        return Holder.INSTANCE;
    }
}
