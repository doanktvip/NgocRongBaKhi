package nro.protocol.presenter;

import java.util.List;
import nro.consts.ConstMap;
import nro.models.mob.Mob;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.network.Message;
import nro.services.Service;
import nro.services.map.MapService;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói các gói tin chuyển map, chuyển khu, phi thuyền và đồng bộ hiệu ứng khi vào/ra map.
 */
public final class MapTransitionPresenter {

    private static final Logger log = LoggerFactory.getLogger(MapTransitionPresenter.class);

    private MapTransitionPresenter() {
    }

    private static final class Holder {
        private static final MapTransitionPresenter INSTANCE = new MapTransitionPresenter();
    }

    public static MapTransitionPresenter gI() {
        return Holder.INSTANCE;
    }

    public void openChangeMapTab(Player pl) {
        if (pl == null || pl.idMark == null) return;
        List<Zone> list = null;
        Message msg = null;
        try {
            msg = new Message(-91);
            switch (pl.idMark.getTypeChangeMap()) {
                case ConstMap.CHANGE_CAPSULE:
                    list = (pl.mapCapsule = MapService.gI().getMapCapsule(pl));
                    msg.writer().writeByte(list.size());
                    for (int i = 0; i < pl.mapCapsule.size(); i++) {
                        Zone zone = pl.mapCapsule.get(i);
                        if (i == 0 && pl.mapBeforeCapsule != null) {
                            msg.writer().writeUTF("Về chỗ cũ: " + zone.map.mapName);
                        } else if (zone.map.mapName.equals("Nhà Broly") || zone.map.mapName.equals("Nhà Gôhan")
                                || zone.map.mapName.equals("Nhà Moori")) {
                            msg.writer().writeUTF("Về nhà");
                        } else {
                            msg.writer().writeUTF(zone.map.mapName);
                        }
                        msg.writer().writeUTF(zone.map.planetName);
                    }
                    break;
                case ConstMap.CHANGE_BLACK_BALL:
                    list = (pl.mapBlackBall != null ? pl.mapBlackBall
                            : (pl.mapBlackBall = MapService.gI().getMapBlackBall()));
                    msg.writer().writeByte(list.size());
                    for (Zone zone : list) {
                        msg.writer().writeUTF(zone.map.mapName);
                        msg.writer().writeUTF(zone.map.planetName);
                    }
                    break;
                case ConstMap.CHANGE_MAP_MA_BU:
                    list = (pl.mapMaBu != null ? pl.mapMaBu
                            : (pl.mapMaBu = MapService.gI().getMapMaBu()));
                    msg.writer().writeByte(list.size());
                    for (Zone zone : list) {
                        msg.writer().writeUTF(zone.map.mapName);
                        msg.writer().writeUTF(zone.map.planetName);
                    }
                    break;
            }
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui openChangeMapTab (-91) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openZoneUI(Player pl) {
        if (pl == null || pl.zone == null || pl.zone.map == null) return;
        Message msg = null;
        try {
            msg = new Message(29);
            msg.writer().writeByte(pl.zone.map.zones.size());
            for (Zone zone : pl.zone.map.zones) {
                msg.writer().writeByte(zone.zoneId);
                int numPlayers = zone.getNumOfPlayers();
                msg.writer().writeByte((numPlayers < 5 ? 0 : (numPlayers < 8 ? 1 : 2)));
                msg.writer().writeByte(numPlayers);
                msg.writer().writeByte(zone.maxPlayer);
                if (zone.isCompeting) {
                    msg.writer().writeByte(1);
                    msg.writer().writeUTF(zone.rankName1);
                    msg.writer().writeInt(zone.rank1);
                    msg.writer().writeUTF(zone.rankName2);
                    msg.writer().writeInt(zone.rank2);
                } else {
                    msg.writer().writeByte(0);
                }
            }
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui openZoneUI (29) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectMeToMap(Player player) {
        if (player == null) return;
        Message msg = null;
        try {
            if (player.effectSkill.isShielding) {
                msg = new Message(-124);
                msg.writer().writeByte(1);
                msg.writer().writeByte(0);
                msg.writer().writeByte(33);
                msg.writer().writeInt((int) player.id);
                Service.gI().sendMessAnotherNotMeInMap(player, msg);
                msg.cleanup();
            }

            if (player.mobMe != null) {
                msg = new Message(-95);
                msg.writer().writeByte(0);
                msg.writer().writeInt((int) player.id);
                msg.writer().writeShort(player.mobMe.tempId);
                msg.writer().writeLong(player.mobMe.point.gethp());
                Service.gI().sendMessAnotherNotMeInMap(player, msg);
                msg.cleanup();
            }
            if (player.pet != null && player.pet.mobMe != null) {
                msg = new Message(-95);
                msg.writer().writeByte(0);
                msg.writer().writeInt((int) player.pet.mobMe.id);
                msg.writer().writeShort(player.pet.mobMe.tempId);
                msg.writer().writeLong(player.pet.mobMe.point.gethp());
                Service.gI().sendMessAnotherNotMeInMap(player, msg);
                msg.cleanup();
            }
        } catch (Exception e) {
            log.warn("Loi gui sendEffectMeToMap cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectMapToMe(Player player) {
        if (player == null || player.zone == null) return;
        Message msg = null;
        try {
            for (Mob mob : player.zone.mobs) {
                if (mob.isDie()) {
                    continue;
                }
                if (mob.effectSkill.isThoiMien) {
                    msg = new Message(-124);
                    msg.writer().writeByte(1);
                    msg.writer().writeByte(1);
                    msg.writer().writeByte(41);
                    msg.writer().writeByte(mob.id);
                    player.sendMessage(msg);
                    msg.cleanup();
                }
                if (mob.effectSkill.isSocola) {
                    msg = new Message(-112);
                    msg.writer().writeByte(1);
                    msg.writer().writeByte(mob.id);
                    msg.writer().writeShort(4133);
                    player.sendMessage(msg);
                    msg.cleanup();
                }
                if (mob.effectSkill.isStun || mob.effectSkill.isBlindDCTT) {
                    msg = new Message(-124);
                    msg.writer().writeByte(1);
                    msg.writer().writeByte(1);
                    msg.writer().writeByte(40);
                    msg.writer().writeByte(mob.id);
                    player.sendMessage(msg);
                    msg.cleanup();
                }
            }
        } catch (Exception e) {
            log.warn("Loi gui sendEffectMapToMe (mobs) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
                msg = null;
            }
        }
        try {
            List<Player> players = player.zone.getHumanoids();
            for (Player pl : players) {
                if (!player.equals(pl)) {
                    if (pl.effectSkill.isShielding) {
                        msg = new Message(-124);
                        msg.writer().writeByte(1);
                        msg.writer().writeByte(0);
                        msg.writer().writeByte(33);
                        msg.writer().writeInt((int) pl.id);
                        player.sendMessage(msg);
                        msg.cleanup();
                    }
                    if (pl.effectSkill.isThoiMien) {
                        msg = new Message(-124);
                        msg.writer().writeByte(1);
                        msg.writer().writeByte(0);
                        msg.writer().writeByte(41);
                        msg.writer().writeInt((int) pl.id);
                        player.sendMessage(msg);
                        msg.cleanup();
                    }
                    if (pl.effectSkill.isBlindDCTT || pl.effectSkill.isStun) {
                        msg = new Message(-124);
                        msg.writer().writeByte(1);
                        msg.writer().writeByte(0);
                        msg.writer().writeByte(40);
                        msg.writer().writeInt((int) pl.id);
                        msg.writer().writeByte(0);
                        msg.writer().writeByte(32);
                        player.sendMessage(msg);
                        msg.cleanup();
                    }

                    if (pl.effectSkill.useTroi) {
                        if (pl.effectSkill.plAnTroi != null) {
                            msg = new Message(-124);
                            msg.writer().writeByte(1);
                            msg.writer().writeByte(0);
                            msg.writer().writeByte(32);
                            msg.writer().writeInt((int) pl.effectSkill.plAnTroi.id);
                            msg.writer().writeInt((int) pl.id);
                            player.sendMessage(msg);
                            msg.cleanup();
                        }
                        if (pl.effectSkill.mobAnTroi != null) {
                            msg = new Message(-124);
                            msg.writer().writeByte(1);
                            msg.writer().writeByte(1);
                            msg.writer().writeByte(32);
                            msg.writer().writeByte(pl.effectSkill.mobAnTroi.id);
                            msg.writer().writeInt((int) pl.id);
                            player.sendMessage(msg);
                            msg.cleanup();
                        }
                    }
                    if (pl.mobMe != null) {
                        msg = new Message(-95);
                        msg.writer().writeByte(0);
                        msg.writer().writeInt((int) pl.id);
                        msg.writer().writeShort(pl.mobMe.tempId);
                        msg.writer().writeLong(pl.mobMe.point.gethp());
                        player.sendMessage(msg);
                        msg.cleanup();
                    }
                }
            }
        } catch (Exception e) {
            log.warn("Loi gui sendEffectMapToMe (players) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void spaceShipArrive(Player player, byte typeSendMSG, byte typeSpace) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-65);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeByte(typeSpace);
            switch (typeSendMSG) {
                case 0:
                    Service.gI().sendMessAllPlayerInMap(player, msg);
                    break;
                case 1:
                    player.sendMessage(msg);
                    break;
                case 2:
                    Service.gI().sendMessAnotherNotMeInMap(player, msg);
                    break;
            }
        } catch (Exception e) {
            log.warn("Loi gui spaceShipArrive (-65) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendExitMap(Player player) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-6);
            msg.writer().writeInt((int) player.id);
            Service.gI().sendMessAnotherNotMeInMap(player, msg);
            player.zone = null;
        } catch (Exception e) {
            log.warn("Loi gui sendExitMap (-6) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void effectChangeMap(Player player, int seconds, byte type) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-105);
            msg.writer().writeShort(seconds);
            msg.writer().writeByte(type);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui effectChangeMap (-105) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
