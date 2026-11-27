package nro.models.player.inventory;

/**
 * 7 Tab chuyên biệt của Tủ đồ Thời trang (Wardrobe)
 * Mỗi Tab chứa tối đa 10 ô vật phẩm:
 * Tab 0: Cải trang
 * Tab 1: Avatar
 * Tab 2: Đeo lưng
 * Tab 3: Thú cưỡi
 * Tab 4: Linh thú
 * Tab 5: Pet theo sau
 * Tab 6: Danh hiệu
 */
public enum WardrobeTab {
    CAI_TRANG(0, "Cải trang"),
    AVATAR(1, "Avatar"),
    DEO_LUNG(2, "Đeo lưng"),
    THU_CUOI(3, "Thú cưỡi"),
    LINH_THU(4, "Linh thú"),
    PET_THEO_SAU(5, "Pet theo sau"),
    DANH_HIEU(6, "Danh hiệu");

    private final int index;
    private final String name;

    WardrobeTab(int index, String name) {
        this.index = index;
        this.name = name;
    }

    public int getIndex() {
        return index;
    }

    public String getName() {
        return name;
    }

    public static WardrobeTab fromIndex(int index) {
        for (WardrobeTab tab : values()) {
            if (tab.index == index) {
                return tab;
            }
        }
        return CAI_TRANG;
    }
}
