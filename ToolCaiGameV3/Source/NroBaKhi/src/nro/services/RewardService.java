package nro.services;


import nro.consts.ConstOption;
import nro.consts.ConstItem;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.player.Player;
import nro.utils.Util;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

/**
 *
 * @author By Mr Blue
 *
 */
public class RewardService {

    private static final int[][][] ACTIVATION_SET = {
        {{129, 141, 1, 1000}, {127, 139, 1, 1000}, {128, 140, 1, 1000}}, // songoku - thien xin hang - kirin
        {{131, 143, 1, 1000}, {132, 144, 1, 1000}, {130, 142, 1, 1000}}, // oc tieu - pikkoro daimao -
        // picolo
        {{135, 138, 1, 1000}, {133, 136, 1, 1000}, {134, 137, 1, 1000}} // kakarot - cadic - nappa
    };
    private RewardService() {
    }

    private static final class Holder {
        private static final RewardService INSTANCE = new RewardService();
    }

    public static RewardService gI() {
        return Holder.INSTANCE;
    }

    //========================LUCKY ROUND========================
    public List<Item> getListItemLuckyRound(Player player, int num, boolean vip) {
        List<Item> list = new ArrayList<>();
        for (int i = 0; i < num; i++) {
            Item it = ItemService.gI().createNewItem((short) 189); // Vàng mặc định
            it.quantity = Util.nextInt(5, 50) * 1000;
            boolean success = Util.isTrue(1, 2);

            if (Util.isTrue(1, 2)) {
                // VIP - Thay thế vật phẩm nếu thỏa mãn điều kiện
                if (Util.isTrue(5, 100)) {
                    it = ItemService.gI().createNewItem((short) 1208); // Ả Rập
                    it.itemOptions.clear();
                    it.itemOptions.add(new ItemOption(ConstOption.SUC_DANH_PERCENT, Util.nextInt(20, 25)));
                    it.itemOptions.add(new ItemOption(ConstOption.HP_PERCENT, Util.nextInt(20, 25)));
                    it.itemOptions.add(new ItemOption(ConstOption.KI_PERCENT, Util.nextInt(20, 25)));
                    it.itemOptions.add(new Item.ItemOption(154, 0)); // Không bán lại
                    // Xác suất 99% thêm option 93
                    if (!Util.isTrue(1, 100)) {
                        it.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(3, 15))); // HSD
                    }
                    it.quantity = 1;
                } else if (Util.isTrue(5, 100)) {
                    it = ItemService.gI().createNewItem((short) 1209); // Ả Rập
                    it.itemOptions.clear();
                    it.itemOptions.add(new ItemOption(ConstOption.SUC_DANH_PERCENT, Util.nextInt(20, 25)));
                    it.itemOptions.add(new ItemOption(ConstOption.HP_PERCENT, Util.nextInt(20, 25)));
                    it.itemOptions.add(new ItemOption(ConstOption.KI_PERCENT, Util.nextInt(20, 25)));
                    it.itemOptions.add(new Item.ItemOption(154, 0)); // Không bán lại
                    // Xác suất 99% thêm option 93
                    if (!Util.isTrue(1, 100)) {
                        it.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(3, 15))); // HSD
                    }
                    it.quantity = 1;
                } else if (Util.isTrue(5, 100)) {
                    it = ItemService.gI().createNewItem((short) 1210); // Ả Rập
                    it.itemOptions.clear();
                    it.itemOptions.add(new ItemOption(ConstOption.SUC_DANH_PERCENT, Util.nextInt(20, 25)));
                    it.itemOptions.add(new ItemOption(ConstOption.HP_PERCENT, Util.nextInt(20, 25)));
                    it.itemOptions.add(new ItemOption(ConstOption.KI_PERCENT, Util.nextInt(20, 25)));
                    it.itemOptions.add(new Item.ItemOption(154, 0)); // Không bán lại
                    // Xác suất 99% thêm option 93
                    if (!Util.isTrue(1, 100)) {
                        it.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(3, 15))); // HSD
                    }
                    it.quantity = 1;

                } else if (Util.isTrue(5, 100)) {
                    it = ItemService.gI().createNewItem((short) 884);// hit
                    it.itemOptions.clear();
                    it.itemOptions.add(new ItemOption(ConstOption.SUC_DANH_PERCENT, Util.nextInt(20)));
                    it.itemOptions.add(new ItemOption(ConstOption.HP_PERCENT, Util.nextInt(20)));
                    it.itemOptions.add(new ItemOption(ConstOption.KI_PERCENT, Util.nextInt(20)));
                    it.itemOptions.add(new ItemOption(ConstOption.SUC_DANH_CHI_MANG_PERCENT, Util.nextInt(30)));
                    it.itemOptions.add(new Item.ItemOption(154, 0)); // Không bán lại
                    // Xác suất 99% thêm option 93
                    if (!Util.isTrue(1, 100)) {
                        it.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(3, 15))); // HSD
                    }
                    it.quantity = 1;
                } else if (Util.isTrue(5, 100)) {
                    it = ItemService.gI().createNewItem((short) 860); //mị nương
                    it.itemOptions.clear();
                    it.itemOptions.add(new ItemOption(ConstOption.SUC_DANH_PERCENT, Util.nextInt(24)));
                    it.itemOptions.add(new ItemOption(ConstOption.HP_PERCENT, Util.nextInt(24)));
                    it.itemOptions.add(new Item.ItemOption(117, 15));
                    it.itemOptions.add(new Item.ItemOption(154, 0)); // Không bán lại
                    // Xác suất 99% thêm option 93
                    if (!Util.isTrue(1, 100)) {
                        it.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(3, 15))); // HSD
                    }
                    it.quantity = 1;
                } else if (Util.isTrue(1, 100)) {
                    // Thay thế bó hoa gold 1 (ID 955)
                    it = ItemService.gI().createNewItem((short) 955); // Bó hoa hồng 1
                    it.itemOptions.clear();
                    it.itemOptions.add(new Item.ItemOption(ConstOption.SUC_DANH_PERCENT, Util.nextInt(1, 10))); // Sức đánh
                    it.itemOptions.add(new Item.ItemOption(ConstOption.HP_PERCENT, Util.nextInt(1, 10))); // HP
                    it.itemOptions.add(new Item.ItemOption(ConstOption.KI_PERCENT, Util.nextInt(1, 10))); // Ki
                    // Xác suất 99% thêm option 93
                    if (!Util.isTrue(1, 100)) {
                        it.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(3, 15))); // HSD
                    }
                    it.quantity = 1;
                } else if (Util.isTrue(5, 100)) {
                    it = ItemService.gI().createNewItem((short) 956);// Đá bảo vệ
                    it.itemOptions.clear();
                    it.quantity = 1;
                }

                // Nếu không chọn được vật phẩm từ danh sách VIP thì gọi itemRand để lấy vật phẩm mặc định
                if (it.quantity == 0) {
                    it = itemRand(it, success);
                }
            } else {
                // Không VIP
                if (Util.isTrue(1, 2)) {
                    // Các item mặc định khi không có item VIP
                    int[] itemId = {467, 468, 469, 470, 471, 741, 745, 800, 801, 803, 804, 1000};
                    int itemid = itemId[Util.nextInt(itemId.length)];
                    if (Util.isTrue(20, 100)) {
                        int[] itemId2 = {467, 468, 469, 470, 471, 741, 745, 800, 801, 803, 804, 999, 1000, 1001};
                        itemid = itemId2[Util.nextInt(itemId2.length)];
                    }
                    byte[] option = {77, 80, 81, 103, 50, 94, 5};
                    byte optionid;
                    byte param;
                    Item vpdl = ItemService.gI().createNewItem((short) itemid);
                    vpdl.itemOptions.clear();
                    optionid = option[Util.nextInt(0, 6)];
                    param = (byte) Util.nextInt(5, 10);
                    vpdl.itemOptions.add(new Item.ItemOption(optionid, param));
                    vpdl.itemOptions.add(new Item.ItemOption(ConstOption.KHONG_THE_GIAO_DICH, 0));
                    vpdl.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(1, 30)));
                    it = vpdl;
                    it.quantity = 1;
                } else if (Util.isTrue(1, 100)) {
                    // Thay thế với các item ngẫu nhiên khác
                    it = ItemService.gI().createNewItem((short) Util.nextInt(18, 20));
                    it.quantity = Util.nextInt(1, 5);
                } else if (Util.isTrue(1, 30)) {
                    // Các vật phẩm từ 220 đến 224
                    it = ItemService.gI().createNewItem((short) Util.nextInt(220, 224));
                    it.quantity = Util.nextInt(1, 5);
                } else if (Util.isTrue(1, 100)) {
                    // Các vật phẩm từ 828 đến 842
                    it = ItemService.gI().createNewItem((short) Util.nextInt(828, 842));
                    it.quantity = Util.nextInt(1, 5);
                }

                // Nếu không chọn được vật phẩm từ danh sách không VIP thì gọi itemRand
                it = itemRand(it, success);
            }

            list.add(it);
        }
        return list;
    }

// Phương thức itemRand sẽ trả về vật phẩm mặc định nếu không thành công
    public Item itemRand(Item item, boolean success) {
        if (!success) {
            // Trả về item vàng mặc định nếu không thành công
            item = ItemService.gI().createNewItem((short) 189, Util.nextInt(5, 12) * 1000);
        }
        return item;
    }

    public void rewardLancon(Player player) {
        if (InventoryService.gI().getCountEmptyBag(player) > 0) {
            player.canReward = false;
            player.haveReward = true;
            int[] items = {734, 920, 849, 743, 733};
            Item item = ItemService.gI().createNewItem((short) items[Util.nextInt(items.length)]);
            byte[] option = {77, 80, 81, 103, 50, 94, 5};
            byte[] option_v2 = {14, 16, 17, 19, 27, 28, 47, 87};
            if (Util.isTrue(5, 100)) {
                item.itemOptions.add(new Item.ItemOption(option[Util.nextInt(option.length)], Util.nextInt(1, 5)));
                item.itemOptions.add(new Item.ItemOption(option_v2[Util.nextInt(option_v2.length)], Util.nextInt(1, 2)));
            } else {
                item.itemOptions.add(new Item.ItemOption(option[Util.nextInt(option.length)], Util.nextInt(1, 10)));
                if (Util.isTrue(1, 10)) {
                    item.itemOptions.add(new Item.ItemOption(option_v2[Util.nextInt(option_v2.length)], Util.nextInt(1, 10)));
                }
                item.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(1, 30)));
            }
            item.itemOptions.add(new Item.ItemOption(89, 0));
            item.itemOptions.add(new Item.ItemOption(ConstOption.KHONG_THE_GIAO_DICH, 0));
            InventoryService.gI().addItemBag(player, item);
            InventoryService.gI().sendItemBags(player);
            Service.gI().sendThongBao(player, "Bạn vừa nhận được " + item.template.name);
        } else {
            Service.gI().sendThongBao(player, "Cần 1 ô hành trang trống");
        }
    }
//   public void initBaseOptionClothes(Item item) {
//        SetClothes(item.template.id, item.template.type, item.itemOptions);
//    }

    public void initChiSoItem(Item item) {
        SetClothes(item.template.id, item.template.type, item.itemOptions, 90, 110);
    }

    public void initChiSoItem(Item item, int minPercent, int maxPercent) {
        SetClothes(item.template.id, item.template.type, item.itemOptions, minPercent, maxPercent);
    }

    private static final Map<Integer, int[][]> CLOTHES_BASE_OPTIONS = buildClothesBaseOptions();
    private static final Map<Integer, int[][]> DESTROY_CLOTHES_OPTIONS = buildDestroyClothesOptions();

    private static Map<Integer, int[][]> buildClothesBaseOptions() {
        Map<Integer, int[][]> m = new HashMap<>();
        // Áo (option 47: Giáp)
        putOpts(m, 0, new int[]{47, 2});
        putOpts(m, 33, new int[]{47, 4});
        putOpts(m, 3, new int[]{47, 8});
        putOpts(m, 34, new int[]{47, 16});
        putOpts(m, 136, new int[]{47, 24});
        putOpts(m, 137, new int[]{47, 40});
        putOpts(m, 138, new int[]{47, 60});
        putOpts(m, 139, new int[]{47, 90});
        putOpts(m, 230, new int[]{47, 200});
        putOpts(m, 231, new int[]{47, 250});
        putOpts(m, 232, new int[]{47, 300});
        putOpts(m, 233, new int[]{47, 400});
        putOpts(m, 1, new int[]{47, 2});
        putOpts(m, 41, new int[]{47, 4});
        putOpts(m, 4, new int[]{47, 8});
        putOpts(m, 42, new int[]{47, 16});
        putOpts(m, 152, new int[]{47, 24});
        putOpts(m, 153, new int[]{47, 40});
        putOpts(m, 154, new int[]{47, 60});
        putOpts(m, 155, new int[]{47, 90});
        putOpts(m, 234, new int[]{47, 200});
        putOpts(m, 235, new int[]{47, 250});
        putOpts(m, 236, new int[]{47, 300});
        putOpts(m, 237, new int[]{47, 400});
        putOpts(m, 2, new int[]{47, 3});
        putOpts(m, 49, new int[]{47, 5});
        putOpts(m, 5, new int[]{47, 10});
        putOpts(m, 50, new int[]{47, 20});
        putOpts(m, 168, new int[]{47, 30});
        putOpts(m, 169, new int[]{47, 50});
        putOpts(m, 170, new int[]{47, 70});
        putOpts(m, 171, new int[]{47, 100});
        putOpts(m, 238, new int[]{47, 230});
        putOpts(m, 239, new int[]{47, 280});
        putOpts(m, 240, new int[]{47, 330});
        putOpts(m, 241, new int[]{47, 450});
        putOpts(m, 555, new int[]{47, 600}, new int[]{21, 15});
        putOpts(m, 557, new int[]{47, 600}, new int[]{21, 15});
        putOpts(m, 559, new int[]{47, 700}, new int[]{21, 15});

        // Quần (option 6: HP, option 27: HP hồi/30s)
        putOpts(m, 6, new int[]{6, 30});
        putOpts(m, 35, new int[]{6, 150}, new int[]{27, 12});
        putOpts(m, 9, new int[]{6, 300}, new int[]{27, 40});
        putOpts(m, 36, new int[]{6, 600}, new int[]{27, 120});
        putOpts(m, 140, new int[]{6, 1400}, new int[]{27, 280});
        putOpts(m, 141, new int[]{6, 3000}, new int[]{27, 600});
        putOpts(m, 142, new int[]{6, 6000}, new int[]{27, 1200});
        putOpts(m, 143, new int[]{6, 10000}, new int[]{27, 2000});
        putOpts(m, 242, new int[]{6, 14000}, new int[]{27, 2500});
        putOpts(m, 243, new int[]{6, 18000}, new int[]{27, 3000});
        putOpts(m, 244, new int[]{6, 22000}, new int[]{27, 3500});
        putOpts(m, 245, new int[]{6, 26000}, new int[]{27, 4000});
        putOpts(m, 7, new int[]{6, 20});
        putOpts(m, 43, new int[]{6, 25}, new int[]{27, 10});
        putOpts(m, 10, new int[]{6, 120}, new int[]{27, 28});
        putOpts(m, 44, new int[]{6, 250}, new int[]{27, 100});
        putOpts(m, 156, new int[]{6, 600}, new int[]{27, 240});
        putOpts(m, 157, new int[]{6, 1200}, new int[]{27, 480});
        putOpts(m, 158, new int[]{6, 2400}, new int[]{27, 960});
        putOpts(m, 159, new int[]{6, 4800}, new int[]{27, 1800});
        putOpts(m, 246, new int[]{6, 13000}, new int[]{27, 2200});
        putOpts(m, 247, new int[]{6, 17000}, new int[]{27, 2700});
        putOpts(m, 248, new int[]{6, 21000}, new int[]{27, 3200});
        putOpts(m, 249, new int[]{6, 25000}, new int[]{27, 3700});
        putOpts(m, 8, new int[]{6, 20});
        putOpts(m, 51, new int[]{6, 20}, new int[]{27, 8});
        putOpts(m, 11, new int[]{6, 100}, new int[]{27, 20});
        putOpts(m, 52, new int[]{6, 200}, new int[]{27, 80});
        putOpts(m, 172, new int[]{6, 500}, new int[]{27, 200});
        putOpts(m, 173, new int[]{6, 1000}, new int[]{27, 400});
        putOpts(m, 174, new int[]{6, 2000}, new int[]{27, 800});
        putOpts(m, 175, new int[]{6, 4000}, new int[]{27, 1600});
        putOpts(m, 250, new int[]{6, 12000}, new int[]{27, 2100});
        putOpts(m, 251, new int[]{6, 16000}, new int[]{27, 2600});
        putOpts(m, 252, new int[]{6, 20000}, new int[]{27, 3100});
        putOpts(m, 253, new int[]{6, 24000}, new int[]{27, 3600});
        putOpts(m, 556, new int[]{6, 39000}, new int[]{27, 6000}, new int[]{21, 15});
        putOpts(m, 558, new int[]{6, 37500}, new int[]{27, 5600}, new int[]{21, 15});
        putOpts(m, 560, new int[]{6, 36000}, new int[]{27, 5400}, new int[]{21, 15});

        // Găng (option 0: SĐ)
        putOpts(m, 21, new int[]{0, 4});
        putOpts(m, 24, new int[]{0, 7});
        putOpts(m, 37, new int[]{0, 14});
        putOpts(m, 38, new int[]{0, 28});
        putOpts(m, 144, new int[]{0, 55});
        putOpts(m, 145, new int[]{0, 110});
        putOpts(m, 146, new int[]{0, 220});
        putOpts(m, 147, new int[]{0, 530});
        putOpts(m, 254, new int[]{0, 680});
        putOpts(m, 255, new int[]{0, 1000});
        putOpts(m, 256, new int[]{0, 1500});
        putOpts(m, 257, new int[]{0, 2200});
        putOpts(m, 22, new int[]{0, 3});
        putOpts(m, 46, new int[]{0, 6});
        putOpts(m, 25, new int[]{0, 12});
        putOpts(m, 45, new int[]{0, 24});
        putOpts(m, 160, new int[]{0, 50});
        putOpts(m, 161, new int[]{0, 100});
        putOpts(m, 162, new int[]{0, 200});
        putOpts(m, 163, new int[]{0, 500});
        putOpts(m, 258, new int[]{0, 630});
        putOpts(m, 259, new int[]{0, 950});
        putOpts(m, 260, new int[]{0, 1450});
        putOpts(m, 261, new int[]{0, 2150});
        putOpts(m, 23, new int[]{0, 5});
        putOpts(m, 53, new int[]{0, 8});
        putOpts(m, 26, new int[]{0, 16});
        putOpts(m, 54, new int[]{0, 32});
        putOpts(m, 176, new int[]{0, 60});
        putOpts(m, 177, new int[]{0, 120});
        putOpts(m, 178, new int[]{0, 240});
        putOpts(m, 179, new int[]{0, 560});
        putOpts(m, 262, new int[]{0, 700});
        putOpts(m, 263, new int[]{0, 1050});
        putOpts(m, 264, new int[]{0, 1550});
        putOpts(m, 265, new int[]{0, 2250});
        putOpts(m, 562, new int[]{0, 3300}, new int[]{21, 17});
        putOpts(m, 564, new int[]{0, 3200}, new int[]{21, 17});
        putOpts(m, 566, new int[]{0, 3400}, new int[]{21, 17});

        // Giày (option 7: KI, option 28: KI hồi/30s)
        putOpts(m, 27, new int[]{7, 10});
        putOpts(m, 30, new int[]{7, 25}, new int[]{28, 5});
        putOpts(m, 39, new int[]{7, 120}, new int[]{28, 24});
        putOpts(m, 40, new int[]{7, 250}, new int[]{28, 50});
        putOpts(m, 148, new int[]{7, 500}, new int[]{28, 100});
        putOpts(m, 149, new int[]{7, 1200}, new int[]{28, 240});
        putOpts(m, 150, new int[]{7, 2400}, new int[]{28, 480});
        putOpts(m, 151, new int[]{7, 5000}, new int[]{28, 1000});
        putOpts(m, 266, new int[]{7, 9000}, new int[]{28, 1500});
        putOpts(m, 267, new int[]{7, 14000}, new int[]{28, 2000});
        putOpts(m, 268, new int[]{7, 19000}, new int[]{28, 2500});
        putOpts(m, 269, new int[]{7, 24000}, new int[]{28, 3000});
        putOpts(m, 28, new int[]{7, 15});
        putOpts(m, 47, new int[]{7, 30}, new int[]{28, 6});
        putOpts(m, 31, new int[]{7, 150}, new int[]{28, 30});
        putOpts(m, 48, new int[]{7, 300}, new int[]{28, 60});
        putOpts(m, 164, new int[]{7, 600}, new int[]{28, 120});
        putOpts(m, 165, new int[]{7, 1500}, new int[]{28, 300});
        putOpts(m, 166, new int[]{7, 3000}, new int[]{28, 600});
        putOpts(m, 167, new int[]{7, 6000}, new int[]{28, 1200});
        putOpts(m, 270, new int[]{7, 10000}, new int[]{28, 1700});
        putOpts(m, 271, new int[]{7, 15000}, new int[]{28, 2200});
        putOpts(m, 272, new int[]{7, 20000}, new int[]{28, 2700});
        putOpts(m, 273, new int[]{7, 25000}, new int[]{28, 3200});
        putOpts(m, 29, new int[]{7, 10});
        putOpts(m, 55, new int[]{7, 20}, new int[]{28, 4});
        putOpts(m, 32, new int[]{7, 100}, new int[]{28, 20});
        putOpts(m, 56, new int[]{7, 200}, new int[]{28, 40});
        putOpts(m, 180, new int[]{7, 400}, new int[]{28, 80});
        putOpts(m, 181, new int[]{7, 1000}, new int[]{28, 200});
        putOpts(m, 182, new int[]{7, 2000}, new int[]{28, 400});
        putOpts(m, 183, new int[]{7, 4000}, new int[]{28, 800});
        putOpts(m, 274, new int[]{7, 8000}, new int[]{28, 1300});
        putOpts(m, 275, new int[]{7, 13000}, new int[]{28, 1800});
        putOpts(m, 276, new int[]{7, 18000}, new int[]{28, 2300});
        putOpts(m, 277, new int[]{7, 23000}, new int[]{28, 2800});
        putOpts(m, 563, new int[]{7, 36000}, new int[]{28, 4500}, new int[]{21, 14});
        putOpts(m, 565, new int[]{7, 37500}, new int[]{28, 4800}, new int[]{21, 14});
        putOpts(m, 567, new int[]{7, 34500}, new int[]{28, 4200}, new int[]{21, 14});

        // Rada (option 14: Crit)
        putOpts(m, 12, new int[]{14, 1});
        putOpts(m, 57, new int[]{14, 2});
        putOpts(m, 58, new int[]{14, 3});
        putOpts(m, 59, new int[]{14, 4});
        putOpts(m, 184, new int[]{14, 5});
        putOpts(m, 185, new int[]{14, 6});
        putOpts(m, 186, new int[]{14, 7});
        putOpts(m, 187, new int[]{14, 8});
        putOpts(m, 278, new int[]{14, 9});
        putOpts(m, 279, new int[]{14, 10});
        putOpts(m, 280, new int[]{14, 11});
        putOpts(m, 281, new int[]{14, 12});
        putOpts(m, 561, new int[]{14, 15}, new int[]{21, 18});
        return Map.copyOf(m);
    }

    private static Map<Integer, int[][]> buildDestroyClothesOptions() {
        Map<Integer, int[][]> m = new HashMap<>();
        putOpts(m, 561, new int[]{14, 16}, new int[]{21, 18});
        putOpts(m, 650, new int[]{47, 1100}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 652, new int[]{47, 1000}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 654, new int[]{47, 1300}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 651, new int[]{22, 100}, new int[]{27, 25000}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 653, new int[]{22, 90}, new int[]{27, 22000}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 655, new int[]{22, 80}, new int[]{27, 24000}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 657, new int[]{0, 7000}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 659, new int[]{0, 6500}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 661, new int[]{0, 7500}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 658, new int[]{23, 80}, new int[]{28, 22000}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 660, new int[]{23, 90}, new int[]{28, 25000}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 662, new int[]{23, 85}, new int[]{28, 20000}, new int[]{21, 5}, new int[]{30, 1});
        putOpts(m, 656, new int[]{14, 18}, new int[]{21, 5}, new int[]{30, 1});
        return Map.copyOf(m);
    }

    private static void putOpts(Map<Integer, int[][]> map, int tempId, int[]... opts) {
        map.put(tempId, opts);
    }

    // chỉ số cơ bản: hp, ki, hồi phục, sđ, crit
    private static void SetClothes(int tempId, int type, List<ItemOption> list,
            int minPercent, int maxPercent) {
        int[][] opts = DESTROY_CLOTHES_OPTIONS.getOrDefault(tempId, CLOTHES_BASE_OPTIONS.get(tempId));
        if (opts == null) {
            return;
        }
        for (int[] pair : opts) {
            int optId = pair[0];
            int baseVal = pair[1];
            if (optId == 21) {
                list.add(new ItemOption(optId, baseVal));
            } else if (minPercent == 90 && maxPercent == 110) {
                list.add(new ItemOption(optId,
                        baseVal + Util.nextInt(-(baseVal * 10 / 100), baseVal * 10 / 100)));
            } else {
                int randomPercent = Util.nextInt(minPercent, maxPercent);
                int value = (int) Math.round((double) baseVal * randomPercent / 100.0);
                list.add(new ItemOption(optId, value));
            }
        }
    }

    // chỉ số cơ bản: hp, ki, hồi phục, sđ, crit
    public void initBaseOptionClothes(Item itemid, int tempId, int type, List<ItemOption> list) {
        int[][] opts = CLOTHES_BASE_OPTIONS.get(tempId);
        if (opts == null) {
            return;
        }
        for (int[] pair : opts) {
            int randomPercent = Util.nextInt(101, 110);
            int value = (int) (pair[1] * (randomPercent / 100.0));
            list.add(new ItemOption(pair[0], value));
        }
    }

    public void initActivationOption(int gender, int type, List<ItemOption> list) {
        if (type <= 4) {
            int[] idOption = ACTIVATION_SET[gender][Util.nextInt(0, 2)];
            list.add(new ItemOption(idOption[0], 1)); // tên set
            list.add(new ItemOption(idOption[1], 1)); // hiệu ứng set
            list.add(new ItemOption(ConstOption.KHONG_THE_GIAO_DICH, 7)); // không thể giao dịch
        }
    }

    public Item rewardCapsuleTet(Player player) {
        if (InventoryService.gI().getCountEmptyBag(player) > 0) {
            if (Util.isTrue(40, 100)) {
                int[] items = {734, 920, 849, 743, 733};
                Item item = ItemService.gI().createNewItem((short) items[Util.nextInt(items.length)]);
                byte[] option = {77, 80, 81, 103, 50, 94, 5};
                byte[] option_v2 = {14, 16, 17, 19, 27, 28, 47, 87};
                if (Util.isTrue(5, 100)) {
                    item.itemOptions.add(new Item.ItemOption(option[Util.nextInt(option.length)], Util.nextInt(1, 5)));
                    item.itemOptions.add(new Item.ItemOption(option_v2[Util.nextInt(option_v2.length)], Util.nextInt(1, 2)));
                } else {
                    item.itemOptions.add(new Item.ItemOption(option[Util.nextInt(option.length)], Util.nextInt(1, 10)));
                    if (Util.isTrue(1, 10)) {
                        item.itemOptions.add(new Item.ItemOption(option_v2[Util.nextInt(option_v2.length)], Util.nextInt(1, 10)));
                    }
                    item.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(1, 30)));
                }
                item.itemOptions.add(new Item.ItemOption(89, 0));
                item.itemOptions.add(new Item.ItemOption(ConstOption.KHONG_THE_GIAO_DICH, 0));
                return item;
            } else if (Util.isTrue(50, 100)) {
                int[] items = {942, 943, 944};
                Item item = ItemService.gI().createNewItem((short) items[Util.nextInt(items.length)]);
                byte[] option = {77, 80, 81, 103, 50, 94, 5};
                byte[] option_v2 = {14, 16, 17, 19, 27, 28, 47, 87};
                if (Util.isTrue(5, 100)) {
                    item.itemOptions.add(new Item.ItemOption(option[Util.nextInt(option.length)], Util.nextInt(1, 5)));
                    item.itemOptions.add(new Item.ItemOption(option_v2[Util.nextInt(option_v2.length)], Util.nextInt(1, 2)));
                } else {
                    item.itemOptions.add(new Item.ItemOption(option[Util.nextInt(option.length)], Util.nextInt(1, 10)));
                    if (Util.isTrue(1, 10)) {
                        item.itemOptions.add(new Item.ItemOption(option_v2[Util.nextInt(option_v2.length)], Util.nextInt(1, 10)));
                    }
                    item.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(1, 30)));
                }
                item.itemOptions.add(new Item.ItemOption(ConstOption.KHONG_THE_GIAO_DICH, 0));
                return item;
            } else {
                Item it = ItemService.gI().createNewItem((short) Util.nextInt(2148, 2152));
                it.quantity = 1;
                if (Util.isTrue(5, 100)) {
                    it.itemOptions.add(new Item.ItemOption(ConstOption.HP_PERCENT, Util.nextInt(10, 20)));
                    it.itemOptions.add(new Item.ItemOption(ConstOption.KI_PERCENT, Util.nextInt(20, 20)));
                    it.itemOptions.add(new Item.ItemOption(ConstOption.SUC_DANH_PERCENT, Util.nextInt(10, 20)));
                    it.itemOptions.add(new Item.ItemOption(ConstOption.GIAP_PERCENT, Util.nextInt(20, 20)));
                    it.itemOptions.add(new Item.ItemOption(ConstOption.CHI_MANG_PERCENT, Util.nextInt(2, 20)));
                    it.itemOptions.add(new Item.ItemOption(ConstOption.NE_DON_PERCENT, Util.nextInt(2, 10)));
                    if (Util.isTrue(5, 10)) {
                        it.itemOptions.add(new Item.ItemOption(ConstOption.SUC_DANH_CHI_MANG_PERCENT, Util.nextInt(1, 14)));
                    }
                    it.itemOptions.add(new Item.ItemOption(154, 0));
                } else {
                    it.itemOptions.add(new Item.ItemOption(ConstOption.HP_PERCENT, Util.nextInt(10, 20)));
                    it.itemOptions.add(new Item.ItemOption(ConstOption.KI_PERCENT, Util.nextInt(20, 20)));
                    if (Util.isTrue(5, 30)) {
                        it.itemOptions.add(new Item.ItemOption(ConstOption.SUC_DANH_CHI_MANG_PERCENT, Util.nextInt(1, 5)));
                    }
                    it.itemOptions.add(new Item.ItemOption(ConstOption.SUC_DANH_PERCENT, Util.nextInt(10, 20)));
                    it.itemOptions.add(new Item.ItemOption(ConstOption.GIAP_PERCENT, Util.nextInt(20, 10)));
                    it.itemOptions.add(new Item.ItemOption(ConstOption.CHI_MANG_PERCENT, Util.nextInt(2, 10)));
                    it.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, Util.nextInt(1, 15)));
                }
                byte[] option = {80, 81, 103, 50, 94, 5};
                byte[] option_v2 = {14, 16, 17, 19, 27, 28, 47, 87};
                if (Util.isTrue(20, 100)) {
                    it.itemOptions.add(new Item.ItemOption(option[Util.nextInt(option.length)], Util.nextInt(1, 5)));
                }
                if (Util.isTrue(20, 100)) {
                    it.itemOptions.add(new Item.ItemOption(ConstOption.NE_DON_PERCENT, Util.nextInt(1, 10)));
                }
                if (Util.isTrue(20, 100)) {
                    it.itemOptions.add(new Item.ItemOption(option_v2[Util.nextInt(option_v2.length)], Util.nextInt(1, 2)));
                }
                return it;
            }
        } else {
            Service.gI().sendThongBao(player, "Cần 1 ô hành trang trống");
            return null;
        }
    }

    // =========================================================================
    // HỆ THỐNG TRANG BỊ CẤP 1 - 13 (5 LOẠI: ÁO, QUẦN, GĂNG, GIÀY, RADA = 20% MỖI LOẠI)
    // Cấp 1-8: Sơ & Trung cấp | Cấp 9-12: Tương Lai | Cấp 13: Thần Linh
    // =========================================================================
    public static final int[][][] ITEMS_BY_LEVEL = {
        // Cấp 1
        { {0, 1, 2}, {6, 7, 8}, {21, 22, 23}, {27, 28, 29}, {12} },
        // Cấp 2
        { {33, 41, 49}, {35, 43, 51}, {24, 45, 53}, {30, 47, 55}, {57} },
        // Cấp 3
        { {3, 4, 5}, {9, 10, 11}, {37, 25, 26}, {39, 31, 32}, {58} },
        // Cấp 4
        { {34, 42, 50}, {36, 44, 52}, {38, 46, 54}, {40, 48, 56}, {59} },
        // Cấp 5
        { {136, 152, 168}, {140, 156, 172}, {144, 160, 176}, {148, 164, 180}, {184} },
        // Cấp 6
        { {137, 153, 169}, {141, 157, 173}, {145, 161, 177}, {149, 165, 181}, {185} },
        // Cấp 7
        { {138, 154, 170}, {142, 158, 174}, {146, 162, 178}, {150, 166, 182}, {186} },
        // Cấp 8
        { {139, 155, 171}, {143, 159, 175}, {147, 163, 179}, {151, 167, 183}, {187} },
        // Cấp 9 (Tương Lai 1)
        { {230, 234, 238}, {242, 246, 250}, {254, 258, 262}, {266, 270, 274}, {278} },
        // Cấp 10 (Tương Lai 2)
        { {231, 235, 239}, {243, 247, 251}, {255, 259, 263}, {267, 271, 275}, {279} },
        // Cấp 11 (Tương Lai 3)
        { {232, 236, 240}, {244, 248, 252}, {256, 260, 264}, {268, 272, 276}, {280} },
        // Cấp 12 (Tương Lai 4)
        { {233, 237, 241}, {245, 249, 253}, {257, 261, 265}, {269, 273, 277}, {281} },
        // Cấp 13 (Thần Linh)
        {
            {ConstItem.AO_THAN_LINH, ConstItem.AO_THAN_NAMEC, ConstItem.AO_THAN_XAYDA},
            {ConstItem.QUAN_THAN_LINH, ConstItem.QUAN_THAN_NAMEC, ConstItem.QUAN_THAN_XAYDA},
            {ConstItem.GANG_THAN_LINH, ConstItem.GANG_THAN_NAMEC, ConstItem.GANG_THAN_XAYDA},
            {ConstItem.GIAY_THAN_LINH, ConstItem.GIAY_THAN_NAMEC, ConstItem.GIAY_THAN_XAYDA},
            {ConstItem.NHAN_THAN_LINH}
        }
    };

    /**
     * Tạo 1 Item với chỉ số khởi tạo từ RewardService kèm thưởng ngẫu nhiên từ 0% đến 10%
     */
    public Item createItemReward(int tempId) {
        Item item = ItemService.gI().createNewItem((short) tempId);
        int bonus = Util.nextInt(0, 10);
        int finalPercent = 100 + bonus;

        this.initChiSoItem(item, finalPercent, finalPercent);

        if (bonus > 0) {
            item.itemOptions.add(new ItemOption(207, bonus)); // Option 207: Vật phẩm hiếm +X%
        }
        return item;
    }

    /**
     * Random tempId trang bị theo cấp độ chính xác (1 - 13).
     * Phân bổ tỉ lệ chuẩn: Nhẫn/Rada chỉ chiếm tỉ lệ nhỏ (5-10%) để không bị rơi tràn lan.
     */
    public int randTempIdDoCap(int level) {
        if (level < 1) {
            level = 1;
        } else if (level > ITEMS_BY_LEVEL.length) {
            level = ITEMS_BY_LEVEL.length;
        }
        int levelIndex = level - 1;
        int r = Util.nextInt(1, 100);
        int slot;
        if (r <= 10) {
            slot = 4; // 10% Rada / Nhẫn Thần Linh
        } else if (r <= 30) {
            slot = 2; // 20% Găng
        } else if (r <= 50) {
            slot = 3; // 20% Giày
        } else if (r <= 75) {
            slot = 1; // 25% Quần
        } else {
            slot = 0; // 25% Áo
        }
        int[] items = ITEMS_BY_LEVEL[levelIndex][slot];
        if (slot == 4) {
            return items[0];
        }
        return items[Util.nextInt(0, items.length - 1)];
    }

    /**
     * Random tempId trang bị trong khoảng cấp độ (minLevel đến maxLevel).
     */
    public int randTempIdDoCap(int minLevel, int maxLevel) {
        if (minLevel > maxLevel) {
            int temp = minLevel;
            minLevel = maxLevel;
            maxLevel = temp;
        }
        int level = Util.nextInt(minLevel, maxLevel);
        return randTempIdDoCap(level);
    }

    /**
     * Tạo đối tượng Item hoàn chỉnh theo cấp độ chính xác (1 - 13).
     * Tự động cộng chỉ số gốc Shop + bonus 0-10% (Option 207).
     */
    public Item randItemDoCap(int level) {
        if (level < 1) {
            level = 1;
        } else if (level > ITEMS_BY_LEVEL.length) {
            level = ITEMS_BY_LEVEL.length;
        }
        int tempId = randTempIdDoCap(level);
        Item item = createItemReward(tempId);
        return item;
    }

    /**
     * Tạo đối tượng Item hoàn chỉnh trong khoảng cấp độ (minLevel đến maxLevel).
     */
    public Item randItemDoCap(int minLevel, int maxLevel) {
        if (minLevel > maxLevel) {
            int temp = minLevel;
            minLevel = maxLevel;
            maxLevel = temp;
        }
        int level = Util.nextInt(minLevel, maxLevel);
        return randItemDoCap(level);
    }

    /**
     * Tạo đối tượng Item Thần Linh hoàn chỉnh (Cấp độ ConstItem.DAU_THAN_CAP_1_13 = 13).
     */
    public Item randItemDoThanLinh() {
        return randItemDoCap(ConstItem.DAU_THAN_CAP_1_13);
    }

}
