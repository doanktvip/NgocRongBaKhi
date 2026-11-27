package nro.models.mob.bigboss;
import java.util.ArrayList;
import java.util.List;
import nro.models.mob.BigBoss;
import nro.models.mob.Mob;
import nro.protocol.presenter.BigBossPresenter;
import nro.models.player.Player;
import nro.services.Service;
import nro.utils.Util;

public class Piano extends BigBoss {

    public Piano(Mob mob) {
        super(mob);
    }

    @Override
    public void attack() {
        if (!isDie() && !effectSkill.isHaveEffectSkill() && Util.canDoWithTime(lastBigBossAttackTime, 3000)) {
            // 10 : di chuyển, 11 - 20 : tấn công, 21 : bay, 22 : ..., 23 : die

            if (this.zone.getNotBosses().isEmpty()) {
                return;
            }
            List<Player> players = new ArrayList<>();

            action = Util.nextInt(11, 14);

            switch (action) {
                case 11 -> {
                    for (Player pl : this.zone.getNotBosses()) {
                        if (Util.getDistance(pl, this) < 50) {
                            players.add(pl);
                            break;
                        }
                    }
                }
                case 12 -> {
                    for (Player pl : this.zone.getNotBosses()) {
                        if (Util.getDistance(pl, this) < 100) {
                            players.add(pl);
                            break;
                        }
                    }
                }
                case 13, 14 -> {
                    for (Player pl : this.zone.getNotBosses()) {
                        if (Util.getDistance(pl, this) < 150) {
                            players.add(pl);
                        }
                    }
                }
            }

            if (players.isEmpty()) {
                int index = Util.nextInt(0, this.zone.getNotBosses().size() - 1);
                players.add(this.zone.getNotBosses().get(index));
                action = 10;
//                return;
            }

            if (action == 10 || action == 21) {
                for (Player player : players) {
                    this.location.x = (short) (player.location.x + Util.nextInt(-10, 10));
                    this.location.y = player.location.y;
                }
            }
            BigBossPresenter.gI().sendBigBossAction(this.zone, (byte) action, (byte) this.id, this.location.x, this.location.y, players, this);
            lastBigBossAttackTime = System.currentTimeMillis();
        }
    }

}
