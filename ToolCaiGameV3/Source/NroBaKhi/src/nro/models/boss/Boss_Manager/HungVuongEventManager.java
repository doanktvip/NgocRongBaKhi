package nro.models.boss.Boss_Manager;

public class HungVuongEventManager extends BossManager {

    private static final class Holder {
        private static final HungVuongEventManager INSTANCE = new HungVuongEventManager();
    }

    public static HungVuongEventManager gI() {
        return Holder.INSTANCE;
    }
}
