package nro.models.boss.Golden_fireza;

import java.util.List;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;
import nro.consts.BossStatus;
import nro.consts.ConstOption;
import nro.consts.ConstPlayer;
import nro.models.boss.Boss;
import nro.models.boss.BossData;
import nro.models.boss.BossID;
import nro.models.boss.BossesData;
import nro.models.item.Item;
import nro.models.map.ItemMap;
import nro.models.mob.Mob;
import nro.models.player.Player;
import nro.models.skill.Skill;
import nro.models.skill.SkillUtil;
import nro.protocol.presenter.BossPresenter;
import nro.repositories.BossRepository;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.SkillService;
import nro.services.map.ChangeMapService;
import nro.services.map.MapService;
import nro.utils.TimeUtil;
import nro.utils.Util;

/**
 * Golden Frieza — đã bỏ toàn bộ 5 boss ảo DeathBeam1..5,
 * dùng trực tiếp skill `Skill.DEATH_BEAM` (id = 29) và giới hạn dame theo DB (`damage_taken_type = 1`).
 */
public class GoldenFrieza extends Boss {

    private static final ScheduledExecutorService bombScheduler = Executors.newScheduledThreadPool(1);

    private int status;
    private long lastStatusChange;
    private int timeChanges;

    public GoldenFrieza() throws Exception {
        super(BossID.GOLDEN_FRIEZA, resolveData());
    }

    private static BossData resolveData() {
        BossData dbData = BossRepository.gI().getBossData(BossID.GOLDEN_FRIEZA);
        return dbData != null ? dbData : BossesData.GOLDEN_FRIEZA;
    }

    @Override
    public void reward(Player plKill) {
        int diem = 5;
        plKill.event.addEventPoint(diem);
        Service.gI().sendThongBao(plKill, "+5 Point");
        ItemMap caiTrangFideVang = new ItemMap(
                zone,
                629,
                1,
                this.location.x + Util.nextInt(-50, 50),
                this.zone.map.yPhysicInTop(this.location.x, this.location.y - 24),
                plKill.id
        );
        caiTrangFideVang.options.add(new Item.ItemOption(ConstOption.KHONG_THE_GIAO_DICH, 1));
        caiTrangFideVang.options.add(new Item.ItemOption(ConstOption.SUC_DANH_PERCENT, 20));
        caiTrangFideVang.options.add(new Item.ItemOption(ConstOption.HP_PERCENT, 20));
        caiTrangFideVang.options.add(new Item.ItemOption(ConstOption.KI_PERCENT, 20));
        caiTrangFideVang.options.add(new Item.ItemOption(ConstOption.HSD_NGAY, 20));
        Service.gI().dropItemMap(this.zone, caiTrangFideVang);
    }

    @Override
    public synchronized int injured(Player plAtt, long damage, boolean piercing, boolean isMobAttack) {
        // Khi đã có template trong DB (damage_taken_type = 1, damage_cap_pct = 5.00), Boss.injured sẽ tự cap.
        if (this.template == null) {
            damage = Math.min(damage, 50_000_000L);
        }
        return super.injured(plAtt, damage, piercing, isMobAttack);
    }

    @Override
    public void autoLeaveMap() {
        if (!TimeUtil.is21H()) {
            this.leaveMap();
        }
    }

    @Override
    public void joinMap() {
        if (TimeUtil.is21H()) {
            this.name = this.data[this.currentLevel].getName() + " " + Util.nextInt(1, 100);
            super.joinMap();
            if (this.zone != null) {
                for (Mob mob : this.zone.mobs) {
                    mob.injured(this, 99999999, true);
                }
                this.zone.isGoldenFriezaAlive = true;
            }
        } else {
            this.changeStatus(BossStatus.REST);
        }
    }

    @Override
    public void attack() {
        if (Util.canDoWithTime(this.lastTimeAttack, 100) && this.typePk == ConstPlayer.PK_ALL) {
            this.lastTimeAttack = System.currentTimeMillis();

            if (Util.canDoWithTime(lastStatusChange, timeChanges)) {
                timeChanges = Util.nextInt(5000, 10000);
                lastStatusChange = System.currentTimeMillis();
                status = Util.nextInt(3);
            }

            try {
                switch (status) {
                    case 0 -> {
                        setBom();
                        timeChanges = 5000;
                    }
                    case 1 -> {
                        castDeathBeam();
                        timeChanges = 15000;
                        status = 2;
                    }
                    default -> {
                        timeChanges = 30000;
                        Player pl = getPlayerAttack();
                        if (pl == null || pl.isDie()) {
                            return;
                        }
                        this.playerSkill.skillSelect = this.playerSkill.skills.get(Util.nextInt(0, this.playerSkill.skills.size() - 1));
                        if (Util.getDistance(this, pl) <= this.getRangeCanAttackWithSkillSelect()) {
                            if (Util.isTrue(5, 20)) {
                                if (SkillUtil.isUseSkillChuong(this)) {
                                    this.moveTo(pl.location.x + (Util.getOne(-1, 1) * Util.nextInt(20, 200)),
                                            Util.nextInt(10) % 2 == 0 ? pl.location.y : pl.location.y - Util.nextInt(0, 70));
                                } else {
                                    this.moveTo(pl.location.x + (Util.getOne(-1, 1) * Util.nextInt(10, 40)),
                                            Util.nextInt(10) % 2 == 0 ? pl.location.y : pl.location.y - Util.nextInt(0, 50));
                                }
                            }
                            SkillService.gI().useSkill(this, pl, null, -1, null);
                            checkPlayerDie(pl);
                        } else if (Util.isTrue(1, 2)) {
                            this.moveToPlayer(pl);
                        }
                    }
                }
            } catch (Exception ex) {
                ex.printStackTrace();
            }
        }
    }

    /**
     * Bắn kỹ năng Skill.DEATH_BEAM (29) trực tiếp thay cho 5 boss ảo DeathBeam1..5.
     */
    private void castDeathBeam() {
        Player pl = getPlayerAttack();
        if (pl == null || pl.isDie()) {
            return;
        }
        Skill deathBeam = findSkillById(Skill.DEATH_BEAM);
        if (deathBeam != null && Util.canDoWithTime(deathBeam.lastTimeUseThisSkill, deathBeam.coolDown)) {
            this.playerSkill.skillSelect = deathBeam;
            SkillService.gI().useSkill(this, pl, null, -1, null);
            deathBeam.lastTimeUseThisSkill = System.currentTimeMillis();
            checkPlayerDie(pl);
        }
    }

    private Skill findSkillById(int skillId) {
        if (this.playerSkill == null || this.playerSkill.skills == null) {
            return null;
        }
        for (Skill skill : this.playerSkill.skills) {
            if (skill != null && skill.template != null && skill.template.id == skillId) {
                return skill;
            }
        }
        return null;
    }

    public void setBom() {
        if (this.playerSkill.prepareTuSat) {
            return;
        }
        this.playerSkill.prepareTuSat = true;
        this.playerSkill.lastTimePrepareTuSat = System.currentTimeMillis();

        BossPresenter.gI().sendPrepareSkill(this, (byte) 7, (short) 104, (short) 2000);

        bombScheduler.schedule(() -> {
            this.playerSkill.prepareTuSat = false;
            if (this.zone == null) {
                return;
            }
            List<Player> playersMap = this.zone.getNotBosses();
            if (!MapService.gI().isMapOffline(this.zone.map.mapId)) {
                for (Player pl : playersMap) {
                    if (!this.equals(pl)) {
                        pl.injured(this, 2_100_000_000, true, false);
                        PlayerService.gI().sendInfoHpMpMoney(pl);
                        Service.gI().Send_Info_NV(pl);
                    }
                }
            }
        }, 2500, TimeUnit.MILLISECONDS);
    }

    @Override
    public void leaveMap() {
        if (this.zone != null) {
            this.zone.isGoldenFriezaAlive = false;
        }
        ChangeMapService.gI().exitMap(this);
        this.lastZone = null;
        this.lastTimeRest = System.currentTimeMillis();
        this.changeStatus(BossStatus.REST);
    }
}