package nro.models.boss.Boss_Manager;

public class TrungThuEventManager extends BossManager {

    private static final class Holder {
        private static final TrungThuEventManager INSTANCE = new TrungThuEventManager();
    }

    public static TrungThuEventManager gI() {
        return Holder.INSTANCE;
    }
}
