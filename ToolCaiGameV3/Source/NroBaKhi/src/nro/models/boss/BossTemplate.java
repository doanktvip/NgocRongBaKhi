package nro.models.boss;

import java.util.Arrays;
import nro.consts.AppearType;
import nro.consts.ConstBoss;

/**
 * Model ánh xạ 1-1 bảng `boss_template` (24 cột) trong database `nrobakhi_common`.
 */
public class BossTemplate {

    public int id;
    public String code;
    public String name;
    public byte gender;
    public short[] outfit;
    public long damage;
    public long hp;
    public byte damageTakenType;
    public double damageCapPct;
    public int defense;
    public int dodgeRate;
    public int damageReductionPct;
    public int[] mapJoin;
    public byte zoneSpawnMode;
    public int[][] skillTemp;
    public String[] textStart;
    public String[] textMid;
    public String[] textEnd;
    public int secondsRest;
    public int maxAlive;
    public byte typeAppear;
    public int[] appearTogether;
    public String bossGroup;
    public boolean active;

    /**
     * Chuyển đổi loại xuất hiện từ số trong DB sang enum AppearType.
     */
    public AppearType getAppearTypeEnum() {
        return AppearType.fromValue(this.typeAppear);
    }

    /**
     * Tạo đối tượng BossData tương thích trực tiếp với class Boss hiện có.
     */
    public BossData toBossData() {
        short[] defaultOutfit = new short[ConstBoss.OUTFIT_SIZE];
        Arrays.fill(defaultOutfit, (short) -1);
        return BossData.builder()
                .name(this.name)
                .gender(this.gender)
                .outfit(this.outfit != null ? this.outfit.clone() : defaultOutfit)
                .dame(this.damage)
                .hp(new long[]{this.hp})
                .mapJoin(this.mapJoin != null ? this.mapJoin.clone() : new int[]{})
                .skillTemp(cloneSkills(this.skillTemp))
                .textS(this.textStart != null ? this.textStart.clone() : new String[]{})
                .textM(this.textMid != null ? this.textMid.clone() : new String[]{})
                .textE(this.textEnd != null ? this.textEnd.clone() : new String[]{})
                .secondsRest(this.secondsRest)
                .typeAppear(getAppearTypeEnum())
                .bossesAppearTogether(this.appearTogether != null ? this.appearTogether.clone() : null)
                .build();
    }

    private static int[][] cloneSkills(int[][] src) {
        if (src == null) {
            return new int[][]{};
        }
        int[][] copy = new int[src.length][];
        for (int i = 0; i < src.length; i++) {
            copy[i] = src[i] != null ? src[i].clone() : new int[]{};
        }
        return copy;
    }
}