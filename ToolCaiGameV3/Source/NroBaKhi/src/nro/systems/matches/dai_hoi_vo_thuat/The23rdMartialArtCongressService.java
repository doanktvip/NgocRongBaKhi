package nro.systems.matches.dai_hoi_vo_thuat;
import nro.systems.matches.giai_dau.The23rdMartialArtCongressManager;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.systems.matches.dai_hoi_vo_thuat.The23rdMartialArtCongress;
import nro.network.Message;
import nro.services.map.MapService;
import nro.services.Service;
import java.util.concurrent.TimeUnit;
import nro.services.map.ChangeMapService;
import nro.shared.concurrency.GameScheduler;

public class The23rdMartialArtCongressService {

    private static final class Holder {
        private static final The23rdMartialArtCongressService INSTANCE = new The23rdMartialArtCongressService();
    }

    public static The23rdMartialArtCongressService gI() {
        return Holder.INSTANCE;
    }

    public void startChallenge(Player player) {
        if (The23rdMartialArtCongressManager.gI().plCheck(player)) {
            return;
        }
        Zone zone = getMapChallenge(129);
        if (zone != null) {
            ChangeMapService.gI().changeMap(player, zone, player.location.x, 360);
            setTimeout(() -> {
                The23rdMartialArtCongress mc = new The23rdMartialArtCongress();
                mc.setZone(zone);
                mc.setPlayer(player);
                mc.setNpc(zone.getNpc());
                mc.setRound(player.woodChest != null ? player.woodChest.level : 0);
                mc.toTheNextRound();
                The23rdMartialArtCongressManager.gI().add(mc);
                Service.gI().sendThongBao(player, "Số thứ tự của ngươi là 1 chuẩn bị thi đấu nhé.");
                Service.gI().releaseCooldownSkill(player);
                player.isPKDHVT = true;
                if (player.woodChest != null) {
                    player.woodChest.lastTimePKDHVT23 = System.currentTimeMillis();
                }
                mc.endChallenge = false;
            }, 500);
        } else {
        }
    }

    public static void setTimeout(Runnable runnable, int delay) {
        GameScheduler.gI().schedule(runnable, delay, TimeUnit.MILLISECONDS);
    }

    public void sendTypePK(Player player, Player boss) {
        Message msg;
        try {
            msg = Service.gI().messageSubCommand((byte) 35);
            msg.writer().writeInt((int) boss.id);
            msg.writer().writeByte(3);
            player.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
        }
    }

    public Zone getMapChallenge(int mapId) {
        Zone map = MapService.gI().getMapWithRandZone(mapId);
        if (map.getNumOfBosses() < 1) {
            return map;
        }
        return null;
    }
}
