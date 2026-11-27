package nro.models.boss.Boss_Manager;

public class SkillSummonedManager extends BossManager {

    private static final class Holder {
        private static final SkillSummonedManager INSTANCE = new SkillSummonedManager();
    }

    public static SkillSummonedManager gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void run() {
        runManagedLoop(150);
    }
}
