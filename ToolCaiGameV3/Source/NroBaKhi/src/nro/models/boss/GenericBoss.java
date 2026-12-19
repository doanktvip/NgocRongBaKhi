package nro.models.boss;

import nro.models.player.Player;

/**
 * Class boss dùng chung cho mọi boss khai báo trong bảng `boss_template`
 * mà không cần viết class Java riêng (vd: Frost, Chill, Jiren, 3 Sói, 4 thầy trò Đường Tăng, 5 Đôrêmon...).
 */
public class GenericBoss extends Boss {

    public GenericBoss(BossTemplate template) throws Exception {
        super(template.id, template.toBossData());
    }

    public GenericBoss(int id, BossData... data) throws Exception {
        super(id, data);
    }

    @Override
    public void reward(Player plKill) {
        // Phase 3/4 sẽ nạp bảng boss_drop_template từ DB tại đây
        super.reward(plKill);
    }
}