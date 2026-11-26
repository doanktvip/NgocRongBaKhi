package nro.models.boss.Boss_mini;

import nro.models.boss.Boss;
import nro.models.boss.BossData;
import nro.models.boss.BossID;
import nro.models.boss.BossesData;
import nro.consts.BossStatus;
import nro.consts.ConstPlayer;
import java.util.Random;
import nro.models.map.ItemMap;
import nro.services.map.ChangeMapService;
import nro.services.map.MapService;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.SkillService;
import nro.services.TaskService;
import nro.models.skill.Skill;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 */
public class RongNhi extends Boss {

    private long st;

    public RongNhi() throws Exception {
        super(BossID.RONG_NHI, true, true, BossesData.RONG_NHI);
    }

    @Override
    public void joinMap() {
        super.joinMap();
        st = System.currentTimeMillis();
    }

    @Override
    public void reward(Player plKill) {
        if (Util.isTrue(20, 100)) {
            int[] items = Util.isTrue(20, 100) ? new int[]{1821} : new int[]{18, 19, 20};
            int randomItem = items[new Random().nextInt(items.length)];
            Service.gI().dropItemMap(this.zone, new ItemMap(this.zone, randomItem, 1,
                    this.location.x, this.zone.map.yPhysicInTop(this.location.x, this.location.y - 24), plKill.id));
            int diem = 5;
            plKill.event.addEventPoint(diem);
            Service.gI().sendThongBao(plKill, "+5 Point");
        }
    }

    @Override
    public void autoLeaveMap() {
        if (Util.canDoWithTime(st, 900000)) {
            this.changeStatus(BossStatus.LEAVE_MAP);
        }
        if (this.zone != null && this.zone.getNumOfPlayers() > 0) {
            st = System.currentTimeMillis();
        }
    }
}
