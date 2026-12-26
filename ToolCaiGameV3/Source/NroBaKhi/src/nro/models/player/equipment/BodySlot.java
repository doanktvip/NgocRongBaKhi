package nro.models.player.equipment;

/**
 * Danh mục 17 vị trí trang bị trên cơ thể nhân vật (items_body):
 * 0: Áo
 * 1: Quần
 * 2: Găng
 * 3: Giày
 * 4: Rada
 * 5: Cải trang
 * 6: Avatar
 * 7: Giáp tập luyện
 * 8: Đeo lưng
 * 9: Thú cưỡi
 * 10: Linh thú
 * 11: Pet theo sau
 * 12: Sách tuyệt kỹ
 * 13: Danh hiệu
 * 14: Ngọc bội
 * 15: Chân thiên tử
 * 16: Bóng mờ (type = 31)
 *
 * @author By Antigravity (Refactor OOP Domain Model)
 */
public enum BodySlot {
    AO(0, "Áo"),
    QUAN(1, "Quần"),
    GANG(2, "Găng"),
    GIAY(3, "Giày"),
    RADA(4, "Rada"),
    CAI_TRANG(5, "Cải trang"),
    AVATAR(6, "Avatar"),
    GIAP_TAP_LUYEN(7, "Giáp tập luyện"),
    DEO_LUNG(8, "Đeo lưng"),
    THU_CUOI(9, "Thú cưỡi"),
    LINH_THU(10, "Linh thú"),
    PET_THEO_SAU(11, "Pet theo sau"),
    SACH_TUYET_KY(12, "Sách tuyệt kỹ"),
    DANH_HIEU(13, "Danh hiệu"),
    NGOC_BOI(14, "Ngọc bội"),
    CHAN_THIEN_TU(15, "Chân thiên tử"),
    BONG_MO(16, "Bóng mờ");

    public final int slot;
    public final String name;

    BodySlot(int slot, String name) {
        this.slot = slot;
        this.name = name;
    }

    public static BodySlot fromSlot(int slot) {
        for (BodySlot bs : values()) {
            if (bs.slot == slot) {
                return bs;
            }
        }
        return null;
    }

    public static boolean isValidSlot(int slot) {
        return slot >= 0 && slot < values().length;
    }

    /**
     * Ánh xạ từ cột `type` trong bảng CSDL `item_template` sang ô trang bị BodySlot.
     * Chuẩn mới [A.Mặc]: 0:Áo, 1:Quần, 2:Găng, 3:Giày, 4:Rada, 5:Cải trang, 6:Avatar,
     * 7:Giáp tập luyện, 8:Đeo lưng, 9:Thú cưỡi, 10:Linh thú, 11:Pet theo sau, 12:Sách tuyệt kỹ,
     * 13:Danh hiệu, 14:Ngọc bội, 15:Chân thiên tử, 31:Bóng mờ (slot 16).
     */
    public static BodySlot getSlotByItemType(int itemType, boolean isPet) {
        switch (itemType) {
            case 0: return AO;
            case 1: return QUAN;
            case 2: return GANG;
            case 3: return GIAY;
            case 4: return RADA;
            case 5: return CAI_TRANG;
            case 6: return AVATAR;
            case 7: return GIAP_TAP_LUYEN;
            case 8: return DEO_LUNG;
            case 9: return THU_CUOI;
            case 10: return LINH_THU;
            case 11: return PET_THEO_SAU;
            case 12: return SACH_TUYET_KY;
            case 13: return DANH_HIEU;
            case 14: return NGOC_BOI;
            case 15: return CHAN_THIEN_TU;
            case 31: return BONG_MO;
            default: return null;
        }
    }
}
