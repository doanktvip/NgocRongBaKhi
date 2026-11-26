package nro.models.player;

import nro.models.radar.Card;
import nro.models.radar.OptionCard;
import nro.consts.ConstOption;
import nro.consts.ConstPlayer;
import nro.consts.ConstRatio;
import nro.models.intrinsic.Intrinsic;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.skill.Skill;
import nro.server.Manager;
import nro.services.EffectSkillService;
import nro.services.ItemService;
import nro.services.map.MapService;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.TaskService;
import nro.utils.Logger;
import nro.models.skill.SkillUtil;
import nro.utils.Util;
import java.util.ArrayList;
import java.util.Iterator;
import java.util.List;
import lombok.Setter;
import nro.models.mob.Mob;
import nro.models.player.badges.BagesTemplate;
import static nro.models.player.badges.BagesTemplate.sendListItemOption;
import nro.models.player.system.Template;
import nro.utils.TimeUtil;

/**
 *
 * @author By Mr Blue
 *
 */
public class NPoint {

    public static byte MAX_LIMIT = 13;

    @Setter
    private Player player;

    // =========================================================================
    // DANH SÁCH THUỘC TÍNH (FIELDS / ATTRIBUTES GOM TẬP TRUNG)
    // Đồng bộ trực tiếp với ConstOption (101 options CSDL nrobakhi.sql)
    // =========================================================================

    /*-----------------------Chỉ số nội tại nhân vật (Character Internal State)*/
    public byte numAttack;                      // Đếm số đòn đánh combo liên hoàn
    public short stamina, maxStamina;           // Thể lực nhân vật (mặc định 1000/1000, hồi 1 điểm/phút)
    public byte limitPower;                     // Cấp giới hạn sức mạnh (0 đến 13, mở tại NPC Quốc Vương)
    public long power;                          // Sức mạnh nhân vật
    public long tiemNang;                       // Tiềm năng nhân vật (dùng để cộng hpg, mpg, dameg, defg, critg)

    /*-----------------------Chỉ số gốc & Tổng sau tính toán-------------------*/
    public int hp, hpMax, hpg;                  // hpg: HP gốc; hpMax: tổng HP sau khi cộng (hpg + hpAdd) * tlHp
    public int mp, mpMax, mpg;                  // mpg: KI gốc; mpMax: tổng KI sau khi cộng (mpg + mpAdd) * tlMp
    public int dame, dameg;                     // dameg: Sức đánh gốc; dame: tổng SĐ sau (dameg + dameAdd) * tlDame
    public int def, defg;                       // defg: Giáp gốc; def: tổng giáp sau (defg*4 + defAdd)
    public int crit, critg, critdragon;         // critg: Chí mạng gốc; crit: tổng % chí mạng sau (critg + critAdd + critdragon)
    public byte speed = 8;                      // Tốc độ di chuyển cơ bản

    public boolean isCrit;                      // Cờ đánh chí mạng ở lượt tấn công hiện tại
    public boolean isCrit100;                   // Cờ 100% đánh chí mạng
    public boolean isCritTele;                  // Cờ chí mạng khi dịch chuyển
    public boolean teleport;                    // ConstOption.DICH_CHUYEN_TUC_THOI (67)
    public boolean isKhangTDHS;                 // ConstOption.KHANG_TDHS (94)

    /*-----------------------Nội tại kỹ năng (Intrinsic System)----------------*/
    private Intrinsic intrinsic;               // Nội tại
    public int dameAfter;                       // Sát thương tạm thời sau khi tính hiệu ứng đòn đánh

    /*-----------------------Chỉ số cộng thẳng từ Option (Flat Add Stats)------*/
    public int dameAdd;                         // Tích lũy từ ConstOption.SUC_DANH (0)
    public int hpAdd;                           // Tích lũy từ ConstOption.HP (7) & ConstOption.HP_KI (11)
    public int mpAdd;                           // Tích lũy từ ConstOption.KI (9) & ConstOption.HP_KI (11)
    public int defAdd;                          // Tích lũy từ ConstOption.GIAP (13)
    public int critAdd;                         // Tích lũy từ ConstOption.CHI_MANG_PERCENT (2)
    public int hpHoiAdd;                        // Tích lũy từ ConstOption.HOI_PHUC_HP_30S (17)
    public int mpHoiAdd;                        // Tích lũy từ ConstOption.HOI_PHUC_KI_30S (18)

    /*-----------------------Tỉ lệ phần trăm (Percentage Stats)----------------*/
    public int tlSucDanhChiMang;                // ConstOption.SUC_DANH_CHI_MANG_PERCENT (3)
    public int tlHp, tlMp;                      // ConstOption.HP_PERCENT (8), ConstOption.KI_PERCENT (10)
    public int tlDame, tlDameAttMob;            // ConstOption.SUC_DANH_PERCENT (1), ConstOption.SUC_DANH_DANH_QUAI_PERCENT (6)
    public int tlTNSM;                          // ConstOption.TNSM_PERCENT (50)

    /*-----------------------Hồi phục & Hút HP/MP------------------------------*/
    public int hpHoi, mpHoi;                    // ConstOption.HOI_PHUC_HP_30S (17), ConstOption.HOI_PHUC_KI_30S (18)
    public int tlCuteHoiHpKi;                   // ConstOption.CUTE_HOI_HP_KI_PERCENT (95)
    public short tlHpHoi, tlMpHoi;              // ConstOption.HOI_PHUC_HP_PERCENT_30S (19), ConstOption.HOI_PHUC_KI_PERCENT_30S (20)
    public short tlHutHp, tlHutMp;              // ConstOption.HUT_HP (21), ConstOption.HUT_KI (22)
    public short tlHutHpMpXQ;                   // ConstOption.HUT_HP_KI_XQ_5S (24)
    private long lastTimeHoiPhuc;
    private long lastTimeHoiStamina;

    /*-----------------------Tỉ lệ phản đòn, né đòn & hiệu ứng chiến đấu-------*/
    public short tlPhanSatThuong;               // ConstOption.PHAN_SAT_THUONG (25)
    public short tlVangRoiQuai;                 // ConstOption.VANG_ROI_QUAI_PERCENT (54)
    public short tlNeDon;                       // ConstOption.NE_DON_PERCENT (15)
    public short tlNeChiMang;                   // ConstOption.NE_CHI_MANG_PERCENT (16)
    public short tlSatThuongChuan;              // ConstOption.SAT_THUONG_CHUAN_PERCENT (27)
    public short tlDameAttBoss;                 // ConstOption.TAN_CONG_BOSS_PERCENT (28)
    public short tlDameCanChien;                // ConstOption.SAT_THUONG_CAN_CHIEN_PERCENT (29)
    public short tlDameChuong;                  // ConstOption.SAT_THUONG_CHUONG_PERCENT (30)
    public short tlDameChieuCuoi;               // ConstOption.SAT_THUONG_CHIEU_CUOI_PERCENT (31)
    public short tlDameDeTrung;                 // ConstOption.SAT_THUONG_DE_DE_TRUNG_PERCENT (32)
    public short tlGiamKhongChe;                // ConstOption.GIAM_THOI_GIAN_KHONG_CHE (35)
    public long tnsmAdd;                        // ConstOption.TRIEU_TNSM (53)
    public short tlRoiDo;                       // ConstOption.TI_LE_ROI_VAT_PHAM_PERCENT (55)
    public short tlBom;                         // ConstOption.TI_LE_NO_BOM_SAU_KHI_CHET (33)
    public short tlGiap;                        // ConstOption.GIAP_PERCENT (14)
    public short tlXuyenGiap;                   // ConstOption.XUYEN_GIAP_PERCENT (5)
    public short tlChinhXac;                    // ConstOption.CHINH_XAC_PERCENT (4)
    public short tlTNSMPet;                     // ConstOption.TNSM_PET_PERCENT (51)
    public short tlGiamSatThuong;               // ConstOption.GIAM_SAT_THUONG (26) & GIAM_50_TNSM_VANG_QUAI (52)
    public int tlAuraDame;                      // ConstOption.AURA_SUC_DANH_PERCENT (65)
    public int tlAuraHpKi;                      // ConstOption.AURA_HP_KI_PERCENT (66)
    public short tlDameCanChienPet;             // ConstOption.SAT_THUONG_CAN_CHIEN_PET_PERCENT (68)
    public short tlDameChuongPet;               // ConstOption.SAT_THUONG_CHUONG_PET_PERCENT (69)
    public int voHieuChuong;                    // ConstOption.VO_HIEU_CHUONG (23)

    /*-----------------------Hiệu ứng Set kích hoạt & Ấn (Activation Sets)-----*/
    public short setTinhAn;                     // ConstOption.TINH_AN (98)
    public short setNhatAn;                     // ConstOption.NHAT_AN (100)
    public short setNguyetAn;                   // ConstOption.NGUYET_AN (99)

    /*-----------------------Hiệu ứng trang bị & Skin (Effect Skin)------------*/
    public boolean wearingTrainArmor;
    public boolean isVoHinh;                    // ConstOption.VO_HINH (59)
    public boolean isKhongLanh;                 // ConstOption.KHONG_LANH (56)
    public boolean isKhongNong;                 // ConstOption.KHONG_NONG (57)
    public boolean isQuaiKhongDanh;             // ConstOption.KHONG_BI_QUAI_TAN_CONG (58)
    public boolean isDoPhaLe;                   // ConstOption.DO_SAO_PHA_LE (60)
    public boolean isBayKhongTonKI;             // ConstOption.BAY_KHONG_TON_KI (61)
    public boolean isBayPhucHoiKI;              // ConstOption.BAY_PHUC_HOI_KI (62)
    public boolean isBayPhucHoiHpKi;            // ConstOption.BAY_PHUC_HOI_HP_KI (63)
    public boolean isTinhAn;                    // Kích hoạt set Tinh Ấn (>= 5 món)
    public boolean isNhatAn;                    // Kích hoạt set Nhật Ấn (>= 5 món)
    public boolean isNguyetAn;                  // Kích hoạt set Nguyệt Ấn (>= 5 món)
    public boolean isHoaDa;                     // ConstOption.HOA_DA_XQ_30S (34)
    public boolean isCarrot;                    // ConstOption.BIEN_CARROT_XQ_30S (93)
    public boolean isSocola;                    // ConstOption.BIEN_SOCOLA_XQ_30S (96)
    public short tlHoiGiamHp;                   // ConstOption.HOI_GIAM_HP_PERCENT (97)
    public int tlBuffNeDonXinbato;              // ConstOption.XINBATO_BUFF_NE_DON_PERCENT (101)
    public int levelBT;

    // =========================================================================
    // KHỞI TẠO (CONSTRUCTORS & DOMAIN INITIALIZATION)
    // =========================================================================
    public NPoint(Player player) {
        this.player = player;
    }

    // =========================================================================
    // [REFACTOR OOP] KHỞI TẠO CHỈ SỐ MẶC ĐỊNH CHO NHÂN VẬT MỚI TẠO
    // Thiết lập HP, MP, Dame, Sức mạnh, Tiềm năng theo logic miền (Domain Logic)
    // =========================================================================
    public void initDefaultNewPlayer() {
        this.limitPower = 0;                        // Giới hạn sức mạnh ban đầu: cấp 0
        this.power = 2000;                          // Sức mạnh khởi tạo: 2.000
        this.tiemNang = 2000;                       // Tiềm năng khởi tạo: 2.000
        this.stamina = 1000;                        // Thể lực hiện tại: 1.000
        this.maxStamina = 1000;                     // Thể lực tối đa: 1.000
        this.hpg = 100;                             // Máu (HP) gốc ban đầu: 100
        this.mpg = 100;                             // Năng lượng (KI/MP) gốc ban đầu: 100
        this.dameg = 10;                            // Sức đánh (Dame) gốc ban đầu: 10
        this.defg = 0;                              // Giáp gốc ban đầu: 0
        this.critg = 0;                             // Tỷ lệ chí mạng gốc: 0%
        this.critdragon = 0;                        // Chí mạng rồng: 0%
        this.hp = 100;                              // Máu hiện tại lúc vào game: 100
        this.mp = 100;                              // KI hiện tại lúc vào game: 100
    }

    // =========================================================================
    // TÍNH TOÁN VÀ CẬP NHẬT CHỈ SỐ
    // =========================================================================
    /**
     * Tính toán mọi chỉ số sau khi có thay đổi
     */
    public void calPoint() {
        if (this.player.pet != null) {
            this.player.pet.nPoint.setPointWhenWearClothes();
        }
        this.setPointWhenWearClothes();
    }

    public int getRealTlNeDon() {
        return Math.min(this.tlNeDon, 90);
    }

    private void setPointWhenWearClothes() {
        resetPoint();
        if (this.player.rewardBlackBall != null) {
            this.player.rewardBlackBall.applyRewardStats(this);
        }
        // Danh hiệu & Thẻ Card tự nạp chỉ số
        BagesTemplate.applyBadgeWearStats(this.player, this);

        Card card = this.player.Cards.stream().filter(r -> r != null && r.Used == 1).findFirst().orElse(null);
        if (card != null) {
            card.applyCardStats(this);
        }

        // Bông tai Porata tự nạp chỉ số
        if (this.player.fusion != null) {
            this.player.fusion.applyPorataOptions(this);
        }

        // Thiết lập các set trang bị đặc biệt (World Cup, Cải trang 1999, Set 200...)
        if (this.player.setClothes != null) {
            this.player.setClothes.applySpecialSets(this);
        }

        // Quét option các món trang bị trên người
        if (this.player.inventory != null && this.player.inventory.itemsBody != null) {
            for (Item item : this.player.inventory.itemsBody) {
                if (item != null && item.isNotNullItem() && item.itemOptions != null) {
                    if (item.template != null && item.template.id >= 592 && item.template.id <= 594) {
                        this.teleport = true;
                    }
                    boolean hasOption200 = item.itemOptions.stream()
                            .anyMatch(option -> option != null && option.optionTemplate != null && option.optionTemplate.id == 200);
                    boolean hasOption64 = item.itemOptions.stream()
                            .anyMatch(option -> option != null && option.optionTemplate != null && option.optionTemplate.id == 64);
                    // Option 64: Chỉ có tác dụng khi hợp thể
                    if (hasOption64 && (this.player.fusion == null || this.player.fusion.typeFusion == ConstPlayer.NON_FUSION)) {
                        continue;
                    }
                    for (ItemOption io : item.itemOptions) {
                        // Option 5 trên đồ set 200 chỉ để client hiển thị ST CRIT.
                        if (io != null && io.optionTemplate != null) {
                            if (!hasOption200 || io.optionTemplate.id != 5) {
                                addOption(io);
                            }
                        }
                    }
                }
            }
        }
        setDameTrainArmor();
        setBasePoint();
    }

    public void addOption(ItemOption io) {
        if (io != null && io.optionTemplate != null) {
            applyOption(io.optionTemplate.id, io.param);
        }
    }

    public void applyOption(int optionId, int param) {
        switch (optionId) {
            // TYPE 0: CHỈ SỐ CƠ BẢN & HỒI PHỤC (ConstOption 0 .. 20)
            case ConstOption.SUC_DANH -> this.dameAdd += param;                               // 0: Sức đánh +#
            case ConstOption.SUC_DANH_PERCENT -> this.tlDame += param;                        // 1: Sức đánh +#%
            case ConstOption.CHI_MANG_PERCENT -> this.critAdd += param;                       // 2: Chí mạng +#%
            case ConstOption.SUC_DANH_CHI_MANG_PERCENT -> this.tlSucDanhChiMang += param;     // 3: Sức đánh chí mạng +#%
            case ConstOption.CHINH_XAC_PERCENT -> this.tlChinhXac += param;                   // 4: Chính xác +#%
            case ConstOption.XUYEN_GIAP_PERCENT -> this.tlXuyenGiap += param;                 // 5: Xuyên giáp +#%
            case ConstOption.SUC_DANH_DANH_QUAI_PERCENT -> this.tlDameAttMob += param;        // 6: Sức đánh khi đánh quái +#%
            case ConstOption.HP -> this.hpAdd += param;                                        // 7: HP +#
            case ConstOption.HP_PERCENT -> this.tlHp += param;                                // 8: HP +#%
            case ConstOption.KI -> this.mpAdd += param;                                        // 9: KI +#
            case ConstOption.KI_PERCENT -> this.tlMp += param;                                // 10: KI +#%
            case ConstOption.HP_KI -> {                                                       // 11: HP, KI +#
                this.hpAdd += param;
                this.mpAdd += param;
            }
            case ConstOption.HP_KI_PERCENT -> {                                               // 12: HP, KI +#%
                this.tlHp += param;
                this.tlMp += param;
            }
            case ConstOption.GIAP -> this.defAdd += param;                                    // 13: Giáp +#
            case ConstOption.GIAP_PERCENT -> this.tlGiap += param;                            // 14: Giáp +#%
            case ConstOption.NE_DON_PERCENT -> this.tlNeDon += param;                         // 15: Né đòn +#%
            case ConstOption.NE_CHI_MANG_PERCENT -> this.tlNeChiMang += param;                // 16: Né chí mạng +#%
            case ConstOption.HOI_PHUC_HP_30S -> this.hpHoiAdd += param;                       // 17: Hồi phục +# HP/30s
            case ConstOption.HOI_PHUC_KI_30S -> this.mpHoiAdd += param;                       // 18: Hồi phục +# KI/30s
            case ConstOption.HOI_PHUC_HP_PERCENT_30S -> this.tlHpHoi += param;               // 19: Hồi phục +#% HP/30s
            case ConstOption.HOI_PHUC_KI_PERCENT_30S -> this.tlMpHoi += param;               // 20: Hồi phục +#% KI/30s

            // TYPE 1: KỸ NĂNG CHIẾN ĐẤU & KHỐNG CHẾ (ConstOption 21 .. 35 & 93)
            case ConstOption.HUT_HP -> this.tlHutHp += param;                                 // 21: Biến #% tấn công thành HP
            case ConstOption.HUT_KI -> this.tlHutMp += param;                                 // 22: Biến #% tấn công thành KI
            case ConstOption.VO_HIEU_CHUONG -> this.voHieuChuong += param;                    // 23: Vô hiệu chưởng
            case ConstOption.HUT_HP_KI_XQ_5S -> this.tlHutHpMpXQ += param;                     // 24: Hút #% HP, KI xung quanh mỗi 5s
            case ConstOption.PHAN_SAT_THUONG -> this.tlPhanSatThuong += param;                // 25: Phản #% sát thương
            case ConstOption.GIAM_SAT_THUONG -> this.tlGiamSatThuong += param;                // 26: Giảm #% sát thương
            case ConstOption.SAT_THUONG_CHUAN_PERCENT -> this.tlSatThuongChuan += param;       // 27: Sát thương chuẩn +#%
            case ConstOption.TAN_CONG_BOSS_PERCENT -> this.tlDameAttBoss += param;            // 28: Tấn công +#% lên Boss
            case ConstOption.SAT_THUONG_CAN_CHIEN_PERCENT -> this.tlDameCanChien += param;    // 29: +#% sát thương cận chiến
            case ConstOption.SAT_THUONG_CHUONG_PERCENT -> this.tlDameChuong += param;         // 30: +#% sát thương chưởng
            case ConstOption.SAT_THUONG_CHIEU_CUOI_PERCENT -> this.tlDameChieuCuoi += param;  // 31: +#% sát thương chiêu cuối
            case ConstOption.SAT_THUONG_DE_DE_TRUNG_PERCENT -> this.tlDameDeTrung += param;   // 32: +#% sát thương đệ từ Đẻ Trứng
            case ConstOption.TI_LE_NO_BOM_SAU_KHI_CHET -> this.tlBom += param;               // 33: Phát nổ sau khi chết
            case ConstOption.HOA_DA_XQ_30S -> this.isHoaDa = true;                            // 34: Hóa đá xung quanh
            case ConstOption.GIAM_THOI_GIAN_KHONG_CHE -> this.tlGiamKhongChe += param;        // 35: Giảm #% thời gian bị khống chế
            case ConstOption.BIEN_CARROT_XQ_30S -> this.isCarrot = true;                    // 93: Biến Cà rốt xung quanh

            // TYPE 4: TIỀM NĂNG, SỨC MẠNH & TIỀN TỆ (ConstOption 50 .. 55)
            case ConstOption.TNSM_PERCENT -> this.tlTNSM += param;                            // 50: +#% TN, SM
            case ConstOption.TNSM_PET_PERCENT -> this.tlTNSMPet += param;                    // 51: +#% TN, SM đệ tử
            case ConstOption.GIAM_50_TNSM_VANG_QUAI -> {                                     // 52: Giảm 50% chỉ số, tăng TN, SM, vàng
                this.tlGiamSatThuong += 50;
                this.tlTNSM += param;
                this.tlVangRoiQuai += param;
            }
            case ConstOption.TRIEU_TNSM -> this.tnsmAdd += (long) param * 1_000_000L;        // 53: +# triệu tiềm năng, sức mạnh
            case ConstOption.VANG_ROI_QUAI_PERCENT -> this.tlVangRoiQuai += param;            // 54: +#% vàng từ quái
            case ConstOption.TI_LE_ROI_VAT_PHAM_PERCENT -> this.tlRoiDo += param;             // 55: +#% tỉ lệ rơi vật phẩm từ quái

            // TYPE 5: NỘI TẠI & EFFECT SKIN / CẢI TRANG (ConstOption 56 .. 69 & 94 .. 97)
            case ConstOption.KHONG_LANH -> this.isKhongLanh = true;                          // 56: Không lạnh
            case ConstOption.KHONG_NONG -> this.isKhongNong = true;                           // 57: Không ảnh hưởng bởi cái nóng
            case ConstOption.KHONG_BI_QUAI_TAN_CONG -> this.isQuaiKhongDanh = true;           // 58: Không bị quái chủ động tấn công
            case ConstOption.VO_HINH -> this.isVoHinh = true;                                // 59: Vô hình
            case ConstOption.DO_SAO_PHA_LE -> this.isDoPhaLe = true;                          // 60: Dò sao pha lê
            case ConstOption.BAY_KHONG_TON_KI -> this.isBayKhongTonKI = true;                 // 61: Bay không tốn KI
            case ConstOption.BAY_PHUC_HOI_KI -> this.isBayPhucHoiKI = true;                   // 62: Bay và phục hồi KI
            case ConstOption.BAY_PHUC_HOI_HP_KI -> this.isBayPhucHoiHpKi = true;              // 63: Bay và phục hồi HP, KI
            case ConstOption.AURA_SUC_DANH_PERCENT -> {                                       // 65: Aura +#% SĐ xung quanh
                if (param > this.tlAuraDame) {
                    this.tlAuraDame = param;
                }
            }
            case ConstOption.AURA_HP_KI_PERCENT -> {                                          // 66: Aura +#% HP, KI xung quanh
                if (param > this.tlAuraHpKi) {
                    this.tlAuraHpKi = param;
                }
            }
            case ConstOption.DICH_CHUYEN_TUC_THOI -> this.teleport = true;                    // 67: Dịch chuyển tức thời
            case ConstOption.SAT_THUONG_CAN_CHIEN_PET_PERCENT -> this.tlDameCanChienPet += param; // 68: +#% ST cận chiến cho đệ tử
            case ConstOption.SAT_THUONG_CHUONG_PET_PERCENT -> this.tlDameChuongPet += param;       // 69: +#% ST chưởng cho đệ tử
            case ConstOption.KHANG_TDHS -> this.isKhangTDHS = true;                          // 94: Kháng TDHS
            case ConstOption.CUTE_HOI_HP_KI_PERCENT -> this.tlCuteHoiHpKi += param;          // 95: Cute hồi HP/KI
            case ConstOption.BIEN_SOCOLA_XQ_30S -> this.isSocola = true;                     // 96: Biến Sôcôla xung quanh
            case ConstOption.HOI_GIAM_HP_PERCENT -> this.tlHoiGiamHp += param;               // 97: Hôi giảm HP xung quanh
            case ConstOption.XINBATO_BUFF_NE_DON_PERCENT -> this.tlBuffNeDonXinbato += param;// 101: Xinbato buff né đòn xung quanh

            // TYPE 3: SET KÍCH HOẠT & SET ẤN (ConstOption 70 .. 91 & 98 .. 100)
            case ConstOption.TINH_AN -> this.setTinhAn += 1;                                 // 98: Tinh Ấn
            case ConstOption.NGUYET_AN -> this.setNguyetAn += 1;                             // 99: Nguyệt Ấn
            case ConstOption.NHAT_AN -> this.setNhatAn += 1;                                 // 100: Nhật Ấn

        }
    }

    private void setDameTrainArmor() {
        if (!this.player.isPet && !this.player.isBot && !this.player.isBoss) {
            if (this.player.inventory.itemsBody.size() < 7) {
                return;
            }
            try {
                Item gtl = this.player.inventory.itemsBody.get(6);
                if (gtl.isNotNullItem()) {
                    this.wearingTrainArmor = true;
                    this.player.inventory.trainArmor = gtl;
                    this.tlGiamSatThuong += ItemService.gI().getPercentTrainArmor(gtl);
                } else {
                    if (this.player.inventory.trainArmor == null) {
                        gtl = this.player.inventory.itemsBag.stream().filter(item -> item.isNotNullItem() && item.template.type == 32 && item.itemOptions != null
                                && item.itemOptions.stream().filter(io -> io.optionTemplate.id == 9 && io.param > 0).findFirst().orElse(null) != null).findFirst().orElse(null);
                        if (gtl == null) {
                            return;
                        }
                        this.player.inventory.trainArmor = gtl;
                    }
                    this.wearingTrainArmor = false;
                    for (Item.ItemOption io : this.player.inventory.trainArmor.itemOptions) {
                        if (io.optionTemplate.id == 9 && io.param > 0) {
                            this.tlDame += ItemService.gI().getPercentTrainArmor(this.player.inventory.trainArmor);
                            break;
                        }
                    }
                }
            } catch (Exception e) {
                Logger.error("Lỗi get giáp tập luyện " + this.player.name + "\n" + e + "\n");
            }
        }
    }

    public void setBasePoint() {
        setHpMax();
        setHp();
        setMpMax();
        setMp();
        setDame();
        setDef();
        setCrit();
        setHpHoi();
        setMpHoi();
        setTinhNhatNguyetAn();
    }

    private void setTinhNhatNguyetAn() {
        this.isTinhAn = this.setTinhAn >= 5;
        this.isNhatAn = this.setNhatAn >= 5;
        this.isNguyetAn = this.setNguyetAn >= 5;
    }

    private void setHpHoi() {
        this.hpHoi = this.hpMax / 100;
        this.hpHoi += this.hpHoiAdd;

        if (this.tlHpHoi > 100) {
            this.tlHpHoi = 100;
        } else if (this.tlHpHoi < 0) {
            this.tlHpHoi = 0;
        }

        this.hpHoi += ((long) this.hpMax * this.tlHpHoi / 100);
    }

    private void setMpHoi() {
        this.mpHoi = this.mpMax / 100;
        this.mpHoi += this.mpHoiAdd;

        if (this.tlMpHoi > 100) {
            this.tlMpHoi = 100;
        } else if (this.tlMpHoi < 0) {
            this.tlMpHoi = 0;
        }

        this.mpHoi += ((long) this.mpMax * this.tlMpHoi / 100);
    }

    private void setHpMax() {
        long hpMax = this.hpg + this.hpAdd;

        if (this.tlHp > 0) {
            hpMax += (hpMax * this.tlHp / 100L);
        }

        // Xử lý set nappa
        if (this.player.setClothes.nappa == 5) {
            hpMax += (hpMax * 80L / 100L);
        }

        if (this.player.setClothes.cadicM >= 2) {
            hpMax += (hpMax * 20L / 100L);

        }
        // Xử lý set worldcup
        if (this.player.setClothes.worldcup == 2) {
            hpMax += (hpMax * 10 / 100L);
        }

        // Xử lý rồng xương
        if (player.itemTime != null && player.itemTime.isUseRX) {
            hpMax += (hpMax * 10L / 100L);
        }

        // Xử lý set nhật ấn
        if (this.isNhatAn) {
            hpMax += (hpMax * 15L / 100L);
        }

        // Xử lý khỉ
        if (this.player.effectSkill.isMonkey) {
            if (!this.player.isPet || (this.player.isPet && ((Pet) this.player).status != Pet.FUSION)) {
                int percent = SkillUtil.getPercentHpMonkey(player.effectSkill.levelMonkey);
                hpMax += (hpMax * percent / 100L);
            }
        }
        // Xử lý pet mabư
        if (this.player.isPet && ((Pet) this.player).typePet == 1 && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            hpMax += (hpMax * 0 / 100L);
        }

        // Xử lý pet Uub
        if (this.player.isPet && ((Pet) this.player).typePet == 2 && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            hpMax += (hpMax * 20 / 100L);
        }
        // Xử lý pet vageta
        if (this.player.isPet && ((Pet) this.player).typePet == 3 && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            hpMax += (hpMax * 20 / 100L);
        }
        // Xử lý pet jiren
        if (this.player.isPet && ((Pet) this.player).typePet == 4 && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            hpMax += (hpMax * 20 / 100L);
        }

        // Xử lý phù
        if (this.player.zone != null && MapService.gI().isMapBlackBallWar(this.player.zone.map.mapId)) {
            hpMax *= this.player.effectSkin.xHPKI;
        }

        // Xử lý thức ăn 2
        if (this.player.itemTime != null && this.player.itemTime.isEatMeal2 && this.player.itemTime.iconMeal2 == 8062) {
            hpMax += (hpMax * 5 / 100L);
        }

        // Phù map mabu
        if (this.player.isPhuHoMapMabu) {
            hpMax += 1_000_000;
        }

        // Xử lý +hp đệ
        if (this.player.fusion.typeFusion != ConstPlayer.NON_FUSION) {
            hpMax += this.player.pet.nPoint.hpMax;
        }

        // Xử lý bổ huyết
        if (this.player.itemTime != null && this.player.itemTime.isUseBoHuyet && !this.player.itemTime.isUseBoHuyet2) {
            hpMax *= 2;
        }

        if (this.player.itemTime != null && this.player.itemTime.isUseNuocMia3) {
            hpMax += hpMax / 10;  // Tăng 10%
        }

        if (this.player.itemTime != null && this.player.itemTime.isUseNuocMia2) {
            hpMax += hpMax / 10;  // Tăng 10%
        }

        if (this.player.itemTime != null && this.player.itemTime.isUseNuocMia1) {
            hpMax += hpMax / 10;  // Tăng 10%
        }

        // Xử lý item sieu cap
        if (this.player.itemTime != null && this.player.itemTime.isUseBoHuyet2) {
            hpMax *= 2.2;
        }

        // Xử lý huýt sáo
        if (!this.player.isPet || (this.player.isPet && ((Pet) this.player).status != Pet.FUSION)) {
            if (this.player.effectSkill.tiLeHPHuytSao != 0) {
                hpMax += (hpMax * this.player.effectSkill.tiLeHPHuytSao / 100L);
            }
        }

        // Xử lý chibi
        if (this.player.effectSkill != null && this.player.effectSkill.isChibi && this.player.typeChibi == 3) {
            hpMax *= 2;
        }

        // Xử lý map lạnh
        if (this.player.zone != null && MapService.gI().isMapCold(this.player.zone.map) && !this.isKhongLanh) {
            hpMax /= 2;
        }

        // Xử lý map nóng
        if (this.player.zone != null && MapService.gI().isMapHuyDiet(this.player.zone.map.mapId) && !this.isKhongNong) {
            hpMax = hpMax * 80 / 100L;
        }

        // Xử lý Aura HP, KI (Option 66)
        if (this.tlAuraHpKi > 0) {
            hpMax += (hpMax * this.tlAuraHpKi / 100L);
        }

        // Lấy tất cả option danh hiệu
        List<Item.ItemOption> options = BagesTemplate.sendListItemOption(player);

        for (Item.ItemOption opt : options) {
            if (opt.optionTemplate.id == 77) {
                hpMax += (hpMax * opt.param / 100L);
            }
        }

        if (hpMax > 2_147_483_647) {
            hpMax = 2_147_483_647;
        }

        this.hpMax = (int) hpMax;
    }

    private void setHp() {
        this.hp = Math.min(this.hp, this.hpMax);
    }

    private void setMpMax() {
        // Tính toán giới hạn mpMax
        long mpMax = this.mpg + this.mpAdd;

        if (this.tlMp > 0) {
            mpMax += (mpMax * this.tlMp / 100L);
        }
        if (this.isNguyetAn) {
            mpMax += (mpMax * 15L / 100L);
        }

        // Xử lý set worldcup
        if (this.player.setClothes.worldcup
                == 2) {
            mpMax += (this.mpMax * 10 / 100L);
            // xử lý pet mabu
            if (this.player.isPet && ((Pet) this.player).typePet == 1
                    && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
                mpMax += (this.mpMax * 0 / 100L);
            }
        }

        // Xử lý pet Uub
        if (this.player.isPet && ((Pet) this.player).typePet == 2
                && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            mpMax += (this.mpMax * 20 / 100L);
        }
        // xử lý pet beer
        if (this.player.isPet && ((Pet) this.player).typePet == 3
                && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            mpMax += (this.mpMax * 20 / 100L);
        }
        // Xử lý pet jiren
        if (this.player.isPet && ((Pet) this.player).typePet == 4
                && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            mpMax += (this.mpMax * 20 / 100L);
        }

        // Xử lý phù
        if (this.player.zone
                != null && MapService.gI()
                        .isMapBlackBallWar(this.player.zone.map.mapId)) {
            mpMax *= this.player.effectSkin.xHPKI;
        }

        // Phù map mabu
        if (this.player.isPhuHoMapMabu) {
            mpMax += 1_000_000;
        }

        // Xử lý rồng xương
        if (player.itemTime != null && player.itemTime.isUseRX) {
            mpMax += (mpMax * 10L / 100L);
        }

        // Xử lý hợp thể
        if (this.player.fusion.typeFusion
                != 0) {
            mpMax += this.player.pet.nPoint.mpMax;
        }

        // Xử lý bổ khí
        if (this.player.itemTime != null && this.player.itemTime.isUseBoKhi && !this.player.itemTime.isUseBoKhi2) {
            mpMax *= 2;
        }

        // Xử lý item sieu cap
        if (this.player.itemTime != null && this.player.itemTime.isUseBoKhi2) {
            mpMax *= 2.2;
        }

        // Lấy tất cả option danh hiệu
        List<Item.ItemOption> options = BagesTemplate.sendListItemOption(player);

        for (Item.ItemOption opt : options) {
            if (opt.optionTemplate.id == 103) {
                mpMax += (mpMax * opt.param / 100L);
            }
        }

        // Xử lý Aura HP, KI (Option 66)
        if (this.tlAuraHpKi > 0) {
            mpMax += (mpMax * this.tlAuraHpKi / 100L);
        }

        if (mpMax
                > 2_147_483_647) {
            mpMax = 2_147_483_647;
        }

        this.mpMax = (int) mpMax;
    }

    private void setMp() {
        this.mp = Math.min(this.mp, this.mpMax);
    }

    public int getHP() {
        return Math.min(this.hp, this.hpMax);
    }

    public void setHP(long hp) {
        if (hp > 0) {
            this.hp = (int) (hp <= this.hpMax ? hp : this.hpMax);
        } else {
            player.setDie();
        }
    }

    public int getMP() {
        return Math.min(this.mp, this.mpMax);
    }

    public void setMP(long mp) {
        if (mp > 0) {
            this.mp = (int) (mp <= this.mpMax ? mp : this.mpMax);
        } else {
            this.mp = 0;
        }
    }

    private void setDame() {
        long dame = this.dameg + this.dameAdd;

        if (this.tlDame > 0) {
            dame += (dame * this.tlDame / 100L);
        }
        // Xử lý pet pic
        if (this.player.isPet && ((Pet) this.player).typePet == 3 && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            dame += (dame * 20 / 100L);
        }

        // Xử lý pet mabư
        if (this.player.isPet && ((Pet) this.player).typePet == 1 && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            dame += (dame * 0 / 100L);
        }

        // Xử lý pet Uub
        if (this.player.isPet && ((Pet) this.player).typePet == 2 && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            dame += (dame * 20 / 100L);
        }
        // Xử lý pet beer
        if (this.player.isPet && ((Pet) this.player).typePet == 3 && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            dame += (dame * 20 / 100L);
        }
        // Xử lý pet jiren
        if (this.player.isPet && ((Pet) this.player).typePet == 4 && (((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || ((Pet) this.player).master.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            dame += (dame * 20 / 100L);
        }

        // Xử lý set tinh ấn
        if (this.isTinhAn) {
            dame += (dame * 15L / 100L);
        }

        // Xử lý thức ăn
        if (!this.player.isPet && this.player.itemTime != null && this.player.itemTime.isEatMeal || this.player.isPet && this.player.itemTime != null && ((Pet) this.player).master.itemTime.isEatMeal) {
            dame += (dame * 10 / 100L);
        }

        // Xử lý thức ăn 2
        if (this.player.itemTime != null && this.player.itemTime.isEatMeal2 && this.player.itemTime.iconMeal2 == 8060) {
            dame += (dame * 5 / 100L);
        }

        if (this.player.setClothes.nail >= 2) {
            this.tlSucDanhChiMang += 10;
        }
        // Xử lý thức ăn 2
        if (this.player.itemTime != null && this.player.itemTime.isEatMeal2 && this.player.itemTime.iconMeal2 == 8061) {
            this.tlSucDanhChiMang += 5;
        }

        if (this.player.itemTime != null && this.player.itemTime.isUseNuocMia3) {
            this.tlSucDanhChiMang += 10;
        }

        // Xử lý cuồng nộ
        if (this.player.itemTime != null && this.player.itemTime.isUseCuongNo && !this.player.itemTime.isUseCuongNo2) {
            dame *= 2;
        }
        if (this.player.itemTime != null && this.player.itemTime.isUseNuocMia3) {
            dame += dame / 10; // tăng 10%
        }
        if (this.player.itemTime != null && this.player.itemTime.isUseCuongNo2) {
            dame *= 2.2;
        }

        // Xử lý set worldcup
        if (this.player.setClothes.worldcup == 2) {
            dame += (dame * 10 / 100L);
        }

        // Phù map mabu
        if (this.player.isPhuHoMapMabu) {
            dame += 10_000;
        }

        // Xử lý rồng xương
        if (player.itemTime != null && player.itemTime.isUseRX) {
            dame += (dame * 10L / 100L);
        }

        // Xử lý phù
        if (this.player.zone != null && MapService.gI().isMapBlackBallWar(this.player.zone.map.mapId)) {
            dame *= this.player.effectSkin.xDame;
        }

        // Xử lý hợp thể
        if (this.player.fusion.typeFusion != 0) {
            dame += this.player.pet.nPoint.dame;
        }

        // Lấy tất cả option danh hiệu
        List<Item.ItemOption> options = BagesTemplate.sendListItemOption(player);

        for (Item.ItemOption opt : options) {
            if (opt.optionTemplate.id == 50) {
                dame += (dame * opt.param / 100L);
            }
        }

        // Xử lý khỉ
        if (this.player.effectSkill.isMonkey) {
            if (!this.player.isPet || (this.player.isPet && ((Pet) this.player).status != Pet.FUSION)) {
                int percent = SkillUtil.getPercentDameMonkey(player.effectSkill.levelMonkey);
                dame += (dame * percent / 100L);
            }
        }
        int totalPercent = 0;
        for (Item.ItemOption opt : options) {
            if (opt.optionTemplate.id == 117) {
                tlAuraDame += opt.param;
            }
        }

        dame += (dame * tlAuraDame / 100L);

        //Sức đánh đẹp
        dame += (dame * tlAuraDame / 100L);

        // Xử lý giảm dame
        dame -= (dame * tlGiamSatThuong / 100L);

        // Xử lý map cold
        if (this.player.zone != null && MapService.gI().isMapCold(this.player.zone.map) && !this.isKhongLanh) {
            dame /= 2;
        }

        // Xử lý map nóng
        if (this.player.zone != null && MapService.gI().isMapHuyDiet(this.player.zone.map.mapId) && !this.isKhongNong) {
            dame = dame * 80 / 100L;
        }

        if (dame > 2_147_483_647) {
            dame = 2_147_483_647;
        }

        this.dame = (int) dame;
    }

    public void setDame(long dame) {
        if (dame > 0) {
            this.dame = (int) (dame <= this.dame ? dame : this.dame);
        } else {
            this.dame = 0;
        }
    }

    private void setDef() {
        this.def = this.defg * 4;
        this.def += this.defAdd;

        if (this.player.itemTime != null && this.player.itemTime.isUseNuocMia3) {
            this.def += this.def * 10 / 100;
        }
    }

    private void setCrit() {
        this.crit = this.critg;
        this.crit += this.critAdd;
        this.crit += this.critdragon;
        //biến khỉ
        if (this.player.effectSkill.isMonkey) {
            this.crit = 110;
        }
        if (this.player.itemTime != null && this.player.itemTime.isUseNuocMia2) {
            this.crit += 10;
        }

        if (player.setClothes.thanVuTruKaio >= 1) {
            this.crit += 10 / 100;
        }
    }

        private void resetPoint() {
        this.voHieuChuong = 0;
        this.hpAdd = 0;
        this.mpAdd = 0;
        this.dameAdd = 0;
        this.defAdd = 0;
        this.critAdd = 0;
        this.hpHoiAdd = 0;
        this.mpHoiAdd = 0;
        this.tlHp = 0;
        this.tlMp = 0;
        this.tlDame = 0;
        this.tlDameAttMob = 0;
        this.tlSucDanhChiMang = 0;
        this.hpHoi = 0;
        this.mpHoi = 0;
        this.tlCuteHoiHpKi = 0;
        this.tlHpHoi = 0;
        this.tlMpHoi = 0;
        this.tlHutHp = 0;
        this.tlHutMp = 0;
        this.tlHutHpMpXQ = 0;
        this.tlPhanSatThuong = 0;
        this.tlTNSM = 0;
        this.tlVangRoiQuai = 0;
        this.tlNeDon = 0;
        this.tlNeChiMang = 0;
        this.tlSatThuongChuan = 0;
        this.tlDameAttBoss = 0;
        this.tlDameCanChien = 0;
        this.tlDameChuong = 0;
        this.tlDameChieuCuoi = 0;
        this.tlDameDeTrung = 0;
        this.tlGiamKhongChe = 0;
        this.tnsmAdd = 0;
        this.tlRoiDo = 0;
        this.tlBom = 0;
        this.tlGiap = 0;
        this.tlXuyenGiap = 0;
        this.tlChinhXac = 0;
        this.tlTNSMPet = 0;
        this.setTinhAn = 0;
        this.setNhatAn = 0;
        this.setNguyetAn = 0;
        this.tlAuraDame = 0;
        this.tlAuraHpKi = 0;
        this.tlDameCanChienPet = 0;
        this.tlDameChuongPet = 0;
        this.tlGiamSatThuong = 0;
        this.tlHoiGiamHp = 0;
        this.tlBuffNeDonXinbato = 0;
        this.levelBT = 0;
        this.speed = 8;
        this.teleport = false;
        this.wearingTrainArmor = false;
        this.isVoHinh = false;
        this.isKhongLanh = false;
        this.isKhongNong = false;
        this.isQuaiKhongDanh = false;
        this.isDoPhaLe = false;
        this.isBayKhongTonKI = false;
        this.isBayPhucHoiKI = false;
        this.isBayPhucHoiHpKi = false;
        this.isKhangTDHS = false;
        this.isTinhAn = false;
        this.isNhatAn = false;
        this.isNguyetAn = false;  
        this.isHoaDa = false;
        this.isCarrot = false;
        this.isSocola = false;
    }

    public void addHp(long hp) {
        if (hp > 0) {
            long potentialHp = (long) this.hp + hp;
            if (potentialHp > this.hpMax) {
                this.hp = this.hpMax;
            } else {
                this.hp = (int) Math.min(potentialHp, 2_147_483_647);
            }
        }
    }

    public void addMp(long mp) {
        long potentialMp = this.mp + mp;

        if (potentialMp > this.mpMax) {
            this.mp = this.mpMax;
        } else if (potentialMp < 0) {
            this.mp = 0;
        } else {
            this.mp = (int) potentialMp;
        }
    }

    public void setHp(long hp) {
        if (hp < 0) {
            this.hp = 0;
        } else {
            this.hp = (int) Math.min(hp, 2_147_483_647);
        }
    }

    public void setMp(long mp) {
        if (mp < 0) {
            this.mp = 0;
        } else {
            this.mp = (int) Math.min(mp, 2_147_483_647);
        }
    }

    private void setIsCrit() {
        if (intrinsic != null && intrinsic.id == 25
                && this.getCurrPercentHP() <= intrinsic.param1) {
            isCrit = true;
        } else if (isCrit100) {
            isCrit100 = false;
            isCrit = true;
        } else {
            isCrit = Util.isTrue(this.crit, ConstRatio.PER100);
        }
    }

    public int getDameAttack(boolean isAttackMob) {
        setIsCrit();
        long dameAttack = this.dame;
        intrinsic = this.player.playerIntrinsic.intrinsic;
        int percentDameIntrinsic = 0;
        int percentDameSkill = 0;
        byte percentXDame = 0;
        Skill skillSelect = player.playerSkill.skillSelect;
        if (skillSelect.template.id != Skill.DICH_CHUYEN_TUC_THOI && isCritTele) {
            isCrit = true;
            isCritTele = false;
        }
        switch (skillSelect.template.id) {
            case Skill.DRAGON:
                if (intrinsic.id == 1) {
                    percentDameIntrinsic = intrinsic.param1;
                }
                percentDameSkill = skillSelect.damage;
                break;
            case Skill.KAMEJOKO:
                if (intrinsic.id == 2) {
                    percentDameIntrinsic = intrinsic.param1;
                }
                percentDameSkill = skillSelect.damage;
                if (this.player.setClothes.songoku == 5) {
                    percentXDame = 100;
                }
                break;
            case Skill.GALICK:
                if (intrinsic.id == 16) {
                    percentDameIntrinsic = intrinsic.param1;
                }
                percentDameSkill = skillSelect.damage;
                if (this.player.setClothes.kakarot == 5) {
                    percentXDame = 100;
                }
                break;
            case Skill.ANTOMIC:
                if (intrinsic.id == 17) {
                    percentDameIntrinsic = intrinsic.param1;
                }
                percentDameSkill = skillSelect.damage;
                break;
            case Skill.TU_SAT:
                percentDameSkill = skillSelect.damage;
                if (this.player.setClothes.cadicM == 4) {
                    percentXDame = 20;
                } else if (this.player.setClothes.cadicM == 5) {
                    percentXDame = 50;
                }
                break;
            case Skill.DEMON:
                if (intrinsic.id == 8) {
                    percentDameIntrinsic = intrinsic.param1;
                }
                percentDameSkill = skillSelect.damage;
                break;
            case Skill.MASENKO:
                if (intrinsic != null && intrinsic.id == 9) {
                    percentXDame += intrinsic.param1;
                }
                if (this.player.setClothes.nail == 5) {
                    percentXDame += 80;
                }

                percentDameSkill = skillSelect.damage + percentXDame;
                break;

            case Skill.LIEN_HOAN:
                if (intrinsic.id == 13) {
                    percentDameIntrinsic = intrinsic.param1;
                }
                percentDameSkill = skillSelect.damage;
                if (this.player.setClothes.ocTieu == 5) {
                    percentXDame = 100;
                }
                break;
            case Skill.KAIOKEN:
                percentDameSkill = skillSelect.damage;
                if (player.setClothes.thanVuTruKaio == 5) {
                    percentXDame = 30;
                }
                break;
            case Skill.DICH_CHUYEN_TUC_THOI:
                isCrit = true;
                isCritTele = true;
                dameAttack = Util.nextInt((int) (int) Math.min(2_147_483_647L, (dameAttack - (dameAttack / 100 * 5))),
                        (int) (int) Math.min(2_147_483_647L, (dameAttack + (dameAttack / 100 * 5))));
                break;
            case Skill.MAKANKOSAPPO:
                percentDameSkill = skillSelect.damage;
                int dameSkill = (int) Math.min(2_147_483_647L, (long) this.mpMax * percentDameSkill / 100);
                if (this.player.setClothes.picolo == 5) {
                    dameSkill *= 3 / 2;
                }
                return dameSkill;
            case Skill.QUA_CAU_KENH_KHI:
                long hpmob = 0;
                long hppl = 0;
                for (Mob mob : this.player.zone.mobs) {
                    if (!mob.isDie()
                            && Util.getDistance(this.player, mob) <= SkillUtil.getRangeQCKK(this.player.playerSkill.skillSelect.point)) {
                        hpmob += mob.point.hp;
                    }
                }

                for (Player pl : this.player.zone.getHumanoids()) {
                    if (!pl.isDie() && this.player.id != pl.id
                            && Util.getDistance(this.player, pl) <= SkillUtil.getRangeQCKK(this.player.playerSkill.skillSelect.point)) {
                        hppl += pl.nPoint.hp;
                    }
                }

                long dameqckk = (hpmob * 10 / 100) + (hppl * 10 / 100) + this.dame * 10;

                if (this.player.setClothes.kirin == 5) {
                    dameqckk *= 2;
                }

                dameqckk = dameqckk + (Util.nextInt(-5, 5) * dameqckk / 100);
                if (dameqckk > 2_147_483_647) {
                    dameqckk = 2_147_483_647;
                }
                return (int) dameqckk;
            case Skill.DE_TRUNG:
                if (player.setClothes.pikkoroDaimao == 5) {
                    dameAttack *= 4;
                }
                if (dameAttack > 2_147_483_647) {
                    dameAttack = 2_147_483_647;
                }
                return (int) dameAttack;
        }

        if (intrinsic.id == 18 && this.player.effectSkill.isMonkey) {
            percentDameIntrinsic = intrinsic.param1;
        }

        if (percentDameSkill
                != 0) {
            dameAttack = dameAttack * percentDameSkill / 100;
        }

        // Áp dụng bonus % sát thương theo nhóm chiêu thức (Cận chiến, Chưởng, Chiêu cuối)
        switch (skillSelect.template.id) {
            case Skill.DRAGON, Skill.DEMON, Skill.GALICK, Skill.LIEN_HOAN, Skill.KAIOKEN -> {
                if (this.tlDameCanChien > 0) {
                    dameAttack += (dameAttack * this.tlDameCanChien / 100);
                }
                if (this.player.isPet && ((Pet) this.player).master != null && ((Pet) this.player).master.nPoint != null
                        && ((Pet) this.player).master.nPoint.tlDameCanChienPet > 0) {
                    dameAttack += (dameAttack * ((Pet) this.player).master.nPoint.tlDameCanChienPet / 100);
                }
            }
            case Skill.KAMEJOKO, Skill.MASENKO, Skill.ANTOMIC -> {
                if (this.tlDameChuong > 0) {
                    dameAttack += (dameAttack * this.tlDameChuong / 100);
                }
                if (this.player.isPet && ((Pet) this.player).master != null && ((Pet) this.player).master.nPoint != null
                        && ((Pet) this.player).master.nPoint.tlDameChuongPet > 0) {
                    dameAttack += (dameAttack * ((Pet) this.player).master.nPoint.tlDameChuongPet / 100);
                }
            }
            case Skill.QUA_CAU_KENH_KHI, Skill.MAKANKOSAPPO, Skill.TU_SAT, Skill.DICH_CHUYEN_TUC_THOI -> {
                if (this.tlDameChieuCuoi > 0) {
                    dameAttack += (dameAttack * this.tlDameChieuCuoi / 100);
                }
            }
        }

        dameAttack += (dameAttack * percentDameIntrinsic / 100);
        dameAttack += (dameAttack * dameAfter / 100);
        if (this.player.effectSkill != null && this.player.effectSkill.isDameBuff && tlAuraDame
                == 0) {
            int tiLeDame = this.player.effectSkill.tileDameBuff;
            dameAttack += (dameAttack * tiLeDame / 100L);
        }
        if (isAttackMob) {
            if (this.tlDameAttMob > 0) {
                dameAttack += (dameAttack * this.tlDameAttMob / 100);
            }
            if (this.player.isPet && ((Pet) this.player).master.charms.tdDeTu > System.currentTimeMillis()) {
                dameAttack *= 2;
            }
        }

        dameAfter = 0;

        if (isCrit) {
            dameAttack *= 2;
            dameAttack += (dameAttack * tlSucDanhChiMang / 100);
        }

        dameAttack += ((long) dameAttack * percentXDame / 100);

        long tempDameAttack = (long) (dameAttack / 100L * 5L);
        if (tempDameAttack
                <= 0) {
            tempDameAttack = 1;
        }
        dameAttack += (long) (Util.getOne(
                -1, 1) * Util.nextInt((int) tempDameAttack
                ) + 1);

        if (dameAttack
                > 2_147_483_647) {
            dameAttack = 2_147_483_647;
        }
        return (int) dameAttack;
    }

    public int getCurrPercentHP() {
        if (this.hpMax == 0) {
            return 100;
        }
        return (int) ((long) this.hp * 100 / this.hpMax);
    }

    public int getCurrPercentMP() {
        return (int) ((long) this.mp * 100 / this.mpMax);
    }

    public void setFullHpMp() {
        this.hp = this.hpMax;
        this.mp = this.mpMax;
    }

    public void subHP(long sub) {
        this.hp -= sub;
        if (this.hp <= 0) {
            this.hp = 0;
            this.setHp(0);
        }
    }

    public void subMP(long sub) {
        this.mp -= sub;
        if (this.mp <= 0) {
            this.mp = 0;
        }

        if (this.mp > 2_147_483_647) {
            this.mp = 2_147_483_647;
        }
    }

    public long calSucManhTiemNang(long tiemNang) {
        if (power < getPowerLimit()) {
            if (this.tlTNSM > 0) {
                tiemNang += ((long) tiemNang * this.tlTNSM / 100);
            }
            if (this.tnsmAdd > 0) {
                tiemNang += this.tnsmAdd;
            }
            long tn = tiemNang;
            if (this.player.charms.tdTriTue > System.currentTimeMillis()) {
                tiemNang += tn;
            }
            if (this.player.charms.tdTriTue3 > System.currentTimeMillis()) {
                tiemNang += tn * 3;
            }
            if (this.player.charms.tdTriTue4 > System.currentTimeMillis()) {
                tiemNang += tn * 4;
            }
            if (this.player.charms.tdTriTue4 > System.currentTimeMillis()) {
                tiemNang += tn * 4;
            }
            if (this.player.timevip > System.currentTimeMillis()) {
                tiemNang += tn * 3;
            }
            if (this.player.effectSkill.isChibi && this.player.typeChibi == 2) {
                tiemNang += tn * 2;
            }
            if (this.player.getSession() != null && this.player.getSession().vip > 0 || this.player.isPet
                    && ((Pet) this.player).master.getSession() != null && ((Pet) this.player).master.getSession().vip > 0) {
                tiemNang += tn * 3;
            }
            if (this.player.itemTime != null && this.player.itemTime.isUseDK) {
                tiemNang += tn * 2;
            }
            if (player.zone.map.mapId >= 135 && player.zone.map.mapId <= 138) {
                if (this.player.itemTime != null && this.player.itemTime.isUseKhoBauX2) {
                    tiemNang += tn * 2;
                }
            }
            if (this.player.satellite != null && this.player.satellite.isIntelligent) {
                tiemNang += (long) tn * this.player.satellite.percentIntelligent / 100;
            }
            if (this.intrinsic != null && this.intrinsic.id == 24) {
                tiemNang += ((long) tiemNang * this.intrinsic.param1 / 100);
            }
            if (this.power >= 60_000_000_000L) {
                tiemNang -= ((long) tiemNang * 80 / 100);
            }
            if (this.player.isPet) {
                if (((Pet) this.player).master.itemTime.isUseBuaSanta) {
                    tiemNang += tn * 2;
                }
                if (((Pet) this.player).master.nPoint != null && ((Pet) this.player).master.nPoint.tlTNSMPet > 0) {
                    tiemNang += tn / 100 * (((Pet) this.player).master.nPoint.tlTNSMPet + 100);
                }
            }
            if (MapService.gI().isMapNguHanhSon(this.player.zone.map.mapId)) {
                tiemNang *= 1;
            }
            if (MapService.gI().AllMap(this.player.zone.map.mapId)) {
                //  tiemNang *= 10; //x x3 tiềm năng toàn server
            }
            if (MapService.gI().isMapBanDoKhoBau(this.player.zone.map.mapId)) {
                tiemNang *= 1.5;
            }
            if (this.player.cFlag != 0) {
                if (this.player.cFlag == 8) {
                    tiemNang += ((long) tiemNang * 10 / 100);
                } else {
                    tiemNang += ((long) tiemNang * 5 / 100);
                }
            }
            tiemNang *= Manager.RATE_EXP_SERVER;
            tiemNang = calSubTNSM(tiemNang);
            if (tiemNang <= 0) {
                tiemNang = 1;
            }
        } else {
            tiemNang = 10;
        }
        return tiemNang;
    }

    public long calSubTNSM(long tiemNang) {
        if (power >= 90_000_000_000L) {
            tiemNang /= 100;
        } else if (power >= 80_000_000_000L) {
            tiemNang /= 90;
        } else if (power >= 60_000_000_000L) {
            tiemNang /= 50;
        } else if (power >= 50_000_000_000L) {
            tiemNang /= 40;
        } else if (power >= 40_000_000_000L) {
            tiemNang /= 30;
        }
        return tiemNang;
    }

    public short getTileHutHp(boolean isMob) {
        return this.tlHutHp;
    }

    public short getTiLeHutMp() {
        return this.tlHutMp;
    }

    public int subDameInjureWithDeff(long dame) {
        long def = this.def;
        dame -= def;
        if (dame < 0) {
            dame = 1;
        }
        return (int) dame;
    }

    /*------------------------------------------------------------------------*/
    public boolean canOpenPower() {
        return this.power >= getPowerLimit();
    }

    public long getPowerLimit() {
        Template.PowerLimit pl = Manager.getPowerLimit(limitPower);
        if (pl != null) {
            return pl.power;
        }
        return 0;
    }

    public long getPowerNextLimit() {
        Template.PowerLimit pl = Manager.getPowerLimit(limitPower + 1);
        if (pl != null) {
            return pl.power;
        }
        return 0;
    }

    public int getHpMpLimit() {
        Template.PowerLimit pl = Manager.getPowerLimit(limitPower);
        if (pl != null) {
            return pl.hp;
        }
        return 0;
    }

    public int getDameLimit() {
        Template.PowerLimit pl = Manager.getPowerLimit(limitPower);
        if (pl != null) {
            return pl.damage;
        }
        return 0;
    }

    public short getDefLimit() {
        Template.PowerLimit pl = Manager.getPowerLimit(limitPower);
        if (pl != null) {
            return pl.defense;
        }
        return 0;
    }

    public byte getCritLimit() {
        Template.PowerLimit pl = Manager.getPowerLimit(limitPower);
        if (pl != null) {
            return pl.critical;
        }
        return 0;
    }

    public void powerUp(long power) {
        this.power += power;
        TaskService.gI().checkDoneTaskPower(player, this.power);
    }

    public void tiemNangUp(long tiemNang) {
        this.tiemNang += tiemNang;
    }

    public void increasePoint(byte type, short point) {
        if (point <= 0 || point > 1000) {
            return;
        }
        long tiemNangUse;
        if (type == 0) {
            int pointHp = point * 20;
            tiemNangUse = (long) point * (2L * (this.hpg + 1000L) + pointHp - 20L) / 2L;
            if (tiemNangUse < 0) tiemNangUse = Long.MAX_VALUE;
            if ((long) this.hpg + pointHp <= getHpMpLimit()) {
                if (doUseTiemNang(tiemNangUse)) {
                    hpg += pointHp;
                }
            } else {
                Service.gI().sendThongBaoOK(player, "Vui lòng mở giới hạn sức mạnh");
                return;
            }
        }
        if (type == 1) {
            int pointMp = point * 20;
            tiemNangUse = (long) point * (2L * (this.mpg + 1000L) + pointMp - 20L) / 2L;
            if (tiemNangUse < 0) tiemNangUse = Long.MAX_VALUE;
            if ((long) this.mpg + pointMp <= getHpMpLimit()) {
                if (doUseTiemNang(tiemNangUse)) {
                    mpg += pointMp;
                }
            } else {
                Service.gI().sendThongBaoOK(player, "Vui lòng mở giới hạn sức mạnh");
                return;
            }
        }
        if (type == 2) {
            TaskService.gI().checkDoneTaskNangCS(player);
            tiemNangUse = (long) point * (2L * this.dameg + point - 1L) / 2L * 100L;
            if (tiemNangUse < 0) tiemNangUse = Long.MAX_VALUE;
            if ((long) this.dameg + point <= getDameLimit()) {
                if (doUseTiemNang(tiemNangUse)) {
                    dameg += point;
                }
                TaskService.gI().checkDoneTaskNangCS(player);
            } else {
                Service.gI().sendThongBaoOK(player, "Vui lòng mở giới hạn sức mạnh");
                return;
            }
        }
        if (type == 3) {
            tiemNangUse = 2L * (this.defg + 5L) / 2L * 100000L;
            if (tiemNangUse < 0) tiemNangUse = Long.MAX_VALUE;
            if ((long) this.defg + point <= getDefLimit()) {
                if (doUseTiemNang(tiemNangUse)) {
                    defg += point;
                }
            } else {
                Service.gI().sendThongBaoOK(player, "Vui lòng mở giới hạn sức mạnh");
                return;
            }
        }
        if (type == 4) {
            tiemNangUse = 50000000L;
            for (int i = 0; i < this.critg; i++) {
                if (tiemNangUse > Long.MAX_VALUE / 5L) {
                    tiemNangUse = Long.MAX_VALUE;
                    break;
                }
                tiemNangUse *= 5L;
            }
            if ((long) this.critg + point <= getCritLimit()) {
                if (doUseTiemNang(tiemNangUse)) {
                    critg += point;
                }
            } else {
                Service.gI().sendThongBaoOK(player, "Vui lòng mở giới hạn sức mạnh");
                return;
            }
        }
        Service.gI().point(player);
    }

    private boolean doUseTiemNang(long tiemNang) {
        if (this.tiemNang < tiemNang) {
            Service.gI().sendThongBaoOK(player, "Bạn không đủ tiềm năng");
            return false;
        }
        if (this.tiemNang >= tiemNang && this.tiemNang - tiemNang >= 0) {
            this.tiemNang -= tiemNang;
            TaskService.gI().checkDoneTaskUseTiemNang(player);
            return true;
        }
        return false;
    }

    public long getFullTN() {
        long tnhp = 0, tnki = 0, tnsd = 0, tng = 0, tncm = 0;

        if (hpg > 0) {
            tnhp = (((hpg / 20L) * (50L + (50L + (hpg / 20L) - 1L)) / 2L) * 20L);
        }
        if (mpg > 0) {
            tnki = (((mpg / 20L) * (50L + (50L + (mpg / 20L) - 1L)) / 2L) * 20L);
        }
        if (dameg > 0) {
            tnsd = ((dameg * (dameg - 1L) * 100L) / 2L);
        }
        if (defg > 0) {
            tng = ((defg * (500000L + (500000L + (defg - 1L) * 100000L))) / 2L);
        }
        if (critg > 0) {
            tncm = ((50L * (((long) Math.pow(5L, critg) - 1L)) / (5L - 1L) * 1000000L));
        }
        return tnhp + tnki + tnsd + tng + tncm;
    }

    //--------------------------------------------------------------------------
    public void update() {
        if (player != null && player.effectSkill != null) {
            if (player.effectSkill.isCharging && player.effectSkill.countCharging < 10) {
                int tiLeHoiPhuc = SkillUtil.getPercentCharge(player.playerSkill.skillSelect.point);
                if (player.effectSkill.isCharging && !player.isDie() && !player.effectSkill.isHaveEffectSkill()
                        && (hp < hpMax || mp < mpMax)) {
                    long hpRecovered = hpMax / 100 * tiLeHoiPhuc;
                    long mpRecovered = mpMax / 100 * tiLeHoiPhuc;

                    if (hp + hpRecovered > 2_147_483_647) {
                        hpRecovered = 2_147_483_647 - hp;
                    }
                    if (mp + mpRecovered > 2_147_483_647) {
                        mpRecovered = 2_147_483_647 - mp;
                    }

                    PlayerService.gI().hoiPhuc(player, hpRecovered, mpRecovered);

                    if (player.effectSkill.countCharging % 3 == 0) {
                        Service.gI().chat(player, "Phục hồi năng lượng " + getCurrPercentHP() + "%");
                    }
                } else {
                    EffectSkillService.gI().stopCharge(player);
                }
                if (++player.effectSkill.countCharging >= 10) {
                    EffectSkillService.gI().stopCharge(player);
                }
            }

            if (Util.canDoWithTime(lastTimeHoiPhuc, 30000)) {
                PlayerService.gI().hoiPhuc(this.player, hpHoi, mpHoi);
                this.lastTimeHoiPhuc = System.currentTimeMillis();
            }

            if (Util.canDoWithTime(lastTimeHoiStamina, 60000) && this.stamina < this.maxStamina) {
                this.stamina++;
                this.lastTimeHoiStamina = System.currentTimeMillis();

                if (!this.player.isBoss && !this.player.isPet) {
                    PlayerService.gI().sendCurrentStamina(this.player);
                }
            }
        }
    }

    public void dispose() {
        this.intrinsic = null;
        this.player = null;
    }

    public long calPercent(long param, int percent) {
        return param * percent / 100;
    }

}
