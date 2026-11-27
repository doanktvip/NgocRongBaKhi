package nro.models.item;

import java.util.ArrayList;
import java.util.Date;
import java.util.List;
import nro.models.item.Item.ItemOption;
import nro.models.player.system.Template.ItemTemplate;
import nro.server.Manager;
import nro.utils.TimeUtil;

/**
 * Factory chuyên trách khởi tạo đối tượng miền Item từ ItemTemplate và Option.
 * Tách biệt hoàn toàn logic sinh Item khỏi ItemService để các lớp tầng DAO/Repository
 * có thể khởi tạo Item hợp lệ mà không cần phụ thuộc ngược lên tầng Service.
 */
public final class ItemFactory {

    private ItemFactory() {
    }

    public static Item createItemNull() {
        return new Item();
    }

    public static ItemTemplate getTemplate(int id) {
        if (Manager.ITEM_TEMPLATES == null || id < 0 || id >= Manager.ITEM_TEMPLATES.size()) {
            ItemTemplate fallback = new ItemTemplate();
            fallback.id = (short) id;
            fallback.name = "Vật phẩm " + id;
            fallback.type = 0;
            return fallback;
        }
        return Manager.ITEM_TEMPLATES.get(id);
    }

    public static List<ItemOption> getOptionItemTemplate(short id) {
        if (Manager.ITEM_TEMPLATE_OPTIONS == null) {
            return new ArrayList<>();
        }
        List<ItemOption> list = Manager.ITEM_TEMPLATE_OPTIONS.get(id);
        if (list != null && !list.isEmpty()) {
            List<ItemOption> copy = new ArrayList<>();
            for (ItemOption io : list) {
                copy.add(new ItemOption(io));
            }
            return copy;
        }
        return new ArrayList<>();
    }

    public static Item createNewItem(short tempId) {
        return createNewItem(tempId, 1);
    }

    public static Item createNewItem(short tempId, int quantity) {
        Item item = new Item();
        item.template = getTemplate(tempId);
        item.quantity = quantity;
        item.createTime = System.currentTimeMillis();

        List<ItemOption> defaultOptions = getOptionItemTemplate(tempId);
        if (!defaultOptions.isEmpty()) {
            item.itemOptions.addAll(defaultOptions);
        }

        item.content = item.getContent();
        item.info = item.getInfo();
        return item;
    }

    public static boolean isOutOfDateTime(Item item) {
        if (item != null && item.itemOptions != null) {
            for (ItemOption io : item.itemOptions) {
                if (io.optionTemplate != null && io.optionTemplate.id == 93) {
                    int dayPass = (int) TimeUtil.diffDate(new Date(), new Date(item.createTime), TimeUtil.DAY);
                    if (dayPass != 0) {
                        io.param -= dayPass;
                        if (io.param <= 0) {
                            return true;
                        } else {
                            item.createTime = System.currentTimeMillis();
                        }
                    }
                }
            }
        }
        return false;
    }

    public static Item copyItem(Item item) {
        if (item == null) {
            return null;
        }
        Item it = new Item();
        it.itemOptions = new ArrayList<>();
        it.template = item.template;
        it.info = item.info;
        it.content = item.content;
        it.quantity = item.quantity;
        it.createTime = item.createTime;
        if (item.itemOptions != null) {
            for (ItemOption io : item.itemOptions) {
                it.itemOptions.add(new ItemOption(io));
            }
        }
        return it;
    }
}
