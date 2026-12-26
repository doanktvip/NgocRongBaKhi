# PENDING_REFACTOR_ISSUES.md — Danh Sách File Cần Refactor Tiếp Theo

> **Mục đích**: Ghi nhận toàn bộ 9 file và 22 vị trí bị ảnh hưởng sau khi chuẩn hóa dứt điểm `Inventory.java` (loại bỏ hoàn toàn biến tạm `LIMIT_GOLD` và `event`). Danh sách này giúp kiểm soát chính xác từng file cần sửa ở các bước tiếp theo, tuyệt đối không bị bỏ sót.

---

## 📋 TỔNG HỢP DANH SÁCH 9 FILE & 22 VỊ TRÍ CẦN REFACTOR

### 1. [Trade.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/Trade.java) (2 lỗi)
* **Dòng 392**: `player1.inventory.gold + goldTrade2 > Inventory.LIMIT_GOLD`
  * *Sửa thành*: `player1.inventory.gold + goldTrade2 > player1.inventory.getLimitGold()`
* **Dòng 394**: `player2.inventory.gold + goldTrade1 > Inventory.LIMIT_GOLD`
  * *Sửa thành*: `player2.inventory.gold + goldTrade1 > player2.inventory.getLimitGold()`

---

### 2. [SummonDragon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/shenron/SummonDragon.java) (2 lỗi)
* **Dòng 439**: `this.playerSummonShenron.inventory.gold = Inventory.LIMIT_GOLD;`
  * *Sửa thành*: `this.playerSummonShenron.inventory.gold = this.playerSummonShenron.inventory.getLimitGold();`
* **Dòng 458**: `this.playerSummonShenron.inventory.gold = Inventory.LIMIT_GOLD;`
  * *Sửa thành*: `this.playerSummonShenron.inventory.gold = this.playerSummonShenron.inventory.getLimitGold();`

---

### 3. [InventoryService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/InventoryService.java) (1 lỗi)
* **Dòng 752**: `player.inventory.gold + item.quantity <= Inventory.LIMIT_GOLD`
  * *Sửa thành*: `player.inventory.gold + item.quantity <= player.inventory.getLimitGold()`

---

### 4. [ShopService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/ShopService.java) (1 lỗi)
* **Dòng 1101**: `pl.inventory.gold + cost > Inventory.LIMIT_GOLD`
  * *Sửa thành*: `pl.inventory.gold + cost > pl.inventory.getLimitGold()`

---

### 5. [Input.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/Input.java) (3 lỗi)
* **Dòng 227**: `Math.min(pBuffItem.inventory.gold + (long) slItemBuff, Inventory.LIMIT_GOLD)`
  * *Sửa thành*: `Math.min(pBuffItem.inventory.gold + (long) slItemBuff, pBuffItem.inventory.getLimitGold())`
* **Dòng 507**: `player.inventory.gold + cost > Inventory.LIMIT_GOLD`
  * *Sửa thành*: `player.inventory.gold + cost > player.inventory.getLimitGold()`
* **Dòng 508**: `int slban = (int) ((Inventory.LIMIT_GOLD - player.inventory.gold) / 37000000);`
  * *Sửa thành*: `int slban = (int) ((player.inventory.getLimitGold() - player.inventory.gold) / 37000000);`

---

### 6. [ConsumableHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/useitem/ConsumableHandler.java) (4 lỗi)
* **Dòng 153**: `if (pl.inventory.gold > Inventory.LIMIT_GOLD)`
  * *Sửa thành*: `if (pl.inventory.gold > pl.inventory.getLimitGold())`
* **Dòng 154**: `pl.inventory.gold = Inventory.LIMIT_GOLD;`
  * *Sửa thành*: `pl.inventory.gold = pl.inventory.getLimitGold();`
* **Dòng 181**: `if (pl.inventory.gold > Inventory.LIMIT_GOLD)`
  * *Sửa thành*: `if (pl.inventory.gold > pl.inventory.getLimitGold())`
* **Dòng 182**: `pl.inventory.gold = Inventory.LIMIT_GOLD;`
  * *Sửa thành*: `pl.inventory.gold = pl.inventory.getLimitGold();`

---

### 7. [GiftBoxHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/useitem/GiftBoxHandler.java) (2 lỗi)
* **Dòng 281**: `if (pl.inventory.gold > Inventory.LIMIT_GOLD)`
  * *Sửa thành*: `if (pl.inventory.gold > pl.inventory.getLimitGold())`
* **Dòng 282**: `pl.inventory.gold = Inventory.LIMIT_GOLD;`
  * *Sửa thành*: `pl.inventory.gold = pl.inventory.getLimitGold();`

---

### 8. [ItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/ItemService.java) (2 lỗi)
* **Dòng 479 & 523**: `player.inventory.event++;`
  * *Mô tả*: Biến `event` đã xóa khỏi `Inventory`. Cần chuyển sang dùng `player.inventory.pointBoss++` hoặc tách riêng `player.eventPoint`.

---

### 9. [PlayerRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerRepository.java) (5 lỗi)
* **Dòng 134**: `arr.add(inv.pointBoss > 0 ? inv.pointBoss : inv.event);`
  * *Sửa thành*: `arr.add(inv.pointBoss);`
* **Dòng 614 & 1301**: `dataArray.add(player.inventory.pointBoss > 0 ? player.inventory.pointBoss : player.inventory.event);`
  * *Sửa thành*: `dataArray.add(player.inventory.pointBoss);`
* **Dòng 1571 & 1574**: `player.inventory.event = diemSanBoss;` / `player.inventory.event = 0;`
  * *Sửa thành*: `player.inventory.pointBoss = diemSanBoss;` / `player.inventory.pointBoss = 0;`

---

## ⚔️ PHẦN II: DANH SÁCH FILE CẦN CHUYỂN ĐỔI ITEM_OPTION SANG CONST_OPTION (THEO CSDL nrobakhi.sql MỚI)

> **Nguyên nhân**: Bảng `item_option_template` trong CSDL mới (`nrobakhi.sql`) đã được chuẩn hóa lại với ID liên tục từ `0 .. 100` (`ConstOption.java`). Các hàm tính toán và biến thuộc tính trong `NPoint.java` đã được đại phẫu chuyển dứt điểm sang `ConstOption`.
> **Trạng thái NPoint**: ĐÃ HOÀN TẤT ĐỒNG BỘ 100% các biến (`tlSucDanhChiMang`, `tlChinhXac`, `tlXuyenGiap`, `tlPhanSatThuong`, `tlGiamSatThuong`, `tlVangRoiQuai`, `isVoHinh`, `tlAuraDame`, `isKhangTDHS`, `tlCuteHoiHpKi`, `tlHoiGiamHp`), xóa các biến thừa (`trainArmor`, `isDoSPL`, `tlxgc`, `tlNeDonXinbato`, `tlHutHpMob`), chuyển `percentDameIntrinsic` thành biến cục bộ, chuyển đổi 5 `List<Integer>` (`tlHp`, `tlMp`, `tlDame`, `tlDameAttMob`, `tlTNSM`) sang kiểu `int` cộng dồn chuẩn NRO, và đồng bộ trên toàn bộ server.
> Các vị trí bên dưới là danh sách các file logic còn sinh item với option theo ID cũ (Teamobi 2014) cần được refactor thay thế bằng hằng số `ConstOption.*` ở các task tiếp theo:

### 1. Ma Trận Đối Soát ID Cũ $\leftrightarrow$ CSDL Mới (`ConstOption`):
* `Option 50` (Cũ: Sức đánh +#%) $\rightarrow$ `ConstOption.SUC_DANH_PERCENT` (**ID 1**)
* `Option 77` (Cũ: HP +#%) $\rightarrow$ `ConstOption.HP_PERCENT` (**ID 8**)
* `Option 103` (Cũ: KI +#%) $\rightarrow$ `ConstOption.KI_PERCENT` (**ID 10**)
* `Option 14` (Cũ: Chí mạng +#%) $\rightarrow$ `ConstOption.CHI_MANG_PERCENT` (**ID 2**)
* `Option 5` (Cũ: Sức đánh chí mạng +#%) $\rightarrow$ `ConstOption.SUC_DANH_CHI_MANG_PERCENT` (**ID 3**)
* `Option 94` (Cũ: Giáp +#%) $\rightarrow$ `ConstOption.GIAP_PERCENT` (**ID 14**)
* `Option 108` (Cũ: Né đòn +#%) $\rightarrow$ `ConstOption.NE_DON_PERCENT` (**ID 15**)
* `Option 95` (Cũ: Hút HP) $\rightarrow$ `ConstOption.HUT_HP` (**ID 21**)
* `Option 96` (Cũ: Hút KI) $\rightarrow$ `ConstOption.HUT_KI` (**ID 22**)
* `Option 97` (Cũ: Phản ST) $\rightarrow$ `ConstOption.PHAN_SAT_THUONG` (**ID 25**)
* `Option 105` (Cũ: Vô hình) $\rightarrow$ `ConstOption.VO_HINH` (**ID 59**)
* `Option 106` (Cũ: Không lạnh) $\rightarrow$ `ConstOption.KHONG_LANH` (**ID 56**)
* `Option 116` (Cũ: Kháng TDHS) $\rightarrow$ `ConstOption.KHANG_TDHS` (**ID 94**)
* `Option 162` (Cũ: Cute hồi KI) $\rightarrow$ `ConstOption.CUTE_HOI_HP_KI_PERCENT` (**ID 95**)
* `Option 109` (Cũ: Hôi giảm HP) $\rightarrow$ `ConstOption.HOI_GIAM_HP_PERCENT` (**ID 97**)
* `Option 34, 35, 36` (Cũ: Tinh/Nguyệt/Nhật ấn) $\rightarrow$ `ConstOption.TINH_AN` (**ID 98**), `ConstOption.NGUYET_AN` (**ID 99**), `ConstOption.NHAT_AN` (**ID 100**)

### 2. Danh Sách Các File Cần Chuyển Đổi Trong Source Server:
1. **[RewardService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/RewardService.java)**:
   * Khởi tạo option đồ rơi Boss, vòng quay may mắn, mở hộp quà (`initChiSoItem`, `initBaseOptionClothes`, `initActivationOption`).
2. **[GiftBoxHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/useitem/GiftBoxHandler.java)**:
   * Phần thưởng mở các rương quà, capsule sự kiện (lines 810-820, 844-848, 872-876, 906-908, 936-938).
3. **[TeleportAndRadarHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/useitem/TeleportAndRadarHandler.java)**:
   * Tạo chỉ số cải trang radar dò tìm (lines 103-105, 141-143, 180-182).
4. **[ToriBot.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/ToriBot.java)**:
   * Tạo trang bị thú cưỡi, pet bùa chú (lines 165-179, 214-228, 237-239, 268-274).
5. **[SummonDragon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/shenron/SummonDragon.java)**:
   * Điều ước Rồng thần ban avatar VIP / găng thần (lines 368-369).
6. **[Item.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/item/Item.java)**:
   * Các hàm khởi tạo option mặc định / kiểm tra option (lines 231-280).
7. **[ConsumableHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/useitem/ConsumableHandler.java)**:
   * Dùng bùa, nước phép, cuộn giấy.
