package nro.protocol.presenter;

import java.util.ArrayList;
import java.util.List;
import nro.consts.ConstMob;
import nro.models.boss.BossID;
import nro.models.map.ItemMap;
import nro.models.map.WayPoint;
import nro.models.map.Zone;
import nro.models.mob.Mob;
import nro.models.npc.Npc;
import nro.models.player.Player;
import nro.network.Message;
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
            msg.writer().writeInt(plInfo.nPoint.hp);
            msg.writer().writeInt(plInfo.nPoint.hpMax);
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
                    msg.writer().writeInt(mob.point.gethp());
                    msg.writer().writeByte(mob.level);
                    msg.writer().writeInt(mob.point.getHpFull());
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
}
