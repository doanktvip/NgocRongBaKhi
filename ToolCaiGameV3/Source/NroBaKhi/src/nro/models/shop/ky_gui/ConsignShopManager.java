package nro.models.shop.ky_gui;

import java.util.List;
import java.util.concurrent.CopyOnWriteArrayList;
import nro.repositories.ShopRepository;
import nro.utils.Logger;

/**
 *
 * @author By Mr Blue
 * 
 */

public class ConsignShopManager {

    private static ConsignShopManager instance;

    public static ConsignShopManager gI() {
        if (instance == null) {
            instance = new ConsignShopManager();
        }
        return instance;
    }

    public long lastTimeUpdate;

    public String[] tabName = {"Áo Quần", "Găng Tay", "Phụ Kiện", "Linh tinh", ""};

    public List<ConsignItem> listItem = new CopyOnWriteArrayList<>();

    public void save() {
        ShopRepository.gI().saveConsignItems(this.listItem);
    }
}

