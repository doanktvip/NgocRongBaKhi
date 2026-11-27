package nro.protocol.handlers;

import java.io.IOException;
import nro.consts.ConstMap;
import nro.models.map.timed_map.BlackBallWarService;
import nro.models.player.Player;
import nro.protocol.router.PacketRouter;
import nro.services.AchievementService;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.func.UseItem;
import nro.services.map.ChangeMapService;
import nro.services.map.MapService;
import nro.utils.Util;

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
                } catch (IOException ignored) {
                }
                if (player.zone != null && MapService.gI().isMapBlackBallWar(player.zone.map.mapId)
                        && Util.getDistance(player.location.x, player.location.y, toX, toY) > 500) {
                    return;
                }
                if (b == 1) {
                    AchievementService.gI().checkDoneTaskFly(player, player.location.x - toX);
                }
            } catch (IOException ignored) {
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
                if (player.type == 0 && player.maxTime == 30) {
                    ChangeMapService.gI().changeMapBySpaceShip(player, 102, -1, Util.nextInt(60, 200));
                    player.idMark.setGotoFuture(false);
                } else if (player.type == 1 && player.maxTime == 5) {
                    if (player.idMark != null && player.idMark.isGoToBDKB()) {
                        ChangeMapService.gI().changeMap(player, MapService.gI().getMapCanJoin(player, 135, -1), 35, 35);
                        player.idMark.setGoToBDKB(false);
                        nro.services.ItemTimeService.gI().sendTextBanDoKhoBau(player);
                    }
                } else if (player.type == 2 && player.maxTime == 5) {
                    if (MapService.gI().isMapHanhTinhThucVat(player.zone.map.mapId)) {
                        ChangeMapService.gI().changeMap(player, 80, -1, -1, 5);
                    } else {
                        ChangeMapService.gI().changeMap(player, 160, -1, -1, 5);
                    }
                } else if (player.type == 3 && player.maxTime == 5) {
                    if (player.idMark != null && player.idMark.getZoneKhiGasHuyDiet() != null) {
                        ChangeMapService.gI().changeMap(player, player.idMark.getZoneKhiGasHuyDiet(), player.idMark.getXMapKhiGasHuyDiet(), player.idMark.getYMapKhiGasHuyDiet());
                        player.idMark.setZoneKhiGasHuyDiet(null);
                    }
                } else if (player.type == 4 && player.maxTime == 5) {
                    if (player.idMark != null && player.idMark.isGoToKGHD()) {
                        ChangeMapService.gI().changeMap(player, MapService.gI().getMapCanJoin(player, 149, -1), 100 + (Util.nextInt(-10, 10)), 336);
                        player.idMark.setGoToKGHD(false);
                    }
                } else if (player.type == 5 && player.maxTime == 5) {
                    ChangeMapService.gI().changeMap(player, MapService.gI().getMapCanJoin(player, 156, -1), 100 + (Util.nextInt(-10, 10)), 336);
                }
            }
        });
    }
}
