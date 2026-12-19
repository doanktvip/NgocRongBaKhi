package nro.models.boss;

/**
 * Danh sách BossID đồng bộ 1-1 với bảng `boss_template` (-1 .. -151).
 * Mỗi bộ boss & cấp biến hình nằm liền kề nhau theo từng boss_group.
 */
public class BossID {

    // ==================== MAIN_TASK ====================
    public static final int TAU_PAY_PAY_DONG_NAM_KARIN = -1; // Tàu Pảy Pảy
    public static final int SU = -2; // Su
    public static final int MAI = -3; // Mai
    public static final int PILAP = -4; // Pi-láp
    public static final int KUKU = -5; // Kuku
    public static final int MAP_DAU_DINH = -6; // Mập Đầu Đinh
    public static final int RAMBO = -7; // Rambo
    public static final int SO_4 = -8; // Số 4
    public static final int SO_3 = -9; // Số 3
    public static final int SO_2 = -10; // Số 2
    public static final int SO_1 = -11; // Số 1
    public static final int TIEU_DOI_TRUONG = -12; // Tiểu đội trưởng
    public static final int FIDE_DAI_CA_1 = -13; // Fide đại ca 1
    public static final int FIDE_DAI_CA_2 = -14; // Fide đại ca 2
    public static final int FIDE_DAI_CA_3 = -15; // Fide đại ca 3
    public static final int ANDROID_19 = -16; // Android 19
    public static final int DR_KORE = -17; // Dr.Kôrê
    public static final int ANDROID_15 = -18; // Android 15
    public static final int ANDROID_14 = -19; // Android 14
    public static final int ANDROID_13 = -20; // Android 13
    public static final int POC = -21; // Poc
    public static final int PIC = -22; // Pic
    public static final int KING_KONG = -23; // King Kong
    public static final int XEN_BO_HUNG_1 = -24; // Xên bọ hung
    public static final int XEN_BO_HUNG_2 = -25; // Xên bọ hung 2
    public static final int XEN_BO_HUNG_3 = -26; // Xên hoàn thiện
    public static final int XEN_CON = -27; // Xên con
    public static final int SIEU_BO_HUNG_1 = -28; // Xên Hoàn Thiện
    public static final int SIEU_BO_HUNG_2 = -29; // Siêu Bọ Hung
    public static final int COOLER = -30; // Cooler
    public static final int COOLER_2 = -31; // Cooler 2
    public static final int FROST_1 = -32; // Frost 1
    public static final int FROST_2 = -33; // Frost 2
    public static final int FROST_3 = -34; // Frost 3
    public static final int CHILL_1 = -35; // Chill
    public static final int CHILL_2 = -36; // Chill cấp 2
    public static final int CUMBER = -37; // Cumber
    public static final int SUPER_CUMBER = -38; // Super Cumber
    // ==================== WORLD ====================
    public static final int SO_4_NM = -39; // Số 4 Namek
    public static final int SO_3_NM = -40; // Số 3 Namek
    public static final int SO_2_NM = -41; // Số 2 Namek
    public static final int SO_1_NM = -42; // Số 1 Namek
    public static final int TIEU_DOI_TRUONG_NM = -43; // Tiểu đội trưởng Namek
    public static final int BLACK_GOKU = -44; // Black Goku
    public static final int SUPER_BLACK_GOKU = -45; // Super Black Goku
    public static final int BUJIN = -46; // Bujin
    public static final int KOGU = -47; // Kogu
    public static final int ZANGYA = -48; // Zangya
    public static final int BIDO = -49; // Bido
    public static final int BOJACK = -50; // Bojack
    public static final int SUPER_BOJACK = -51; // Siêu Bojack
    public static final int SOI_BASIL = -52; // Sói Basil
    public static final int SOI_LAVENDER = -53; // Sói Lavender
    public static final int SOI_BERGAMO = -54; // Sói Bergamo
    public static final int DUONG_TANG = -55; // Đường Tăng
    public static final int TON_NGO_KHONG = -56; // Tôn Ngộ Không
    public static final int TRU_BAT_GIOI = -57; // Trư Bát Giới
    public static final int SA_TANG = -58; // Sa Tăng
    public static final int DORAEMON = -59; // Đôrêmon
    public static final int XUKA = -60; // Xuka
    public static final int NOBITA = -61; // Nobita
    public static final int XEKO = -62; // Xekô
    public static final int CHAIEN = -63; // Chaien
    public static final int CADIC_M = -64; // Cadic M
    public static final int BABY = -65; // Baby
    public static final int BABY_2 = -66; // Baby
    public static final int BABY_3 = -67; // Baby
    public static final int JIREN = -68; // Jiren
    public static final int SUPER_JIREN = -69; // Super Jiren
    // ==================== BROLY ====================
    public static final int BROLY = -70; // Broly
    public static final int SUPER_BROLY = -71; // Super Broly
    // ==================== MINI ====================
    public static final int AN_TROM = -72; // Ăn trộm
    public static final int O_DO_MINI = -73; // Ở dơ
    public static final int XINBATO_MINI = -74; // Xinbatô
    public static final int SOI_HEC_QUYN_MINI = -75; // Sói hẹc quyn
    // ==================== DOANH_TRAI ====================
    public static final int TRUNG_UY_TRANG = -76; // Trung uý Trắng
    public static final int TRUNG_UY_THEP = -77; // Trung uý Thép
    public static final int TRUNG_UY_XANH_LO = -78; // Trung uý Xanh Lơ
    public static final int NINJA_AO_TIM = -79; // Ninja Áo Tím
    public static final int NINJA_AO_TIM_CLONE = -80; // Ninja Áo Tím
    public static final int ROBOT_VE_SI = -81; // Rôbốt Vệ Sĩ
    // ==================== BDKB ====================
    public static final int TRUNG_UY_XANH_LO_BDKB = -82; // Trung úy Xanh Lơ
    // ==================== CON_DUONG_RAN_DOC ====================
    public static final int SAIBAMEN = -83; // Saibamen
    public static final int NADIC = -84; // Nađíc
    public static final int CADICH = -85; // Cađích
    // ==================== KHI_GAS ====================
    public static final int DR_LYCHEE = -86; // Dr Lychee
    public static final int HATCHIYACK = -87; // Hatchiyack
    // ==================== MABU_12H ====================
    public static final int DRABURA = -88; // Drabura
    public static final int BUI_BUI = -89; // Bui Bui
    public static final int BUI_BUI_2 = -90; // Bui Bui
    public static final int YA_CON = -91; // Ya côn
    public static final int DRABURA_2 = -92; // Drabura
    public static final int GOKU = -93; // Gôku
    public static final int CADIC = -94; // Ca Đít
    public static final int MABU_12H = -95; // Mabư
    public static final int DRABURA_3 = -96; // Drabura
    // ==================== MABU_2H ====================
    public static final int MABU = -97; // Mabư mập
    public static final int SUPER_BU = -98; // Super Bư
    public static final int BU_TENK = -99; // Bư Tênk
    public static final int BU_HAN = -100; // Bư Han
    public static final int KID_BU = -101; // Kid Bư
    public static final int SUPER_BU_BUNG = -102; // Super Bư
    // ==================== DHVT ====================
    public static final int SOI_HEC_QUYN = -103; // Sói hẹc quyn
    public static final int O_DO = -104; // Ở dơ
    public static final int XINBATO = -105; // Xinbatô
    public static final int CHA_PA = -106; // Cha pa
    public static final int PON_PUT = -107; // Pon put
    public static final int CHAN_XU = -108; // Chan xư
    public static final int YAMCHA = -109; // Yamcha
    public static final int JACKY_CHUN = -110; // Jacky Chun
    public static final int THIEN_XIN_HANG = -111; // Thiên xin hăng
    public static final int THIEN_XIN_HANG_CLONE = -112; // Thiên xin hăng
    public static final int LIU_LIU = -113; // Liu Liu
    public static final int POCOLO = -114; // PôCôLô
    // ==================== VO_DAI_BHM ====================
    public static final int DRACULA = -115; // Đracula
    public static final int NGUOI_VO_HINH = -116; // Người vô hình
    public static final int BONG_BANG = -117; // Bông băng
    public static final int VUA_QUY_SA_TANG = -118; // Vua Quỷ Sa tăng
    public static final int THO_DAU_BAC = -119; // Thỏ Đầu Bạc
    // ==================== YARDART ====================
    public static final int TAP_SU = -120; // Tập sự
    public static final int TAN_BINH = -121; // Tân binh
    public static final int CHIEN_BINH = -122; // Chiến binh
    public static final int DOI_TRUONG = -123; // Đội trưởng
    // ==================== THAP_KARIN ====================
    public static final int TAUPAYPAY = -124; // Tàu Pảy Pảy
    public static final int KARIN = -125; // Karin
    public static final int YAJIRO = -126; // Yajirô
    public static final int MRPOPO = -127; // Mr.PôPô
    public static final int THUONG_DE = -128; // Thượng đế
    public static final int KHI_BUBBLES = -129; // Khỉ Bubbles
    public static final int THAN_VU_TRU = -130; // Thần Vũ Trụ
    public static final int TO_SU_KAIO = -131; // Tổ sư Kaio
    public static final int WHIS = -132; // Whis
    // ==================== EVENT ====================
    public static final int GOLDEN_FRIEZA = -133; // Fide Vàng
    // ==================== EVENT_CHUNHAT ====================
    public static final int RONG_NHI_1 = -134; // Rồng nhí 1 sao
    public static final int RONG_NHI_2 = -135; // Rồng nhí 2 sao
    public static final int RONG_NHI_3 = -136; // Rồng nhí 3 sao
    public static final int RONG_NHI_4 = -137; // Rồng nhí 4 sao
    public static final int RONG_NHI_5 = -138; // Rồng nhí 5 sao
    public static final int RONG_NHI_6 = -139; // Rồng nhí 6 sao
    public static final int RONG_NHI_7 = -140; // Rồng nhí 7 sao
    // ==================== EVENT_TRUNGTHU ====================
    public static final int KHIDOT = -141; // Khỉ đột
    public static final int NGUYETTHAN = -142; // Nguyệt thần
    public static final int NHATTHAN = -143; // Nhật thần
    public static final int THO_DAI_CA = -144; // Thỏ đại ca
    // ==================== EVENT_HALLOWEEN ====================
    public static final int MATROI = -145; // Ma trơi
    public static final int DOI = -146; // Dơi
    public static final int BIMA = -147; // Bí ma
    // ==================== EVENT_HUNGVUONG ====================
    public static final int SON_TINH = -148; // Sơn Tinh
    public static final int THUY_TINH = -149; // Thủy Tinh
    // ==================== EVENT_NOEL ====================
    public static final int ONG_GIA_NOEL = -150; // Ông già Noel
    // ==================== EVENT_TET ====================
    public static final int LAN_CON = -151; // Lân con

    // ==================== ALIAS TƯƠNG THÍCH ====================
    public static final int FIDE = FIDE_DAI_CA_1;
    public static final int XEN_BO_HUNG = XEN_BO_HUNG_1;
    public static final int SIEU_BO_HUNG = SIEU_BO_HUNG_1;
    public static final int XEN_CON_1 = XEN_CON;
    public static final int RONG_NHI = RONG_NHI_7;
}