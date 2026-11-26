package nro.models.boss.Cell;

import nro.models.boss.Boss;
import nro.models.boss.BossID;
import nro.models.boss.BossesData;
import nro.consts.ConstItem;
import nro.consts.ConstTaskBadges;
import nro.models.player.Player;
import nro.services.BadgesTaskService;
import nro.utils.Util;

public class XenBoHung extends Boss {

    public XenBoHung() throws Exception {
        super(BossID.XEN_BO_HUNG, false, true, BossesData.XEN_BO_HUNG_1, BossesData.XEN_BO_HUNG_2, BossesData.XEN_BO_HUNG_3);
        this.isAutoResetTurn = true;
        this.textRetreat = "|-1|Chẳng có ai đủ tư cách đấu với ta! Ta đi tìm kẻ mạnh hơn đây!";
    }

    @Override
    public void reward(Player plKill) {
        if (plKill == null) {
            return;
        }
        super.reward(plKill);

        this.dropTo(plKill).random(ConstItem.NGOC_RONG_5_SAO, ConstItem.NGOC_RONG_6_SAO, ConstItem.NGOC_RONG_7_SAO).drop();

        this.rewardEventPoint(plKill, 1);
    }
}
