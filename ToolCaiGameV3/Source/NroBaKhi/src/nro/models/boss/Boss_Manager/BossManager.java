package nro.models.boss.Boss_Manager;

import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Set;
import java.util.concurrent.CopyOnWriteArrayList;
import nro.consts.AppearType;
import nro.consts.ConstBoss;
import nro.models.boss.Android.Android13;
import nro.models.boss.Android.Android14;
import nro.models.boss.Android.Android15;
import nro.models.boss.Android.Android19;
import nro.models.boss.Android.DrKore;
import nro.models.boss.Android.KingKong;
import nro.models.boss.Android.Pic;
import nro.models.boss.Android.Poc;
import nro.models.boss.Baby.Baby;
import nro.models.boss.Black_Goku.BlackGoku;
import nro.models.boss.Boss;
import nro.models.boss.BossID;
import nro.models.boss.BossTemplate;
import nro.models.boss.Boss_mini.AnTrom;
import nro.models.boss.Boss_mini.Odo;
import nro.models.boss.Boss_mini.RongNhi;
import nro.models.boss.Boss_mini.SoiHecQuyn;
import nro.models.boss.Broly.Broly;
import nro.models.boss.Cell.SieuBoHung;
import nro.models.boss.Cell.XenBoHung;
import nro.models.boss.Cell.XenCon;
import nro.models.boss.Cold.Cooler;
import nro.models.boss.Frieza.Fide;
import nro.models.boss.GenericBoss;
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
import nro.models.boss.Nappa.Kuku;
import nro.models.boss.Nappa.MapDauDinh;
import nro.models.boss.Nappa.Rambo;
import nro.models.boss.Tau_PayPay.TaoPaiPai;
import nro.models.boss.cumber.Cumber;
import nro.models.boss.event.Halloween.BiMa;
import nro.models.boss.event.Halloween.Doi;
import nro.models.boss.event.Halloween.MaTroi;
import nro.models.boss.event_hung_vuong.SonTinh;
import nro.models.boss.event_hung_vuong.ThuyTinh;
import nro.models.boss.event_noel.OngGiaNoel;
import nro.models.boss.event_tet.LanCon;
import nro.models.boss.event_trung_thu.KhiDot;
import nro.models.boss.event_trung_thu.NguyetThan;
import nro.models.boss.event_trung_thu.NhatThan;
import nro.models.boss.tieu_doi_sat_thu.SO1;
import nro.models.boss.tieu_doi_sat_thu.SO2;
import nro.models.boss.tieu_doi_sat_thu.SO3;
import nro.models.boss.tieu_doi_sat_thu.SO4;
import nro.models.boss.tieu_doi_sat_thu.TDT;
import nro.models.boss.tieu_doi_sat_thu_namek.SO1_NM;
import nro.models.boss.tieu_doi_sat_thu_namek.SO2_NM;
import nro.models.boss.tieu_doi_sat_thu_namek.SO3_NM;
import nro.models.boss.tieu_doi_sat_thu_namek.SO4_NM;
import nro.models.boss.tieu_doi_sat_thu_namek.TDT_NM;
import nro.models.boss.trai_dat.BIDO;
import nro.models.boss.trai_dat.BOJACK;
import nro.models.boss.trai_dat.BUJIN;
import nro.models.boss.trai_dat.KOGU;
import nro.models.boss.trai_dat.SUPER_BOJACK;
import nro.models.boss.trai_dat.ZANGYA;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.protocol.presenter.BossPresenter;
import nro.repositories.BossRepository;
import nro.server.Maintenance;
import nro.server.ServerManager;
import nro.utils.Functions;
import nro.utils.Logger;
import org.slf4j.LoggerFactory;

/**
 * BossManager đọc trực tiếp từ `BossRepository.gI()` (bảng `boss_template`).
 * - Boss có AI riêng vẫn dùng class trong BOSS_REGISTRY.
 * - Boss mới thêm trên WebBaKhi không có class riêng tự động spawn bằng `GenericBoss`.
 * - Đã dọn bỏ `DeathBeam1..5` và các bản sao Yardart / XenCon cũ.
 */
public class BossManager implements Runnable {

    @FunctionalInterface
    private interface BossFactory {
        Boss create() throws Exception;
    }

    private static final org.slf4j.Logger log = LoggerFactory.getLogger(BossManager.class);
    public static byte ratioReward = 10;

    private static final Set<String> AUTO_SPAWN_GROUPS = Set.of(
            ConstBoss.GROUP_MAIN_TASK,
            ConstBoss.GROUP_WORLD,
            ConstBoss.GROUP_MINI,
            ConstBoss.GROUP_EVENT,
            ConstBoss.GROUP_EVENT_CHUNHAT
    );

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

    /**
     * Nạp và spawn các boss đang bật từ bảng `boss_template` (tôn trọng `max_alive` và `type_appear`).
     */
    public void loadBoss() {
        if (BossRepository.gI().getAll().isEmpty()) {
            BossRepository.gI().reload();
        }
        int spawned = 0;
        for (BossTemplate tpl : BossRepository.gI().getAll()) {
            if (!tpl.active || !AUTO_SPAWN_GROUPS.contains(tpl.bossGroup != null ? tpl.bossGroup.toUpperCase() : "")) {
                continue;
            }
            if (tpl.getAppearTypeEnum() != AppearType.DEFAULT_APPEAR) {
                continue;
            }
            int aliveTarget = Math.max(1, tpl.maxAlive);
            createBoss(tpl.id, aliveTarget);
            spawned += aliveTarget;
        }
        Logger.success("BossManager đã khởi tạo " + spawned + " boss từ boss_template.\n");
    }

    public void createBoss(int bossID, int total) {
        for (int i = 0; i < total; i++) {
            createBoss(bossID);
        }
    }

    private static Map<Integer, BossFactory> createBossRegistry() {
        Map<Integer, BossFactory> reg = new HashMap<>();
        reg.put(BossID.BROLY, Broly::new);

        // Tiểu đội sát thủ (Namek & Hành tinh Fide)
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

        // Bojack
        reg.put(BossID.BUJIN, BUJIN::new);
        reg.put(BossID.KOGU, KOGU::new);
        reg.put(BossID.ZANGYA, ZANGYA::new);
        reg.put(BossID.BIDO, BIDO::new);
        reg.put(BossID.BOJACK, BOJACK::new);
        reg.put(BossID.SUPER_BOJACK, SUPER_BOJACK::new);

        // Nappa & Main Task
        reg.put(BossID.KUKU, Kuku::new);
        reg.put(BossID.MAP_DAU_DINH, MapDauDinh::new);
        reg.put(BossID.RAMBO, Rambo::new);
        reg.put(BossID.TAU_PAY_PAY_DONG_NAM_KARIN, TaoPaiPai::new);
        reg.put(BossID.FIDE_DAI_CA_1, Fide::new);
        reg.put(BossID.DR_KORE, DrKore::new);
        reg.put(BossID.ANDROID_19, Android19::new);
        reg.put(BossID.ANDROID_13, Android13::new);
        reg.put(BossID.ANDROID_14, Android14::new);
        reg.put(BossID.ANDROID_15, Android15::new);
        reg.put(BossID.PIC, Pic::new);
        reg.put(BossID.POC, Poc::new);
        reg.put(BossID.KING_KONG, KingKong::new);
        reg.put(BossID.XEN_BO_HUNG_1, XenBoHung::new);
        reg.put(BossID.SIEU_BO_HUNG_1, SieuBoHung::new);
        reg.put(BossID.XEN_CON, () -> {
            BossTemplate tpl = BossRepository.gI().get(BossID.XEN_CON);
            return tpl != null ? new XenCon(BossID.XEN_CON, tpl.toBossData()) : new GenericBoss(BossID.XEN_CON);
        });
        reg.put(BossID.COOLER, Cooler::new);

        // Mabu 12h & 2h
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
        reg.put(BossID.SUPER_BU, SuperBu::new);

        // Events
        reg.put(BossID.GOLDEN_FRIEZA, GoldenFrieza::new);
        reg.put(BossID.KHIDOT, KhiDot::new);
        reg.put(BossID.NGUYETTHAN, NguyetThan::new);
        reg.put(BossID.NHATTHAN, NhatThan::new);
        reg.put(BossID.BIMA, BiMa::new);
        reg.put(BossID.MATROI, MaTroi::new);
        reg.put(BossID.DOI, Doi::new);
        reg.put(BossID.ONG_GIA_NOEL, OngGiaNoel::new);
        reg.put(BossID.SON_TINH, SonTinh::new);
        reg.put(BossID.THUY_TINH, ThuyTinh::new);
        reg.put(BossID.LAN_CON, LanCon::new);
        reg.put(BossID.RONG_NHI_1, RongNhi::new);

        // World & Mini
        reg.put(BossID.SOI_HEC_QUYN, SoiHecQuyn::new);
        reg.put(BossID.O_DO, Odo::new);
        reg.put(BossID.BLACK_GOKU, BlackGoku::new);
        reg.put(BossID.CUMBER, Cumber::new);
        reg.put(BossID.AN_TROM, AnTrom::new);
        reg.put(BossID.BABY, Baby::new);
        return Map.copyOf(reg);
    }

    public Boss createBoss(int bossID) {
        try {
            BossFactory factory = BOSS_REGISTRY.get(bossID);
            if (factory != null) {
                return factory.create();
            }
            // Fallback: boss khai báo trong DB nhưng không cần class Java riêng
            BossTemplate tpl = BossRepository.gI().get(bossID);
            if (tpl != null && tpl.active) {
                return new GenericBoss(tpl);
            }
            return null;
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
        BossPresenter.gI().showListBoss(player, this.bosses);
    }

    public Boss getBossById(int bossId) {
        return this.bosses.stream().filter(boss -> boss.id == bossId && !boss.isDie()).findFirst().orElse(null);
    }

    public boolean checkBosses(Zone zone, int bossId) {
        return this.bosses.stream().filter(boss -> boss.id == bossId && boss.zone != null && boss.zone.equals(zone) && !boss.isDie()).findFirst().orElse(null) != null;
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