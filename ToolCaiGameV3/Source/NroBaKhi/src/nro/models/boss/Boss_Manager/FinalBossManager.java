package nro.models.boss.Boss_Manager;

public class FinalBossManager extends BossManager {

    private static final class Holder {
        private static final FinalBossManager INSTANCE = new FinalBossManager();
    }

    public static FinalBossManager gI() {
        return Holder.INSTANCE;
    }
}
