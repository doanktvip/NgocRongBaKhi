package nro.protocol.presenter;

import java.util.List;
import nro.models.map.ItemMap;
import nro.models.map.Zone;
import nro.models.mob.Mob;
import nro.models.player.Player;
import nro.network.Message;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter responsible for serializing and broadcasting Mob combat, respawn,
 * HP update, death, and status effect packets cleanly outside the Mob domain model.
 */
public final class MobPresenter {

    private static final Logger log = LoggerFactory.getLogger(MobPresenter.class);
    private static final MobPresenter INSTANCE = new MobPresenter();

    private MobPresenter() {
    }

    public static MobPresenter gI() {
        return INSTANCE;
    }

    /**
     * Sends mob attack damage packet (-11) to a single player.
     */
    public void sendMobAttackMe(Mob mob, Player player, int dame) {
        if (mob == null || player == null || player.isPet || player.isBot || player.isNewPet) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-11);
            msg.writer().writeByte(mob.id);
            msg.writer().writeLong(dame);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi sendMobAttackMe mobId={} playerId={}", mob.id, player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Broadcasts mob attacking player (-10) to other players in the zone.
     */
    public void sendMobAttackPlayer(Mob mob, Player player) {
        if (mob == null || player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-10);
            msg.writer().writeByte(mob.id);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeLong(player.nPoint.hp);
            Service.gI().sendMessAnotherNotMeInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobAttackPlayer mobId={} playerId={}", mob.id, player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Broadcasts mob respawn packet (-13) to the entire zone.
     */
    public void sendMobRespawn(Mob mob, int levelMob, boolean sendMaxHp) {
        if (mob == null || mob.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-13);
            msg.writer().writeByte(mob.id);
            msg.writer().writeByte(mob.tempId);
            msg.writer().writeByte(levelMob);
            msg.writer().writeLong(mob.point.hp);
            Service.gI().sendMessAllPlayerInMap(mob.zone, msg);
            if (sendMaxHp) {
                sendMobMaxHp(mob, mob.point.hp);
            }
        } catch (Exception e) {
            log.warn("Loi sendMobRespawn mobId={}", mob.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Sends mob HP change packet (-9) with effect or heal flag.
     */
    public void sendMobHpDelta(Mob mob, long newHp, long deltaOrCurrent, boolean crit, int effectByte) {
        if (mob == null || mob.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-9);
            msg.writer().writeByte(mob.id);
            msg.writer().writeLong(newHp);
            msg.writer().writeInt((int) deltaOrCurrent);
            msg.writer().writeBoolean(crit);
            msg.writer().writeByte(effectByte);
            Service.gI().sendMessAllPlayerInMap(mob.zone, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobHpDelta mobId={}", mob.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Sends mob hit-while-alive packet (-9) with int(-1) trailing marker.
     */
    public void sendMobStillAliveAfterAttacked(Mob mob, int dameHit, boolean crit) {
        if (mob == null || mob.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-9);
            msg.writer().writeByte(mob.id);
            msg.writer().writeLong(mob.point.gethp());
            msg.writer().writeLong(dameHit);
            msg.writer().writeBoolean(crit);
            msg.writer().writeInt(-1);
            Service.gI().sendMessAllPlayerInMap(mob.zone, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobStillAliveAfterAttacked mobId={}", mob.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Broadcasts mob death packet (-12) including dropped item rewards.
     */
    public void sendMobDieAfterAttacked(Mob mob, Player plKill, int dameHit, List<ItemMap> itemReward) {
        if (mob == null || mob.zone == null || plKill == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-12);
            msg.writer().writeByte(mob.id);
            msg.writer().writeLong(dameHit);
            msg.writer().writeBoolean(plKill.nPoint.isCrit);
            msg.writer().writeByte(itemReward.size());
            for (ItemMap itemMap : itemReward) {
                msg.writer().writeShort(itemMap.itemMapId);
                msg.writer().writeShort(itemMap.itemTemplate.id);
                msg.writer().writeShort(itemMap.x);
                msg.writer().writeShort(itemMap.y);
                msg.writer().writeInt((int) itemMap.playerId);
            }
            Service.gI().sendMessAllPlayerInMap(mob.zone, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobDieAfterAttacked mobId={}", mob.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Broadcasts simple mob death packet (-12) without attack damage/drops.
     */
    public void sendMobDieSimple(Mob mob) {
        if (mob == null || mob.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-12);
            msg.writer().writeByte(mob.id);
            Service.gI().sendMessAllPlayerInMap(mob.zone, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobDieSimple mobId={}", mob.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Broadcasts mob status boolean toggle (81=disable, 82=doneMove, 85=fire, 86=ice, 87=wind, -75=sieuQuai).
     */
    public void sendMobStatusFlag(Mob mob, int cmd, boolean value) {
        if (mob == null || mob.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(cmd);
            msg.writer().writeByte(mob.id);
            msg.writer().writeBoolean(value);
            Service.gI().sendMessAllPlayerInMap(mob.zone, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobStatusFlag cmd={} mobId={}", cmd, mob.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobSpecialType(Mob mob, int type) {
        if (mob == null || mob.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-75);
            msg.writer().writeByte(mob.id);
            msg.writer().writeByte(type);
            Service.gI().sendMessAllPlayerInMap(mob.zone, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobSpecialType mobId={}", mob.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobMaxHp(Mob mob, long maxHp) {
        if (mob == null || mob.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(87);
            msg.writer().writeByte(mob.id);
            msg.writer().writeLong(maxHp);
            Service.gI().sendMessAllPlayerInMap(mob.zone, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobMaxHp mobId={}", mob.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobEffectSkill(Zone zone, byte mobId, byte b6, byte effectId) {
        if (zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-124);
            msg.writer().writeByte(0);
            msg.writer().writeByte(b6);
            msg.writer().writeByte(effectId);
            msg.writer().writeByte(mobId);
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobEffectSkill mobId={}", mobId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void removeSocolaMob(Zone zone, byte mobId) {
        if (zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-112);
            msg.writer().writeByte(0);
            msg.writer().writeByte(mobId);
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi removeSocolaMob mobId={}", mobId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobMeSpawn(Player player, int tempId, long hp) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-95);
            msg.writer().writeByte(0);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort((short) tempId);
            msg.writer().writeLong(hp);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobMeSpawn player={}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobMeAttackPlayer(Player player, int mobMeId, int targetId, long dameHit, long currentHp) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-95);
            msg.writer().writeByte(2);
            msg.writer().writeInt(mobMeId);
            msg.writer().writeInt(targetId);
            msg.writer().writeLong(dameHit);
            msg.writer().writeLong(currentHp);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobMeAttackPlayer mobMeId={}", mobMeId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobMeAttackMob(Player player, int mobMeId, int targetMobId, long targetHp, long dame) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-95);
            msg.writer().writeByte(3);
            msg.writer().writeInt(mobMeId);
            msg.writer().writeInt(targetMobId);
            msg.writer().writeLong(targetHp);
            msg.writer().writeLong(dame);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobMeAttackMob mobMeId={}", mobMeId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobMeInjured(Player player, int attackerId, byte skillId, int mobMeId, int damage) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-95);
            msg.writer().writeByte(5);
            msg.writer().writeInt(attackerId);
            msg.writer().writeByte(skillId);
            msg.writer().writeInt(mobMeId);
            msg.writer().writeInt(damage);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobMeInjured mobMeId={}", mobMeId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobMeDie(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-95);
            msg.writer().writeByte(6);
            msg.writer().writeInt((int) player.id);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobMeDie player={}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobMeRemove(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-95);
            msg.writer().writeByte(7);
            msg.writer().writeInt((int) player.id);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi sendMobMeRemove player={}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
