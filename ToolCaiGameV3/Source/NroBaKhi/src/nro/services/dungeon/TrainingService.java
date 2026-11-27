package nro.services.dungeon;

import nro.models.boss.Boss;
import nro.models.boss.BossID;
import nro.models.boss.luyen_tap_tu_dong.Karin;
import nro.models.boss.luyen_tap_tu_dong.KhiBubbles;
import nro.models.boss.luyen_tap_tu_dong.MrPoPo;
import nro.models.boss.luyen_tap_tu_dong.ThanVuTru;
import nro.models.boss.luyen_tap_tu_dong.ThuongDe;
import nro.models.boss.luyen_tap_tu_dong.ToSuKaio;
import nro.models.boss.luyen_tap_tu_dong.Whis;
import nro.models.boss.luyen_tap_tu_dong.Yajiro;
import nro.consts.ConstNpc;
import java.util.concurrent.Executors;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.services.map.MapService;
import nro.services.map.NpcService;
import nro.services.Service;
import nro.services.map.ChangeMapService;
import nro.utils.Logger;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 * 
 */

public class TrainingService {

    private TrainingService() {
    }

    private static class Holder {
        private static final TrainingService INSTANCE = new TrainingService();
    }

    public static TrainingService gI() {
        return Holder.INSTANCE;
    }

    public Player getNonInteractiveNPC(Zone zone, int id) {
        for (Player pl : zone.getNonInteractiveNPCs()) {
            if (pl != null && pl.id == id) {
                return pl;
            }
        }
        return null;
    }

    public int getNpc(int BossId) {
        switch (BossId) {
            case BossID.KARIN -> {
                return ConstNpc.THAN_MEO_KARIN;
            }
            case BossID.THUONG_DE -> {
                return ConstNpc.THUONG_DE;
            }
            case BossID.THAN_VU_TRU -> {
                return ConstNpc.THAN_VU_TRU;
            }
            case BossID.TO_SU_KAIO -> {
                return ConstNpc.TO_SU_KAIO;
            }
            case BossID.WHIS -> {
                return ConstNpc.WHIS;
            }
        }
        return -1;
    }

    public void luyenTapEnd(Player pl, int bossID) {
        if (getNpc(bossID) != -1) {
            Service.gI().sendHideNpc(pl, getNpc(bossID), false);
        }
    }

    public Boss callBoss(Player pl, int bossID, boolean isThachDau) {
        try {
            pl.isThachDau = isThachDau;
            if (getNpc(bossID) != -1) {
                Service.gI().sendHideNpc(pl, getNpc(bossID), true);
            }
            switch (bossID) {
                case BossID.KARIN -> {
                    return new Karin(pl);
                }
                case BossID.YAJIRO -> {
                    return new Yajiro(pl);
                }
                case BossID.MRPOPO -> {
                    return new MrPoPo(pl);
                }
                case BossID.THUONG_DE -> {
                    ChangeMapService.gI().changeMap(pl, MapService.gI().getMapCanJoin(pl, 49, 0), 362, 408);
                    return new ThuongDe(pl);
                }
                case BossID.KHI_BUBBLES -> {
                    return new KhiBubbles(pl);
                }
                case BossID.THAN_VU_TRU -> {
                    return new ThanVuTru(pl);
                }
                case BossID.TO_SU_KAIO -> {
                    return new ToSuKaio(pl);
                }
                case BossID.WHIS -> {
                    return new Whis(pl);
                }
            }
        } catch (Exception e) {
            Logger.logException(TrainingService.class, e);
        }
        return null;
    }

    public int getTnsmMoiPhut(Player player) {
        int level = player.offlineTraining != null ? player.offlineTraining.level : 0;
        int tnsm = player.offlineTraining != null ? player.offlineTraining.tnsm : 0;
        return switch (level) {
            case 0 ->
                20;
            case 1 ->
                40;
            case 2 ->
                80;
            case 3 ->
                160;
            case 4 ->
                320;
            case 5 ->
                640;
            default ->
                tnsm > 1280 ? tnsm : 1280;
        };
    }

    public void tangTnsmLuyenTap(Player player, long tnsm) {
        if (player.isPl() && player.offlineTraining != null) {
            player.offlineTraining.tnsm += Math.max(100, tnsm / (100 * (Service.gI().getCurrLevel(player) + 1)));
            if (player.offlineTraining.tnsm > 10_000_000) {
                player.offlineTraining.tnsm = 10_000_000;
            }
        }
    }

    public void tnsmLuyenTapUp(Player player) {
        if (player.offlineTraining == null) {
            return;
        }
        long tnsm;
        int time = (int) ((System.currentTimeMillis() - player.offlineTraining.lastTimeOffline) / 1000);
        if (time > 60) {
            tnsm = ((long) getTnsmMoiPhut(player) * (long) ((time > 86400 ? 86400 : time)) / 60);
            if (MapService.gI().isMapLuyenTap(player.zone.map.mapId)) {
                NpcService.gI().createTutorial(player, -1, "Bạn tăng được " + Util.numberToMoney(tnsm) + " sức mạnh trong thời gian " + (time / 60) + " phút tập luyện Offline");
                Service.gI().addSMTN(player, (byte) 2, tnsm, false);
            } else if (player.offlineTraining.autoTrain && time > 1800) {
                if (player.inventory.getGem() > 1) {
                    Thread.ofVirtual().name("AutoTraining-" + player.name).start(() -> {
                        try {
                            player.inventory.subGem(1);
                            Thread.sleep(1000);
                            if (player.zone == null) {
                                return;
                            }
                            player.lastMapOffline = player.zone.map.mapId;
                            player.lastZoneOffline = player.zone.zoneId;
                            player.lastXOffline = player.location.x;
                            Service.gI().addSMTN(player, (byte) 2, tnsm, false);
                            player.teleTapTuDong = true;
                            player.thongBaoTapTuDong = "Bạn tăng được " + Util.numberToMoney(tnsm) + " sức mạnh trong thời gian " + (time / 60) + " phút tập luyện Offline, -1 ngọc (phí đăng ký tập tự động)";
                            ChangeMapService.gI().changeMapBySpaceShip(player, player.offlineTraining.mapId, 0, Util.nextInt(200, 400));
                            Service.gI().sendMoney(player);
                        } catch (InterruptedException e) {
                        }
                    });
                } else {
                    player.offlineTraining.autoTrain = false;
                    Service.gI().sendThongBao(player, "Bạn không đủ ngọc, đăng ký luyện tập tự động đã bị hủy");
                }
            }
        }
        if (Util.isAfterMidnight(player.offlineTraining.lastTimeOffline)) {
            if (player.offlineTraining.tnsm > 1) {
                player.offlineTraining.tnsm -= player.offlineTraining.tnsm / 3;
            }
            player.offlineTraining.lastTimeOffline = System.currentTimeMillis();
        }
    }
}
