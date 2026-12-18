package nro.consts;

/**
 * Hằng số nhiệm vụ đồng bộ 100% với bộ bảng mới (task_main_template_new 0..44).
 * Đã xóa toàn bộ %1..%14, MAP_*, NPC_* và TASK_0_0..TASK_299_20 cũ.
 */
public final class ConstTask {

    private ConstTask() {
    }

    // ==================== SIDE / CLAN TASK ====================
    public static final byte EASY = 0;
    public static final byte NORMAL = 1;
    public static final byte HARD = 2;
    public static final byte VERY_HARD = 3;
    public static final byte HELL = 4;

    public static final int GOLD_EASY = 5000;
    public static final int GOLD_NORMAL = 20000;
    public static final int GOLD_HARD = 50000;
    public static final int GOLD_VERY_HARD = 200000;
    public static final int GOLD_HELL = 25;

    public static final byte MAX_SIDE_TASK = 10;
    public static final byte MAX_CLAN_TASK = 5;

    // ==================== MAIN TASK IDs (task_main_template_new) ====================
    public static final int MAIN_00_FIRST = 0; // Nhiệm vụ đầu tiên
    public static final int MAIN_01_TRAIN = 1; // Nhiệm vụ tập luyện
    public static final int MAIN_02_FOOD = 2; // Nhiệm vụ tìm thức ăn
    public static final int MAIN_03_METEOR = 3; // Nhiệm vụ sao băng
    public static final int MAIN_04_CHALLENGE = 4; // Nhiệm vụ thử thách
    public static final int MAIN_05_RESCUE = 5; // Nhiệm vụ giải cứu
    public static final int MAIN_06_DRAGONBALL_7 = 6; // Nhiệm vụ tìm ngọc
    public static final int MAIN_07_KARIN_TAUPAYPAY = 7; // Thử thách Tháp Karin
    public static final int MAIN_08_PILAF = 8; // Băng Pi-láp cướp ngọc
    public static final int MAIN_09_MASTER = 9; // Nhiệm vụ bái sư
    public static final int MAIN_10_SOCIAL_PVP = 10; // Kết giao và giao đấu
    public static final int MAIN_11_CLAN_PERMISSION = 11; // Nhiệm vụ xin phép
    public static final int MAIN_12_CLAN_JOIN = 12; // Nhiệm vụ gia nhập bang hội
    public static final int MAIN_13_CLAN_FIRST = 13; // Nhiệm vụ bang hội đầu tiên
    public static final int MAIN_14_COMIC = 14; // Nhiệm vụ tìm truyện tranh
    public static final int MAIN_15_CLAN_SECOND = 15; // Nhiệm vụ bang hội thứ 2
    public static final int MAIN_16_TURTLE = 16; // Nhiệm vụ tìm Rùa con
    public static final int MAIN_17_MONSTERS = 17; // Tiêu diệt quái vật
    public static final int MAIN_18_SUPER_DIVINE_WATER = 18; // Mảnh giấy có chữ MA
    public static final int MAIN_19_TOURNAMENT = 19; // Nhiệm vụ thử thách
    public static final int MAIN_20_RED_RIBBON = 20; // Nhiệm vụ cam go
    public static final int MAIN_21_FIDE_HENCHMEN = 21; // Nhiệm vụ bất khả thi
    public static final int MAIN_22_FIDE_MINIONS = 22; // Nhiệm vụ tìm diệt đệ tử
    public static final int MAIN_23_GINYU_FORCE = 23; // Nhiệm vụ Tiểu đội sát thủ
    public static final int MAIN_24_FIDE_BOSS = 24; // Nhiệm vụ chạm trán Fide đại ca
    public static final int MAIN_25_CLAN_THIRD = 25; // Nhiệm vụ bang hội thứ 3
    public static final int MAIN_26_FUTURE_TRUNKS = 26; // Chú bé đến từ tương lai
    public static final int MAIN_27_ANDROID_19_20 = 27; // Chạm trán Robot sát thủ lần 1
    public static final int MAIN_28_ANDROID_13_14_15 = 28; // Chạm trán Robot sát thủ lần 2
    public static final int MAIN_29_PIC_POC_KINGKONG = 29; // Chạm trán Robot sát thủ lần 3
    public static final int MAIN_30_CELL_BOSS = 30; // Chạm trán Xên bọ hung
    public static final int MAIN_31_XEN_CON_SWEEP = 31; // Nhiệm vụ bất khả thi lần 2
    public static final int MAIN_32_CELL_GAMES = 32; // Cuộc dạo chơi của Xên
    public static final int MAIN_33_BABIDI_MABU = 33; // Cuộc đối đầu không cân sức
    public static final int MAIN_34_COLD_SWEEP = 34; // Nhiệm vụ bất khả thi lần 3
    public static final int MAIN_35_COOLER_BOSS = 35; // Chạm trán Cooler
    public static final int MAIN_36_FROST_BOSS = 36; // Chạm trán Frost
    public static final int MAIN_37_TIME_RING = 37; // Truy tìm hành tinh mới
    public static final int MAIN_38_PLANT_PLANET = 38; // Hành tinh thực vật
    public static final int MAIN_39_FIND_BERRY = 39; // Vật thể lạ trên Hành tinh thực vật
    public static final int MAIN_40_CHILLED_FOOD = 40; // Giỏ thức ăn của Berry
    public static final int MAIN_41_BILL_PLANET = 41; // Thử thách tại Hành tinh Bill
    public static final int MAIN_42_PRISON_SWEEP = 42; // Dọn dẹp Hành tinh ngục tù
    public static final int MAIN_43_CUMBER_BOSS = 43; // Chạm trán Cumber
    public static final int MAIN_44_WAIT_UPDATE = 44; // Vui lòng chờ nhiệm vụ mới

    /**
     * Tạo mã ghép (taskId, step) nếu cần so sánh nhanh trong code.
     */
    public static int taskKey(int taskId, int step) {
        return (taskId << 11) + (step << 1);
    }
}