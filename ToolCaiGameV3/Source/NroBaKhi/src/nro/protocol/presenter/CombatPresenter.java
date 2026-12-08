package nro.protocol.presenter;

import java.io.DataOutputStream;
import java.util.concurrent.TimeUnit;
import nro.models.mob.Mob;
import nro.models.player.NewSkill;
import nro.models.player.Player;
import nro.models.skill.Skill;
import nro.models.map.Zone;
import nro.models.skill.Skill;
import nro.network.Message;
import nro.services.PlayerService;
import nro.services.Service;
import nro.shared.concurrency.GameScheduler;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chuyên trách các gói tin đồng bộ máu, PK, BigBoss và sự kiện Ma Bư trong chiến đấu.
 * Tách ra từ Service.java nhằm giữ tầng Service gọn nhẹ và đúng chuẩn SRP.
 */
public final class CombatPresenter {

    private static final Logger log = LoggerFactory.getLogger(CombatPresenter.class);
    private static final CombatPresenter INSTANCE = new CombatPresenter();

    private CombatPresenter() {
    }

    public static CombatPresenter gI() {
        return INSTANCE;
    }

    public void sendInfoNV(Player pl) {
        if (pl == null || pl.nPoint == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 14);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeLong(pl.nPoint.hp);
            msg.writer().writeByte(0);
            msg.writer().writeLong(pl.nPoint.hpMax);
            Service.gI().sendMessAnotherNotMeInMap(pl, msg);
        } catch (Exception e) {
            log.warn("Loi gui thong tin mau nhan vat cho {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendInfoNVDoInjure(Player pl) {
        if (pl == null || pl.nPoint == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 14);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeInt((int) pl.nPoint.hp);
            msg.writer().writeByte(2);
            msg.writer().writeInt((int) pl.nPoint.hpMax);
            Service.gI().sendMessAnotherNotMeInMap(pl, msg);
        } catch (Exception e) {
            log.warn("Loi gui thong tin nhan sat thuong cho {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendInfoPlayerEatPea(Player pl) {
        if (pl == null || pl.nPoint == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 14);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeInt((int) pl.nPoint.hp);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) pl.nPoint.hpMax);
            Service.gI().sendMessAnotherNotMeInMap(pl, msg);
        } catch (Exception e) {
            log.warn("Loi gui thong tin an dau cho {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void reloadHpNV(Player pl) {
        if (pl == null || pl.nPoint == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 9);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeLong(pl.nPoint.hp);
            msg.writer().writeLong(pl.nPoint.hpMax);
            Service.gI().sendMessAnotherNotMeInMap(pl, msg);
        } catch (Exception e) {
            log.warn("Loi reload HP nhan vat {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPlayerVS(Player pVS1, Player pVS2, byte type) {
        Message msg = null;
        try {
            pVS1.typePk = type;
            msg = new Message(-30);
            msg.writer().writeByte((byte) 35);
            msg.writer().writeInt((int) pVS1.id);
            msg.writer().writeByte(type);
            pVS1.sendMessage(msg);
            if (pVS2 != null && pVS2.isPl()) {
                pVS2.sendMessage(msg);
            }
        } catch (Exception e) {
            log.warn("Loi gui trang thai PK VS cho {}", pVS1 != null ? pVS1.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPVB(Player pVS1, Player pVS2, byte type) {
        Message msg = null;
        try {
            pVS1.typePk = type;
            msg = new Message(-30);
            msg.writer().writeByte((byte) 35);
            msg.writer().writeInt((int) pVS1.id);
            msg.writer().writeByte(type);
            pVS1.sendMessage(msg);

            if (pVS2 != null) {
                msg.cleanup();
                msg = new Message(-30);
                msg.writer().writeByte((byte) 35);
                msg.writer().writeInt((int) pVS2.id);
                msg.writer().writeByte(type);
                pVS1.sendMessage(msg);
            }
        } catch (Exception e) {
            log.warn("Loi gui trang thai PVB cho {}", pVS1 != null ? pVS1.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPVP(Player p1, Player p2) {
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 35);
            msg.writer().writeInt((int) p2.id);
            msg.writer().writeByte(3);
            p1.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui PVP giua {} va {}", p1 != null ? p1.id : -1, p2 != null ? p2.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTypePK(Player player, Player boss) {
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 35);
            msg.writer().writeInt((int) boss.id);
            msg.writer().writeByte(3);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui typePK cho {}", player != null ? player.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPowerInfo(Player player) {
        Message msg = null;
        try {
            msg = new Message(-115);
            msg.writer().writeUTF("TL");
            msg.writer().writeShort(player.fightMabu.pointMabu);
            msg.writer().writeShort(player.fightMabu.POINT_MAX);
            msg.writer().writeShort(3);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui PowerInfo cho {}", player != null ? player.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPercentPowerInfo(Player player) {
        Message msg = null;
        try {
            msg = new Message(-115);
            msg.writer().writeUTF("%");
            msg.writer().writeShort(player.fightMabu.pointPercent);
            msg.writer().writeShort(player.fightMabu.POINT_MAX * 2);
            msg.writer().writeShort(3);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui PercentPowerInfo cho {}", player != null ? player.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMabu(Zone zone, int percent) {
        Message msg = null;
        try {
            msg = new Message(-117);
            msg.writer().writeByte(percent);
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui thong tin Mabu tai zone {}", zone != null ? zone.zoneId : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBigBoss(Zone zone, int action, int size, int id, int dame) {
        Message msg = null;
        try {
            msg = new Message(102);
            msg.writer().writeByte(action);
            if (action != 6 && action != 7) {
                msg.writer().writeByte(size);
                msg.writer().writeInt(id);
                msg.writer().writeLong(dame);
            }
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui BigBoss action={}", action, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBigBoss2(Zone zone, int action, Mob bigboss) {
        Message msg = null;
        try {
            msg = new Message(101);
            msg.writer().writeByte(action);
            msg.writer().writeShort(bigboss.location.x);
            msg.writer().writeShort(bigboss.location.y);
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui BigBoss2 zone action={}", action, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBigBoss2(Player player, int action, Mob bigboss) {
        Message msg = null;
        try {
            msg = new Message(101);
            msg.writer().writeByte(action);
            msg.writer().writeShort(bigboss.location.x);
            msg.writer().writeShort(bigboss.location.y);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui BigBoss2 cho player {}", player != null ? player.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMabuAttackSkill(Player player) {
        Message msg = null;
        try {
            int skill = 0;
            msg = new Message(51);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeByte(skill);
            msg.writer().writeShort(player.location.x);
            msg.writer().writeShort(player.location.y);
            msg.writer().writeByte(player.zone.getNotBosses().size());
            for (Player plM : player.zone.getNotBosses()) {
                if (plM == null || plM.isDie()) {
                    continue;
                }
                msg.writer().writeInt((int) plM.id);
                long rawDame = (long) player.nPoint.dame * 2 + ((long) plM.nPoint.hpMax * 15 / 100);
                int damage = plM.injured(player, rawDame, false, false);
                int dameDisplay = damage > 0 ? -damage : 0;
                msg.writer().writeLong(dameDisplay);
                PlayerService.gI().sendInfoHpMp(plM);
            }
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui don danh Mabu tu {}", player != null ? player.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendImgSkill9(short skillId, int idAnhSKill) {
        Message msg = new Message(62);
        try {
            DataOutputStream ds = msg.writer();
            ds.writeShort(skillId);
            ds.writeByte(1);
            ds.writeByte(idAnhSKill);
            ds.flush();
            Service.gI().sendMessAllPlayer(msg);
        } catch (Exception e) {
            log.warn("Loi gui hinh anh skill 9 (62) skillId={}", skillId, e);
        } finally {
            msg.cleanup();
        }
    }

    public void releaseCooldownSkill(Player pl) {
        if (pl == null || pl.playerSkill == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-94);
            for (Skill skill : pl.playerSkill.skills) {
                msg.writer().writeShort(skill.skillId);
                skill.lastTimeUseThisSkill = System.currentTimeMillis() - skill.coolDown;
                msg.writer().writeInt(0);
            }
            pl.sendMessage(msg);
            if (pl.nPoint != null) {
                pl.nPoint.setMp(pl.nPoint.mpMax);
            }
            PlayerService.gI().sendInfoHpMpMoney(pl);
        } catch (Exception e) {
            log.warn("Loi gui hoi chieu toan bo skill (-94) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void releaseCooldownSkill(Player pl, Skill skill) {
        if (pl == null || skill == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-94);
            msg.writer().writeShort(skill.skillId);
            skill.lastTimeUseThisSkill = System.currentTimeMillis() - skill.coolDown;
            msg.writer().writeInt(0);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hoi chieu skill (-94) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTimeSkill(Player pl) {
        if (pl == null || pl.playerSkill == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-94);
            for (Skill skill : pl.playerSkill.skills) {
                msg.writer().writeShort(skill.skillId);
                int timeLeft = (int) (skill.lastTimeUseThisSkill + skill.coolDown - System.currentTimeMillis());
                if (timeLeft < 0) {
                    timeLeft = 0;
                }
                msg.writer().writeInt(timeLeft);
            }
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui thoi gian hoi chieu toan bo (-94) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTimeSkill(Player pl, Skill skill) {
        if (pl == null || skill == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-94);
            msg.writer().writeShort(skill.skillId);
            int timeLeft = (int) (skill.lastTimeUseThisSkill + skill.coolDown - System.currentTimeMillis());
            if (timeLeft < 0) {
                timeLeft = 0;
            }
            msg.writer().writeInt(timeLeft);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui thoi gian hoi chieu (-94) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMabuHold(Player player, int action, short x, short y) {
        if (player == null || player.location == null) {
            return;
        }
        Message msg = null;
        try {
            player.location.x = x;
            player.location.y = y;
            if (action == 0) {
                ZonePresenter.setPos(player, x, y);
            }
            msg = new Message(52);
            msg.writer().writeByte(action); // 0 false, 1 true
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui mabu hold (52) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMabuHoldToMe(Player player, Player plReceive, int action, short x, short y) {
        if (player == null || plReceive == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(52);
            msg.writer().writeByte(action);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            plReceive.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui mabu hold toi me (52) cho player {}", plReceive.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffMabuEat(Player player, Player plTarget) {
        if (player == null || plTarget == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(52);
            msg.writer().writeByte(2);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeInt((int) plTarget.id);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung mabu an (52) tu player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void logicEffect(Player pl, int id, int layer, int loop, int loopcount, int stand, int times) {
        if (pl == null || pl.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(0);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeShort(id);
            msg.writer().writeByte(layer);
            msg.writer().writeByte(loop);
            msg.writer().writeShort(loopcount);
            msg.writer().writeByte(stand);
            Service.gI().sendMessAllPlayerInMap(pl.zone, msg);
            GameScheduler.gI().schedule(() -> removeEffectChar(pl, id), times, TimeUnit.MILLISECONDS);
        } catch (Exception e) {
            log.warn("Loi gui logic effect (-128) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void removeEffectChar(Player pl, int id) {
        if (pl == null || pl.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeShort(id);
            Service.gI().sendMessAllPlayerInMap(pl.zone, msg);
        } catch (Exception e) {
            log.warn("Loi xoa hieu ung logic effect (-128) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void resetPoint(Player player, int x, int y) {
        if (player == null || player.location == null) {
            return;
        }
        Message msg = null;
        try {
            player.location.x = x;
            player.location.y = y;
            msg = new Message(46);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui resetPoint (46) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void stealMoney(Player pl, int stealMoney) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(95);
            msg.writer().writeInt(stealMoney);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui thong tin trom vang (95) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBotAttack(Player attacker, Player target, byte skillId, int dame, boolean isDie, boolean isCrit) {
        if (attacker == null || target == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-60);
            msg.writer().writeInt((int) attacker.id);
            msg.writer().writeByte(skillId);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) target.id);
            msg.writer().writeByte(1);
            msg.writer().writeByte(0);
            msg.writer().writeLong(dame);
            msg.writer().writeBoolean(isDie);
            msg.writer().writeBoolean(isCrit);
            Service.gI().sendMessAllPlayerInMap(attacker, msg);
        } catch (Exception e) {
            log.warn("Loi sendBotAttack -60 attacker={}", attacker.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPhanSatThuong(Player attacker, long hp, long damePST) {
        if (attacker == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(56);
            msg.writer().writeInt((int) attacker.id);
            msg.writer().writeLong(hp);
            msg.writer().writeLong(damePST);
            msg.writer().writeBoolean(false);
            msg.writer().writeByte(36);
            Service.gI().sendMessAllPlayerInMap(attacker, msg);
        } catch (Exception e) {
            log.warn("Loi sendPhanSatThuong 56 attacker={}", attacker.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendNewSkill(Player player, byte status) {
        if (player == null || player.newSkill == null) return;
        Message msg = null;
        try {
            NewSkill newSkill = player.newSkill;
            msg = new Message(-45);
            msg.writer().writeByte(status);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(newSkill.skillSelect.template.id);
            if (status == 20) {
                byte typeFrame = 4;
                switch (newSkill.skillSelect.template.id) {
                    case Skill.SUPER_KAME -> typeFrame = 1;
                    case Skill.LIEN_HOAN_CHUONG -> typeFrame = 2;
                    case Skill.MA_PHONG_BA -> typeFrame = 3;
                }
                byte dir = newSkill.dir;
                short timeGong = NewSkill.TIME_GONG;
                boolean isFly = false;
                byte typePaint = newSkill.typePaint;
                byte typeItem = newSkill.typeItem;
                msg.writer().writeByte(typeFrame);
                msg.writer().writeByte(dir);
                msg.writer().writeShort(timeGong);
                msg.writer().writeByte((byte) (isFly ? 1 : 0));
                msg.writer().writeByte(typePaint);
                msg.writer().writeByte(typeItem);
            } else if (status == 21) {
                short pointX = (short) (newSkill._xPlayer + ((newSkill.dir == -1) ? (-newSkill._xObjTaget) : newSkill._xObjTaget));
                short pointY = (short) newSkill._yPlayer;
                short timeDame = NewSkill.TIME_GONG;
                short rangeDame = newSkill._yObjTaget;
                byte typePaint = newSkill.getTypePaint();
                byte typeItem = newSkill.getTypeItem();
                byte num = (byte) (player.newSkill.playersTaget.size() + player.newSkill.mobsTaget.size());
                msg.writer().writeShort(pointX);
                msg.writer().writeShort(pointY);
                msg.writer().writeShort(timeDame);
                msg.writer().writeShort(rangeDame);
                msg.writer().writeByte(typePaint);
                msg.writer().writeByte(num);
                if (num > 0) {
                    for (Player playerMap : player.newSkill.playersTaget) {
                        msg.writer().writeByte(1);
                        msg.writer().writeInt((int) playerMap.id);
                    }
                    for (Mob mobMap : player.newSkill.mobsTaget) {
                        msg.writer().writeByte(0);
                        msg.writer().writeByte(mobMap.id);
                    }
                }
                msg.writer().writeByte(typeItem);
            }
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendNewSkill (-45) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTriThuongHit(Player player, Player target) {
        if (player == null || target == null) return;
        Message msg = null;
        try {
            msg = new Message(-60);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeByte(player.playerSkill.skillSelect.skillId);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) target.id);
            msg.writer().writeByte(0);
            Service.gI().sendMessAllPlayerInMap(target, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendTriThuongHit (-60) cho player {}", target.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPlayerAttackPlayer(Player plAtt, Player plInjure, long dameHit) {
        if (plAtt == null || plInjure == null) return;
        Message msg = null;
        try {
            msg = new Message(-60);
            msg.writer().writeInt((int) plAtt.id);
            msg.writer().writeByte(plAtt.playerSkill.skillSelect.skillId);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) plInjure.id);
            msg.writer().writeByte(1);
            msg.writer().writeByte(0);
            msg.writer().writeLong(dameHit);
            msg.writer().writeBoolean(plInjure.isDie());
            msg.writer().writeBoolean(plAtt.nPoint.isCrit);
            Service.gI().sendMessAllPlayerInMap(plAtt, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendPlayerAttackPlayer (-60) cho player {}", plAtt.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPlayerPrepareSkill(Player player, byte type, int affterMiliseconds) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-45);
            msg.writer().writeByte(type);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(player.playerSkill.skillSelect.skillId);
            msg.writer().writeShort(affterMiliseconds);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendPlayerPrepareSkill (-45) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPlayerAttackMob(Player plAtt, Mob mob) {
        if (plAtt == null || mob == null) return;
        Message msg = null;
        try {
            msg = new Message(54);
            msg.writer().writeInt((int) plAtt.id);
            msg.writer().writeByte(plAtt.playerSkill.skillSelect.skillId);
            msg.writer().writeByte(mob.id);
            Service.gI().sendMessAllPlayerInMap(plAtt, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendPlayerAttackMob (54) cho player {}", plAtt.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendThachDauInvite(Player pl, Player plMap, int type, int gold, String text) {
        if (pl == null || plMap == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-59);
            msg.writer().writeByte(type);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeInt(gold);
            msg.writer().writeUTF(text);
            plMap.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendThachDauInvite cho player {}", plMap.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendArenaTypePK(Player player, Player boss) {
        if (player == null || boss == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 35);
            msg.writer().writeInt((int) boss.id);
            msg.writer().writeByte(3);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendArenaTypePK cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
