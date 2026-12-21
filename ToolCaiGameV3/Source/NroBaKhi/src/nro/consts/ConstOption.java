package nro.consts;

/**
 * Định nghĩa toàn bộ hằng số ID của bảng item_option_template (101 options: ID 0 .. 100).
 * Đồng bộ chuẩn xác 100% với nrobakhi.sql và CSDL server.
 * 
 * @author NgocRongBaKhi
 */
public class ConstOption {

    // =========================================================================
    // TYPE 0: CHỈ SỐ CƠ BẢN & HỒI PHỤC (ID 0 .. 20)
    // =========================================================================
    public static final int SUC_DANH = 0;                     // Sức đánh +#
    public static final int SUC_DANH_PERCENT = 1;             // Sức đánh +#%
    public static final int CHI_MANG_PERCENT = 2;             // Chí mạng +#%
    public static final int SUC_DANH_CHI_MANG_PERCENT = 3;    // Sức đánh chí mạng +#%
    public static final int CHINH_XAC_PERCENT = 4;            // Chính xác +#%
    public static final int XUYEN_GIAP_PERCENT = 5;           // Xuyên giáp +#%
    public static final int SUC_DANH_DANH_QUAI_PERCENT = 6;   // +#% sức đánh khi đánh quái
    public static final int HP = 7;                           // HP +#
    public static final int HP_PERCENT = 8;                   // HP +#%
    public static final int KI = 9;                           // KI +#
    public static final int KI_PERCENT = 10;                  // KI +#%
    public static final int HP_KI = 11;                       // HP, KI +#
    public static final int HP_KI_PERCENT = 12;               // HP, KI +#%
    public static final int GIAP = 13;                        // Giáp +#
    public static final int GIAP_PERCENT = 14;                // Giáp +#%
    public static final int NE_DON_PERCENT = 15;              // Né đòn +#%
    public static final int NE_CHI_MANG_PERCENT = 16;         // Né chí mạng +#%
    public static final int HOI_PHUC_HP_30S = 17;             // Hồi phục +# HP/30s
    public static final int HOI_PHUC_KI_30S = 18;             // Hồi phục +# KI/30s
    public static final int HOI_PHUC_HP_PERCENT_30S = 19;     // Hồi phục +#% HP/30s
    public static final int HOI_PHUC_KI_PERCENT_30S = 20;     // Hồi phục +#% KI/30s

    // =========================================================================
    // TYPE 1: KỸ NĂNG CHIẾN ĐẤU & KHỐNG CHẾ (ID 21 .. 35 & ID 93)
    // =========================================================================
    public static final int HUT_HP = 21;                      // Biến #% tấn công thành HP
    public static final int HUT_KI = 22;                      // Biến #% tấn công thành KI
    public static final int VO_HIEU_CHUONG = 23;              // Vô hiệu và biến #% sát thương chưởng thành HP
    public static final int HUT_HP_KI_XQ_5S = 24;             // Hút #% HP, KI xung quanh mỗi 5 giây
    public static final int PHAN_SAT_THUONG = 25;             // Phản #% sát thương
    public static final int GIAM_SAT_THUONG = 26;             // Giảm #% sát thương
    public static final int SAT_THUONG_CHUAN_PERCENT = 27;    // Sát thương chuẩn +#%
    public static final int TAN_CONG_BOSS_PERCENT = 28;       // Tấn công +#% lên Boss
    public static final int SAT_THUONG_CAN_CHIEN_PERCENT = 29; // +#% sát thương cận chiến
    public static final int SAT_THUONG_CHUONG_PERCENT = 30;   // +#% sát thương chưởng
    public static final int SAT_THUONG_CHIEU_CUOI_PERCENT = 31; // +#% sát thương chiêu cuối
    public static final int SAT_THUONG_DE_DE_TRUNG_PERCENT = 32; // +#% sát thương đệ từ Đẻ Trứng
    public static final int TI_LE_NO_BOM_SAU_KHI_CHET = 33;  // #% tỉ lệ phát nổ sau khi chết
    public static final int HOA_DA_XQ_30S = 34;               // Hóa đá mọi người xung quanh mỗi 30 giây
    public static final int GIAM_THOI_GIAN_KHONG_CHE = 35;    // Giảm #% thời gian bị khống chế

    // =========================================================================
    // TYPE 2: HẠN DÙNG & QUY TẮC VẬT PHẨM (ID 36 .. 49 & ID 92)
    // =========================================================================
    public static final int HSD_NGAY = 36;                    // Hạn sử dụng # ngày
    public static final int HSD_GIO = 37;                     // Hạn sử dụng # giờ
    public static final int HSD_PHUT = 38;                    // Hạn sử dụng # phút
    public static final int KHONG_THE_GIAO_DICH = 39;         // Không thể giao dịch
    public static final int KHONG_THE_BAN_VUT = 40;           // Không thể bán hoặc vứt bỏ
    public static final int KHONG_THE_GD_BAN_VUT = 41;        // Không thể giao dịch, bán hoặc vứt bỏ
    public static final int KY_GUI_VANG = 42;                 // Ký gửi bằng vàng
    public static final int KY_GUI_NGOC = 43;                 // Ký gửi bằng ngọc
    public static final int CAP = 44;                         // Cấp #
    public static final int SAO_PHA_LE = 45;                  // # Sao Pha Lê
    public static final int DO_BEN = 46;                      // Độ bền #/1000
    public static final int YEU_CAU_SUC_MANH_TI = 47;         // Yêu cầu sức mạnh # tỉ
    public static final int YEU_CAU_SUC_MANH = 48;            // Yêu cầu sức mạnh #
    public static final int KILIS = 49;                       // # Kilis
    public static final int THOI_GIAN_SU_DUNG_PHUT = 92;      // Thời gian sử dụng # phút

    // =========================================================================
    // TYPE 4: TIỀM NĂNG, SỨC MẠNH & TIỀN TỆ (ID 50 .. 55)
    // =========================================================================
    public static final int TNSM_PERCENT = 50;                 // +#% tiềm năng, sức mạnh
    public static final int TNSM_PET_PERCENT = 51;             // +#% tiềm năng, sức mạnh cho đệ tử
    public static final int GIAM_50_TNSM_VANG_QUAI = 52;       // Giảm 50% chỉ số và +#% TN, SM từ quái
    public static final int TRIEU_TNSM = 53;                  // +# triệu tiềm năng, sức mạnh
    public static final int VANG_ROI_QUAI_PERCENT = 54;       // +#% vàng rơi từ quái
    public static final int TI_LE_ROI_VAT_PHAM_PERCENT = 55;   // +#% tỉ lệ rơi vật phẩm từ quái

    // =========================================================================
    // TYPE 5: NỘI TẠI & EFFECT SKIN / CẢI TRANG (ID 56 .. 69 & ID 94 .. 97)
    // =========================================================================
    public static final int KHONG_LANH = 56;                  // Không ảnh hưởng bởi cái lạnh
    public static final int KHONG_NONG = 57;                  // Không ảnh hưởng bởi cái nóng
    public static final int KHONG_BI_QUAI_TAN_CONG = 58;      // Không bị quái chủ động tấn công
    public static final int VO_HINH = 59;                     // Vô hình khi không đánh quái và boss
    public static final int DO_SAO_PHA_LE = 60;               // Dò sao pha lê
    public static final int BAY_KHONG_TON_KI = 61;            // Bay không tốn KI
    public static final int BAY_PHUC_HOI_KI = 62;             // Bay và phục hồi KI
    public static final int BAY_PHUC_HOI_HP_KI = 63;          // Bay và phục hồi HP, KI
    public static final int CHI_CO_TAC_DUNG_KHI_HOP_THE = 64; // Chỉ có tác dụng khi hợp thể
    public static final int AURA_SUC_DANH_PERCENT = 65;       // Aura: +#% sức đánh cho bản thân và đồng đội
    public static final int AURA_HP_KI_PERCENT = 66;          // Aura: +#% HP, KI cho bản thân và đồng đội
    public static final int DICH_CHUYEN_TUC_THOI = 67;        // Dịch chuyển tức thời
    public static final int SAT_THUONG_CAN_CHIEN_PET_PERCENT = 68; // +#% sát thương cận chiến cho đệ tử
    public static final int SAT_THUONG_CHUONG_PET_PERCENT = 69;    // +#% sát thương chưởng cho đệ tử
    public static final int BIEN_CARROT_XQ_30S = 93;          // Biến Cà rốt mọi người xung quanh mỗi 30 giây
    public static final int KHANG_TDHS = 94;                  // Kháng thái dương hạ san
    public static final int CUTE_HOI_HP_KI_PERCENT = 95;      // Cute: Hồi #% HP, KI cho bản thân và xung quanh
    public static final int BIEN_SOCOLA_XQ_30S = 96;          // Biến Sôcôla mọi người xung quanh mỗi 30 giây
    public static final int HOI_GIAM_HP_PERCENT = 97;         // Hôi, giảm #% HP của mọi người xung quanh
    public static final int XINBATO_BUFF_NE_DON_PERCENT = 101;// Xinbato: Tăng #% né đòn cho bản thân và xung quanh mỗi 30 giây

    // =========================================================================
    // TYPE 3: SET KÍCH HOẠT & SET ẤN (ID 70 .. 91 & ID 98 .. 100)
    // =========================================================================
    public static final int SET_SONGOKU = 70;
    public static final int SET_SONGOKU_KAMEJOKO = 71;
    public static final int SET_KAIOKEN = 72;
    public static final int SET_KAIOKEN_DAME = 73;
    public static final int SET_KIRIN = 74;
    public static final int SET_KIRIN_QCKK = 75;
    public static final int SET_PICOLO = 76;
    public static final int SET_PICOLO_KI = 77;
    public static final int SET_OC_TIEU = 78;
    public static final int SET_OC_TIEU_LIEN_HOAN = 79;
    public static final int SET_PIKKORO_DAIMAO = 80;
    public static final int SET_PIKKORO_DAIMAO_DE_TRUNG = 81;
    public static final int SET_KAKAROT = 82;
    public static final int SET_KAKAROT_GALICK = 83;
    public static final int SET_CADIC = 84;
    public static final int SET_CADIC_HOA_KHI = 85;
    public static final int SET_NAPPA = 86;
    public static final int SET_NAPPA_HP = 87;
    public static final int SET_GOHAN = 88;
    public static final int SET_GOHAN_VANG = 89;
    public static final int SET_GOTEN = 90;
    public static final int SET_GOTEN_TNSM = 91;
    public static final int TINH_AN = 98;                     // Tinh ấn
    public static final int NGUYET_AN = 99;                   // Nguyệt ấn
    public static final int NHAT_AN = 100;                    // Nhật ấn
    public static final int CHUA_GIAM_DINH = 107;             // - Chưa giám định (Sách Tuyệt Kỹ)
    public static final int SO_LAN_TAY = 108;                 // Số lần tẩy # (Sách Tuyệt Kỹ)
}
