package nro.protocol.presenter;

import java.util.List;
import nro.models.map.Zone;
import nro.models.mob.Mob;
import nro.models.player.Player;
import nro.network.Message;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói toàn bộ các gói tin BigBoss (101, 102, -9).
 * Tách biệt hoàn toàn việc tạo Message khỏi các lớp Mob BigBoss.
 */
public final class BigBossPresenter {

    private static final Logger log = LoggerFactory.getLogger(BigBossPresenter.class);
    private static final BigBossPresenter INSTANCE = new BigBossPresenter();

    private BigBossPresenter() {
    }

    public static BigBossPresenter gI() {
        return INSTANCE;
    }

    public void sendBigBossAction(Zone zone, byte action, byte mobId, int x, int y, List<Player> players, Mob mob) {
        if (zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(102);
            msg.writer().writeByte(action);
            msg.writer().writeByte(mobId);
            switch (action) {
                case 10, 21 -> {
                    msg.writer().writeShort((short) x);
                    msg.writer().writeShort((short) y);
                }
                case 11, 12, 13, 14, 15, 16, 17, 18, 19, 20 -> {
                    msg.writer().writeByte(players.size());
                    int dir = 0;
                    for (Player pl : players) {
                        int dame = pl.injured(null, mob.point.getDameAttack(), false, true);
                        msg.writer().writeInt((int) pl.id);
                        msg.writer().writeLong(dame);
                        dir = pl.location.x < mob.location.x ? -1 : 1;
                    }
                    msg.writer().writeByte(dir);
                }
                case 22, 23 -> {
                }
                default -> {
                }
            }
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui bigboss action 102 mobId={}", mobId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBigBossHp(Zone zone, byte mobId, long hp) {
        if (zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-9);
            msg.writer().writeByte(mobId);
            msg.writer().writeLong(hp);
            msg.writer().writeInt(1);
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui bigboss hp -9 mobId={}", mobId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendHirudegarnAttack(Zone zone, int action, Player player, Mob mob) {
        if (zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(101);
            msg.writer().writeByte(action);
            if (action >= 0 && action <= 4) {
                switch (action) {
                    case 1 -> {
                        msg.writer().writeByte(1);
                        int dame = player.injured(null, mob.point.getDameAttack(), false, true);
                        msg.writer().writeInt((int) player.id);
                        msg.writer().writeLong(dame);
                    }
                    case 3 -> {
                        mob.location.x = (short) player.location.x;
                        msg.writer().writeShort(mob.location.x);
                        msg.writer().writeShort(mob.location.y);
                    }
                    default -> {
                        msg.writer().writeByte(zone.getPlayers().size());
                        for (int i = 0; i < zone.getPlayers().size(); i++) {
                            Player pl = zone.getPlayers().get(i);
                            int dame = pl.injured(null, mob.point.getDameAttack(), false, true);
                            msg.writer().writeInt((int) pl.id);
                            msg.writer().writeLong(dame);
                        }
                    }
                }
            } else if (action == 6 || action == 8) {
                mob.location.x = (short) player.location.x;
                msg.writer().writeShort(mob.location.x);
                msg.writer().writeShort(mob.location.y);
            }
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui hirudegarn attack 101 action={}", action, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendVuaBachTuocAttack(Zone zone, int action, Player player, int dame, int x) {
        if (zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(102);
            msg.writer().writeByte(action);
            if (action == 3 || action == 4) {
                msg.writer().writeByte(1);
                msg.writer().writeInt((int) player.id);
                msg.writer().writeLong(dame);
            } else {
                msg.writer().writeShort((short) x);
            }
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui vua bach tuoc attack 102 action={}", action, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBigBossDie(Zone zone, byte mobId) {
        if (zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-30);
            msg.writer().writeByte(-1);
            msg.writer().writeByte(1);
            msg.writer().writeByte(mobId);
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui bigboss die -30 mobId={}", mobId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
