package nro.models.boss.Boss_Manager;

public class YardartManager extends BossManager {

    private static final class Holder {
        private static final YardartManager INSTANCE = new YardartManager();
    }

    public static YardartManager gI() {
        return Holder.INSTANCE;
    }
}
