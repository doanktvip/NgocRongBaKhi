package nro.models.mob;

import nro.models.map.Zone;
import nro.models.player.Player;
import nro.models.skill.SkillUtil;
import nro.protocol.presenter.MobPresenter;
import nro.services.Service;
import nro.utils.Util;

public final class MobMe extends Mob {

    private Player player;
    private final long lastTimeSpawn;
    private final int timeSurvive;

    public MobMe(Player player) {
        super();
        this.player = player;
        this.id = (int) player.id;
        int level = player.playerSkill.getSkillbyId(12).point;
        this.tempId = SkillUtil.getTempMobMe(level);
        this.point.maxHp = (int) Math.min(SkillUtil.getHPMobMe(player.nPoint.hpMax, level), 2_147_483_647);
        this.point.dame = (int) Math.min(SkillUtil.getHPMobMe(player.nPoint.getDameAttack(false), level), 2_147_483_647);
        this.point.hp = this.point.maxHp;
        this.zone = player.zone;
        this.lastTimeSpawn = System.currentTimeMillis();
        this.timeSurvive = SkillUtil.getTimeSurviveMobMe(level);
        spawn();
    }

    @Override
    public void update() {
        if (Util.canDoWithTime(lastTimeSpawn, timeSurvive) && this.player.setClothes.pikkoroDaimao != 5) {
            this.mobMeDie();
            this.dispose();
        }
    }

    public void attack(Player pl, Mob mob, boolean miss) {
        if (pl != null) {
            long dame = !miss ? this.point.dame : 0;
            if ((pl.nPoint.hp > dame && pl.nPoint.hp > pl.nPoint.hpMax * 0.05) || this.player.setClothes.pikkoroDaimao == 5) {
                int dameHit = pl.injured(this.player, dame, true, true);
                MobPresenter.gI().sendMobMeAttackPlayer(this.player, this.id, (int) pl.id, dameHit, pl.nPoint.hp);
            }
        }

        if (mob != null) {
            if (mob.point.gethp() > this.point.dame) {
                long tnsm = mob.getTiemNangForPlayer(this.player, this.point.dame);
                mob.point.sethp(mob.point.gethp() - this.point.dame);
                MobPresenter.gI().sendMobMeAttackMob(this.player, this.id, (int) mob.id, mob.point.gethp(), this.point.dame);
                Service.gI().addSMTN(player, (byte) 2, tnsm, true);
            }
        }
    }

    //tạo mobme
    public void spawn() {
        MobPresenter.gI().sendMobMeSpawn(this.player, this.tempId, this.point.hp);
    }

    public void goToMap(Zone zone) {
        if (zone != null) {
            this.removeMobInMap();
            this.zone = zone;
        }
    }

    //xóa mobme khỏi map
    private void removeMobInMap() {
        MobPresenter.gI().sendMobMeRemove(this.player);
    }

    public void mobMeDie() {
        MobPresenter.gI().sendMobMeDie(this.player);
    }

    @Override
    public synchronized void injured(Player plAtt, long damage, boolean dieWhenHpFull) {
        if (damage > point.maxHp / 20) {
            damage = point.maxHp / 20;
        }
        point.hp -= damage;
        MobPresenter.gI().sendMobMeInjured(this.player, (int) plAtt.id, plAtt.playerSkill.skillSelect.template.id, id, (int) damage);
        if (isDie()) {
            mobMeDie();
            dispose();
        }
    }

    public void dispose() {
        player.mobMe = null;
        this.player = null;
    }
}
