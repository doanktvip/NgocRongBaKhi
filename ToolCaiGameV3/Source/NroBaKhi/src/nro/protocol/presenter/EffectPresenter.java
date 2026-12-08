package nro.protocol.presenter;

import java.util.List;
import nro.models.map.Zone;
import nro.models.mob.Mob;
import nro.models.player.Player;
import nro.models.skill.Skill;
import nro.network.Message;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói các gói tin hiệu ứng (cmd 24, 31, -128, -45, -112, -124).
 */
public final class EffectPresenter {

    private static final Logger log = LoggerFactory.getLogger(EffectPresenter.class);

    private EffectPresenter() {
    }

    private static final class Holder {
        private static final EffectPresenter INSTANCE = new EffectPresenter();
    }

    public static EffectPresenter gI() {
        return Holder.INSTANCE;
    }

    public void sendPetFollow(Player player, short smallId) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(31);
            msg.writer().writeInt((int) player.id);
            if (smallId == 0) {
                msg.writer().writeByte(0);
            } else {
                msg.writer().writeByte(1);
                msg.writer().writeShort(smallId);
                msg.writer().writeByte(1);
                int[] fr = new int[]{0, 1, 2, 3, 4, 5, 6, 7};
                msg.writer().writeByte(fr.length);
                for (int value : fr) {
                    msg.writer().writeByte(value);
                }
                msg.writer().writeShort(smallId == 15067 ? 65 : 75);
                msg.writer().writeShort(smallId == 15067 ? 65 : 75);
            }
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui goi tin sendPetFollow cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBadgesPlayer(Player player, int sec, int idImg) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(24);
            msg.writer().writeByte(2);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeByte(sec);
            msg.writer().writeShort(idImg);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui goi tin sendBadgesPlayer cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendChibi(Player player, short smallId) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(31);
            msg.writer().writeInt((int) player.id);
            if (smallId == 0) {
                msg.writer().writeByte(0);
            } else {
                msg.writer().writeByte(1);
                msg.writer().writeShort(smallId);
                msg.writer().writeByte(1);
                int[] fr = new int[]{0, 1, 2};
                msg.writer().writeByte(fr.length);
                for (int value : fr) {
                    msg.writer().writeByte(value);
                }
                msg.writer().writeShort(32);
                msg.writer().writeShort(32);
            }
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui goi tin sendChibi cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendChibiFollowToMe(Player me, Player pl, short smallId) {
        if (me == null || pl == null) return;
        Message msg = null;
        try {
            msg = new Message(31);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeByte(1);
            msg.writer().writeShort(smallId);
            msg.writer().writeByte(1);
            int[] fr = new int[]{0, 1, 2};
            msg.writer().writeByte(fr.length);
            for (int value : fr) {
                msg.writer().writeByte(value);
            }
            msg.writer().writeShort(32);
            msg.writer().writeShort(32);
            me.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung chibi cho player {}", me.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffPlayer(Player pl, Player plReceive, int idEff, int layer, int loop, int loopCount) {
        if (pl == null || plReceive == null) return;
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(0);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeShort(idEff);
            msg.writer().writeByte(layer);
            msg.writer().writeByte(loop);
            msg.writer().writeShort(loopCount);
            msg.writer().writeByte(0);
            plReceive.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung nhan vat cho player {}", plReceive.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffAllPlayer(Player pl, int idEff, int layer, int loop, int loopCount) {
        if (pl == null || pl.zone == null) return;
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(0);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeShort(idEff);
            msg.writer().writeByte(layer);
            msg.writer().writeByte(loop);
            msg.writer().writeShort(loopCount);
            msg.writer().writeByte(0);
            Service.gI().sendMessAllPlayerInMap(pl.zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung trong zone cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void removeEffAllPlayer(Player pl) {
        if (pl == null || pl.zone == null) return;
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(2);
            msg.writer().writeInt((int) pl.id);
            Service.gI().sendMessAllPlayerInMap(pl.zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung trong zone cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void removeEffPlayer(Player pl, int idEff) {
        if (pl == null || pl.zone == null) return;
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeShort(idEff);
            Service.gI().sendMessAllPlayerInMap(pl.zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung trong zone cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectUseSkill(Player player, short skillId) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-45);
            msg.writer().writeByte(8);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(skillId);
            Service.gI().sendMessAnotherNotMeInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendEffectUseSkill cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectPlayer(Player plUseSkill, Player plTarget, byte toggle, byte effect, byte turnOffAllEffect) {
        if (plUseSkill == null || plTarget == null) return;
        Message msg = null;
        try {
            msg = new Message(-124);
            msg.writer().writeByte(toggle);
            msg.writer().writeByte(0);
            if (toggle == turnOffAllEffect) {
                msg.writer().writeInt((int) plTarget.id);
            } else {
                msg.writer().writeByte(effect);
                msg.writer().writeInt((int) plTarget.id);
                msg.writer().writeInt((int) plUseSkill.id);
            }
            Service.gI().sendMessAllPlayerInMap(plUseSkill, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendEffectPlayer cho player {}", plUseSkill.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectMob(Player plUseSkill, Mob mobTarget, byte toggle, byte effect) {
        if (plUseSkill == null || mobTarget == null || mobTarget.zone == null) return;
        Message msg = null;
        try {
            msg = new Message(-124);
            msg.writer().writeByte(toggle);
            msg.writer().writeByte(1);
            msg.writer().writeByte(effect);
            msg.writer().writeByte(mobTarget.id);
            msg.writer().writeInt((int) plUseSkill.id);
            Service.gI().sendMessAllPlayerInMap(mobTarget.zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendEffectMob cho player {}", plUseSkill.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMobToSocola(Player player, Mob mob) {
        if (player == null || mob == null) return;
        Message msg = null;
        try {
            msg = new Message(-112);
            msg.writer().writeByte(1);
            msg.writer().writeByte(mob.id);
            msg.writer().writeShort(4133);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendMobToSocola cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectBlindThaiDuongHaSan(Player plUseSkill, List<Player> players, List<Mob> mobs, int timeStun) {
        if (plUseSkill == null) return;
        Message msg = null;
        try {
            msg = new Message(-45);
            msg.writer().writeByte(0);
            msg.writer().writeInt((int) plUseSkill.id);
            msg.writer().writeShort(plUseSkill.playerSkill.skillSelect.skillId);
            msg.writer().writeByte(mobs.size());
            for (Mob mob : mobs) {
                msg.writer().writeByte(mob.id);
                msg.writer().writeByte(timeStun / 1000);
            }
            msg.writer().writeByte(players.size());
            for (Player pl : players) {
                msg.writer().writeInt((int) pl.id);
                msg.writer().writeByte(timeStun / 1000);
            }
            Service.gI().sendMessAllPlayerInMap(plUseSkill, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendEffectBlindThaiDuongHaSan cho player {}", plUseSkill.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectSkillAction(Player player, byte type, short skillId) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-45);
            msg.writer().writeByte(type);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(skillId);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendEffectSkillAction ({}) cho player {}", type, player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectMapToPlayer(Player player, int id, int layer, int loop, int x, int y, int delay) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(113);
            msg.writer().writeByte(loop);
            msg.writer().writeByte(layer);
            msg.writer().writeByte(id);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            msg.writer().writeShort(delay);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendEffectMapToPlayer cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectMapToAllInMap(Zone zone, int id, int layer, int loop, int x, int y, int delay) {
        Message msg = null;
        try {
            msg = new Message(113);
            msg.writer().writeByte(loop);
            msg.writer().writeByte(layer);
            msg.writer().writeByte(id);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            msg.writer().writeShort(delay);
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendEffectMapToAllInMap(Zone)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectMapToAllInMap(Player player, int id, int layer, int loop, int x, int y, int delay) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(113);
            msg.writer().writeByte(loop);
            msg.writer().writeByte(layer);
            msg.writer().writeByte(id);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            msg.writer().writeShort(delay);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendEffectMapToAllInMap(Player) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendCanAutoPlay(Player player) {
        if (player == null || player.itemTime == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-116);
            msg.writer().writeByte(player.itemTime.isUseTDLT ? 1 : 0);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendCanAutoPlay cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTextTime(Player player, byte id, String text, short seconds) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(65);
            msg.writer().writeByte(id);
            msg.writer().writeUTF(text == null ? "" : text);
            msg.writer().writeShort(seconds);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendTextTime cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendItemTime(Player player, int itemId, int time) {
        if (player == null || player.getSession() == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-106);
            msg.writer().writeShort(itemId);
            msg.writer().writeShort(time);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendItemTime cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
