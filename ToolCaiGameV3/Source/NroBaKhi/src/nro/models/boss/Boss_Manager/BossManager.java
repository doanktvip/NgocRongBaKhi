package nro.models.boss.Boss_Manager;

import nro.models.boss.Android.Android13;
import nro.models.boss.Android.Android14;
import nro.models.boss.Android.Android15;
import nro.models.boss.Android.Android19;
import nro.models.boss.Android.DrKore;
import nro.models.boss.Android.KingKong;
import nro.models.boss.Android.Pic;
import nro.models.boss.Android.Poc;
import nro.models.boss.Black_Goku.BlackGoku;
import nro.models.boss.Boss;
import nro.models.boss.BossID;
import nro.models.boss.BossesData;
import nro.models.boss.Boss_mini.AnTrom;
import nro.models.boss.Boss_mini.Odo;
import nro.models.boss.Boss_mini.RongNhi;
import nro.models.boss.Boss_mini.SoiHecQuyn;
import nro.models.boss.Boss_mini.Virut;
import nro.models.boss.Broly.Broly;
import nro.models.boss.Cell.SieuBoHung;
import nro.models.boss.Cell.XenCon;
import nro.models.boss.Cell.XenBoHung;
import nro.models.boss.Cold.Cooler;
import nro.models.boss.trai_dat.BIDO;
import nro.models.boss.trai_dat.BOJACK;
import nro.models.boss.trai_dat.BUJIN;
import nro.models.boss.trai_dat.KOGU;
import nro.models.boss.trai_dat.SUPER_BOJACK;
import nro.models.boss.trai_dat.ZANGYA;
import nro.models.boss.Frieza.Fide;
import nro.models.boss.Golden_fireza.DeathBeam1;
import nro.models.boss.Golden_fireza.DeathBeam2;
import nro.models.boss.Golden_fireza.DeathBeam3;
import nro.models.boss.Golden_fireza.DeathBeam4;
import nro.models.boss.Golden_fireza.DeathBeam5;
import nro.models.boss.Golden_fireza.GoldenFrieza;
import nro.models.boss.MajinBuu_12h.BuiBui;
import nro.models.boss.MajinBuu_12h.BuiBui2;
import nro.models.boss.MajinBuu_12h.Cadic;
import nro.models.boss.MajinBuu_12h.Drabura;
import nro.models.boss.MajinBuu_12h.Drabura2;
import nro.models.boss.MajinBuu_12h.Drabura3;
import nro.models.boss.MajinBuu_12h.Goku;
import nro.models.boss.MajinBuu_12h.Mabu;
import nro.models.boss.MajinBuu_12h.Yacon;
import nro.models.boss.MajinBuu_14h.Mabu2H;
import nro.models.boss.MajinBuu_14h.SuperBu;
import nro.models.boss.tieu_doi_sat_thu_namek.SO1_NM;
import nro.models.boss.tieu_doi_sat_thu_namek.SO2_NM;
import nro.models.boss.tieu_doi_sat_thu_namek.SO3_NM;
import nro.models.boss.tieu_doi_sat_thu_namek.SO4_NM;
import nro.models.boss.tieu_doi_sat_thu_namek.TDT_NM;
import nro.models.boss.Nappa.Kuku;
import nro.models.boss.Nappa.MapDauDinh;
import nro.models.boss.Nappa.Rambo;
import nro.models.boss.tieu_doi_sat_thu.SO1;
import nro.models.boss.tieu_doi_sat_thu.SO2;
import nro.models.boss.tieu_doi_sat_thu.SO3;
import nro.models.boss.tieu_doi_sat_thu.SO4;
import nro.models.boss.tieu_doi_sat_thu.TDT;
import nro.models.boss.Tau_PayPay.TaoPaiPai;
import nro.models.boss.yardrat.CHIENBINH0;
import nro.models.boss.yardrat.CHIENBINH1;
import nro.models.boss.yardrat.CHIENBINH2;
import nro.models.boss.yardrat.CHIENBINH3;
import nro.models.boss.yardrat.CHIENBINH4;
import nro.models.boss.yardrat.CHIENBINH5;
import nro.models.boss.yardrat.DOITRUONG5;
import nro.models.boss.yardrat.TANBINH0;
import nro.models.boss.yardrat.TANBINH1;
import nro.models.boss.yardrat.TANBINH2;
import nro.models.boss.yardrat.TANBINH3;
import nro.models.boss.yardrat.TANBINH4;
import nro.models.boss.yardrat.TANBINH5;
import nro.models.boss.yardrat.TAPSU0;
import nro.models.boss.yardrat.TAPSU1;
import nro.models.boss.yardrat.TAPSU2;
import nro.models.boss.yardrat.TAPSU3;
import nro.models.boss.yardrat.TAPSU4;
import nro.models.boss.event.Halloween.BiMa;
import nro.models.boss.event.Halloween.Doi;
import nro.models.boss.event.Halloween.MaTroi;
import nro.models.boss.event_hung_vuong.SonTinh;
import nro.models.boss.event_hung_vuong.ThuyTinh;
import nro.models.boss.event_trung_thu.KhiDot;
import nro.models.boss.event_trung_thu.NguyetThan;
import nro.models.boss.event_trung_thu.NhatThan;
import nro.models.boss.event_tet.LanCon;
import nro.models.boss.event_noel.OngGiaNoel;
import nro.models.player.Player;
import nro.network.Message;
import nro.services.map.MapService;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.concurrent.CopyOnWriteArrayList;
import nro.models.boss.Baby.Baby;
import nro.models.boss.Boss_mini.MatTroi;
import nro.models.boss.cumber.Cumber;
import nro.models.map.Zone;
import nro.models.mob.bigboss.GauTuongCuop;
import nro.server.Maintenance;
import nro.server.ServerManager;
import nro.utils.Functions;
import nro.utils.Logger;
import org.slf4j.LoggerFactory;

public class BossManager implements Runnable {

    @FunctionalInterface
    private interface BossFactory {
        Boss create() throws Exception;
    }

    private static final org.slf4j.Logger log = LoggerFactory.getLogger(BossManager.class);
    public static byte ratioReward = 10;
    private static final Map<Integer, BossFactory> BOSS_REGISTRY = createBossRegistry();

    private static final class Holder {
        private static final BossManager INSTANCE = new BossManager();
    }

    public static BossManager gI() {
        return Holder.INSTANCE;
    }

    public BossManager() {
        this.bosses = new CopyOnWriteArrayList<>();
    }

    protected final List<Boss> bosses;

    public List<Boss> getBosses() {
        return this.bosses;
    }

    public void addBoss(Boss boss) {
        this.bosses.add(boss);
    }

    public void removeBoss(Boss boss) {
        this.bosses.remove(boss);
    }

    public void loadBoss() {
        this.createBoss(BossID.TIEU_DOI_TRUONG);
        this.createBoss(BossID.TIEU_DOI_TRUONG_NM);
        this.createBoss(BossID.BOJACK);
        this.createBoss(BossID.SUPER_BOJACK);
        this.createBoss(BossID.KING_KONG);
        this.createBoss(BossID.XEN_BO_HUNG, 1);
        this.createBoss(BossID.SIEU_BO_HUNG, 1);
        this.createBoss(BossID.KUKU, 2);
        this.createBoss(BossID.MAP_DAU_DINH, 2);
        this.createBoss(BossID.RAMBO, 2);
        this.createBoss(BossID.FIDE);
        this.createBoss(BossID.MABU);
        this.createBoss(BossID.ANDROID_13);
        this.createBoss(BossID.DR_KORE);
        this.createBoss(BossID.CUMBER);
        this.createBoss(BossID.COOLER, 1);
        this.createBoss(BossID.BLACK_GOKU, 2);
        this.createBoss(BossID.GOLDEN_FRIEZA, 1);
        this.createBoss(BossID.SOI_HEC_QUYN1, 2);
        this.createBoss(BossID.AN_TROM, 5);
        this.createBoss(BossID.O_DO1, 5);
        this.createBoss(BossID.BABY, 2);
        this.createBoss(BossID.MAT_TROI, 20);

    }

    public void createBoss(int bossID, int total) {
        for (int i = 0; i < total; i++) {
            createBoss(bossID);
        }
    }

    private static Map<Integer, BossFactory> createBossRegistry() {
        Map<Integer, BossFactory> reg = new HashMap<>();
        reg.put(BossID.BROLY, Broly::new);
        reg.put(BossID.TAP_SU_0, TAPSU0::new);
        reg.put(BossID.TAP_SU_1, TAPSU1::new);
        reg.put(BossID.TAP_SU_2, TAPSU2::new);
        reg.put(BossID.TAP_SU_3, TAPSU3::new);
        reg.put(BossID.TAP_SU_4, TAPSU4::new);
        reg.put(BossID.TAN_BINH_5, TANBINH5::new);
        reg.put(BossID.TAN_BINH_0, TANBINH0::new);
        reg.put(BossID.TAN_BINH_1, TANBINH1::new);
        reg.put(BossID.TAN_BINH_2, TANBINH2::new);
        reg.put(BossID.TAN_BINH_3, TANBINH3::new);
        reg.put(BossID.TAN_BINH_4, TANBINH4::new);
        reg.put(BossID.CHIEN_BINH_5, CHIENBINH5::new);
        reg.put(BossID.CHIEN_BINH_0, CHIENBINH0::new);
        reg.put(BossID.CHIEN_BINH_1, CHIENBINH1::new);
        reg.put(BossID.CHIEN_BINH_2, CHIENBINH2::new);
        reg.put(BossID.CHIEN_BINH_3, CHIENBINH3::new);
        reg.put(BossID.CHIEN_BINH_4, CHIENBINH4::new);
        reg.put(BossID.DOI_TRUONG_5, DOITRUONG5::new);
        reg.put(BossID.SO_4, SO4::new);
        reg.put(BossID.SO_3, SO3::new);
        reg.put(BossID.SO_2, SO2::new);
        reg.put(BossID.SO_1, SO1::new);
        reg.put(BossID.TIEU_DOI_TRUONG, TDT::new);
        reg.put(BossID.SO_4_NM, SO4_NM::new);
        reg.put(BossID.SO_3_NM, SO3_NM::new);
        reg.put(BossID.SO_2_NM, SO2_NM::new);
        reg.put(BossID.SO_1_NM, SO1_NM::new);
        reg.put(BossID.TIEU_DOI_TRUONG_NM, TDT_NM::new);
        reg.put(BossID.BUJIN, BUJIN::new);
        reg.put(BossID.KOGU, KOGU::new);
        reg.put(BossID.ZANGYA, ZANGYA::new);
        reg.put(BossID.BIDO, BIDO::new);
        reg.put(BossID.BOJACK, BOJACK::new);
        reg.put(BossID.SUPER_BOJACK, SUPER_BOJACK::new);
        reg.put(BossID.KUKU, Kuku::new);
        reg.put(BossID.MAP_DAU_DINH, MapDauDinh::new);
        reg.put(BossID.RAMBO, Rambo::new);
        reg.put(BossID.TAU_PAY_PAY_DONG_NAM_KARIN, TaoPaiPai::new);
        reg.put(BossID.DRABURA, Drabura::new);
        reg.put(BossID.BUI_BUI, BuiBui::new);
        reg.put(BossID.BUI_BUI_2, BuiBui2::new);
        reg.put(BossID.YA_CON, Yacon::new);
        reg.put(BossID.DRABURA_2, Drabura2::new);
        reg.put(BossID.GOKU, Goku::new);
        reg.put(BossID.CADIC, Cadic::new);
        reg.put(BossID.MABU_12H, Mabu::new);
        reg.put(BossID.DRABURA_3, Drabura3::new);
        reg.put(BossID.MABU, Mabu2H::new);
        reg.put(BossID.SUPERBU, SuperBu::new);
        reg.put(BossID.FIDE, Fide::new);
        reg.put(BossID.DR_KORE, DrKore::new);
        reg.put(BossID.ANDROID_19, Android19::new);
        reg.put(BossID.ANDROID_13, Android13::new);
        reg.put(BossID.ANDROID_14, Android14::new);
        reg.put(BossID.ANDROID_15, Android15::new);
        reg.put(BossID.PIC, Pic::new);
        reg.put(BossID.POC, Poc::new);
        reg.put(BossID.KING_KONG, KingKong::new);
        reg.put(BossID.XEN_BO_HUNG, XenBoHung::new);
        reg.put(BossID.SIEU_BO_HUNG, SieuBoHung::new);
        for (int xenConId : new int[]{
            BossID.XEN_CON_1, BossID.XEN_CON_2, BossID.XEN_CON_3,
            BossID.XEN_CON_4, BossID.XEN_CON_5, BossID.XEN_CON_6, BossID.XEN_CON_7
        }) {
            reg.put(xenConId, () -> new XenCon(xenConId, BossesData.XEN_CON));
        }
        reg.put(BossID.COOLER, Cooler::new);
        reg.put(BossID.KHIDOT, KhiDot::new);
        reg.put(BossID.NGUYETTHAN, NguyetThan::new);
        reg.put(BossID.NHATTHAN, NhatThan::new);
        reg.put(BossID.GOLDEN_FRIEZA, GoldenFrieza::new);
        reg.put(BossID.DEATH_BEAM_1, DeathBeam1::new);
        reg.put(BossID.DEATH_BEAM_2, DeathBeam2::new);
        reg.put(BossID.DEATH_BEAM_3, DeathBeam3::new);
        reg.put(BossID.DEATH_BEAM_4, DeathBeam4::new);
        reg.put(BossID.DEATH_BEAM_5, DeathBeam5::new);
        reg.put(BossID.BIMA, BiMa::new);
        reg.put(BossID.MATROI, MaTroi::new);
        reg.put(BossID.DOI, Doi::new);
        reg.put(BossID.ONG_GIA_NOEL, OngGiaNoel::new);
        reg.put(BossID.SON_TINH, SonTinh::new);
        reg.put(BossID.THUY_TINH, ThuyTinh::new);
        reg.put(BossID.LAN_CON, LanCon::new);
        reg.put(BossID.SOI_HEC_QUYN1, SoiHecQuyn::new);
        reg.put(BossID.O_DO1, Odo::new);
        reg.put(BossID.Virut, Virut::new);
        reg.put(BossID.MAT_TROI, MatTroi::new);
        reg.put(BossID.BLACK_GOKU, BlackGoku::new);
        reg.put(BossID.CUMBER, Cumber::new);
        reg.put(BossID.AN_TROM, AnTrom::new);
        reg.put(BossID.RONG_NHI, RongNhi::new);
        reg.put(BossID.BABY, Baby::new);
        return Map.copyOf(reg);
    }

    public Boss createBoss(int bossID) {
        try {
            BossFactory factory = BOSS_REGISTRY.get(bossID);
            return factory != null ? factory.create() : null;
        } catch (Exception e) {
            log.error("Loi tao boss id={}", bossID, e);
            Logger.error(e + "\n");
            return null;
        }
    }

    public Boss getBoss(int id) {
        if (id < 0 || id >= this.bosses.size()) {
            return null;
        }
        return this.bosses.get(id);
    }

    public void showListBoss(Player player) {
        if (!player.isAdmin()) {
            return;
        }
        player.idMark.setMenuType(3);
        Message msg = null;
        try {
            msg = new Message(-96);
            msg.writer().writeByte(0);
            msg.writer().writeUTF("Boss");
            msg.writer().writeByte((int) bosses.stream().filter(boss -> !MapService.gI().isMapBossFinal(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapHuyDiet(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapCadic(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapYardart(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapMaBu(boss.data[0].getMapJoin()[0]) && !MapService.gI().isMapBlackBallWar(boss.data[0].getMapJoin()[0])).count());
            for (int i = 0; i < bosses.size(); i++) {
                Boss boss = this.bosses.get(i);
                if (MapService.gI().isMapBossFinal(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapCadic(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapYardart(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapHuyDiet(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapMaBu(boss.data[0].getMapJoin()[0]) || MapService.gI().isMapBlackBallWar(boss.data[0].getMapJoin()[0])) {
                    continue;
                }
                msg.writer().writeInt(i);
                msg.writer().writeInt(i);
                msg.writer().writeShort(boss.data[0].getOutfit()[0]);
                if (player.getSession().version >= 214) {
                    msg.writer().writeShort(-1);
                }
                msg.writer().writeShort(boss.data[0].getOutfit()[1]);
                msg.writer().writeShort(boss.data[0].getOutfit()[2]);
                msg.writer().writeUTF(boss.data[0].getName());
                if (boss.zone != null) {
                    msg.writer().writeUTF(boss.bossStatus.toString());
                    msg.writer().writeUTF(boss.zone.map.mapName + "(" + boss.zone.map.mapId + ") khu " + boss.zone.zoneId + "");
                } else {
                    msg.writer().writeUTF(boss.bossStatus.toString());
                    msg.writer().writeUTF("=))");
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui danh sach boss cho admin {}", player.name, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public Boss getBossById(int bossId) {
        return this.bosses.stream().filter(boss -> boss.id == bossId && !boss.isDie()).findFirst().orElse(null);
    }

    public boolean checkBosses(Zone zone, int BossID) {
        return this.bosses.stream().filter(boss -> boss.id == BossID && boss.zone != null && boss.zone.equals(zone) && !boss.isDie()).findFirst().orElse(null) != null;
    }

    public Player findBossClone(Player player) {
        return player.zone.getBosses().stream().filter(boss -> boss.id < -100_000_000 && !boss.isDie()).findFirst().orElse(null);
    }

    public Boss getBossById(int bossId, int mapId, int zoneId) {
        return this.bosses.stream().filter(boss -> boss.id == bossId && boss.zone != null && boss.zone.map.mapId == mapId && boss.zone.zoneId == zoneId && !boss.isDie()).findFirst().orElse(null);
    }

    protected final void runManagedLoop(long tickMs) {
        while (!Maintenance.isRunning && ServerManager.isRunning) {
            try {
                long st = System.currentTimeMillis();
                for (int i = this.bosses.size() - 1; i >= 0; i--) {
                    if (i < this.bosses.size()) {
                        Boss boss = this.bosses.get(i);
                        try {
                            boss.update();
                        } catch (Exception e) {
                            log.error("Loi cap nhat boss {} trong {}", boss != null ? boss.id : -1, getClass().getSimpleName(), e);
                            try {
                                removeBoss(boss);
                            } catch (Exception removeEx) {
                                log.warn("Khong the xoa boss loi khoi {}", getClass().getSimpleName(), removeEx);
                            }
                        }
                    }
                }
                Functions.sleep(Math.max(tickMs - (System.currentTimeMillis() - st), 10));
            } catch (Exception e) {
                log.error("Loi vong lap {}", getClass().getSimpleName(), e);
            }
        }
    }

    @Override
    public void run() {
        while (ServerManager.isRunning) {
            try {
                long st = System.currentTimeMillis();
                for (Boss boss : this.bosses) {
                    try {
                        boss.update();
                    } catch (Exception e) {
                        log.error("Loi cap nhat boss {}", boss != null ? boss.id : -1, e);
                    }
                }
                long timeDo = System.currentTimeMillis() - st;
                long delay = 500 - timeDo;
                Thread.sleep(delay > 10 ? delay : 10);
            } catch (InterruptedException e) {
                Thread.currentThread().interrupt();
                break;
            } catch (Exception e) {
                log.error("Loi vong lap BossManager", e);
            }
        }
    }
}
