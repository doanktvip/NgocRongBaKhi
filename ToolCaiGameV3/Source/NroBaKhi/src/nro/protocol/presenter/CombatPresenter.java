package nro.protocol.presenter;

import nro.models.mob.Mob;
import nro.models.player.Player;
import nro.models.map.Zone;
import nro.network.Message;
import nro.services.PlayerService;
import nro.services.Service;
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
            msg.writer().writeInt(pl.nPoint.hp);
            msg.writer().writeByte(0);
            msg.writer().writeInt(pl.nPoint.hpMax);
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
            msg.writer().writeInt(pl.nPoint.hp);
            msg.writer().writeByte(2);
            msg.writer().writeInt(pl.nPoint.hpMax);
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
            msg.writer().writeInt(pl.nPoint.hp);
            msg.writer().writeByte(1);
            msg.writer().writeInt(pl.nPoint.hpMax);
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
            msg.writer().writeInt(pl.nPoint.hp);
            msg.writer().writeInt(pl.nPoint.hpMax);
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
                msg.writer().writeInt(dame);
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
                msg.writer().writeInt(dameDisplay);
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
}
