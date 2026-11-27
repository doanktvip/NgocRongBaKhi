package nro.models.boss.Boss_Manager;

public class LunarNewYearEventManager extends BossManager {

    private static final class Holder {
        private static final LunarNewYearEventManager INSTANCE = new LunarNewYearEventManager();
    }

    public static LunarNewYearEventManager gI() {
        return Holder.INSTANCE;
    }
}
