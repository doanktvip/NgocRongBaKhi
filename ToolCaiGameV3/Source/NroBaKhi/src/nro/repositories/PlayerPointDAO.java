package nro.repositories;

import java.sql.ResultSet;
import nro.data.LocalResultSet;
import nro.models.npc.MagicTree;
import nro.models.player.Location;
import nro.models.player.NPoint;
import nro.models.player.Player;
import nro.services.map.ChangeMapService;
import nro.services.map.MapService;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Sub-DAO chuyên trách nạp và tuần tự hóa (serialize) dữ liệu Tọa độ, Chỉ số & Cây đậu thần:
 * - data_location: Tọa độ map, x, y
 * - data_point: 14 chỉ số sức mạnh, tiềm năng, hp, mp, dame, giáp...
 * - data_magic_tree: Đậu thần (cấp độ, số hạt, thời gian thu hoạch/nâng cấp)
 */
public class PlayerPointDAO {

    public static String serializeLocation(Location loc, int mapId) {
        return serializeLocation(loc, mapId, loc.x, loc.y);
    }

    public static String serializeLocation(Location loc, int mapId, int x, int y) {
        JSONArray arr = new JSONArray();
        arr.add(mapId);
        arr.add(x);
        arr.add(y);
        return arr.toJSONString();
    }

    public static String serializeLocation(Player player) {
        if (player == null || player.location == null) {
            return "[21, 300, 336]";
        }
        int mapId = player.mapIdBeforeLogout;
        int x = player.location.x;
        int y = player.location.y;

        if (player.isDie()) {
            mapId = player.gender + 21;
            x = 300;
            y = 336;
        } else {
            if (MapService.gI().isMapDoanhTrai(mapId)
                    || MapService.gI().isMapBlackBallWar(mapId)
                    || ChangeMapService.gI().checkMapCanJoin(player, MapService.gI().getMapCanJoin(player, mapId, 0)) == null) {
                mapId = player.gender + 21;
                x = 300;
                y = 336;
            }
        }
        return serializeLocation(player.location, mapId, x, y);
    }

    public static String serializePoint(NPoint np) {
        return serializePoint(np, np.hp, np.mp);
    }

    public static String serializePoint(NPoint np, long hp, long mp) {
        JSONArray arr = new JSONArray();
        if (np != null) {
            arr.add(np.limitPower);
            arr.add(np.power);
            arr.add(np.tiemNang);
            arr.add(np.stamina);
            arr.add(np.maxStamina);
            arr.add(np.hpg);
            arr.add(np.mpg);
            arr.add(np.dameg);
            arr.add(np.defg);
            arr.add(np.critg);
            arr.add(np.critdragon);
            arr.add(0);
            arr.add(hp);
            arr.add(mp);
        }
        return arr.toJSONString();
    }

    public static String serializePoint(Player player) {
        if (player == null || player.nPoint == null) {
            return "[]";
        }
        long hp = player.nPoint.hp;
        long mp = player.nPoint.mp;
        if (player.isDie()) {
            hp = 1;
            mp = 1;
        }
        return serializePoint(player.nPoint, hp, mp);
    }

    public static String serializeMagicTree(MagicTree mt) {
        JSONArray arr = new JSONArray();
        if (mt != null) {
            arr.add(mt.level);
            arr.add(mt.currPeas);
            arr.add(mt.isUpgrade ? 1 : 0);
            arr.add(mt.lastTimeHarvest);
            arr.add(mt.lastTimeUpgrade);
        } else {
            long now = System.currentTimeMillis();
            arr.add(1);
            arr.add(5);
            arr.add(0);
            arr.add(now);
            arr.add(now);
        }
        return arr.toJSONString();
    }

    public static void loadLocation(Player player, String jsonLocation) {
        if (player == null || jsonLocation == null || jsonLocation.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonLocation);
            int mapId = Integer.parseInt(String.valueOf(dataArray.get(0)));
            player.location.x = Integer.parseInt(String.valueOf(dataArray.get(1)));
            player.location.y = Integer.parseInt(String.valueOf(dataArray.get(2)));
            player.location.lastTimeplayerMove = System.currentTimeMillis();

            if (mapId == 51 || MapService.gI().isMapDoanhTrai(mapId)
                    || MapService.gI().isMapBlackBallWar(mapId)
                    || MapService.gI().isMapSieuThanhThuy(mapId)
                    || MapService.gI().isMapMabu2H(mapId)) {
                mapId = player.gender + 21;
                player.location.x = 300;
                player.location.y = 336;
            }
            if (MapService.gI().isMapMaBu(mapId)) {
                if (!TimeUtil.isMabuOpen()) {
                    mapId = player.gender + 21;
                    player.location.x = 300;
                    player.location.y = 336;
                }
            }
            if (mapId == 112) {
                player.location.y = 408;
            } else if (mapId == 129 || mapId == 113) {
                player.location.y = 360;
            }
            if (mapId == 49) {
                mapId = 45;
                player.location.x = 359;
                player.location.y = 408;
            }

            player.location.mapId = mapId;
            player.zone = MapService.gI().getMapCanJoin(player, mapId, -1);
        } catch (Exception e) {
            Logger.logException(PlayerPointDAO.class, e, "Lỗi load data_location player=" + player.name);
        }
    }

    public static void loadPoint(Player player, String jsonPoint) {
        if (player == null || jsonPoint == null || jsonPoint.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonPoint);
            player.nPoint.limitPower = Byte.parseByte(String.valueOf(dataArray.get(0)));
            player.nPoint.power = Long.parseLong(String.valueOf(dataArray.get(1)));
            player.nPoint.tiemNang = Long.parseLong(String.valueOf(dataArray.get(2)));
            player.nPoint.stamina = Short.parseShort(String.valueOf(dataArray.get(3)));
            player.nPoint.maxStamina = Short.parseShort(String.valueOf(dataArray.get(4)));
            player.nPoint.hpg = Integer.parseInt(String.valueOf(dataArray.get(5)));
            player.nPoint.mpg = Integer.parseInt(String.valueOf(dataArray.get(6)));
            player.nPoint.dameg = Integer.parseInt(String.valueOf(dataArray.get(7)));
            player.nPoint.defg = Integer.parseInt(String.valueOf(dataArray.get(8)));
            player.nPoint.critg = Byte.parseByte(String.valueOf(dataArray.get(9)));
            player.nPoint.critdragon = Byte.parseByte(String.valueOf(dataArray.get(10)));
            // dataArray.get(11): Năng động
            player.nPoint.hp = Integer.parseInt(String.valueOf(dataArray.get(12)));
            player.nPoint.mp = Integer.parseInt(String.valueOf(dataArray.get(13)));
        } catch (Exception e) {
            Logger.logException(PlayerPointDAO.class, e, "Lỗi load data_point player=" + player.name);
        }
    }

    public static void loadMagicTree(Player player, String jsonMagicTree) {
        if (player == null || jsonMagicTree == null || jsonMagicTree.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonMagicTree);
            byte level = Byte.parseByte(String.valueOf(dataArray.get(0)));
            byte currPea = Byte.parseByte(String.valueOf(dataArray.get(1)));
            boolean isUpgrade = Byte.parseByte(String.valueOf(dataArray.get(2))) == 1;
            long lastTimeHarvest = Long.parseLong(String.valueOf(dataArray.get(3)));
            long lastTimeUpgrade = Long.parseLong(String.valueOf(dataArray.get(4)));
            player.magicTree = new MagicTree(player, level, currPea, lastTimeHarvest, isUpgrade, lastTimeUpgrade);
        } catch (Exception e) {
            Logger.logException(PlayerPointDAO.class, e, "Lỗi load data_magic_tree player=" + player.name);
        }
    }

    public static void loadAll(Player player, ResultSet rs) {
        try {
            loadLocation(player, rs.getString("data_location"));
            loadPoint(player, rs.getString("data_point"));
            loadMagicTree(player, rs.getString("data_magic_tree"));
        } catch (Exception e) {
            Logger.logException(PlayerPointDAO.class, e, "Lỗi loadAll Point & Location player=" + (player != null ? player.name : "null"));
        }
    }

    public static void loadAll(Player player, LocalResultSet rs) {
        try {
            loadLocation(player, rs.getString("data_location"));
            loadPoint(player, rs.getString("data_point"));
            loadMagicTree(player, rs.getString("data_magic_tree"));
        } catch (Exception e) {
            Logger.logException(PlayerPointDAO.class, e, "Lỗi loadAll Point & Location player=" + (player != null ? player.name : "null"));
        }
    }
}
