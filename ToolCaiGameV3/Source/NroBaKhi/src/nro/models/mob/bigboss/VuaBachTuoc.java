package nro.models.mob.bigboss;
import nro.models.mob.BigBoss;
import nro.models.mob.Mob;
import nro.protocol.presenter.BigBossPresenter;
import nro.models.player.Player;
import nro.services.Service;
import nro.utils.Util;

public class VuaBachTuoc extends BigBoss {

    public VuaBachTuoc(Mob mob) {
        super(mob);
    }

    @Override
    public void update() {
        super.update();
        if (this.isDie()) {
            Service.gI().sendBigBoss(this.zone, 7, 0, -1, -1);
        }
    }

    @Override
    public void attack() {
        Player player = getPlayerCanAttack();
        if (!isDie() && !effectSkill.isHaveEffectSkill() && Util.canDoWithTime(lastBigBossAttackTime, 1000)) {
            if (player != null && player.location.x > 440 && player.location.x < 950) {
                long dameMob = this.point.getDameAttack();
                int dame = player.injured(null, dameMob, false, true);
                action = 3;
                int dis = Util.getDistance(player, this);
                if (dis <= 100) {
                    action = 3;
                } else if (dis > 100 && dis <= 200) {
                    action = 4;
                } else if (dis < 500) {
                    action = 5;
                    this.location.x = (short) player.location.x;
                }
                BigBossPresenter.gI().sendVuaBachTuocAttack(zone, action, player, dame, this.location.x);
            }
            lastBigBossAttackTime = System.currentTimeMillis();
        }
    }

}
