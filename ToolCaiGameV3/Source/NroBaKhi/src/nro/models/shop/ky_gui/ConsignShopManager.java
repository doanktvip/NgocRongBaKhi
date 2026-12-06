package nro.models.shop.ky_gui;

import java.util.List;
import java.util.concurrent.CopyOnWriteArrayList;
import nro.repositories.ConsignShopRepository;
import nro.utils.Logger;

/**
 *
 * @author By Mr Blue
 * 
 */

public class ConsignShopManager {

    private ConsignShopManager() {
    }

    private static final class Holder {
        private static final ConsignShopManager INSTANCE = new ConsignShopManager();
    }

    public static ConsignShopManager gI() {
        return Holder.INSTANCE;
    }

    public long lastTimeUpdate;

    public String[] tabName = {"Áo Quần", "Găng Tay", "Phụ Kiện", "Linh tinh", ""};

    public List<ConsignItem> listItem = new CopyOnWriteArrayList<>();

    public void save() {
        ConsignShopRepository.gI().saveConsignItems(this.listItem);
    }
}

