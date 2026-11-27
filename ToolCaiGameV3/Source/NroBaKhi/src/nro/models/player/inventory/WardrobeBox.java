package nro.models.player.inventory;

import java.util.ArrayList;
import java.util.List;
import nro.models.item.Item;
import nro.services.ItemService;

/**
 * Đối tượng miền First-Class Collection quản lý Tủ Đồ Thời Trang 7 Tab (WardrobeBox)
 * Thay thế cho danh sách phẳng itemsBoxCaiTrang, phân chia rõ ràng 7 Tab x 10 ô = 70 ô.
 */
public class WardrobeBox {

    public static final int SLOTS_PER_TAB = 10;
    public static final int TOTAL_TABS = 7;
    public static final int TOTAL_SLOTS = SLOTS_PER_TAB * TOTAL_TABS; // 70 ô

    private final List<List<Item>> tabs;
    private final List<Item> flatItems; // Danh sách phẳng 70 ô dùng để tương thích ngược với code cũ

    public WardrobeBox() {
        this.tabs = new ArrayList<>(TOTAL_TABS);
        this.flatItems = new ArrayList<>(TOTAL_SLOTS);
        for (int i = 0; i < TOTAL_TABS; i++) {
            List<Item> tabSlots = new ArrayList<>(SLOTS_PER_TAB);
            for (int s = 0; s < SLOTS_PER_TAB; s++) {
                Item empty = ItemService.gI().createItemNull();
                tabSlots.add(empty);
                this.flatItems.add(empty);
            }
            this.tabs.add(tabSlots);
        }
    }

    public List<Item> getTabItems(WardrobeTab tab) {
        if (tab == null) return this.tabs.get(0);
        return this.tabs.get(tab.getIndex());
    }

    public Item getItem(WardrobeTab tab, int slot) {
        if (slot < 0 || slot >= SLOTS_PER_TAB) return null;
        return getTabItems(tab).get(slot);
    }

    public void setItem(WardrobeTab tab, int slot, Item item) {
        if (slot < 0 || slot >= SLOTS_PER_TAB) return;
        Item itemToSet = (item != null) ? item : ItemService.gI().createItemNull();
        getTabItems(tab).set(slot, itemToSet);
        int flatIndex = tab.getIndex() * SLOTS_PER_TAB + slot;
        if (flatIndex < this.flatItems.size()) {
            this.flatItems.set(flatIndex, itemToSet);
        }
    }

    public List<Item> getFlatItems() {
        return this.flatItems;
    }

    public void syncFromFlatList(List<Item> items) {
        if (items == null) return;
        for (int i = 0; i < Math.min(items.size(), TOTAL_SLOTS); i++) {
            Item it = items.get(i);
            int tabIdx = i / SLOTS_PER_TAB;
            int slotIdx = i % SLOTS_PER_TAB;
            if (tabIdx < TOTAL_TABS) {
                Item itemToSet = (it != null) ? it : ItemService.gI().createItemNull();
                this.tabs.get(tabIdx).set(slotIdx, itemToSet);
                this.flatItems.set(i, itemToSet);
            }
        }
    }

    public void dispose() {
        for (List<Item> tabList : this.tabs) {
            for (Item it : tabList) {
                if (it != null) {
                    it.dispose();
                }
            }
            tabList.clear();
        }
        this.tabs.clear();
        this.flatItems.clear();
    }
}
