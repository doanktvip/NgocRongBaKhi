package nro.models.boss.doanh_trai;

import java.util.List;
import java.util.concurrent.CopyOnWriteArrayList;
import nro.models.boss.Boss;
import nro.models.boss.BossID;
import nro.models.boss.BossesData;
import nro.consts.BossStatus;
import nro.models.boss.Boss_Manager.RedRibbonHQManager;
import static nro.consts.BossType.PHOBANDT;
import nro.models.clan.Clan;
import nro.consts.ConstItem;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.map.ChangeMapService;
import nro.utils.Util;

public class NinjaAoTim extends Boss {

    private boolean calledNinja;
    private final List<NinjaClone> clones = new CopyOnWriteArrayList<>();

    public NinjaAoTim(Zone zone, Clan clan, int dame, int hp) throws Exception {
        super(PHOBANDT, BossID.NINJA_AO_TIM, BossesData.NINJA_AO_TIM(dame, hp));
        this.zone = zone;
        this.clan = clan;
    }

    @Override
    public void reward(Player plKill) {
        if (plKill == null) {
            return;
        }
        super.reward(plKill);
        this.dropTo(plKill)
                .random(
                        ConstItem.NGOC_RONG_4_SAO,
                        ConstItem.NGOC_RONG_5_SAO,
                        ConstItem.NGOC_RONG_6_SAO,
                        ConstItem.NGOC_RONG_7_SAO
                )
                .item(ConstItem.MANH_NINJA_AO_TIM, 1)
                .drop();

        this.dropFree().goldPiles(Util.nextInt(3, 5), Util.nextInt(250_000, 350_000)).drop();
    }

    @Override
    public void joinMap() {
        ChangeMapService.gI().changeMap(this, this.zone, 190, 312);
        this.changeStatus(BossStatus.CHAT_S);
    }

    @Override
    public void doneChatS() {
        Service.gI().setPos(this, 190, 312);
    }

    @Override
    public synchronized int injured(Player plAtt, long damage, boolean piercing, boolean isMobAttack) {
        if (!this.isDie()) {
            long halfHp = this.nPoint.hpMax / 2;
            if (!this.calledNinja) {
                if (this.nPoint.hp <= halfHp || this.nPoint.hp - damage <= halfHp) {
                    callNinjaClones();
                    return 0;
                }
            }

            // Gợi ý A (Liên Kết Thế Mạng): Chừng nào còn Phân thân sống, Phân thân gánh 100% sát thương thay cho Boss thật
            NinjaClone aliveClone = getRandomAliveClone();
            if (aliveClone != null) {
                if (Util.isTrue(30, 100)) {
                    this.chat("Phân thân chịu đòn!");
                }
                aliveClone.injured(plAtt, damage, piercing, isMobAttack);
                Service.gI().Send_Info_NV(aliveClone);
                return 0;
            }

            return super.injured(plAtt, damage, piercing, isMobAttack);
        }
        return 0;
    }

    private void callNinjaClones() {
        this.calledNinja = true;
        this.nPoint.hp = this.nPoint.hpMax;
        PlayerService.gI().sendInfoHp(this);
        Service.gI().Send_Info_NV(this);
        this.chat("Phân thân chi thuật!");

        if (this.zone == null) {
            return;
        }

        int origX = this.location.x;
        int origY = this.location.y;

        int count = Util.nextInt(4, 6);
        long hpClone = this.nPoint.hpMax;
        long dameClone = this.nPoint.dame;
        int[] cloneIds = {
            BossID.NINJA_AO_TIM1,
            BossID.NINJA_AO_TIM2,
            BossID.NINJA_AO_TIM3,
            BossID.NINJA_AO_TIM4,
            BossID.NINJA_AO_TIM5,
            BossID.NINJA_AO_TIM6
        };

        if (this.clan != null && this.clan.doanhTrai != null) {
            for (int i = 0; i < count; i++) {
                try {
                    NinjaClone clone = new NinjaClone(this.zone, this, (int) dameClone, (int) hpClone, cloneIds[i]);
                    clone.joinMap();
                    this.clones.add(clone);
                    this.clan.doanhTrai.bosses.add(clone);
                } catch (Exception ex) {
                    nro.utils.Logger.logException(NinjaAoTim.class, ex);
                }
            }
        }

        // Boss thật nhảy lùi sang một góc (dùng setPos mượt mà, KHÔNG gửi Message -6 để người chơi không bị mất khóa mục tiêu)
        int newX = origX + Util.getOne(-1, 1) * Util.nextInt(120, 220);
        int newY = origY;
        if (this.zone.map != null) {
            newX = Math.max(100, Math.min(this.zone.map.mapWidth - 100, newX));
            newY = this.zone.map.yPhysicInTop(newX, origY);
        }
        Service.gI().setPos(this, newX, newY);
    }

    private NinjaClone getRandomAliveClone() {
        if (this.clones.isEmpty()) {
            return null;
        }
        int countAlive = 0;
        for (int i = 0; i < this.clones.size(); i++) {
            NinjaClone c = this.clones.get(i);
            if (c != null && !c.isDie() && c.zone != null && c.zone.equals(this.zone) && c.location.x > 0) {
                countAlive++;
            }
        }
        if (countAlive == 0) {
            return null;
        }
        int target = Util.nextInt(0, countAlive - 1);
        int cur = 0;
        for (int i = 0; i < this.clones.size(); i++) {
            NinjaClone c = this.clones.get(i);
            if (c != null && !c.isDie() && c.zone != null && c.zone.equals(this.zone) && c.location.x > 0) {
                if (cur == target) {
                    return c;
                }
                cur++;
            }
        }
        return null;
    }

    @Override
    public void die(Player plKill) {
        if (plKill != null) {
            reward(plKill);
        }
        for (NinjaClone clone : this.clones) {
            if (clone != null && !clone.isDie()) {
                clone.leaveMap();
            }
        }
        this.clones.clear();
        this.changeStatus(BossStatus.DIE);
    }

    @Override
    public void leaveMap() {
        for (NinjaClone clone : this.clones) {
            if (clone != null && !clone.isDie()) {
                clone.leaveMap();
            }
        }
        this.clones.clear();
        ChangeMapService.gI().exitMap(this);
        this.lastZone = null;
        this.lastTimeRest = System.currentTimeMillis();
        this.changeStatus(BossStatus.REST);
        RedRibbonHQManager.gI().removeBoss(this);
        this.dispose();
    }

}
