package nro.models.player.wallet;

import org.json.simple.JSONArray;
import org.json.simple.JSONValue;
import nro.utils.Logger;

/**
 * Đối tượng miền quản lý toàn bộ Tiền Tệ & Điểm Thưởng (Wallet) của nhân vật:
 * - Vàng (gold): Kiểm soát trần tối đa limitGold (mặc định 2 tỷ, max 200 tỷ)
 * - Ngọc xanh (gem), Hồng ngọc (ruby), Coupon, Điểm Boss, Điểm sự kiện
 * Đóng gói toàn bộ logic thread-safe (synchronized), chống tràn số âm và bug dup tiền.
 */
public class PlayerWallet {

    public static final long LIMIT_GOLD_DEFAULT = 2_000_000_000L;
    public static final long LIMIT_GOLD_MAX = 200_000_000_000L;
    public static final int LIMIT_RESOURCE_MAX = 2_000_000_000;

    public long gold;
    public long limitGold = LIMIT_GOLD_DEFAULT;
    public int gem;
    public int ruby;
    public int coupon;
    public int pointBoss;
    public int event;

    public PlayerWallet() {
        this.gold = 0L;
        this.gem = 0;
        this.ruby = 0;
        this.coupon = 0;
        this.pointBoss = 0;
        this.event = 0;
    }

    // =========================================================================
    // CÁC HÀM CỘNG TIỀN AN TOÀN (THREAD-SAFE & CHỐNG TRÀN SỐ)
    // =========================================================================
    public synchronized void addGold(long amount) {
        if (amount <= 0) return;
        long max = this.limitGold > 0 ? this.limitGold : LIMIT_GOLD_DEFAULT;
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
    // CÁC HÀM KIỂM TRA SỐ DƯ (BOUNDARY CHECK)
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
    // CÁC HÀM TRỪ TIỀN NGUYÊN TỬ (ATOMIC SUB - THREAD-SAFE)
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
    // SERIALIZATION & DESERIALIZATION (CSDL MYSQL MẢNG 5 PHẦN TỬ)
    // =========================================================================
    public synchronized void parse(String json) {
        if (json == null || json.trim().isEmpty()) {
            return;
        }
        try {
            JSONArray arr = (JSONArray) JSONValue.parse(json);
            if (arr != null) {
                if (arr.size() >= 1) {
                    this.gold = Long.parseLong(String.valueOf(arr.get(0)));
                    if (this.gold < 0) this.gold = 0;
                    long max = this.limitGold > 0 ? this.limitGold : LIMIT_GOLD_DEFAULT;
                    if (this.gold > max) this.gold = max;
                }
                if (arr.size() >= 2) {
                    this.gem = Integer.parseInt(String.valueOf(arr.get(1)));
                    if (this.gem < 0) this.gem = 0;
                }
                if (arr.size() >= 3) {
                    this.ruby = Integer.parseInt(String.valueOf(arr.get(2)));
                    if (this.ruby < 0) this.ruby = 0;
                }
                if (arr.size() >= 4) {
                    this.coupon = Integer.parseInt(String.valueOf(arr.get(3)));
                    if (this.coupon < 0) this.coupon = 0;
                }
                if (arr.size() >= 5) {
                    this.event = Integer.parseInt(String.valueOf(arr.get(4)));
                    if (this.event < 0) this.event = 0;
                    this.pointBoss = this.event;
                }
            }
        } catch (Exception ignored) {
            Logger.error("Failed to parse PlayerWallet JSON: " + ignored.getMessage());
        }
    }

    public synchronized String toJson() {
        JSONArray arr = new JSONArray();
        long max = this.limitGold > 0 ? this.limitGold : LIMIT_GOLD_DEFAULT;
        long curGold = this.gold > max ? max : (this.gold < 0 ? 0 : this.gold);
        arr.add(curGold);
        arr.add(this.gem < 0 ? 0 : this.gem);
        arr.add(this.ruby < 0 ? 0 : this.ruby);
        arr.add(this.coupon < 0 ? 0 : this.coupon);
        arr.add(this.pointBoss > 0 ? this.pointBoss : (this.event < 0 ? 0 : this.event));
        return arr.toJSONString();
    }
}
