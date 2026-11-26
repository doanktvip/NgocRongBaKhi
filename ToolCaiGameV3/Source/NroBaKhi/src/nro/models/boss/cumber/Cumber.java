package nro.models.boss.cumber;

import nro.models.boss.Boss;
import nro.models.boss.BossesData;
import nro.models.boss.BossID;
import nro.consts.ConstItem;
import nro.consts.ConstPlayer;
import nro.consts.ConstTaskBadges;
import nro.models.player.Player;
import nro.services.EffectSkillService;
import nro.utils.Util;
import nro.services.SkillService;
import nro.services.BadgesTaskService;

public class Cumber extends Boss {

    private long st;
    private int timeLeaveMap;

    public Cumber() throws Exception {
        super(BossID.CUMBER, false, true, BossesData.CUMBER, BossesData.SUPER_CUMBER);
        this.isAutoResetTurn = true;
        this.textRetreat = "|-1|Lũ sâu bọ các ngươi không đáng để ta tốn thời gian! Hẹn gặp lại sau!";
    }

    @Override
    public void reward(Player plKill) {
        if (plKill == null) {
            return;
        }
        super.reward(plKill);

        BadgesTaskService.updateCountBagesTask(plKill, ConstTaskBadges.TRUM_SAN_BOSS, 1);
        this.rewardEventPoint(plKill, 10);

        this.dropPickOne(plKill)
                .rate(1).thanLinh()
                .rate(5).equipment(9, 11).randomStar(100)
                .otherwise().random(
                        ConstItem.NGOC_RONG_5_SAO,
                        ConstItem.NGOC_RONG_6_SAO,
                        ConstItem.NGOC_RONG_7_SAO)
                .drop();

        this.dropFree().goldPiles(Util.nextInt(5, 8), Util.nextInt(450_000, 550_000)).drop();
    }
}

