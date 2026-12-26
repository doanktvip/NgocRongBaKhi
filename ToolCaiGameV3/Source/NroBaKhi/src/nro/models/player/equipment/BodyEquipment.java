package nro.models.player.equipment;

import java.util.ArrayList;
import java.util.List;
import nro.models.item.Item;

/**
 * First-Class Collection đóng gói toàn bộ 17 trang bị trên cơ thể nhân vật (items_body).
 * Triệt tiêu lỗi IndexOutOfBoundsException và loại bỏ việc sử dụng magic number rải rác.
 *
 * @author By Antigravity (Refactor OOP Domain Model)
 */
public class BodyEquipment {

    public static final int MAX_SLOTS = 17;
    private final ArrayList<Item> items;

    public BodyEquipment() {
        this.items = new ArrayList<>(MAX_SLOTS);
    }

    public BodyEquipment(ArrayList<Item> items) {
        if (items != null) {
            this.items = items;
        } else {
            this.items = new ArrayList<>(MAX_SLOTS);
        }
    }

    // =========================================================================
    // CÁC HÀM TRUY XUẤT AN TOÀN (NULL-SAFE & BOUNDS-CHECKED)
    // =========================================================================

    public Item get(BodySlot slot) {
        if (slot == null) {
            return new Item();
        }
        return get(slot.slot);
    }

    public void set(BodySlot slot, Item item) {
        if (slot != null) {
            set(slot.slot, item);
        }
    }

    public Item get(int slot) {
        if (this.items == null || slot < 0 || slot >= this.items.size()) {
            return new Item();
        }
        Item item = this.items.get(slot);
        return item != null ? item : new Item();
    }

    public void set(int slot, Item item) {
        if (this.items == null) {
            return;
        }
        while (this.items.size() <= slot && this.items.size() < MAX_SLOTS) {
            this.items.add(new Item());
        }
        if (slot >= 0 && slot < this.items.size()) {
            this.items.set(slot, item != null ? item : new Item());
        }
    }

    public boolean has(BodySlot slot) {
        if (slot == null) {
            return false;
        }
        return has(slot.slot);
    }

    public boolean has(int slot) {
        Item item = get(slot);
        return item != null && item.isNotNullItem();
    }

    public boolean isEmpty(BodySlot slot) {
        return !has(slot);
    }

    public boolean isEmpty(int slot) {
        return !has(slot);
    }

    public boolean hasAnyEquipment() {
        if (this.items == null) return false;
        for (int i = 0; i < this.items.size(); i++) {
            Item it = this.items.get(i);
            if (it != null && it.isNotNullItem()) {
                return true;
            }
        }
        return false;
    }

    // =========================================================================
    // GETTER & SETTER CHO TỪNG Ô TRANG BỊ CỤ THỂ (17 SLOTS)
    // =========================================================================

    public Item getAo() { return get(BodySlot.AO); }
    public void setAo(Item item) { set(BodySlot.AO, item); }

    public Item getQuan() { return get(BodySlot.QUAN); }
    public void setQuan(Item item) { set(BodySlot.QUAN, item); }

    public Item getGang() { return get(BodySlot.GANG); }
    public void setGang(Item item) { set(BodySlot.GANG, item); }

    public Item getGiay() { return get(BodySlot.GIAY); }
    public void setGiay(Item item) { set(BodySlot.GIAY, item); }

    public Item getRada() { return get(BodySlot.RADA); }
    public void setRada(Item item) { set(BodySlot.RADA, item); }

    public Item getCaiTrang() { return get(BodySlot.CAI_TRANG); }
    public void setCaiTrang(Item item) { set(BodySlot.CAI_TRANG, item); }

    public Item getAvatar() { return get(BodySlot.AVATAR); }
    public void setAvatar(Item item) { set(BodySlot.AVATAR, item); }

    public Item getGiapTapLuyen() { return get(BodySlot.GIAP_TAP_LUYEN); }
    public void setGiapTapLuyen(Item item) { set(BodySlot.GIAP_TAP_LUYEN, item); }

    public Item getDeoLung() { return get(BodySlot.DEO_LUNG); }
    public void setDeoLung(Item item) { set(BodySlot.DEO_LUNG, item); }

    public Item getThuCuoi() { return get(BodySlot.THU_CUOI); }
    public void setThuCuoi(Item item) { set(BodySlot.THU_CUOI, item); }

    public Item getLinhThu() { return get(BodySlot.LINH_THU); }
    public void setLinhThu(Item item) { set(BodySlot.LINH_THU, item); }

    public Item getPetTheoSau() { return get(BodySlot.PET_THEO_SAU); }
    public void setPetTheoSau(Item item) { set(BodySlot.PET_THEO_SAU, item); }

    public Item getSachTuyetKy() { return get(BodySlot.SACH_TUYET_KY); }
    public void setSachTuyetKy(Item item) { set(BodySlot.SACH_TUYET_KY, item); }

    public Item getDanhHieu() { return get(BodySlot.DANH_HIEU); }
    public void setDanhHieu(Item item) { set(BodySlot.DANH_HIEU, item); }

    public Item getNgocBoi() { return get(BodySlot.NGOC_BOI); }
    public void setNgocBoi(Item item) { set(BodySlot.NGOC_BOI, item); }

    public Item getChanThienTu() { return get(BodySlot.CHAN_THIEN_TU); }
    public void setChanThienTu(Item item) { set(BodySlot.CHAN_THIEN_TU, item); }

    public Item getBongMo() { return get(BodySlot.BONG_MO); }
    public void setBongMo(Item item) { set(BodySlot.BONG_MO, item); }

    // =========================================================================
    // CÁC HÀM HỖ TRỢ NGHIỆP VỤ & KIỂM TRA ĐANG MẶC (BUSINESS HELPERS)
    // =========================================================================

    public boolean isWearing(short templateId) {
        if (this.items == null) return false;
        for (int i = 0; i < this.items.size(); i++) {
            Item it = this.items.get(i);
            if (it != null && it.isNotNullItem() && it.template != null && it.template.id == templateId) {
                return true;
            }
        }
        return false;
    }

    public boolean isWearing(int... templateIds) {
        if (this.items == null || templateIds == null) return false;
        for (int templateId : templateIds) {
            if (isWearing((short) templateId)) {
                return true;
            }
        }
        return false;
    }

    public ArrayList<Item> getItems() {
        return this.items;
    }

    public int size() {
        return this.items != null ? this.items.size() : 0;
    }

    public void clear() {
        if (this.items == null) return;
        for (int i = 0; i < this.items.size(); i++) {
            this.items.set(i, new Item());
        }
        while (this.items.size() < MAX_SLOTS) {
            this.items.add(new Item());
        }
    }

    public void dispose() {
        if (this.items == null) return;
        for (Item it : this.items) {
            if (it != null) {
                it.dispose();
            }
        }
        this.items.clear();
    }
}
