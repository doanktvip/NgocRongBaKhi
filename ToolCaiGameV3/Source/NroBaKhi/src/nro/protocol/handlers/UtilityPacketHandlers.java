package nro.protocol.handlers;

import java.io.IOException;
import nro.data.DataGame;
import nro.models.boss.Boss;
import nro.models.boss.Boss_Manager.BossManager;
import nro.models.player.Player;
import nro.models.radar.Card;
import nro.network.Message;
import nro.network.MySession;
import nro.protocol.router.PacketRouter;
import nro.server.Controller;
import nro.services.AchievementService;
import nro.services.FlagBagService;
import nro.services.RadarService;
import nro.services.Service;
import nro.services.map.ChangeMapService;
import nro.systems.matches.dai_hoi_vo_thuat.SuperRankService;
import nro.utils.Logger;
import org.slf4j.LoggerFactory;

/**
 * Handles utility and secondary system packets:
 * cmd 127: Radar system
 * cmd -107: Show pet info
 * cmd -108: Change pet status
 * cmd -103: Flag UI & choose flag
 * cmd -62: Select flag bag icon
 * cmd -63: Flag bag effect
 * cmd -66: Send effect template
 * cmd -74: Download game resources
 * cmd -76: Confirm achievement reward
 * cmd -104: Input security PIN (ma bao ve)
 * cmd -118: SuperRank competition / Admin Yardrat teleport
 * cmd -38: Finish update confirmation
 *
 * @author By Antigravity
 */
public final class UtilityPacketHandlers {

    private static final org.slf4j.Logger log = LoggerFactory.getLogger(UtilityPacketHandlers.class);

    private UtilityPacketHandlers() {
    }

    public static void register(PacketRouter router) {
        // cmd 127: Radar
        router.register((byte) 127, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                byte actionRadar = msg.reader().readByte();
                switch (actionRadar) {
                    case 0:
                        RadarService.gI().sendRadar(player, player.Cards);
                        break;
                    case 1:
                        short idC = msg.reader().readShort();
                        Card card = player.Cards.stream().filter(r -> r != null && r.Id == idC).findFirst().orElse(null);
                        if (card != null) {
                            if (card.Level == 0) {
                                return;
                            }
                            if (card.Used == 0) {
                                if (player.Cards.stream().anyMatch(c -> c != null && c.Used == 1)) {
                                    Service.gI().sendThongBao(player, "Số thẻ sử dụng đã đạt tối đa");
                                    return;
                                }
                                card.Used = 1;
                            } else {
                                card.Used = 0;
                            }
                            RadarService.gI().Radar1(player, idC, card.Used);
                            Service.gI().point(player);
                        }
                        break;
                }
            } catch (IOException e) {
                log.warn("UtilityPacketHandler cmd -103 parse error: {}", e.getMessage());
            }
        });

        // cmd -107: Show pet info
        router.register((byte) -107, true, (MySession session, Message msg) -> {
            Player player = session.player;
            Service.gI().showInfoPet(player);
        });

        // cmd -108: Change pet status
        router.register((byte) -108, true, (MySession session, Message msg) -> {
            Player player = session.player;
            if (player.pet != null) {
                try {
                    player.pet.changeStatus(msg.reader().readByte());
                } catch (IOException e) {
                    log.warn("UtilityPacketHandler cmd -108 parse error: {}", e.getMessage());
                }
            }
        });

        // cmd -103: Flag UI and choose flag
        router.register((byte) -103, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                byte act = msg.reader().readByte();
                switch (act) {
                    case 0 -> Service.gI().openFlagUI(player);
                    case 1 -> Service.gI().chooseFlag(player, msg.reader().readByte());
                }
            } catch (IOException e) {
                log.warn("UtilityPacketHandler cmd -103 parse error: {}", e.getMessage());
            }
        });

        // cmd -62: Select flag bag icon
        router.register((byte) -62, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                FlagBagService.gI().sendIconFlagChoose(player, msg.reader().readByte());
            } catch (IOException e) {
                log.warn("UtilityPacketHandler cmd -62 parse error: {}", e.getMessage());
            }
        });

        // cmd -63: Flag bag effect
        router.register((byte) -63, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                byte fbid = msg.reader().readByte();
                int fbidz = fbid & 0xFF;
                FlagBagService.gI().sendIconEffectFlag(player, fbidz);
            } catch (IOException e) {
                log.warn("UtilityPacketHandler cmd -63 parse error: {}", e.getMessage());
            }
        });

        // cmd -66: Send effect template
        router.register((byte) -66, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                int effId = msg.reader().readShort();
                int idT = effId;
                if (player.zone == null) {
                    return;
                }
                int shenronType = player.zone.shenronType;
                if (idT == 25 && shenronType != -1 && player.zone.map.mapId != 0 && player.zone.map.mapId != 7 && player.zone.map.mapId != 14) {
                    idT = shenronType == 1 ? 59 : shenronType == 0 ? 59 : 60;
                }
                DataGame.sendEffectTemplate(session, effId, idT);
            } catch (IOException e) {
                log.warn("UtilityPacketHandler cmd -66 parse error: {}", e.getMessage());
            }
        });

        // cmd -74: Download game resources
        router.register((byte) -74, false, (MySession session, Message msg) -> {
            try {
                String ip = session.ipAddress;
                Logger.warning("Địa chỉ " + ip + " đang tải dữ liệu\n");
                byte type = msg.reader().readByte();
                if (type == 1) {
                    DataGame.sendSizeRes(session);
                } else if (type == 2) {
                    DataGame.sendRes(session);
                }
            } catch (IOException e) {
                log.warn("UtilityPacketHandler cmd -103 parse error: {}", e.getMessage());
            }
        });

        // cmd -76: Confirm achievement
        router.register((byte) -76, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                AchievementService.gI().confirmAchievement(player, msg.reader().readByte());
            } catch (IOException e) {
                log.warn("UtilityPacketHandler cmd -76 parse error: {}", e.getMessage());
            }
        });

        // cmd -104: Ma bao ve
        router.register((byte) -104, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                Service.gI().mabaove(player, msg.reader().readInt());
            } catch (IOException e) {
                log.warn("UtilityPacketHandler cmd -104 parse error: {}", e.getMessage());
            }
        });

        // cmd -118: SuperRank competition or Admin Yardrat teleport
        router.register((byte) -118, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                int id = msg.reader().readInt();
                int menuType = player.idMark.getMenuType();
                switch (menuType) {
                    case 0, 1, 2 -> SuperRankService.gI().competing(player, id);
                    default -> {
                        if (player.isAdmin()) {
                            Boss boss = BossManager.gI().getBoss(id);
                            if (boss != null) {
                                ChangeMapService.gI().changeMapYardrat(player, boss.zone, boss.location.x, boss.location.y);
                            }
                        } else {
                            Service.gI().sendThongBao(player, "Không thể thực hiện");
                        }
                    }
                }
            } catch (IOException e) {
                log.warn("UtilityPacketHandler cmd -103 parse error: {}", e.getMessage());
            }
        });

        // cmd -38: Finish update
        router.register((byte) -38, true, (MySession session, Message msg) -> {
            Player player = session.player;
            Controller.gI().finishUpdate(player);
        });
    }
}
