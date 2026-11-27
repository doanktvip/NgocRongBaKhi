package nro.models.player;

import java.util.ArrayList;
import java.util.List;
import nro.models.item.Item;
import nro.models.player.equipment.BodyEquipment;
import nro.models.player.equipment.BodySlot;
import nro.models.player.inventory.WardrobeBox;
import nro.models.player.inventory.WardrobeTab;
import nro.models.player.wallet.PlayerWallet;

/**
 *
 * @author By Mr Blue (Refactored by Antigravity)
 *
 */
public class Inventory {

    // =========================================================================
    // HẰNG SỐ GIỚI HẠN VÀNG & TÀI NGUYÊN (CHỐNG TRÀN SỐ int / long)
    // =========================================================================
    public static final long LIMIT_GOLD_DEFAULT = 2_000_000_000L;    // Giới hạn vàng mặc định tân thủ (2 tỷ)
    public static final long LIMIT_GOLD = LIMIT_GOLD_DEFAULT;         // Tương thích ngược với hằng số cũ Inventory.LIMIT_GOLD (2 tỷ)
    public static final long LIMIT_GOLD_MAX = 200_000_000_000L;       // Trần giới hạn vàng tối đa Server (200 tỷ)

    public static final int LIMIT_RESOURCE_MAX = 2_000_000_000;       // Trần tối đa cho Gem, Ruby, Coupon, PointBoss (2 tỷ)

    // =========================================================================
    // HẰNG SỐ SỨC CHỨA CÁC NGĂN ĐỒ (MIN / MAX)
    // =========================================================================
    public static final int MAX_ITEMS_BODY = 15;                      // Tối đa 15 ô trang bị trên người
    public static final int MIN_ITEMS_BAG = 20;                       // 20 ô hành trang ban đầu tân thủ
    public static final int MAX_ITEMS_BAG = 80;                       // Tối đa 80 ô hành trang sau khi mở rộng
    public static final int MIN_ITEMS_BOX = 20;                       // 20 ô rương đồ tại nhà ban đầu
    public static final int MAX_ITEMS_BOX = 100;                      // Tối đa 100 ô rương đồ sau khi mở rộng
    public static final int MIN_ITEMS_BOX_CAI_TRANG = 40;             // 40 ô rương cải trang 1 ngăn phẳng ban đầu
    public static final int MAX_ITEMS_BOX_CAI_TRANG = 100;            // Tối đa 100 ô rương cải trang sau khi mở rộng
    public static final int MAX_ITEMS_BOX_LUCKY_ROUND = 100;          // 100 ô rương chứa phần thưởng vòng quay may mắn
    public static final int MAX_ITEMS_DA_BAN = 10;                    // 10 ô lưu trữ vật phẩm đã bán để chuộc lại

    // =========================================================================
    // DANH SÁCH CÁC NGĂN CHỨA VẬT PHẨM
    // =========================================================================
    public Item trainArmor;                                           // Áo giáp luyện tập đang mặc
    public BodyEquipment body;                                        // [REFACTOR OOP] Đối tượng quản lý 15 ô trang bị trên người
    public WardrobeBox wardrobe;                                      // [REFACTOR OOP] Tủ đồ thời trang 7 Tab x 10 ô
    public List<Item> itemsBody;                                      // Danh sách 15 ô trang bị trên người (trỏ trực tiếp vào body)
    public List<Item> itemsBag;                                       // Hành trang cá nhân
    public List<Item> itemsBox;                                       // Rương đồ tĩnh tại nhà
    public List<Item> itemsBoxCaiTrang;                               // Rương thời trang (đồng bộ trực tiếp với wardrobe)
    public List<Item> itemsBoxLuckyRound;                             // Rương phụ nhận thưởng vòng quay may mắn
    public List<Item> itemsDaBan;                                     // Danh sách vật phẩm đã bán để chuộc lại

    // =========================================================================
    // TIỀN TỆ & GIỚI HẠN TÀI NGUYÊN NHÂN VẬT
    // =========================================================================
    public PlayerWallet wallet;                                       // [REFACTOR OOP] Ví tiền tệ quản lý vàng, ngọc, ruby
    public long gold;                                                 // Vàng hiện có (sync với wallet.gold)
    public long limitGold = LIMIT_GOLD_DEFAULT;                       // Giới hạn vàng cá nhân của người chơi (mặc định 2 tỷ)

    public int gem;                                                   // Ngọc xanh hiện có (sync với wallet.gem)
    public int ruby;                                                  // Hồng ngọc hiện có (sync với wallet.ruby)
    public int coupon;                                                // Điểm vé/coupon quay thưởng
    public int pointBoss;                                             // Điểm săn Boss
    public int event;                                                 // Điểm sự kiện (săn boss, đổi quà)

    public Inventory() {
        // Cấp phát initialCapacity chính xác để tránh mảng bị resize liên tục
        this.wallet = new PlayerWallet();
        this.body = new BodyEquipment();
        this.wardrobe = new WardrobeBox();
        this.itemsBody = this.body.getItems();
        this.itemsBoxCaiTrang = this.wardrobe.getFlatItems();
        this.itemsBag = new ArrayList<>(MIN_ITEMS_BAG);
        this.itemsBox = new ArrayList<>(MIN_ITEMS_BOX);
        this.itemsBoxLuckyRound = new ArrayList<>(MAX_ITEMS_BOX_LUCKY_ROUND); // Danh sách rỗng, add khi quay thưởng
        this.itemsDaBan = new ArrayList<>(MAX_ITEMS_DA_BAN);                  // Danh sách rỗng, add khi bán đồ
    }

    // =========================================================================
    // [REFACTOR OOP] KHỞI TẠO TÀI NGUYÊN & TRANG BỊ CHO NHÂN VẬT TÂN THỦ
    // Tự quản lý toàn bộ giá trị mặc định của Inventory thay vì để rải rác bên ngoài Player
    // =========================================================================
    public void initDefaultNewPlayer() {
        this.gold = 0;                                                 // Vàng ban đầu: 0
        this.limitGold = LIMIT_GOLD_DEFAULT;                           // Giới hạn vàng ban đầu tân thủ: 2 tỷ
        this.gem = 0;                                                  // Ngọc xanh ban đầu: 0
        this.ruby = 0;                                                 // Hồng ngọc ban đầu: 0
        this.coupon = 0;                                               // Điểm coupon ban đầu: 0
        this.pointBoss = 0;                                            // Điểm săn boss ban đầu: 0
        initDefaultSlots();                                            // Khởi tạo các ô trang bị và rương đồ mặc định
    }

    // =========================================================================
    // KHỞI TẠO CÁC Ô TRANG BỊ & HÀNH TRANG BAN ĐẦU
    // =========================================================================
    private void initDefaultSlots() {
        this.body.clear();
        initSlotList(this.itemsBag, MIN_ITEMS_BAG);
        initSlotList(this.itemsBox, MIN_ITEMS_BOX);
        initSlotList(this.itemsBoxCaiTrang, MIN_ITEMS_BOX_CAI_TRANG);
        // itemsBoxLuckyRound và itemsDaBan giữ rỗng ban đầu để tiết kiệm RAM Heap
        this.itemsBoxLuckyRound.clear();
        this.itemsDaBan.clear();
    }

    private void initSlotList(List<Item> list, int count) {
        list.clear();
        for (int i = 0; i < count; i++) {
            list.add(new Item());
        }
    }

    // =========================================================================
    // GETTER GIỚI HẠN VÀ TÀI NGUYÊN
    // =========================================================================
    public long getLimitGold() {
        if (this.limitGold < LIMIT_GOLD_DEFAULT) {
            return LIMIT_GOLD_DEFAULT;
        }
        return Math.min(this.limitGold, LIMIT_GOLD_MAX);
    }

    public long getGold() {
        return this.gold;
    }

    public int getGem() {
        return this.gem;
    }

    public int getRuby() {
        return this.ruby;
    }

    public int getCoupon() {
        return this.coupon;
    }

    public int getPointBoss() {
        return this.pointBoss;
    }

    // =========================================================================
    // CÁC HÀM CỘNG AN TOÀN (CHỐNG TRÀN SỐ NGUYÊN int / long, THREAD-SAFE)
    // Sử dụng thuật toán: if (amount >= max - current) => current = max
    // =========================================================================
    public synchronized void addGold(long amount) {
        if (amount <= 0) return;
        long max = getLimitGold();
        if (amount >= max - this.gold) {
            this.gold = max;
        } else {
            this.gold += amount;
        }
    }

    public synchronized void addGem(int amount) {
        if (amount <= 0) return;
        if (amount >= LIMIT_RESOURCE_MAX - this.gem) {
            this.gem = LIMIT_RESOURCE_MAX;
        } else {
            this.gem += amount;
        }
    }

    public synchronized void addRuby(int amount) {
        if (amount <= 0) return;
        if (amount >= LIMIT_RESOURCE_MAX - this.ruby) {
            this.ruby = LIMIT_RESOURCE_MAX;
        } else {
            this.ruby += amount;
        }
    }

    public synchronized void addCoupon(int amount) {
        if (amount <= 0) return;
        if (amount >= LIMIT_RESOURCE_MAX - this.coupon) {
            this.coupon = LIMIT_RESOURCE_MAX;
        } else {
            this.coupon += amount;
        }
    }

    public synchronized void addPointBoss(int amount) {
        if (amount <= 0) return;
        if (amount >= LIMIT_RESOURCE_MAX - this.pointBoss) {
            this.pointBoss = LIMIT_RESOURCE_MAX;
        } else {
            this.pointBoss += amount;
        }
    }

    // =========================================================================
    // CÁC HÀM KIỂM TRA SỐ DƯ TÀI NGUYÊN (BOUNDARY CHECK)
    // =========================================================================
    public synchronized boolean hasGold(long amount) {
        return amount >= 0 && this.gold >= amount;
    }

    public synchronized boolean hasGem(int amount) {
        return amount >= 0 && this.gem >= amount;
    }

    public synchronized boolean hasRuby(int amount) {
        return amount >= 0 && this.ruby >= amount;
    }

    public synchronized boolean hasCoupon(int amount) {
        return amount >= 0 && this.coupon >= amount;
    }

    public synchronized boolean hasPointBoss(int amount) {
        return amount >= 0 && this.pointBoss >= amount;
    }

    // =========================================================================
    // CÁC HÀM TRỪ TIỀN NGUYÊN TỬ (ATOMIC SUB - CHỐNG BUG KINH TẾ, THREAD-SAFE)
    // =========================================================================
    public synchronized boolean trySubGold(long amount) {
        if (amount <= 0) return true;
        if (this.gold >= amount) {
            this.gold -= amount;
            return true;
        }
        return false;
    }

    public synchronized boolean trySubGem(int amount) {
        if (amount <= 0) return true;
        if (this.gem >= amount) {
            this.gem -= amount;
            return true;
        }
        return false;
    }

    public synchronized boolean trySubRuby(int amount) {
        if (amount <= 0) return true;
        if (this.ruby >= amount) {
            this.ruby -= amount;
            return true;
        }
        return false;
    }

    public synchronized boolean trySubCoupon(int amount) {
        if (amount <= 0) return true;
        if (this.coupon >= amount) {
            this.coupon -= amount;
            return true;
        }
        return false;
    }

    public synchronized boolean trySubPointBoss(int amount) {
        if (amount <= 0) return true;
        if (this.pointBoss >= amount) {
            this.pointBoss -= amount;
            return true;
        }
        return false;
    }

    public synchronized void subGold(long amount) {
        trySubGold(amount);
    }

    public synchronized void subGem(int amount) {
        trySubGem(amount);
    }

    public synchronized void subRuby(int amount) {
        trySubRuby(amount);
    }

    public synchronized void subCoupon(int amount) {
        trySubCoupon(amount);
    }

    public synchronized void subPointBoss(int amount) {
        trySubPointBoss(amount);
    }

    // =========================================================================
    // GIẢI PHÓNG BỘ NHỚ RAM (NULL-SAFE DISPOSE CHỐNG MEMORY LEAK)
    // =========================================================================
    public void dispose() {
        if (this.trainArmor != null) {
            this.trainArmor.dispose();
            this.trainArmor = null;
        }
        if (this.body != null) {
            this.body.dispose();
            this.body = null;
        }
        if (this.wardrobe != null) {
            this.wardrobe.dispose();
            this.wardrobe = null;
        }
        this.wallet = null;
        disposeList(this.itemsBag);
        disposeList(this.itemsBox);
        disposeList(this.itemsBoxCaiTrang);
        disposeList(this.itemsBoxLuckyRound);
        disposeList(this.itemsDaBan);

        this.itemsBody = null;
        this.itemsBag = null;
        this.itemsBox = null;
        this.itemsBoxCaiTrang = null;
        this.itemsBoxLuckyRound = null;
        this.itemsDaBan = null;
    }

    private void disposeList(List<Item> items) {
        if (items == null) return;
        for (Item it : items) {
            if (it != null) {
                it.dispose();
            }
        }
        items.clear();
    }
}
