package nro.models.boss.ban_do_kho_bau;

import nro.models.boss.Boss;
import nro.models.boss.BossID;
import nro.models.boss.BossesData;
import nro.consts.BossStatus;
import nro.consts.ConstItem;
import nro.consts.ConstPlayer;
import nro.models.boss.Boss_Manager.TreasureUnderSeaManager;
import static nro.consts.BossType.PHOBANBDKB;
import nro.models.map.ItemMap;
import nro.models.map.Zone;
import nro.models.map.phoban.BanDoKhoBau;
import nro.services.DropItemService.DropBuilder;
import nro.models.player.Player;
import nro.services.Service;
import nro.services.TaskService;
import nro.services.map.ChangeMapService;
import nro.utils.Util;

public class TrungUyXanhLo extends Boss {

    private BanDoKhoBau bdkb;
    private int level;

    public TrungUyXanhLo(BanDoKhoBau bdkb, Zone zone, int level, int dame, int hp) throws Exception {
        super(PHOBANBDKB, BossID.TRUNG_UY_XANH_LO, BossesData.TRUNG_UY_XANH_LO_BDKB(dame, hp));
        this.bdkb = bdkb;
        this.zone = zone;
        this.level = level;
    }

    @Override
    public void reward(Player plKill) {
        if (plKill == null) {
            return;
        }
        super.reward(plKill);
        int lvl = Math.min(100, Math.max(1, this.level));
        int soCocVang = Math.min(50, Math.max(1, (lvl + 1) / 2));
        int numerator = Math.min(20_000, lvl * 200);
        
        this.dropFree().goldPiles(soCocVang, 2_000_000).drop();
        this.dropTo(plKill).thanLinh().rate(numerator, 100_000).drop();

        int w1s = lvl * 50;
        int w2s = lvl * 100;
        int w3s = lvl * 150;
        int w4s = lvl * 200;

        int totalWeight = 100_000;
        int remain = totalWeight - (w1s + w2s + w3s + w4s);
        int wOther = remain / 3;
        int w7s = remain - (wOther * 2);

        int[][] dragonBallWeights = new int[][]{
            {ConstItem.NGOC_RONG_1_SAO, w1s},
            {ConstItem.NGOC_RONG_2_SAO, w2s},
            {ConstItem.NGOC_RONG_3_SAO, w3s},
            {ConstItem.NGOC_RONG_4_SAO, w4s},
            {ConstItem.NGOC_RONG_5_SAO, wOther},
            {ConstItem.NGOC_RONG_6_SAO, wOther},
            {ConstItem.NGOC_RONG_7_SAO, w7s}
        };
        this.dropTo(plKill).weighted(dragonBallWeights).drop();
    }

    @Override
    public void joinMap() {
        ChangeMapService.gI().changeMap(this, this.zone, 198, 456);
        this.changeStatus(BossStatus.CHAT_S);
    }

    @Override
    public void doneChatS() {
        this.changeStatus(BossStatus.AFK);
        Service.gI().setPos(this, 198, 456);
    }

    @Override
    public void afk() {
        Player pl = getPlayerAttack();
        if (pl == null || pl.isDie()) {
            return;
        }
        if (Util.getDistance(this, pl) <= 200) {
            this.changeStatus(BossStatus.ACTIVE);
        }
    }

    @Override
    public void die(Player plKill) {
        if (plKill != null) {
            reward(plKill);
        }
        if (this.bdkb != null) {
            this.bdkb.isBossKilled = true;
        }
        this.changeStatus(BossStatus.DIE);
    }

    @Override
    public void leaveMap() {
        ChangeMapService.gI().exitMap(this);
        this.lastZone = null;
        this.lastTimeRest = System.currentTimeMillis();
        this.changeStatus(BossStatus.REST);
        TreasureUnderSeaManager.gI().removeBoss(this);
        this.dispose();
    }
}
