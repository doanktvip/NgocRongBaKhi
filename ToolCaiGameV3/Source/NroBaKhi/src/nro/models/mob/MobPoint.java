package nro.models.mob;

import nro.utils.Util;

public class MobPoint {

    public final Mob mob;
    public long hp;
    public long maxHp;
    public long dame;
    public int def;
    public int dodge;
    public String damageMode = "normal";
    public double damageCapValue;

    public MobPoint(Mob mob) {
        this.mob = mob;
    }

    public long getHpFull() {
        return maxHp;
    }

    public void setHpFull(long hp) {
        maxHp = hp;
    }

    public long gethp() {
        return hp;
    }

    public void sethp(long hp) {
        if (this.hp < 0) {
            this.hp = 0;
        } else {
            this.hp = hp;
        }
    }

    public long getDameAttack() {
        if (this.dame > 0) {
            long variance = this.dame / 100L;
            if (variance <= 0) {
                return this.dame;
            }
            int delta = (int) Math.min(Integer.MAX_VALUE / 2, variance);
            return Math.max(1L, this.dame + Util.nextInt(-delta, delta));
        }
        return this.getHpFull() * Util.nextInt(mob.pDame - 1, mob.pDame + 1) / 100
                + Util.nextInt(-(mob.level * 10), mob.level * 10);
    }
}
