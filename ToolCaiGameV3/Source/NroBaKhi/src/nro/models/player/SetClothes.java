package nro.models.player;


import nro.consts.ConstOption;
import java.util.List;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.services.ItemService;

/**
 *
 * @author By Mr Blue
 * 
 */

public class SetClothes {

    private Player player;

    public SetClothes(Player player) {
        this.player = player;
    }

    public byte songoku;
    public byte thienXinHang;
    public byte kirin;
    public byte kaioken;
    public byte thanVuTruKaio;

    public byte ocTieu;
    public byte pikkoroDaimao;
    public byte picolo;
    public byte lienHoan;
    public byte nail;

    public byte kakarot;
    public byte cadic;
    public byte nappa;
    public byte giamSatThuong;
    public byte cadicM;

    public byte worldcup;
    public byte setDHD;
    public byte set200;
    public boolean wearingCostume1999;

    public boolean godClothes;
    public int ctHaiTac = -1;

    public void setup() {
        setDefault();
        setupSKT();

        this.godClothes = true;
        for (int i = 0; i < 5; i++) {
            Item item = this.player.inventory.itemsBody.get(i);
            if (item.isNotNullItem()) {
                if (item.template.id > 567 || item.template.id < 555) {
                    this.godClothes = false;
                    break;
                }
            } else {
                this.godClothes = false;
            }
        }
        Item ct = this.player.inventory.body.getCaiTrang();
        if (ct.isNotNullItem()) {
            switch (ct.template.id) {
                case 618:
                case 619:
                case 620:
                case 621:
                case 622:
                case 623:
                case 624:
                case 626:
                case 627:
                    this.ctHaiTac = ct.template.id;
                    break;

            }
        }

    }

    private void setupSKT() {
        for (int i = 0; i < 5; i++) {
            Item item = this.player.inventory.itemsBody.get(i);

            // Loại bỏ điều kiện kiểm tra isNotNullItem
            boolean isActSet = false;
            for (Item.ItemOption io : item.itemOptions) {
                switch (io.optionTemplate.id) {
                    case 129:
                    case 141:
                        isActSet = true;
                        songoku++;
                        break;
                    case 127:
                    case 139:
                        isActSet = true;
                        thienXinHang++;
                        break;
                    case 128:
                    case 140:
                        isActSet = true;
                        kirin++;
                        break;
                    case 131:
                    case 143:
                        isActSet = true;
                        ocTieu++;
                        break;
                    case 132:
                    case 144:
                        isActSet = true;
                        pikkoroDaimao++;
                        break;
                    case 130:
                    case 142:
                        isActSet = true;
                        picolo++;
                        break;
                    case 135:
                    case 138:
                        isActSet = true;
                        nappa++;
                        break;
                    case 133:
                    case 136:
                        isActSet = true;
                        kakarot++;
                        break;
                    case 134:
                    case 137:
                        isActSet = true;
                        cadic++;
                        break;
                    case 253:
                        isActSet = true;
                        kaioken++;
                        break;
                    case 250:
                        isActSet = true;
                        lienHoan++;
                        break;
                    case 252:
                    case 255:
                        isActSet = true;
                        giamSatThuong++;
                        break;

                    case 21:
                        if (io.param == 80) {
                            setDHD++;
                        }
                        break;
                    case 245:
                    case 246:
                    case 247:
                    case 248:
                        isActSet = true;
                        thanVuTruKaio++;
                        break;
                    case 237:
                    case 238:
                    case 239:
                    case 240:
                        isActSet = true;
                        nail++;
                        break;
                    case 241:
                    case 242:
                    case 243:
                    case 244:
                        isActSet = true;
                        cadicM++;
                        break;
                }

                if (isActSet) {
                    break;
                }
            }
        }
    }

    private void setDefault() {
        this.songoku = 0;
        this.thienXinHang = 0;
        this.kirin = 0;
        this.kaioken = 0;
        this.ocTieu = 0;
        this.pikkoroDaimao = 0;
        this.picolo = 0;
        this.lienHoan = 0;
        this.kakarot = 0;
        this.cadic = 0;
        this.nappa = 0;
        this.giamSatThuong = 0;
        this.thanVuTruKaio = 0;
        this.nail = 0;
        this.cadicM = 0;
        this.setDHD = 0;
        this.worldcup = 0;
        this.set200 = 0;
        this.wearingCostume1999 = false;
        this.godClothes = false;
        this.ctHaiTac = -1;
    }

    public boolean checkSetGod() {
        if (this.player.isBot) {
            return false;
        }
        for (int i = 0; i < 5; i++) {
            Item item = this.player.inventory.itemsBody.get(i);
            if (item.isNotNullItem()) {
                if (item.template.id < 555 || item.template.id > 567) {
                    return false;
                }
            } else {
                return false;
            }
        }
        return true;
    }

    public boolean checkSetDes() {
        for (int i = 0; i < 5; i++) {
            Item item = this.player.inventory.itemsBody.get(i);
            if (item.isNotNullItem()) {
                if (item.template.id < 650 || item.template.id > 662) {

                    return false;
                }
            } else {
                return false;
            }
        }
        return true;
    }

    public void dispose() {
        this.player = null;
    }

    /**
     * Quét và thiết lập các set trang bị đặc biệt: World Cup, Cải trang 1999, Set kích hoạt 200
     */
    public void applySpecialSets(NPoint point) {
        this.worldcup = 0;
        this.set200 = 0;
        this.wearingCostume1999 = false;

        if (this.player == null || this.player.inventory == null) {
            return;
        }

        removeOption200ClientBonuses(this.player.inventory.itemsBag);
        removeOption200ClientBonuses(this.player.inventory.itemsBox);
        prepareOption200CriticalDisplay(this.player.inventory.itemsBody);

        boolean option200CriticalDisplayAdded = false;

        if (this.player.inventory.itemsBody != null) {
            for (Item item : this.player.inventory.itemsBody) {
                if (item != null && item.isNotNullItem()) {
                    if (item.template != null) {
                        if (item.template.id == 1999) {
                            this.wearingCostume1999 = true;
                        }
                        switch (item.template.id) {
                            case 966:
                            case 982:
                            case 983:
                            case 883:
                            case 904:
                                this.worldcup++;
                                break;
                        }
                    }

                    if (item.itemOptions != null) {
                        boolean hasOption200 = item.itemOptions.stream()
                                .anyMatch(option -> option != null && option.optionTemplate != null && option.optionTemplate.id == 200);
                        if (hasOption200) {
                            this.set200++;
                            if (!option200CriticalDisplayAdded) {
                                if (!item.isHaveOption(5)) {
                                    item.itemOptions.add(new ItemOption(ConstOption.SUC_DANH_CHI_MANG_PERCENT, 0));
                                }
                                option200CriticalDisplayAdded = true;
                            } else {
                                item.itemOptions.removeIf(option -> option == null || option.optionTemplate == null || option.optionTemplate.id == 5);
                            }
                        }
                    }
                }
            }
        }

        // Kích hoạt mốc chỉ số Set 200
        int option200CriticalDamagePercent = 0;
        if (this.set200 >= 2) {
            point.tlDame += 10;
            option200CriticalDamagePercent += 10;
        }
        if (this.set200 >= 4) {
            point.tlDame += 15;
            option200CriticalDamagePercent += 20;
        }
        if (this.set200 >= 5) {
            point.tlDame += 30;
            option200CriticalDamagePercent += 30;
            if (this.wearingCostume1999) {
                point.critAdd += 10; // Tương đương option 14: Chí mạng +10%.
            }
        }
        if (option200CriticalDamagePercent > 0) {
            point.tlSucDanhChiMang += option200CriticalDamagePercent;
        }
        updateOption200CriticalDisplay(option200CriticalDamagePercent);
    }

    private void prepareOption200CriticalDisplay(List<Item> items) {
        if (items == null) {
            return;
        }
        for (Item item : items) {
            if (item == null || !item.isNotNullItem() || !item.isHaveOption(200) || item.itemOptions == null) {
                continue;
            }
            item.itemOptions.removeIf(option -> option == null || option.optionTemplate == null || option.optionTemplate.id == 50);
            ItemOption criticalDamageOption = item.getOptionById(5);
            if (criticalDamageOption != null) {
                criticalDamageOption.param = 0;
            }
        }
    }

    private void removeOption200ClientBonuses(List<Item> items) {
        if (items == null) {
            return;
        }
        for (Item item : items) {
            if (item != null && item.isNotNullItem() && item.isHaveOption(200) && item.itemOptions != null) {
                item.itemOptions.removeIf(option -> option == null || option.optionTemplate == null || option.optionTemplate.id == 50
                        || option.optionTemplate.id == 5);
            }
        }
    }

    private void updateOption200CriticalDisplay(int criticalDamagePercent) {
        if (this.player == null || this.player.inventory == null || this.player.inventory.itemsBody == null) {
            return;
        }
        if (criticalDamagePercent <= 0) {
            for (Item item : this.player.inventory.itemsBody) {
                if (item != null && item.isNotNullItem() && item.isHaveOption(200) && item.itemOptions != null) {
                    item.itemOptions.removeIf(option -> option == null || option.optionTemplate == null || option.optionTemplate.id == 5);
                }
            }
            return;
        }
        for (Item item : this.player.inventory.itemsBody) {
            if (item == null || !item.isNotNullItem() || !item.isHaveOption(200)) {
                continue;
            }
            ItemOption criticalDamageOption = item.getOptionById(5);
            if (criticalDamageOption != null) {
                criticalDamageOption.param = criticalDamagePercent;
            }
            break;
        }
    }
}
