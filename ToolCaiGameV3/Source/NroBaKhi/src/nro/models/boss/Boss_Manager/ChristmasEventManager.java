package nro.models.boss.Boss_Manager;

public class ChristmasEventManager extends BossManager {

    private static final class Holder {
        private static final ChristmasEventManager INSTANCE = new ChristmasEventManager();
    }

    public static ChristmasEventManager gI() {
        return Holder.INSTANCE;
    }
}
