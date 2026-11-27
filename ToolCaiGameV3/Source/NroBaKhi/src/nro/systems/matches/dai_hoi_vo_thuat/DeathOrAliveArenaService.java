package nro.systems.matches.dai_hoi_vo_thuat;
import nro.systems.matches.dai_hoi_vo_thuat.DeathOrAliveArena;
import nro.systems.matches.giai_dau.DeathOrAliveArenaManager;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.network.Message;
import nro.consts.ConstNpc;
import java.io.IOException;
import nro.models.map.Map;
import nro.models.npc.Npc;
import nro.services.map.NpcManager;
import nro.services.InventoryService;
import nro.services.map.MapService;
import nro.services.Service;
import nro.services.map.ChangeMapService;
import static nro.utils.Util.setTimeout;

public class DeathOrAliveArenaService {

    private DeathOrAliveArenaService() {
    }

    private static final class Holder {
        private static final DeathOrAliveArenaService INSTANCE = new DeathOrAliveArenaService();
    }

    public static DeathOrAliveArenaService gI() {
        return Holder.INSTANCE;
    }

    public void startChallenge(Player player) {
        Zone zone = getMapChallenge(112);
        if (zone != null) {
            int cost = player.vdst.thoiVang;
            if (player.inventory.trySubGold(cost)) {
                InventoryService.gI().sendItemBags(player);
                player.vdst.thoiVang += 10;
                player.vdst.lastTimePK = System.currentTimeMillis();
            } else {
                Service.gI().sendThongBao(player, "Bạn không có đủ vàng !");
                return;
            }
            if (!zone.equals(player.zone)) {
                ChangeMapService.gI().changeMap(player, zone, player.location.x, 408);
            }
            setTimeout(() -> {
                Npc baHatMit = NpcManager.getNpc(ConstNpc.BA_HAT_MIT);
                DeathOrAliveArena vdst = new DeathOrAliveArena();
                vdst.setPlayer(player);
                vdst.setNpc(baHatMit);
                vdst.setRound(0);
                vdst.toTheNextRound();
                vdst.setZone(zone);
                vdst.setTimeTotal(0);
                DeathOrAliveArenaManager.gI().add(vdst);
                baHatMit.npcChat(player, "Số thứ tự của ngươi là 1 chuẩn bị thi đấu nhé.");
                Service.gI().releaseCooldownSkill(player);
                player.isPKDHVT = true;
                if (player.woodChest != null) {
                    player.woodChest.lastTimePKDHVT23 = System.currentTimeMillis();
                }
                vdst.endChallenge = false;
            }, 500);
        } else {
        }
    }

    public void sendTypePK(Player player, Player boss) {
        Message msg;
        try {
            msg = Service.gI().messageSubCommand((byte) 35);
            msg.writer().writeInt((int) boss.id);
            msg.writer().writeByte(3);
            player.sendMessage(msg);
            msg.cleanup();
        } catch (IOException e) {
        }
    }

    public Zone getMapChallenge(int mapId) {
        Map map = MapService.gI().getMapById(mapId);
        Zone zone = null;
        try {
            if (map != null) {
                int zoneId = 0;
                while (zoneId < map.zones.size()) {
                    Zone zonez = map.zones.get(zoneId);
                    if (DeathOrAliveArenaManager.gI().getVDST(zonez) == null) {
                        zone = zonez;
                        break;
                    }
                    zoneId++;
                }
            }
        } catch (Exception e) {
        }
        return zone;
    }
}
