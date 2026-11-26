package nro.models.event.list;


import nro.models.boss.BossID;
import nro.models.event.Event;

public class HungVuong extends Event {

    @Override
    public void boss() {
        createBoss(BossID.THUY_TINH, 10);
    }
}
