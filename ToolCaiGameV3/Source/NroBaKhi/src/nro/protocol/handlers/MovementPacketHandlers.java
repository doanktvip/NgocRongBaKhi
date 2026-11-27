package nro.protocol.handlers;

import java.io.IOException;
import nro.consts.ConstMap;
import nro.models.map.timed_map.BlackBallWarService;
import nro.models.player.Player;
import nro.protocol.router.PacketRouter;
import nro.services.AchievementService;
import nro.services.ItemTimeService;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.func.UseItem;
import nro.services.map.ChangeMapService;
import nro.services.map.MapService;
import nro.utils.Util;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Handler điều phối các gói tin di chuyển, đổi khu, đổi map, hồi sinh:
 * - Cmd -7: Người chơi di chuyển (PlayerMove)
 * - Cmd 21: Đổi khu (ChangeZone)
 * - Cmd 29: Mở danh sách khu (OpenZoneUI)
 * - Cmd -15: Về nhà bằng phi thuyền (GoHome)
 * - Cmd -16: Hồi sinh tại chỗ (Revive)
 * - Cmd -39: Hoàn tất nạp bản đồ (FinishLoadMap)
 * - Cmd -33, -23: Đi qua điểm dịch chuyển bản đồ (ChangeMapWaypoint)
 * - Cmd -91: Dịch chuyển bằng Capsule / Ngọc rồng đen
 * - Cmd -105: Di chuyển bằng tàu vũ trụ đặc biệt (BDKB, KGHD, HanhTinhThucVat...)
 */
public final class MovementPacketHandlers {

    private static final Logger log = LoggerFactory.getLogger(MovementPacketHandlers.class);
    private static final int MAX_BLACK_BALL_MOVE_DISTANCE = 500;
    private static final int MAX_TIME_FUTURE_SHIP = 30;
    private static final int MAX_TIME_SPECIAL_SHIP = 5;
    private static final short BDKB_SPAWN_X = 35;
    private static final short BDKB_SPAWN_Y = 35;
    private static final int INSTANCE_SPAWN_BASE_X = 100;
    private static final int INSTANCE_SPAWN_Y = 336;
    private static final short TELEPORT_SHIP_TYPE = 5;

    private MovementPacketHandlers() {
    }

    public static void register(PacketRouter router) {
        // Cmd -7: Người chơi di chuyển
        router.register((byte) -7, true, (session, msg) -> {
            Player player = session.player;
            if (player == null) {
                return;
            }
            if (player.isDie()) {
                Service.gI().charDie(player);
                return;
            }
            if (player.effectSkill.isHaveEffectSkill()) {
                return;
            }
            int toX = player.location.x;
            int toY = player.location.y;
            try {
                byte b = msg.reader().readByte();
                toX = msg.reader().readShort();
                try {
                    toY = msg.reader().readShort();
                } catch (IOException ex) {
                    log.debug("Player {} move packet without short Y", player.id, ex);
                }
                if (player.zone != null && MapService.gI().isMapBlackBallWar(player.zone.map.mapId)
                        && Util.getDistance(player.location.x, player.location.y, toX, toY) > MAX_BLACK_BALL_MOVE_DISTANCE) {
                    return;
                }
                if (b == 1) {
                    AchievementService.gI().checkDoneTaskFly(player, player.location.x - toX);
                }
            } catch (IOException ex) {
                log.debug("Malformed move packet from player {}", player.id, ex);
            }
            PlayerService.gI().playerMove(player, toX, toY);
        });

        // Cmd 21: Đổi khu vực
        router.register((byte) 21, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                int zoneId = msg.reader().readByte();
                ChangeMapService.gI().changeZone(player, zoneId);
            }
        });

        // Cmd 29: Mở giao diện chọn khu
        router.register((byte) 29, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                ChangeMapService.gI().openZoneUI(player);
            }
        });

        // Cmd -15: Về nhà bằng tàu vũ trụ
        router.register((byte) -15, true, (session, msg) -> {
            Player player = session.player;
            if (player != null && player.zone != null && player.zone.map != null) {
                int mapId = MapService.gI().isMapMaBu(player.zone.map.mapId) ? 114 : player.gender + 21;
                ChangeMapService.gI().changeMapBySpaceShip(player, mapId, 0, -1);
            }
        });

        // Cmd -16: Hồi sinh
        router.register((byte) -16, true, (session, msg) -> {
            Player player = session.player;
            if (player != null && !player.isPKDHVT) {
                PlayerService.gI().hoiSinh(player);
            }
        });

        // Cmd -39: Hoàn tất nạp bản đồ
        router.register((byte) -39, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                ChangeMapService.gI().finishLoadMap(player);
            }
        });

        // Cmd -33 & -23: Đổi map qua waypoint
        router.register((byte) -33, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                ChangeMapService.gI().changeMapWaypoint(player);
                Service.gI().hideWaitDialog(player);
            }
        });
        router.register((byte) -23, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                ChangeMapService.gI().changeMapWaypoint(player);
                Service.gI().hideWaitDialog(player);
            }
        });

        // Cmd -91: Dịch chuyển Capsule hoặc Sao đen
        router.register((byte) -91, true, (session, msg) -> {
            Player player = session.player;
            if (player != null && player.idMark != null) {
                byte mapIndex = msg.reader().readByte();
                switch (player.idMark.getTypeChangeMap()) {
                    case ConstMap.CHANGE_CAPSULE -> UseItem.gI().choseMapCapsule(player, mapIndex);
                    case ConstMap.CHANGE_BLACK_BALL -> BlackBallWarService.gI().changeMap(player, mapIndex);
                }
            }
        });

        // Cmd -105: Di chuyển bằng tàu không gian đặc biệt
        router.register((byte) -105, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                if (player.type == 0 && player.maxTime == MAX_TIME_FUTURE_SHIP) {
                    ChangeMapService.gI().changeMapBySpaceShip(player, ConstMap.NHA_BUNMA, -1, Util.nextInt(60, 200));
                    player.idMark.setGotoFuture(false);
                } else if (player.type == 1 && player.maxTime == MAX_TIME_SPECIAL_SHIP) {
                    if (player.idMark != null && player.idMark.isGoToBDKB()) {
                        ChangeMapService.gI().changeMap(player, MapService.gI().getMapCanJoin(player, ConstMap.DONG_HAI_TAC, -1), BDKB_SPAWN_X, BDKB_SPAWN_Y);
                        player.idMark.setGoToBDKB(false);
                        ItemTimeService.gI().sendTextBanDoKhoBau(player);
                    }
                } else if (player.type == 2 && player.maxTime == MAX_TIME_SPECIAL_SHIP) {
                    if (MapService.gI().isMapHanhTinhThucVat(player.zone.map.mapId)) {
                        ChangeMapService.gI().changeMap(player, ConstMap.NUI_KHI_VANG, -1, -1, TELEPORT_SHIP_TYPE);
                    } else {
                        ChangeMapService.gI().changeMap(player, ConstMap.KHU_HANG_DONG, -1, -1, TELEPORT_SHIP_TYPE);
                    }
                } else if (player.type == 3 && player.maxTime == MAX_TIME_SPECIAL_SHIP) {
                    if (player.idMark != null && player.idMark.getZoneKhiGasHuyDiet() != null) {
                        ChangeMapService.gI().changeMap(player, player.idMark.getZoneKhiGasHuyDiet(), player.idMark.getXMapKhiGasHuyDiet(), player.idMark.getYMapKhiGasHuyDiet());
                        player.idMark.setZoneKhiGasHuyDiet(null);
                    }
                } else if (player.type == 4 && player.maxTime == MAX_TIME_SPECIAL_SHIP) {
                    if (player.idMark != null && player.idMark.isGoToKGHD()) {
                        ChangeMapService.gI().changeMap(player, MapService.gI().getMapCanJoin(player, ConstMap.KHI_GAS_HUY_DIET_149, -1), INSTANCE_SPAWN_BASE_X + (Util.nextInt(-10, 10)), INSTANCE_SPAWN_Y);
                        player.idMark.setGoToKGHD(false);
                    }
                } else if (player.type == 5 && player.maxTime == MAX_TIME_SPECIAL_SHIP) {
                    ChangeMapService.gI().changeMap(player, MapService.gI().getMapCanJoin(player, ConstMap.MAP_UP_PORATA_156, -1), INSTANCE_SPAWN_BASE_X + (Util.nextInt(-10, 10)), INSTANCE_SPAWN_Y);
                }
            }
        });
    }
}
