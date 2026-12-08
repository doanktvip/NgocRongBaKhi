package nro.protocol.presenter;

import java.util.ArrayList;
import java.util.List;
import nro.consts.ConstAchievement;
import nro.consts.ConstMob;
import nro.models.boss.BossID;
import nro.models.bot.BotAttackplayer;
import nro.models.map.ItemMap;
import nro.models.map.WayPoint;
import nro.models.map.Zone;
import nro.models.mob.Mob;
import nro.models.mob.bigboss.GauTuongCuop;
import nro.models.npc.Npc;
import nro.models.player.Pet;
import nro.models.player.Player;
import nro.network.Message;
import nro.network.MySession;
import nro.services.AchievementService;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.map.NpcManager;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter đóng gói các gói tin bản đồ và đồng bộ thực thể trong Zone (-5, -8, -24).
 * Tách hoàn toàn việc khởi tạo Message khỏi Domain Entity Zone.
 */
public final class ZonePresenter {

    private static final Logger log = LoggerFactory.getLogger(ZonePresenter.class);

    private ZonePresenter() {
    }

    public static void sendPlayerInfo(Player plReceive, Player plInfo) {
        if (plReceive == null || plInfo == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-5);
            msg.writer().writeInt((int) plInfo.id);
            if (plInfo.clan != null) {
                msg.writer().writeInt(plInfo.clan.id);
            } else if (plInfo.isBoss && (plInfo.id == BossID.MABU || plInfo.id == BossID.SUPERBU)) {
                msg.writer().writeInt(-100);
            } else if (plInfo.isCopy) {
                msg.writer().writeInt(-2);
            } else {
                msg.writer().writeInt(-1);
            }
            msg.writer().writeByte(Service.gI().getCurrLevel(plInfo));
            msg.writer().writeBoolean(false);
            msg.writer().writeByte(plInfo.typePk);
            msg.writer().writeByte(plInfo.gender);
            msg.writer().writeByte(plInfo.gender);
            msg.writer().writeShort(plInfo.getHead());
            msg.writer().writeUTF(Service.gI().name(plInfo));
            msg.writer().writeLong(plInfo.nPoint.hp);
            msg.writer().writeLong(plInfo.nPoint.hpMax);
            msg.writer().writeShort(plInfo.getBody());
            msg.writer().writeShort(plInfo.getLeg());
            int flagbag = plInfo.getFlagBag();
            if (plReceive.isPl() && plReceive.getSession() != null && plReceive.getSession().version >= 220) {
                if (flagbag == 83) {
                    flagbag = 205;
                }
            }
            msg.writer().writeByte(flagbag);
            msg.writer().writeByte(-1);
            msg.writer().writeShort(plInfo.location.x);
            msg.writer().writeShort(plInfo.location.y);
            msg.writer().writeShort(0);
            msg.writer().writeShort(0);
            msg.writer().writeByte(0);
            msg.writer().writeByte(plInfo.idMark.getIdSpaceShip());
            msg.writer().writeByte(plInfo.effectSkill != null && plInfo.effectSkill.isMonkey ? 1 : 0);
            msg.writer().writeShort(plInfo.getMount());
            msg.writer().writeByte(plInfo.cFlag);
            msg.writer().writeByte(0);
            msg.writer().writeShort(plInfo.getAura());
            msg.writer().writeByte(plInfo.getEffFront());
            msg.writer().writeShort(plInfo.getHat());
            plReceive.sendMessage(msg);
        } catch (Exception e) {
            log.error("Loi gui thong tin nhan vat {} cho {}", plInfo.id, plReceive.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }

        Service.gI().sendFlagPlayerToMe(plReceive, plInfo);
        try {
            if (plInfo.isPl() && plInfo.effectSkill != null && plInfo.effectSkill.isChibi) {
                Service.gI().sendChibiFollowToMe(plReceive, plInfo);
            }
        } catch (Exception e) {
            log.warn("Loi gui hieu ung chibi cua {} cho {}", plInfo.id, plReceive.id, e);
        }

        if (plInfo.isDie()) {
            Message dieMsg = null;
            try {
                dieMsg = new Message(-8);
                dieMsg.writer().writeInt((int) plInfo.id);
                dieMsg.writer().writeByte(0);
                dieMsg.writer().writeShort(plInfo.location.x);
                dieMsg.writer().writeShort(plInfo.location.y);
                plReceive.sendMessage(dieMsg);
            } catch (Exception e) {
                log.warn("Loi gui trang thai chet cua {} cho {}", plInfo.id, plReceive.id, e);
            } finally {
                if (dieMsg != null) {
                    dieMsg.cleanup();
                }
            }
        }
    }

    public static void sendMapInfo(Zone zone, Player pl) {
        if (zone == null || pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-24);
            msg.writer().writeByte(zone.map.mapId);
            msg.writer().writeByte(zone.map.planetId);
            msg.writer().writeByte(zone.map.tileId);
            msg.writer().writeByte(zone.map.bgId);
            msg.writer().writeByte(zone.map.type);
            msg.writer().writeUTF(zone.map.mapName);
            msg.writer().writeByte(zone.zoneId);
            msg.writer().writeShort(pl.location.x);
            msg.writer().writeShort(pl.location.y);

            try {
                List<WayPoint> wayPoints = zone.map.wayPoints;
                msg.writer().writeByte(wayPoints.size());
                for (WayPoint wp : wayPoints) {
                    msg.writer().writeShort(wp.minX);
                    msg.writer().writeShort(wp.minY);
                    msg.writer().writeShort(wp.maxX);
                    msg.writer().writeShort(wp.maxY);
                    msg.writer().writeBoolean(wp.isEnter);
                    msg.writer().writeBoolean(wp.isOffline);
                    msg.writer().writeUTF(wp.name);
                }
            } catch (Exception e) {
                log.warn("Loi ghi waypoint map {}", zone.map.mapId, e);
                msg.writer().writeByte(0);
            }

            try {
                List<Mob> visibleMobs = new ArrayList<>();
                for (Mob mob : zone.mobs) {
                    if (mob.isBigBoss() && mob.tempId != 70 && mob.isDie()) {
                        continue;
                    }
                    visibleMobs.add(mob);
                }
                msg.writer().writeByte(visibleMobs.size());
                for (Mob mob : visibleMobs) {
                    msg.writer().writeBoolean(false);
                    msg.writer().writeBoolean(false);
                    msg.writer().writeBoolean(false);
                    msg.writer().writeBoolean(false);
                    msg.writer().writeBoolean(false);
                    msg.writer().writeByte(mob.tempId);
                    msg.writer().writeByte(0);
                    msg.writer().writeLong(mob.point.gethp());
                    msg.writer().writeByte(mob.level);
                    msg.writer().writeLong(mob.point.getHpFull());
                    msg.writer().writeShort(mob.location.x);
                    msg.writer().writeShort(mob.location.y);
                    msg.writer().writeByte(mob.status);
                    msg.writer().writeByte(mob.lvMob);
                    msg.writer().writeBoolean(mob.tempId == ConstMob.GAU_TUONG_CUOP || mob.tempId >= ConstMob.VOI_CHIN_NGA && mob.tempId <= ConstMob.PIANO);
                }
            } catch (Exception e) {
                log.warn("Loi ghi mob map {} zone {}", zone.map.mapId, zone.zoneId, e);
                msg.writer().writeByte(0);
            }

            msg.writer().writeByte(0);

            try {
                List<Npc> npcs = NpcManager.getNpcsByMapPlayer(pl);
                msg.writer().writeByte(npcs.size());
                for (Npc npc : npcs) {
                    msg.writer().writeByte(npc.status);
                    msg.writer().writeShort(npc.cx);
                    msg.writer().writeShort(npc.cy);
                    msg.writer().writeByte(npc.tempId);
                    msg.writer().writeShort(npc.avartar);
                }
            } catch (Exception e) {
                log.warn("Loi ghi npc map {} zone {}", zone.map.mapId, zone.zoneId, e);
                msg.writer().writeByte(0);
            }

            try {
                List<ItemMap> itemsMap = zone.getItemMapsForPlayer(pl);
                msg.writer().writeByte(itemsMap.size());
                for (ItemMap it : itemsMap) {
                    msg.writer().writeShort(it.itemMapId);
                    msg.writer().writeShort(it.itemTemplate.id);
                    msg.writer().writeShort(it.x);
                    msg.writer().writeShort(it.y);
                    msg.writer().writeInt((int) it.playerId);
                }
            } catch (Exception e) {
                log.warn("Loi ghi item map {} zone {}", zone.map.mapId, zone.zoneId, e);
                msg.writer().writeByte(0);
            }

            if (zone.map != null && zone.map.bgItemData != null && zone.map.bgItemData.length > 0) {
                msg.writer().write(zone.map.bgItemData);
            } else {
                msg.writer().writeShort(0);
            }

            if (zone.map != null && zone.map.effMapData != null && zone.map.effMapData.length > 0) {
                msg.writer().write(zone.map.effMapData);
            } else {
                msg.writer().writeShort(0);
            }

            msg.writer().writeByte(zone.map.bgType);
            msg.writer().writeByte(pl.idMark.getIdSpaceShip());
            msg.writer().writeByte(zone.map.mapId == 148 ? 1 : 0);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.error("Loi gui mapInfo map {} zone {} cho player {}", zone.map != null ? zone.map.mapId : -1, zone.zoneId, pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void exitMap(Player player, long playerExitMapId) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-6);
            msg.writer().writeInt((int) playerExitMapId);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui exitMap (-6) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendDisappear(BotAttackplayer bot, Player player) {
        if (player == null || player.session == null || bot == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-6);
            msg.writer().writeInt((int) bot.id);
            player.session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendDisappear (-6) bot {} cho player {}", bot.id, player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void clearMap(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-22);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui clearMap (-22) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void setPos(Player player, int x, int y) {
        if (player == null || player.location == null) {
            return;
        }
        player.location.x = x;
        player.location.y = y;
        Message msg = null;
        try {
            msg = new Message(123);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            msg.writer().writeByte(1);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui setPos (123) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void setPos2(Player player, int x, int y) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(123);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            msg.writer().writeByte(1);
            Service.gI().sendMessAnotherNotMeInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui setPos2 (123) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void setPos0(Player player, int x, int y) {
        if (player == null || player.location == null) {
            return;
        }
        player.location.x = x;
        player.location.y = y;
        Message msg = null;
        try {
            msg = new Message(123);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            msg.writer().writeByte(0);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui setPos0 (123) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void moveFast(Player pl, int x, int y) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(58);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeShort(x);
            msg.writer().writeShort(y);
            msg.writer().writeInt((int) pl.id);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui moveFast (58) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void loadMob(Player p, GauTuongCuop gauTuong) {
        if (p == null || p.session == null || gauTuong == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-13);
            msg.writer().writeByte(5);
            msg.writer().writeByte(1);
            msg.writer().writeShort(gauTuong.id);
            msg.writer().writeByte(gauTuong.tempId);
            msg.writer().writeByte(gauTuong.status);
            msg.writer().writeShort(gauTuong.location.x);
            msg.writer().writeShort(gauTuong.location.y);
            msg.writer().writeLong(gauTuong.point.gethp());
            msg.writer().writeLong(gauTuong.point.getHpFull());
            msg.writer().writeByte(0);
            msg.writer().writeInt(gauTuong.level);
            msg.writer().writeBoolean(true);
            msg.writer().writeByte(gauTuong.type);
            p.session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui loadMob (-13) cho player {}", p.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendInfoCharMoiToMe(Player plReceive, BotAttackplayer bot) {
        if (plReceive == null || bot == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-5);
            msg.writer().writeInt((int) bot.id);
            msg.writer().writeInt(-1);
            msg.writer().writeByte(Service.gI().getCurrLevel(bot));
            msg.writer().writeBoolean(false);
            msg.writer().writeByte(bot.typePk);
            msg.writer().writeByte(bot.gender);
            msg.writer().writeByte(bot.gender);
            msg.writer().writeShort(bot.head);
            msg.writer().writeUTF(bot.name);
            msg.writer().writeLong(bot.nPoint.hp);
            msg.writer().writeLong(bot.nPoint.hpMax);
            msg.writer().writeShort(bot.body);
            msg.writer().writeShort(bot.leg);
            msg.writer().writeByte(bot.getFlagBag());
            msg.writer().writeByte(-1);
            msg.writer().writeShort(bot.location.x);
            msg.writer().writeShort(bot.location.y);
            msg.writer().writeShort(0);
            msg.writer().writeShort(0);
            msg.writer().writeByte(0);
            msg.writer().writeByte(0);
            msg.writer().writeByte(bot.effectSkill != null && bot.effectSkill.isMonkey ? 1 : 0);
            msg.writer().writeShort(0);
            msg.writer().writeByte(bot.cFlag);
            msg.writer().writeByte(0);
            msg.writer().writeShort(bot.getAura());
            msg.writer().writeByte(bot.getEffFront());
            msg.writer().writeShort(bot.getHat());
            plReceive.sendMessage(msg);

            if (bot.isDie()) {
                Message dieMsg = new Message(-8);
                dieMsg.writer().writeInt((int) bot.id);
                dieMsg.writer().writeByte(0);
                dieMsg.writer().writeShort(bot.location.x);
                dieMsg.writer().writeShort(bot.location.y);
                plReceive.sendMessage(dieMsg);
                dieMsg.cleanup();
            }
        } catch (Exception e) {
            log.warn("Loi gui sendInfoCharMoiToMe (-5) cho player {}", plReceive.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void charDie(Player pl) {
        if (pl == null || pl.location == null) {
            return;
        }
        Message msg = null;
        try {
            if (!pl.isPet && !pl.isBot && !pl.isNewPet && pl.isPl()) {
                msg = new Message(-17);
                msg.writer().writeByte((int) pl.id);
                msg.writer().writeShort(pl.location.x);
                msg.writer().writeShort(pl.location.y);
                pl.sendMessage(msg);
                msg.cleanup();
                msg = null;
            } else if (pl.isPet) {
                ((Pet) pl).lastTimeDie = System.currentTimeMillis();
            }
            msg = new Message(-8);
            msg.writer().writeShort((int) pl.id);
            msg.writer().writeByte(0); // cPk
            msg.writer().writeShort(pl.location.x);
            msg.writer().writeShort(pl.location.y);
            Service.gI().sendMessAnotherNotMeInMap(pl, msg);
            Service.gI().Send_Info_NV(pl);
        } catch (Exception e) {
            log.warn("Loi gui charDie (-17, -8) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void hsChar(Player pl, int hp, int mp) {
        if (pl == null || pl.nPoint == null) {
            return;
        }
        Message msg = null;
        try {
            pl.setJustRevivaled();
            pl.nPoint.setHp(hp);
            pl.nPoint.setMp(mp);
            if (pl.isPl()) {
                msg = new Message(-16);
                pl.sendMessage(msg);
                msg.cleanup();
                msg = null;
                PlayerService.gI().sendInfoHpMpMoney(pl);
            }

            msg = Service.gI().messageSubCommand((byte) 15);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeLong(hp);
            msg.writer().writeLong(mp);
            msg.writer().writeShort(pl.location.x);
            msg.writer().writeShort(pl.location.y);
            Service.gI().sendMessAllPlayerInMap(pl, msg);

            Service.gI().Send_Info_NV(pl);
            PlayerService.gI().sendInfoHpMp(pl);
            AchievementService.gI().checkDoneTask(pl, ConstAchievement.THANH_HOI_SINH);
        } catch (Exception e) {
            log.warn("Loi gui hsChar (-16) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void transport(Player pl) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-105);
            msg.writer().writeShort(pl.maxTime);
            msg.writer().writeByte(pl.type);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui Transport (-105) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void transport(Player pl, int type) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-105);
            msg.writer().writeShort(pl.maxTime);
            msg.writer().writeByte(type);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui Transport type (-105) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void getPlayerMenu(Player player, int playerId) {
        if (player == null || player.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-79);
            Player pl = player.zone.getPlayerInMap(playerId);
            if (pl != null && (pl.nPoint != null)) {
                msg.writer().writeInt(playerId);
                msg.writer().writeLong(pl.nPoint.power);
                msg.writer().writeUTF(Service.gI().getCurrStrLevel(pl));
                player.sendMessage(msg);
            }
        } catch (Exception e) {
            log.warn("Loi gui getPlayerMenu (-79) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void switchToCreateChar(MySession session) {
        if (session == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(2);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui switchToCreateChar (2) cho session {}", session.getIP(), e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendMessage(MySession session, int cmd, String path) {
        if (session == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(cmd);
            msg.writer().write(nro.utils.FileIO.readFile(path));
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendMessage cmd {} tu file {} cho session {}", cmd, path, session.getIP(), e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendPlayerMove(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-7);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeShort(player.location.x);
            msg.writer().writeShort(player.location.y);
            Service.gI().sendMessAnotherNotMeInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendPlayerMove (-7) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
