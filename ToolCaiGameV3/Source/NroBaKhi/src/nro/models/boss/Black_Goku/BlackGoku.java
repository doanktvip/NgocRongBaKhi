package nro.models.boss.Black_Goku;

import nro.models.boss.Boss;
import nro.models.boss.BossID;
import nro.models.boss.BossesData;
import nro.consts.ConstItem;
import nro.consts.ConstTaskBadges;
import nro.models.player.Player;
import nro.services.BadgesTaskService;
import nro.utils.Util;

public class BlackGoku extends Boss {


    public BlackGoku() throws Exception {
        super(BossID.BLACK_GOKU, false, true, BossesData.BLACK_GOKU, BossesData.SUPER_BLACK_GOKU);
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
                        ConstItem.NGOC_RONG_7_SAO,
                        ConstItem.NHAN_THOI_KHONG_SAI_LECH)
                .drop();

        this.dropFree().goldPiles(Util.nextInt(5, 8), Util.nextInt(450_000, 550_000)).drop();
    }
}
