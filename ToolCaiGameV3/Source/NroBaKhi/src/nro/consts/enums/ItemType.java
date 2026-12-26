package nro.consts.enums;

/**
 * Loại vật phẩm — khớp 1-1 với cột `item_template.type` (0..31 và 99) trong `nrobakhi_common`.
 */
public enum ItemType {

    // [A. Trang bị mặc trên người: 0..15 và 31]
    AO((byte) 0),
    QUAN((byte) 1),
    GANG((byte) 2),
    GIAY((byte) 3),
    RADA((byte) 4),
    CAI_TRANG((byte) 5),
    AVATAR((byte) 6),
    GIAP_TAP_LUYEN((byte) 7),
    DEO_LUNG((byte) 8),
    THU_CUOI((byte) 9),
    LINH_THU((byte) 10),
    PET_THEO_SAU((byte) 11),
    SACH_TUYET_KY((byte) 12),
    DANH_HIEU((byte) 13),
    NGOC_BOI((byte) 14),
    CHAN_THIEN_TU((byte) 15),
    BONG_MO((byte) 31),            // Khi cài slot mặc sẽ map sang items_body index 16

    // [B. Vật phẩm trong hành trang: 16..30]
    VINH_VIEN((byte) 16),          // Porata, Capsule...
    TIEU_HAO((byte) 17),           // Đậu thần, thuốc, thức ăn...
    HOP_QUA((byte) 18),            // Hộp quà / Rương (item_box_drop_template)
    HE_THONG((byte) 19),           // Vàng, Ngọc rơi trên đất
    BUA((byte) 20),                // Bùa Bà Hạt Mít
    DA_VA_SAO_PHA_LE((byte) 21),   // Đá nâng cấp & Sao pha lê
    NGOC_RONG((byte) 22),          // Ngọc rồng 1..7 sao & Ngọc đen
    SACH_VO_CONG((byte) 23),       // Sách học kỹ năng
    THE_SUU_TAP((byte) 24),        // Thẻ sưu tập Radar
    TIEN_TE_TICH_LUY((byte) 25),   // Tiền tệ tích lũy
    VE_VA_THE_DICH_VU((byte) 26),  // Vé nhiệm vụ KOL, thẻ dịch vụ
    NGUYEN_LIEU((byte) 27),        // Nguyên liệu chế tạo / nâng cấp
    NHIEM_VU((byte) 28),           // Vật phẩm nhiệm vụ
    SU_KIEN((byte) 29),            // Vật phẩm sự kiện
    CO((byte) 30),                 // Cờ bang / cờ PK

    // [C. Khác]
    JUNK((byte) 99);               // Rác / chưa phân loại

    public final byte id;

    ItemType(byte id) {
        this.id = id;
    }

    public boolean isEquippable() {
        return (this.id >= 0 && this.id <= 15) || this.id == 31;
    }

    public static ItemType fromId(int id) {
        for (ItemType t : values()) {
            if (t.id == id) {
                return t;
            }
        }
        return JUNK;
    }
}
