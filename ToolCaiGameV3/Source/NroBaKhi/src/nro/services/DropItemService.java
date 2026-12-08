package nro.services;

import java.util.ArrayList;
import java.util.List;
import nro.consts.ConstItem;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.map.ItemMap;
import nro.models.map.Zone;
import nro.services.map.ItemMapService;
import nro.protocol.presenter.ItemMapPresenter;
import nro.models.player.Location;
import nro.models.player.Pet;
import nro.models.player.Player;
import nro.utils.Logger;
import nro.utils.Util;

/**
 * ====================================================================================================
 * TÀI LIỆU HƯỚNG DẪN SỬ DỤNG BỘ MÁY RƠI ĐỒ TRUNG TÂM (DROP ITEM SERVICE & DROP BUILDER)
 * ====================================================================================================
 * 
 * I. TỔNG QUAN KIẾN TRÚC:
 *    DropItemService là bộ máy rơi đồ độc lập và là "Nguồn Chân Lý Duy Nhất" (Single Source of Truth)
 *    trong toàn bộ server game. Mọi thực thể (Boss, Mob, Người chơi, Sự kiện, Phó bản...) khi cần rơi đồ
 *    ra mặt đất đều gọi qua Service này. Toàn bộ logic rơi đồ tiêu chuẩn lẫn phân tầng xác suất loại trừ
 *    (PickOne) đều được tích hợp gói gọn trong DUY NHẤT 1 CLASS: DropBuilder.
 * 
 * II. CÁC HÀM CỦA DROP ITEM SERVICE (DropItemService.gI()...):
 * 
 *    1. CÁC CỔNG VÀO KHỞI TẠO BUILDER (Entry Ports):
 *       - to(Player player, Zone zone, int x, int y):
 *           Khởi tạo rơi đồ ưu tiên cho người chơi chỉ định (được bảo hộ nhặt độc quyền trong 30-45s).
 *       - to(Player player, Zone zone, Location location):
 *           Khởi tạo rơi đồ ưu tiên tại Location của thực thể.
 *       - free(Zone zone, int x, int y) / free(Zone zone, Location location):
 *           Khởi tạo rơi đồ tự do cho toàn bộ người chơi trong map cùng tranh nhau nhặt (ownerId = -1).
 *       - forMe(Player player, Zone zone, int x, int y) / forMe(Player player, Zone zone, Location location):
 *           Khởi tạo rơi đồ cá nhân hóa (nhiệm vụ) - chỉ duy nhất người chơi đó nhìn thấy và nhặt được.
 * 
 *    2. CÁC HÀM TOÁN HỌC VẬT LÝ (Physics Engine):
 *       - clampX(Zone zone, int x):
 *           Chặn tọa độ X trong khoảng an toàn (cách mép trái/phải bản đồ tối thiểu 30px, chống kẹt tường).
 *       - getGroundY(Zone zone, int x, int originY):
 *           Bắn tia vật lý từ trên xuống sàn gạch gần nhất để đảm bảo vật phẩm luôn đáp xuống mặt đất.
 *       - getBeneficiary(Player player):
 *           Xác định người hưởng lợi thực tế (nếu đệ tử tiêu diệt quái thì sư phụ là người hưởng).
 *       - hasCharmThuHut(Player player):
 *           Kiểm tra người chơi có đang kích hoạt Bùa Thu Hút còn hạn hay không.
 * 
 *    3. CÁC HÀM NGHIỆP VỤ CỐ ĐỊNH (Standard Use-Case Actions - Ủy quyền 100% qua DropBuilder):
 *       - dropItem(Zone zone, int tempId, int quantity, int x, int y, long playerId):
 *           Rơi 1 vật phẩm nhanh theo Template ID xuống bản đồ (dành cho các hệ thống cũ/legacy).
 *       - dropItem(Zone zone, Item item, int x, int y, Player player, boolean allowAutoPick):
 *           Rơi 1 đối tượng Item hoàn chỉnh (có sẵn option/bonus) ưu tiên cho player.
 *       - dropItemsSpread(Zone zone, List<Item> items, int originX, int originY, Player player, boolean allowAutoPick, int spreadDistance):
 *           Rơi danh sách Item bung xòe hình quạt sang hai bên với khoảng cách chỉ định.
 *       - dropItemForMe(Player player, Zone zone, Item item, int x, int y):
 *           Rơi 1 Item cá nhân hóa (nhiệm vụ) riêng cho 1 người chơi.
 *       - dropGoldOnPlayerDie(Player player, int goldAmount):
 *           Xử lý người chơi bị hạ gục rơi vàng ra đất (tự động chia mốc Thỏi vàng 188, 189, 190).
 *       - throwItemFromBag(Player player, Item item):
 *           Xử lý người chơi vứt bỏ vật phẩm từ hành trang ra mặt đất cho mọi người nhặt.
 * 
 * III. CÁC HÀM CỦA FLUENT BUILDER (DropBuilder):
 * 
 *    1. ĐỊNH VỊ KHÔNG GIAN (Spatial Positioning):
 *       - .at(int x, int y): Chuyển vị trí rơi đến tọa độ (x, y) cụ thể.
 *       - .at(Location location): Chuyển vị trí rơi đến Location chỉ định.
 *       - .atPlayer(): Chuyển vị trí rơi ngay dưới chân người chơi kết liễu (chống kẹt đáy vực/bay trên trời).
 *       - .withOwnerId(long ownerId): Gán cứng ID chủ sở hữu bảo hộ nhặt đồ thô.
 * 
 *    2. NẠP VẬT PHẨM (Item Ingestion):
 *       - .item(Item item): Nạp trực tiếp 1 đối tượng Item hoàn chỉnh.
 *       - .item(int tempId): Nạp 1 vật phẩm theo ID (số lượng mặc định là 1, tự nạp option Shop nếu là trang bị).
 *       - .item(int tempId, int quantity): Nạp vật phẩm theo ID với số lượng chỉ định.
 *       - .equipment(int level): Nạp trang bị theo cấp độ chuẩn từ RewardService (1 đến 13).
 *       - .equipment(int minLevel, int maxLevel): Nạp trang bị ngẫu nhiên trong dải cấp độ.
 *       - .thanLinh(): Shortcut nạp trang bị Thần Linh (Cấp độ 13).
 *       - .gold(int amount): Nạp vàng (tự động phân loại Thỏi vàng 188, 189, 190 theo mệnh giá).
 *       - .goldPiles(int piles, int amountPerPile): Nạp nhiều cọc/viên vàng (mỗi cọc có giá trị amountPerPile).
 *       - .itemPiles(int tempId, int piles, int quantityPerPile): Nạp nhiều cọc vật phẩm (mỗi cọc có số lượng quantityPerPile).
 *       - .random(int... itemIds): Bốc ngẫu nhiên duy nhất 1 món từ danh sách các ID.
 *       - .randomCount(int count, int... itemIds): Bốc ngẫu nhiên N món từ danh sách các ID.
 *       - .burst(List<Item> items): Nạp toàn bộ danh sách item để bung tỏa hình quạt.
 *       - .weighted(int[][] itemsWithRate): Bốc 1 món theo bảng trọng số xác suất {{id, weight}, ...}.
 * 
 *    3. CẤU HÌNH XÁC SUẤT (Probability):
 *       - .rate(int percent): Tỷ lệ phần trăm xuất hiện (1% - 100%).
 *       - .rate(int numerator, int denominator): Tỷ lệ phân số (ví dụ: rate(1, 10000) = 1/10.000).
 *       - .chance(double chance): Tỷ lệ số thực (ví dụ 0.05 = 5%).
 * 
 *    4. CHỈ SỐ, SAO PHA LÊ & BÙA THU HÚT (Modifiers):
 *       - .option(int optionId, int param): Gắn thêm 1 Option trực tiếp vào vật phẩm (HSD, khóa GD...).
 *       - .star(int star): Ép số Sao Pha Lê cố định (Option 107).
 *       - .randomStar(int percent): Tỷ lệ % xuất hiện Sao Pha Lê ngẫu nhiên (1 - 6 sao).
 *       - .autoPick(boolean allow): Cho phép/ngăn chặn Bùa Thu Hút nhặt thẳng vào túi (Boss nên để false).
 *       - .spread(int distance): Khoảng cách bung tỏa giữa các vật phẩm (mặc định 25px).
 * 
 *    5. CHẾ ĐỘ PHÂN TẦNG XÁC SUẤT LOẠI TRỪ (Pick-One Mode):
 *       - .pickOne(): Kích hoạt chế độ quay số theo thang chuẩn 10.000 điểm (0.01%), trúng 1 tầng duy nhất là dừng.
 *       - .otherwise(): Tầng chốt chặn mặc định nhận giải thưởng còn lại nếu trượt toàn bộ các tầng trên.
 * 
 *    6. THỰC THI (Execution):
 *       - .drop(): Kích hoạt toàn bộ quy trình: kiểm tra xác suất, tính toán bám sàn, tạo ItemMap và gửi gói tin.
 * 
 * IV. CÁC VÍ DỤ SỬ DỤNG MẪU THỰC CHIẾN:
 * 
 *    Ví dụ 1: Boss rơi Đồ Thần Linh với tỷ lệ 5%, không cho bùa tự hút
 *       DropItemService.gI().to(plKill, this.zone, this.location)
 *           .rate(5).thanLinh()
 *           .autoPick(false)
 *           .drop();
 * 
 *    Ví dụ 2: Boss chết ở vực sâu -> Cho đồ rơi ngay dưới chân người chơi kết liễu
 *       DropItemService.gI().to(plKill, this.zone, this.location)
 *           .atPlayer()
 *           .item(ConstItem.HONG_NGOC, 5)
 *           .drop();
 * 
 *    Ví dụ 3: Boss rơi đồ theo bảng phân tầng xác suất độc quyền (PickOne)
 *       DropItemService.gI().to(plKill, this.zone, this.location)
 *           .pickOne()
 *               .rate(1, 1000).item(ConstItem.CAI_TRANG_VIP) // 0.1%: Cải trang VIP
 *               .rate(5).thanLinh()                          // 5%: Đồ Thần Linh
 *               .rate(30).random(17, 18, 19, 20)             // 30%: Ngọc rồng 4-7 sao
 *               .otherwise().gold(200_000)                   // Còn lại: 200k Vàng
 *           .drop();
 * 
 *    Ví dụ 4: Rơi đồ tự do cho cả map cùng tranh nhau nhặt (Free-for-all)
 *       DropItemService.gI().free(this.zone, this.location)
 *           .gold(1_000_000)
 *           .randomCount(3, ConstItem.NGOC_RONG_5_SAO, ConstItem.NGOC_RONG_6_SAO, ConstItem.NGOC_RONG_7_SAO)
 *           .spread(35)
 *           .drop();
 * ====================================================================================================
 */
public class DropItemService {

    private DropItemService() {
    }

    private static final class Holder {
        private static final DropItemService INSTANCE = new DropItemService();
    }

    public static DropItemService gI() {
        return Holder.INSTANCE;
    }

    public DropBuilder to(Player player, Zone zone, int x, int y) {
        return new DropBuilder(player, zone, x, y, DropBuilder.DropType.PRIORITY);
    }

    public DropBuilder to(Player player, Zone zone, Location location) {
        return new DropBuilder(player, zone, location != null ? location.x : 0, location != null ? location.y : 0, DropBuilder.DropType.PRIORITY);
    }

    public DropBuilder free(Zone zone, int x, int y) {
        return new DropBuilder(null, zone, x, y, DropBuilder.DropType.FREE);
    }

    public DropBuilder free(Zone zone, Location location) {
        return new DropBuilder(null, zone, location != null ? location.x : 0, location != null ? location.y : 0, DropBuilder.DropType.FREE);
    }

    public DropBuilder forMe(Player player, Zone zone, int x, int y) {
        return new DropBuilder(player, zone, x, y, DropBuilder.DropType.FOR_ME);
    }

    public DropBuilder forMe(Player player, Zone zone, Location location) {
        return new DropBuilder(player, zone, location != null ? location.x : 0, location != null ? location.y : 0, DropBuilder.DropType.FOR_ME);
    }

    public int clampX(Zone zone, int x) {
        if (zone == null || zone.map == null) {
            return x;
        }
        int mapWidth = zone.map.mapWidth;
        if (x < 30) {
            return 30 + Util.nextInt(5, 15);
        } else if (x > mapWidth - 30) {
            return mapWidth - 30 - Util.nextInt(5, 15);
        }
        return x;
    }

    public int getGroundY(Zone zone, int x, int originY) {
        if (zone == null || zone.map == null) {
            return originY;
        }
        int rayStartY = Math.max(24, originY - 60);
        return zone.map.yPhysicInTop(x, rayStartY);
    }

    public Player getBeneficiary(Player player) {
        if (player == null) {
            return null;
        }
        if (player.isPet && player instanceof Pet) {
            return ((Pet) player).master;
        }
        return player;
    }

    public boolean hasCharmThuHut(Player player) {
        return player != null && player.charms != null && player.charms.tdThuHut > System.currentTimeMillis();
    }

    public ItemMap dropItem(Zone zone, int tempId, int quantity, int x, int y, long playerId) {
        if (zone == null || tempId < 0) {
            return null;
        }
        DropBuilder builder;
        if (playerId > 0) {
            builder = new DropBuilder(null, zone, x, y, DropBuilder.DropType.PRIORITY).withOwnerId(playerId);
        } else {
            builder = free(zone, x, y);
        }
        List<ItemMap> drops = builder.item(tempId, quantity).autoPick(false).drop();
        return drops.isEmpty() ? null : drops.get(0);
    }

    public ItemMap dropItem(Zone zone, Item item, int x, int y, Player player, boolean allowAutoPick) {
        if (zone == null || item == null) {
            return null;
        }
        List<ItemMap> drops = to(player, zone, x, y)
                .item(item)
                .autoPick(allowAutoPick)
                .drop();
        return drops.isEmpty() ? null : drops.get(0);
    }

    public List<ItemMap> dropItemsSpread(Zone zone, List<Item> items, int originX, int originY, Player player, boolean allowAutoPick, int spreadDistance) {
        if (zone == null || items == null || items.isEmpty()) {
            return new ArrayList<>();
        }
        return to(player, zone, originX, originY)
                .burst(items)
                .spread(spreadDistance)
                .autoPick(allowAutoPick)
                .drop();
    }

    public ItemMap dropItemForMe(Player player, Zone zone, Item item, int x, int y) {
        if (player == null || zone == null || item == null) {
            return null;
        }
        List<ItemMap> drops = forMe(player, zone, x, y)
                .item(item)
                .drop();
        return drops.isEmpty() ? null : drops.get(0);
    }

    public void dropGoldOnPlayerDie(Player player, int goldAmount) {
        if (player == null || player.zone == null || goldAmount <= 0) {
            return;
        }
        to(player, player.zone, player.location)
                .gold(goldAmount)
                .autoPick(false)
                .drop();
    }

    public ItemMap throwItemFromBag(Player player, Item item) {
        if (player == null || player.zone == null || item == null) {
            return null;
        }
        List<ItemMap> drops = free(player.zone, player.location)
                .item(item)
                .autoPick(false)
                .drop();
        return drops.isEmpty() ? null : drops.get(0);
    }

    public static class DropBuilder {

        public enum DropType {
            PRIORITY,
            FREE,
            FOR_ME
        }

        private final Player player;
        private final Zone zone;
        private int x;
        private int y;
        private final DropType dropType;
        private Long customOwnerId = null;

        private int rateNumerator = 1;
        private int rateDenominator = 1;

        private boolean allowAutoPick = true;
        private int spreadDistance = 25;
        private int fixedStar = 0;
        private int randomStarRate = 0;
        private final List<ItemOption> extraOptions = new ArrayList<>();
        private final List<Item> itemsToDrop = new ArrayList<>();

        private boolean isPickOneMode = false;

        private static class Tier {
            final int numerator;
            final int denominator;
            final DropBuilder builder;

            Tier(int num, int den, Player player, Zone zone, int x, int y, DropType dropType, boolean autoPick) {
                this.numerator = num;
                this.denominator = den > 0 ? den : 100;
                this.builder = new DropBuilder(player, zone, x, y, dropType);
                this.builder.autoPick(autoPick);
            }
        }

        private List<Tier> tiers = null;
        private Tier currentTier = null;
        private Tier otherwiseTier = null;

        public DropBuilder(Player player, Zone zone, int x, int y, DropType dropType) {
            this.player = player;
            this.zone = zone;
            this.x = x;
            this.y = y;
            this.dropType = dropType;
        }

        public DropBuilder pickOne() {
            this.isPickOneMode = true;
            if (this.tiers == null) {
                this.tiers = new ArrayList<>();
            }
            return this;
        }

        public DropBuilder otherwise() {
            if (isPickOneMode) {
                currentTier = new Tier(-1, -1, player, zone, x, y, dropType, allowAutoPick);
                otherwiseTier = currentTier;
            }
            return this;
        }

        public DropBuilder at(int x, int y) {
            this.x = x;
            this.y = y;
            if (isPickOneMode && tiers != null) {
                for (Tier t : tiers) {
                    t.builder.at(x, y);
                }
                if (otherwiseTier != null) {
                    otherwiseTier.builder.at(x, y);
                }
            }
            return this;
        }

        public DropBuilder at(Location location) {
            if (location != null) {
                return at(location.x, location.y);
            }
            return this;
        }

        public DropBuilder atPlayer() {
            if (this.player != null && this.player.location != null) {
                return at(this.player.location.x, this.player.location.y);
            }
            return this;
        }

        public DropBuilder withOwnerId(long ownerId) {
            this.customOwnerId = ownerId;
            return this;
        }

        public DropBuilder rate(int percent) {
            return rate(percent, 100);
        }

        public DropBuilder rate(int numerator, int denominator) {
            if (isPickOneMode) {
                currentTier = new Tier(numerator, denominator, player, zone, x, y, dropType, allowAutoPick);
                tiers.add(currentTier);
            } else {
                this.rateNumerator = numerator;
                this.rateDenominator = denominator > 0 ? denominator : 1;
            }
            return this;
        }

        public DropBuilder chance(double chance) {
            return rate((int) Math.round(chance * 10000), 10000);
        }

        public DropBuilder item(Item item) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.item(item);
                return this;
            }
            if (item != null && item.template != null) {
                this.itemsToDrop.add(item);
            }
            return this;
        }

        public DropBuilder item(int tempId) {
            return item(tempId, 1);
        }

        public DropBuilder item(int tempId, int quantity) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.item(tempId, quantity);
                return this;
            }
            Item it = ItemService.gI().createNewItem((short) tempId, quantity);
            if (it != null && it.template != null) {
                List<ItemOption> shopOps = ItemService.gI().getListOptionItemShop((short) tempId);
                if (shopOps != null && !shopOps.isEmpty()) {
                    for (ItemOption op : shopOps) {
                        if (op != null && op.optionTemplate != null) {
                            it.itemOptions.add(new ItemOption(op.optionTemplate.id, op.param));
                        }
                    }
                }
                this.itemsToDrop.add(it);
            }
            return this;
        }

        public DropBuilder equipment(int level) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.equipment(level);
                return this;
            }
            Item it = RewardService.gI().randItemDoCap(level);
            if (it != null) {
                this.itemsToDrop.add(it);
            }
            return this;
        }

        public DropBuilder equipment(int minLevel, int maxLevel) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.equipment(minLevel, maxLevel);
                return this;
            }
            Item it = RewardService.gI().randItemDoCap(minLevel, maxLevel);
            if (it != null) {
                this.itemsToDrop.add(it);
            }
            return this;
        }

        public DropBuilder thanLinh() {
            return equipment(ConstItem.DAU_THAN_CAP_1_13);
        }

        public DropBuilder gold(int amount) {
            if (amount <= 0) {
                return this;
            }
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.gold(amount);
                return this;
            }
            int tempId = ConstItem.VANG_188;
            if (amount >= 500_000) {
                tempId = ConstItem.VANG_190;
            } else if (amount >= 100_000) {
                tempId = ConstItem.VANG_189;
            }
            Item it = ItemService.gI().createNewItem((short) tempId, amount);
            if (it != null) {
                this.itemsToDrop.add(it);
            }
            return this;
        }

        public DropBuilder goldPiles(int piles, int amountPerPile) {
            if (piles <= 0 || amountPerPile <= 0) {
                return this;
            }
            for (int i = 0; i < piles; i++) {
                gold(amountPerPile);
            }
            return this;
        }

        public DropBuilder itemPiles(int tempId, int piles, int quantityPerPile) {
            if (piles <= 0 || quantityPerPile <= 0) {
                return this;
            }
            for (int i = 0; i < piles; i++) {
                item(tempId, quantityPerPile);
            }
            return this;
        }

        public DropBuilder random(int... itemIds) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.random(itemIds);
                return this;
            }
            if (itemIds != null && itemIds.length > 0) {
                int pickedId = itemIds[Util.nextInt(0, itemIds.length - 1)];
                return item(pickedId, 1);
            }
            return this;
        }

        public DropBuilder randomCount(int count, int... itemIds) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.randomCount(count, itemIds);
                return this;
            }
            if (itemIds != null && itemIds.length > 0 && count > 0) {
                for (int i = 0; i < count; i++) {
                    int pickedId = itemIds[Util.nextInt(0, itemIds.length - 1)];
                    item(pickedId, 1);
                }
            }
            return this;
        }

        public DropBuilder burst(List<Item> items) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.burst(items);
                return this;
            }
            if (items != null) {
                for (Item it : items) {
                    if (it != null && it.template != null) {
                        this.itemsToDrop.add(it);
                    }
                }
            }
            return this;
        }

        public DropBuilder weighted(int[][] itemsWithRate) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.weighted(itemsWithRate);
                return this;
            }
            if (itemsWithRate != null && itemsWithRate.length > 0) {
                int totalWeight = 0;
                for (int[] entry : itemsWithRate) {
                    if (entry != null && entry.length > 1) {
                        totalWeight += entry[1];
                    }
                }
                if (totalWeight > 0) {
                    int roll = Util.nextInt(1, totalWeight);
                    int cur = 0;
                    for (int[] entry : itemsWithRate) {
                        if (entry != null && entry.length > 1) {
                            cur += entry[1];
                            if (roll <= cur) {
                                int qty = entry.length > 2 ? entry[2] : 1;
                                return item(entry[0], qty);
                            }
                        }
                    }
                }
            }
            return this;
        }

        public DropBuilder option(int optionId, int param) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.option(optionId, param);
                return this;
            }
            this.extraOptions.add(new ItemOption(optionId, param));
            return this;
        }

        public DropBuilder star(int star) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.star(star);
                return this;
            }
            this.fixedStar = star;
            return this;
        }

        public DropBuilder randomStar(int percent) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.randomStar(percent);
                return this;
            }
            this.randomStarRate = percent;
            return this;
        }

        public DropBuilder autoPick(boolean allow) {
            this.allowAutoPick = allow;
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.autoPick(allow);
            }
            return this;
        }

        public DropBuilder spread(int distance) {
            if (isPickOneMode && currentTier != null) {
                currentTier.builder.spread(distance);
                return this;
            }
            this.spreadDistance = distance;
            return this;
        }

        public List<ItemMap> drop() {
            if (isPickOneMode) {
                return dropPickOneInternal();
            }
            return dropStandardInternal();
        }

        private List<ItemMap> dropPickOneInternal() {
            if ((tiers == null || tiers.isEmpty()) && otherwiseTier == null) {
                return new ArrayList<>();
            }

            final long BASE = 10000L;
            long currentPoint = 0;
            List<Long> thresholds = new ArrayList<>();

            if (tiers != null) {
                for (Tier t : tiers) {
                    long points = (t.numerator * BASE) / t.denominator;
                    currentPoint += points;
                    thresholds.add(currentPoint);
                }
            }

            long roll = Util.nextInt(1, (int) BASE);
            if (tiers != null) {
                for (int i = 0; i < tiers.size(); i++) {
                    if (roll <= thresholds.get(i)) {
                        return tiers.get(i).builder.drop();
                    }
                }
            }

            if (otherwiseTier != null) {
                return otherwiseTier.builder.drop();
            }

            return new ArrayList<>();
        }

        private List<ItemMap> dropStandardInternal() {
            List<ItemMap> result = new ArrayList<>();
            if (zone == null || itemsToDrop.isEmpty()) {
                return result;
            }

            if (rateNumerator < rateDenominator) {
                if (!Util.isTrue(rateNumerator, rateDenominator)) {
                    return result;
                }
            }

            Player beneficiary = DropItemService.gI().getBeneficiary(player);
            long ownerId = -1;
            if (customOwnerId != null) {
                ownerId = customOwnerId;
            } else if (dropType == DropType.PRIORITY) {
                ownerId = beneficiary != null ? beneficiary.id : -1;
            } else if (dropType == DropType.FOR_ME) {
                ownerId = player != null ? player.id : -1;
            }

            int count = itemsToDrop.size();
            for (int i = 0; i < count; i++) {
                Item item = itemsToDrop.get(i);
                if (item == null || item.template == null) {
                    continue;
                }

                int step = (i + 1) / 2;
                int dir = (i % 2 == 1) ? -1 : 1;
                int offset = (i == 0) ? 0 : step * spreadDistance * dir;
                int targetX = DropItemService.gI().clampX(zone, x + offset + Util.nextInt(-3, 3));
                int targetY = DropItemService.gI().getGroundY(zone, targetX, y);

                ItemMap itemMap = new ItemMap(zone, item.template, item.quantity, targetX, targetY, ownerId);

                if (item.itemOptions != null && !item.itemOptions.isEmpty()) {
                    for (ItemOption opt : item.itemOptions) {
                        if (opt != null && opt.optionTemplate != null) {
                            itemMap.options.add(new ItemOption(opt.optionTemplate.id, opt.param));
                        }
                    }
                }

                if (!extraOptions.isEmpty()) {
                    for (ItemOption opt : extraOptions) {
                        if (opt != null) {
                            itemMap.options.add(new ItemOption(opt.optionTemplate.id, opt.param));
                        }
                    }
                }

                if (fixedStar > 0) {
                    itemMap.options.add(new ItemOption(107, fixedStar));
                } else if (randomStarRate > 0 && Util.isTrue(randomStarRate, 100)) {
                    int star = Util.nextInt(1, 6);
                    itemMap.options.add(new ItemOption(107, star));
                }

                if (dropType == DropType.FOR_ME && player != null) {
                    ItemMapPresenter.gI().dropItemMapForMe(player, itemMap);
                } else {
                    ItemMapPresenter.gI().dropItemMap(zone, itemMap);
                }
                result.add(itemMap);

                if (allowAutoPick && beneficiary != null && DropItemService.gI().hasCharmThuHut(beneficiary)) {
                    ItemMapService.gI().pickItem(beneficiary, itemMap.itemMapId, true);
                }
            }

            return result;
        }
    }
}
