package nro.models.boss.Boss_Manager;

public class BrolyManager extends BossManager {

    private static final class Holder {
        private static final BrolyManager INSTANCE = new BrolyManager();
    }

    public static BrolyManager gI() {
        return Holder.INSTANCE;
    }
}
