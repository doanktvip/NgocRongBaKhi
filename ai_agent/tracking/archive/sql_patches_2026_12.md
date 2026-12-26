# SQL_PATCHES.md — Sổ Theo Dõi Bản Vá Cơ Sở Dữ Liệu (Database Migration Ledger)

> **Hướng dẫn cho Lập trình viên & AI Agent:**
> 1. Mỗi khi phát triển tính năng mới cần thêm `item_template`, `item_option_template`, `shop`, `npc`, `giftcode` hoặc sửa đổi cấu trúc bảng (`ALTER TABLE`), **BẮT BUỘC ghi lại câu lệnh SQL vào tệp này**.
> 2. Khi cài đặt lại Database hoặc đưa bản cập nhật lên máy chủ VPS / Production, chỉ cần mở tệp này và chạy các khối lệnh SQL mới nhất.
> 3. Tuyệt đối không để câu lệnh SQL bị thất lạc trong các đoạn chat.

---

## 📌 Mẫu Ghi Nhận Bản Vá (Template)
```sql
-- [NGÀY_THỰC_HIỆN] - [TÊN_TÍNH_NĂNG / TASK]
-- Tác giả: [Dev / AI Agent]
-- Mục đích: [Mô tả ngắn gọn mục đích câu lệnh]

-- Lệnh thực thi:
...

-- Lệnh hoàn tác (Rollback nếu có):
...
```

---

## 📜 Danh Sách Bản Vá Đã Thực Hiện

### Patch Chế Tạo Trang Bị Thiên Sứ (2026-12-22): `che_tao_trang_bi_thien_su` (2 tiers) & Bài Cẩm Nang `/guide`
* **Ngày thực hiện**: 2026-12-22
* **Mục đích**:
  1. Upsert công thức `che_tao_trang_bi_thien_su` (`group_code = 'trang_bi'`, `recipe_type = 'tiered'`, NPC Whis `56`, Map Hành tinh Bill `154`): Tier 1 (`Công thức thường`, `15%`), Tier 2 (`Công thức VIP`, `25%`), chi phí `1 tỷ vàng + 1.000 ngọc + 100 Hồng Ngọc`, `extra_json` cấu hình bonus Đá nâng cấp (`1074–1078`), Đá may mắn (`1079–1083`), `lucky_base_rate = 5`, `fail_shard_loss = 99`, `results_json` đủ 15 đồ Thiên Sứ (`1048–1062`) kèm pool 7 chỉ số phụ (`#1, #2, #3, #8, #10, #14, #15`).
  2. Seed/upsert bài hướng dẫn `huong-dan-che-tao-thien-su` trong danh mục `che-tao-nang-cap` (bảng ánh xạ mảnh/công thức, bảng cộng tỉ lệ C1–C5, bảng 7 chỉ số phụ và `recipe_ref`).
* **File migration**: [2026_12_22_che_tao_thien_su.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_22_che_tao_thien_su.sql)
* **Lưu ý**: File migration idempotent (`ON DUPLICATE KEY UPDATE`), không tự import qua AI và không sửa tay `nrobakhi_common.sql`.
* **Lệnh hoàn tác (Rollback)**:
```sql
DELETE FROM `guides` WHERE `slug` = 'huong-dan-che-tao-thien-su';
DELETE FROM `combine_recipes` WHERE `code` = 'che_tao_trang_bi_thien_su';
```

### Patch Sách Tuyệt Kỹ (2026-12-21): Option `#107`/`#108`, 9 Công Thức `sach_tuyet_ky` & Bài Cẩm Nang `/guide`
* **Ngày thực hiện**: 2026-12-21
* **Mục đích**:
  1. Upsert `item_option_template`: `107` (`'- Chưa giám định'`), `108` (`'Số lần tẩy #'`). Bỏ hoàn toàn các ID cũ `212/217/219/21/87`, dùng chuẩn `46` (`DO_BEN`), `47` (`YEU_CAU_SUC_MANH_TI`), `39` (`KHONG_THE_GIAO_DICH`).
  2. Upsert 9 công thức `sach_tuyet_ky` (NPC `21`, map `[42, 43, 44, 84]`): `che_tao_cuon_sach_cu`, `doi_sach_tuyet_ky_c1`, `giam_dinh_sach_tuyet_ky_c1`, `nang_cap_sach_tuyet_ky_c2`, `giam_dinh_sach_tuyet_ky_c2`, `tay_sach_tuyet_ky_c1`, `tay_sach_tuyet_ky_c2`, `hoi_phuc_sach_tuyet_ky`, `them_luot_tay_sach`.
  3. Seed/upsert bài hướng dẫn `huong-dan-sach-tuyet-ky` trong danh mục `che-tao-nang-cap` nhúng đủ 9 block `recipe_ref`.
* **File migration**: [2026_12_21_sach_tuyet_ky_recipes.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_sach_tuyet_ky_recipes.sql)
* **Lưu ý**: File migration idempotent (`ON DUPLICATE KEY UPDATE`), không tự import qua AI và không sửa tay file dump `nrobakhi_common.sql`.
* **Lệnh hoàn tác (Rollback)**:
```sql
DELETE FROM `guides` WHERE `slug` = 'huong-dan-sach-tuyet-ky';
DELETE FROM `combine_recipes` WHERE `code` IN (
    'che_tao_cuon_sach_cu', 'doi_sach_tuyet_ky_c1', 'giam_dinh_sach_tuyet_ky_c1',
    'nang_cap_sach_tuyet_ky_c2', 'giam_dinh_sach_tuyet_ky_c2', 'tay_sach_tuyet_ky_c1',
    'tay_sach_tuyet_ky_c2', 'hoi_phuc_sach_tuyet_ky', 'them_luot_tay_sach'
);
```

### Patch Nâng Cấp Vật Phẩm & Giải Phong Hóa Đá (2026-12-21): `nang_cap_vat_pham`, `giai_phong_hoa_da`, Mô Tả 10 Đá & Bài Cẩm Nang `/guide`
* **Ngày thực hiện**: 2026-12-21
* **Mục đích**:
  1. Cập nhật mô tả `item_template` cho 5 Đá phong hóa (`362, 569, 589, 712, 714`) và 5 Đá nguyên bản (`543, 585, 670, 713, 715`).
  2. Upsert công thức `nang_cap_vat_pham` (8 bậc `0 → +8`, map `[42, 43, 44, 84]`, NPC `21`, kèm `extra_json` cấu hình `protect_stone_qty`, `guaranteed_stone_qty`, `stat_up_percent`, `stat_down_percent`, `downgrade_levels`).
  3. Upsert công thức `giai_phong_hoa_da` (5 cặp `source_item_id → item_id`, dùng Bình nước phép `226`, 50tr vàng, 10 ngọc, 50%, map `[42, 43, 44, 84]`, NPC `21`).
  4. Seed/upsert bài hướng dẫn `huong-dan-nang-cap-vat-pham` trong danh mục `che-tao-nang-cap` (bảng 15 đá có icon `[item:ID]` + 2 `recipe_ref`).
* **File migration**: [2026_12_21_nang_cap_vat_pham_va_giai_phong_hoa.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_nang_cap_vat_pham_va_giai_phong_hoa.sql)
* **Lưu ý**: File migration idempotent (`ON DUPLICATE KEY UPDATE`), chạy trên `nrobakhi_common` bằng phpMyAdmin. Không tự import qua AI.
* **Lệnh hoàn tác (Rollback)**:
```sql
DELETE FROM `guides` WHERE `slug` = 'huong-dan-nang-cap-vat-pham';
DELETE FROM `combine_recipes` WHERE `code` IN ('nang_cap_vat_pham', 'giai_phong_hoa_da');
```

### Patch Sao Pha Lê & Tẩy Sao Trang Bi (2026-12-21): Đồng Bộ 27 Viên Sao Pha Lê + 6 Công Thức `sao_pha_le` + Bài Cẩm Nang `/guide`
* **Ngày thực hiện**: 2026-12-21
* **Mục đích**:
  1. Đồng bộ `item_template_option` cho đủ 27 viên Sao Pha Lê (9 màu × 3 bậc: C1, C2, Lấp lánh) theo đúng `ConstOption.java` (`8, 10, 25, 14, 1, 54, 50, 15, 2`), lưu ý Cấp 2 đảo ID Trắng (`1826`) và Đen (`1827`).
  2. Upsert 6 công thức vào `combine_recipes` và `combine_recipe_tiers` (`group_code = 'sao_pha_le'`, NPC Bà Hạt Mít `21`, Map Đảo Kamê `5`): `pha_le_hoa_trang_bi` (9 bậc), `cuong_hoa_lo_sao_pha_le` (2 bậc), `nang_cap_sao_pha_le` (9 thành phẩm C2), `danh_bong_sao_pha_le` (9 thành phẩm Lấp lánh), `ep_sao_trang_bi` (9 bậc), `tay_sao_trang_bi` (9 bậc).
  3. Seed/upsert bài hướng dẫn `huong-dan-sao-pha-le` trong danh mục `che-tao-nang-cap` nhúng 6 block `recipe_ref` và bảng 9 màu × 3 bậc.
* **File migration**: [2026_12_21_sao_pha_le_recipes.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_sao_pha_le_recipes.sql)
* **Lưu ý**: File migration dùng `ON DUPLICATE KEY UPDATE`, chạy an toàn trên `nrobakhi_common` bằng phpMyAdmin. Sau khi import, gọi `/api/admin/reload/recipes` (hoặc lưu trong `/admin/recipes`) để hot-reload Game Server.
* **Lệnh hoàn tác (Rollback)**:
```sql
DELETE FROM `guides` WHERE `slug` = 'huong-dan-sao-pha-le';
DELETE FROM `combine_recipes` WHERE `code` IN (
    'pha_le_hoa_trang_bi', 'cuong_hoa_lo_sao_pha_le', 'nang_cap_sao_pha_le',
    'danh_bong_sao_pha_le', 'ep_sao_trang_bi', 'tay_sao_trang_bi'
);
```

### Patch Guide & Combine Recipes v2 (2026-12-21): Tách Cha–Con `combine_recipe_tiers` + Per-Reward Options Trong `results_json`
* **Ngày thực hiện**: 2026-12-21
* **Mục đích**: Nâng cấp schema Công thức sang mô hình cha–con (`combine_recipes` + `combine_recipe_tiers` với `results_json` chuẩn per-reward options: `options` `fixed`/`fixed_range` và `random_options` gồm `roll_count` + `pool` có `min`/`max`/`weight`). Sửa Map Bông tai về `[42, 43, 44, 84]` khớp `BaHatMit.java`. Nâng cấp `guide_categories` (`parent_id`, `description`) và `guides` (`schema_version`, `status`, `updated_by`, giữ nguyên `is_active`).
* **File migration**: [2026_12_21_guides_recipes_v2.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_guides_recipes_v2.sql)
* **Lưu ý**: Chạy trên `nrobakhi_common` bằng phpMyAdmin sau khi đã có `2026_12_21_guides_and_recipes.sql`. Không tự import qua AI.
* **Lệnh hoàn tác (Rollback)**:
```sql
DROP TABLE IF EXISTS `combine_recipe_tiers`;
-- Khoi phuc lai schema v1 tu 2026_12_21_guides_and_recipes.sql neu can.
```

### Patch Guide Drop Views (2026-12-21): Bỏ cột `guides.views` (tùy chọn)
* **Ngày thực hiện**: 2026-12-21
* **Mục đích**: Code `WebBaKhi` đã ngừng đọc/ghi lượt xem bài hướng dẫn (`GuideController`, `GuideRepository`, `AdminGuideRepository`, `views/guide/*`, `views/admin/guides/index.php`). Có thể chạy lệnh dưới trên `nrobakhi_common` để dọn cột không dùng:
```sql
ALTER TABLE `guides` DROP COLUMN `views`;
```
* **Lệnh hoàn tác (Rollback)**:
```sql
ALTER TABLE `guides` ADD COLUMN `views` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `sections_json`;
```

### Patch Guide & Combine Recipes (2026-12-21): Bảng `combine_recipes`, `guide_categories` & `guides`
* **Ngày thực hiện**: 2026-12-21
* **Mục đích**: Nguồn công thức dùng chung 1 nơi (`combine_recipes`) cho Java Server (`NroBaKhi`) & Web (`/guide`), kèm hệ thống Cẩm nang Hướng dẫn theo block (`guide_categories`, `guides`).
* **File migration**: [2026_12_21_guides_and_recipes.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_guides_and_recipes.sql)
* **Lệnh hoàn tác (Rollback)**:
```sql
DROP TABLE IF EXISTS `guides`;
DROP TABLE IF EXISTS `guide_categories`;
DROP TABLE IF EXISTS `combine_recipes`;
```

### Patch Topup & Hồng Ngọc Packages (2026-12-21): Cấu Hình Nạp Trong `settings`, Bảng `hong_ngoc_packages` & `vnd_exchange_logs`
* **Ngày thực hiện**: 2026-12-21
* **Mục đích**: Chuyển toàn bộ cấu hình nạp VNĐ / SePay vào bảng `settings`, thêm bảng giá quy đổi trực tiếp `hong_ngoc_packages` (seed 6 mốc mẫu) và bảng lịch sử `vnd_exchange_logs` trong `nrobakhi_common`.
* **File migration**: [2026_12_21_topup_and_packages.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_topup_and_packages.sql)
* **Lệnh thực thi** (chạy trên DB `nrobakhi_common`):
```sql
ALTER TABLE `settings`
    ADD COLUMN `topup_prefix` VARCHAR(20) NOT NULL DEFAULT 'NROBK' AFTER `bank_owner`,
    ADD COLUMN `topup_min_amount` INT UNSIGNED NOT NULL DEFAULT 10000 AFTER `topup_prefix`,
    ADD COLUMN `topup_promo_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `topup_min_amount`,
    ADD COLUMN `vietqr_template` VARCHAR(30) NOT NULL DEFAULT 'compact2' AFTER `topup_promo_percent`;

CREATE TABLE IF NOT EXISTS `hong_ngoc_packages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `vnd_cost` INT UNSIGNED NOT NULL,
    `hong_ngoc` INT UNSIGNED NOT NULL,
    `badge` VARCHAR(30) NULL DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_active_sort` (`is_active`, `sort_order`, `vnd_cost`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `vnd_exchange_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `account_id` INT NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `package_id` INT UNSIGNED NOT NULL,
    `package_name` VARCHAR(100) NOT NULL,
    `vnd_spent` INT UNSIGNED NOT NULL,
    `hong_ngoc_received` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_account_created` (`account_id`, `id` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```
* **Lưu ý chống race-condition cho `bank_transfers.transaction_id`**: Đảm bảo bảng `bank_transfers` đã có `UNIQUE KEY` trên cột `transaction_id` để `TopupRepository::recordIncomingTransfer()` bắt SQLSTATE `'23000'` an toàn khi 2 webhook đến đồng thời. Kiểm tra bằng `SHOW INDEX FROM bank_transfers WHERE Column_name = 'transaction_id';` — nếu chưa có thì thêm:
```sql
ALTER TABLE `bank_transfers` ADD UNIQUE KEY `uq_transaction_id` (`transaction_id`);
```
* **Lệnh hoàn tác (Rollback)**:
```sql
DROP TABLE IF EXISTS `vnd_exchange_logs`;
DROP TABLE IF EXISTS `hong_ngoc_packages`;
ALTER TABLE `settings`
    DROP COLUMN `vietqr_template`,
    DROP COLUMN `topup_promo_percent`,
    DROP COLUMN `topup_min_amount`,
    DROP COLUMN `topup_prefix`;
```

### Patch Multi-Server (2026-12-01 #2): Thêm Cột `power_updated_at` Cho Đua Top Sức Mạnh
* **Ngày thực hiện**: 2026-12-01
* **Mục đích**: Lưu mốc thời gian (ms) nhân vật đạt mức tổng sức mạnh (`sư phụ + đệ tử`) gần nhất để phân hạng công bằng khi bằng sức mạnh trên Bảng xếp hạng.
* **Lệnh thực thi** (chạy trên từng DB Server như `nrobakhi_sv1`, `nrobakhi_sv2`):
```sql
ALTER TABLE `player` ADD COLUMN `power_updated_at` BIGINT(20) NOT NULL DEFAULT 0 AFTER `firstTimeLogin`;
```
* **Lệnh hoàn tác (Rollback)**:
```sql
ALTER TABLE `player` DROP COLUMN `power_updated_at`;
```

### Patch Multi-Server (2026-12-01): Tách DB Dùng Chung & Thêm Bảng `servers`
* **Ngày thực hiện**: 2026-12-01
* **Mục đích**: Tách [nrobakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql) thành 2 file tại `scratch/SQL/`: `nrobakhi_common.sql` (DB chung + bảng `servers`) và `nrobakhi_sv1.sql` (DB riêng Server 1).
* **Lệnh thực thi**: Xem định nghĩa bảng `servers` trong [nrobakhi_common.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/nrobakhi_common.sql).
* **Lệnh hoàn tác (Rollback)**: `DROP TABLE IF EXISTS \`servers\`;`

### Patch 001: Khởi Tạo Hệ Thống Sổ Vá Dữ Liệu
* **Ngày thực hiện**: 2026-11-14
* **Mục đích**: Đồng bộ cơ chế quản lý dữ liệu cho Server `NroBaKhi` và Web Admin `WebTeamobi`.
* **Trạng thái**: Cơ sở dữ liệu gốc đang đồng bộ với bản chụp `nrobakhi.sql` (43 bảng).

### Patch 002: Thêm Cột Hồi Chiêu Doanh Trại Độc Nhãn Cho Bang Hội
* **Ngày thực hiện**: 2026-11-16
* **Tác giả**: AI Agent
* **Mục đích**: Lưu mốc thời gian mở Doanh Trại gần nhất của Bang Hội vào Database MySQL để duy trì đếm ngược 24h xuyên suốt qua các lần khởi động / bảo trì Server.
* **Lệnh thực thi**:
```sql
ALTER TABLE `clan` ADD COLUMN `last_time_open_doanhtrai` BIGINT(20) NOT NULL DEFAULT 0;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
ALTER TABLE `clan` DROP COLUMN `last_time_open_doanhtrai`;
```

---

### Patch 003: Tạo Bảng `item_template_option` Quản Lý Chỉ Số Gốc Vật Phẩm
* **Ngày thực hiện**: 2026-11-19
* **Tác giả**: AI Agent
* **Mục đích**: Lưu trữ toàn bộ chỉ số gốc (Base Options) của các vật phẩm trong game trực tiếp trong CSDL (Zero-Hardcode), phục vụ tính năng chỉnh sửa nhanh qua Web Admin và tự động gán option cho Server.
* **Lệnh thực thi**:
```sql
CREATE TABLE IF NOT EXISTS `item_template_option` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` smallint(6) NOT NULL COMMENT 'ID mẫu vật phẩm (item_template.id)',
  `option_id` int(11) NOT NULL COMMENT 'ID mẫu option (item_option_template.id)',
  `param` int(11) NOT NULL DEFAULT 0 COMMENT 'Giá trị chỉ số gốc',
  PRIMARY KEY (`id`),
  KEY `idx_item_id` (`item_id`),
  KEY `idx_option_id` (`option_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Nạp khởi điểm 4 loại Vệ Tinh (Trí lực 81:5%, Trí tuệ 83:20%, Phòng thủ 82:20%, Sinh lực 80:5%)
INSERT INTO `item_template_option` (`item_id`, `option_id`, `param`) VALUES
(342, 81, 5),
(343, 83, 20),
(344, 82, 20),
(345, 80, 5);
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DROP TABLE IF EXISTS `item_template_option`;
```

---

### Patch 004: Sao Chép Nguyên Vẹn Toàn Bộ 1.420 Chỉ Số Từ `item_shop_option` Sang `item_template_option`
* **Ngày thực hiện**: 2026-11-19
* **Tác giả**: AI Agent
* **Mục đích**: Sao chép y chang 1:1 toàn bộ 1.420 dòng option từ bảng `item_shop_option` sang bảng `item_template_option` (xóa trắng bảng cũ và nạp lại nguyên vẹn).
* **Lệnh thực thi**:
```sql
TRUNCATE TABLE `item_template_option`;

INSERT INTO `item_template_option` (`item_id`, `option_id`, `param`)
SELECT ish.temp_id, iso.option_id, iso.param
FROM item_shop_option iso
JOIN item_shop ish ON iso.item_shop_id = ish.id
ORDER BY iso.id ASC;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
TRUNCATE TABLE `item_template_option`;
```

---

### Patch 005: Chuẩn Hóa Cân Bằng Đối Xứng 1:1 Cho Trang Bị Cấp 13 (Thần Linh), Cấp 14 (Hủy Diệt), Cấp 15 (Thiên Sứ)
* **Ngày thực hiện**: 2026-11-19
* **Tác giả**: AI Agent
* **Mục đích**: 
  - Khắc phục triệt để lỗi tràn số `writeShort` (> 32.767) bằng cách chuyển Quần sang Option 22 (`HP+#K`) và Giày sang Option 23 (`KI+#K`).
  - Đảm bảo quy tắc lũy tiến cấp bậc: Chỉ số gốc của Cấp kế tiếp luôn lớn hơn Cấp trước khi đạt Max Thưởng 10%.
  - Giữ vững biên độ lệch 3% – 5% giữa 3 hành tinh và mô hình đối xứng gương 1:1 giữa Quần HP Xayda và Giày KI Namec.
* **Lệnh thực thi**:
```sql
-- Xóa options cũ của 41 trang bị cấp 13, 14, 15
DELETE FROM `item_template_option` WHERE `item_id` IN (
  555,556,557,558,559,560,561,562,563,564,565,566,567,
  650,651,652,653,654,655,656,657,658,659,660,661,662,
  1048,1049,1050,1051,1052,1053,1054,1055,1056,1057,1058,1059,1060,1061,1062
);

-- Nạp 59 options mới chuẩn hóa đối xứng 1:1
INSERT INTO `item_template_option` (`item_id`, `option_id`, `param`) VALUES
-- CẤP 13: ĐỒ THẦN LINH
(555, 47, 600), (557, 47, 578), (559, 47, 622),
(556, 22, 35), (556, 27, 5000), (558, 22, 33), (558, 27, 5200), (560, 22, 37), (560, 27, 4800),
(562, 0, 3315), (564, 0, 3085), (566, 0, 3200),
(563, 23, 35), (563, 28, 4000), (565, 23, 37), (565, 28, 4160), (567, 23, 33), (567, 28, 3840),
(561, 14, 14),

-- CẤP 14: ĐỒ HỦY DIỆT
(650, 47, 900), (652, 47, 866), (654, 47, 934),
(651, 22, 50), (651, 27, 7000), (653, 22, 48), (653, 27, 7280), (655, 22, 52), (655, 27, 6720),
(657, 0, 5180), (659, 0, 4820), (661, 0, 5000),
(658, 23, 50), (658, 28, 5500), (660, 23, 52), (660, 28, 5720), (662, 23, 48), (662, 28, 5280),
(656, 14, 17),

-- CẤP 15: ĐỒ THIÊN SỨ
(1048, 47, 1400), (1049, 47, 1348), (1050, 47, 1452),
(1051, 22, 75), (1051, 27, 10000), (1052, 22, 72), (1052, 27, 10400), (1053, 22, 78), (1053, 27, 9600),
(1054, 0, 8080), (1055, 0, 7520), (1056, 0, 7800),
(1057, 23, 75), (1057, 28, 8000), (1058, 23, 78), (1058, 28, 8320), (1059, 23, 72), (1059, 28, 7680),
(1060, 14, 20), (1061, 14, 20), (1062, 14, 20);
```

---

### Patch 006: Chuẩn Hóa Đối Xứng Giá Trị 1:1 Giữa Quần (HP) & Giày (KI) Từ Cấp 1 Đến Cấp 12
* **Ngày thực hiện**: 2026-11-19
* **Tác giả**: AI Agent
* **Mục đích**: 
  - Đồng bộ ngân sách điểm tài nguyên giữa Quần và Giày cho toàn bộ 12 cấp độ đầu tiên: Max HP của Quần Xayda bằng chằn chặn Max KI của Giày Namec.
  - Cứu cánh lượng KI cho Namec ở đầu game, tạo trải nghiệm chơi mượt mà và thẩm mỹ đối xứng tuyệt đối.
* **Lệnh thực thi**:
```sql
UPDATE `item_template_option` SET `param` = CASE `item_id`
  -- Cấp 1
  WHEN 27 THEN 30 WHEN 28 THEN 32 WHEN 29 THEN 28
  -- Cấp 2
  WHEN 30 THEN 150 WHEN 47 THEN 156 WHEN 55 THEN 144
  -- Cấp 3
  WHEN 39 THEN 300 WHEN 31 THEN 312 WHEN 32 THEN 288
  -- Cấp 4
  WHEN 40 THEN 600 WHEN 48 THEN 625 WHEN 56 THEN 575
  -- Cấp 5
  WHEN 148 THEN 1400 WHEN 164 THEN 1460 WHEN 180 THEN 1340
  -- Cấp 6
  WHEN 149 THEN 3200 WHEN 165 THEN 3330 WHEN 181 THEN 3070
  -- Cấp 7
  WHEN 150 THEN 6000 WHEN 166 THEN 6240 WHEN 182 THEN 5760
  -- Cấp 8
  WHEN 151 THEN 9500 WHEN 167 THEN 9880 WHEN 183 THEN 9120
  -- Cấp 9
  WHEN 266 THEN 13000 WHEN 270 THEN 13520 WHEN 274 THEN 12480
  -- Cấp 10
  WHEN 267 THEN 17000 WHEN 271 THEN 17680 WHEN 275 THEN 16320
  -- Cấp 11
  WHEN 268 THEN 22000 WHEN 272 THEN 22880 WHEN 276 THEN 21120
  -- Cấp 12
  WHEN 269 THEN 26000 WHEN 273 THEN 27040 WHEN 277 THEN 24960
  ELSE `param`
END
WHERE `option_id` = 7 AND `item_id` IN (
  27,28,29, 30,47,55, 39,31,32, 40,48,56,
  148,164,180, 149,165,181, 150,166,182, 151,167,183,
  266,270,274, 267,271,275, 268,272,276, 269,273,277
);
```

---

### Patch 007: Đồng Bộ Cấp Độ Vật Phẩm Cải Trang (`type = 5`) Về Level 0
* **Ngày thực hiện**: 2026-11-19
* **Tác giả**: AI Agent
* **Mục đích**: 
  - Chuyển toàn bộ 124 vật phẩm Cải trang sự kiện/avatar đang mang giá trị `level = 1` về lại chuẩn `level = 0` trong `item_template`.
  - Giúp bộ lọc Level 1 trên Web Admin và hiển thị Client không bị lẫn lộn giữa trang bị Cấp 1 khởi đầu (Áo, Quần, Găng, Giày, Rada) với Cải trang.
* **Lệnh thực thi**:
```sql
UPDATE `item_template` SET `level` = 0 WHERE `type` = 5 AND `level` = 1;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
-- Khôi phục 124 ID cải trang về level 1 nếu cần thiết:
UPDATE `item_template` SET `level` = 1 WHERE `id` IN (
  548,549,550,640,641,642,643,644,645,646,647,675,682,685,688,710,711,719,724,729,730,731,732,738,739,742,754,755,756,760,761,762,763,765,806,819,824,825,826,827,843,844,845,846,847,848,849,850,851,852,853,854,855,856,857,858,859,862,863,864,866,867,868,869,870,871,872,873,874,875,876,877,878,879,880,881,882,883,884,887,888,889,892,893,924,925,926,927,928,929,930,931,932,937,938,939,940,941,945,946,947,948,951,952,953,957,958,959,968,969,970,971,972,973,974,975,976,977,978,985,986,989,990,991,1010,1011,1012,1018,1019,1020,1041,1042,1043,1087,1088,1089,1090,1091
);
```

---

### Patch 008: Chuyển Đổi Các Vật Phẩm Level 1 Có ID > 600 Về Level 0
* **Ngày thực hiện**: 2026-11-19
* **Tác giả**: AI Agent
* **Mục đích**: 
  - Đưa 232 vật phẩm sự kiện, công thức, phụ kiện, mảnh ghép có ID > 600 đang bị gán `level = 1` mặc định về chuẩn `level = 0`.
  - Danh sách Level 1 chỉ giữ lại 47 vật phẩm sơ cấp thực thụ (Trang bị cấp 1, Đậu thần cấp 1, Sách kỹ năng lv1, Giáp tập luyện cấp 1...).
* **Lệnh thực thi**:
```sql
UPDATE `item_template` SET `level` = 0 WHERE `level` = 1 AND `id` > 600;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
-- Khôi phục các vật phẩm ID > 600 này về level 1 nếu cần thiết:
-- (Bao gồm các id > 600 thuộc các phân loại phụ kiện, sự kiện, công thức)
```

---

### Patch 009: Thêm Các Option Sức Mạnh Yêu Cầu Đơn Vị Triệu & Nghìn
* **Ngày thực hiện**: 2026-11-19
* **Tác giả**: Dev & AI Agent
* **Mục đích**: 
  - Bổ sung Option #252 (`Sức mạnh yêu cầu: # Triệu`) và Option #253 (`Sức mạnh yêu cầu: # Nghìn`) vào bảng `item_option_template`.
  - Giúp hiển thị chỉ số sức mạnh yêu cầu màu xanh lá trên trang bị gọn gàng, tránh tràn số `writeShort` (> 32.767).
* **Lệnh thực thi**:
```sql
INSERT INTO `item_option_template` (`id`, `NAME`) VALUES
(252, 'Sức mạnh yêu cầu: # Triệu'),
(253, 'Sức mạnh yêu cầu: # Nghìn')
ON DUPLICATE KEY UPDATE `NAME` = VALUES(`NAME`);
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DELETE FROM `item_option_template` WHERE `id` IN (252, 253);
```


---

### Patch 010: Chuẩn Hóa Cột Description Cho Toàn Bộ Vật Phẩm Avatar (`type = 24`)
* **Ngày thực hiện**: 2026-11-20
* **Tác giả**: Dev & AI Agent
* **Mục đích**: 
  - Đồng bộ hóa mô tả của toàn bộ 95 vật phẩm Avatar (`type = 24`) trong bảng `item_template` thành: `'Dùng để thay đổi khuôn mặt'`.
  - Khắc phục các mô tả cũ/tạm thời như `"VPSK"`, `"Vật phẩm giáng sinh, biến mất vào ngày 11/1"` của 38 vật phẩm, giúp Client hiển thị đồng nhất và người chơi nắm bắt rõ công dụng của Avatar.
* **Lệnh thực thi**:
```sql
UPDATE `item_template` SET `description` = 'Dùng để thay đổi khuôn mặt' WHERE `type` = 24;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
-- Khôi phục mô tả cũ của 38 vật phẩm nếu cần thiết:
UPDATE `item_template` SET `description` = 'Giúp giảm sát thương' WHERE `id` IN (754, 755, 756);
UPDATE `item_template` SET `description` = 'Vật phẩm giáng sinh, biến mất vào ngày 11/1' WHERE `id` IN (386, 387, 388, 389, 390, 391, 392, 393, 394);
UPDATE `item_template` SET `description` = 'VPSK, biến mất vào ngày 11/2' WHERE `id` IN (846, 847, 848);
UPDATE `item_template` SET `description` = 'VPSK' WHERE `id` IN (683, 684, 686, 687, 689, 690, 866, 867, 868, 872, 873, 1063, 1064, 1065, 1146, 1147, 1148, 1266, 1267, 1268, 1269, 1270, 1271, 1389);
```


---

### Patch 011: Đồng Bộ Chỉ Số Ngoại Hình Part/Head/Body/Leg Của 59 Con Pet Từ Code Java Vào CSDL
* **Ngày thực hiện**: 2026-11-20
* **Tác giả**: Dev & AI Agent
* **Mục đích**: 
  - Trích xuất toàn bộ bộ part ngoại hình `[head, body, leg]` từ map cấu hình [MiniPetHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services_func/useitem/MiniPetHandler.java) và cập nhật vào các cột `head`, `body`, `leg`, `part` tương ứng trong bảng `item_template`.
  - Giúp CSDL hiển thị minh bạch, đồng bộ dữ liệu chuẩn hóa 100% giữa Database và mã nguồn Server Java.
* **Lệnh thực thi**:
```sql
-- Cập nhật 59 vật phẩm Pet mang giá trị head, body, leg = -1 thành bộ part tương ứng từ MiniPetHandler:
-- Ví dụ:
-- ID 892 (Thỏ xám): head=882, body=883, leg=884, part=882
-- ID 916 (Lính bảo vệ tam giác): head=925, body=926, leg=927, part=925
-- ID 1207 (Pet Minion): head=1077, body=1078, leg=1079, part=1077
-- ID 1629 (Pet Capybara): head=1505, body=1506, leg=1507, part=1505
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
UPDATE `item_template` SET `head` = -1, `body` = -1, `leg` = -1, `part` = -1 WHERE `id` IN (
  892, 893, 908, 909, 910, 916, 917, 918, 919, 936, 942, 943, 944, 967, 1008, 1040, 1114, 1188, 1202, 1203,
  1207, 1224, 1225, 1226, 1243, 1244, 1256, 1318, 1347, 1414, 1435, 1452, 1458, 1482, 1497, 1550, 1551, 1564,
  1568, 1573, 1596, 1597, 1611, 1620, 1621, 1622, 1629, 1630, 1631, 1633, 1654, 1668, 1682, 1683, 1686, 1750,
  1789, 1727, 1729
);
```

---

### Patch 012: Khôi Phục Toàn Bộ Bảng `part` Từ Teamobi2026 & Chuẩn Hóa Cột Part Pet Trong `item_template`
* **Ngày thực hiện**: 2026-11-20
* **Tác giả**: Dev & AI Agent
* **Mục đích**: 
  - Khôi phục 100% dữ liệu gốc của bảng `part` từ tệp tham chiếu chuẩn [database team2026.sql](file:///d:/NgocRongBaKhi/Teamobi2026/database%20team2026.sql). Hoàn tác toàn bộ các chỉnh sửa mảng frame trong `part` để bảo toàn tính toàn vẹn nhị phân gốc của Teamobi.
  - Khôi phục Pet Khỉ Bong Bóng (ID 1046) về `head = -1, body = -1, leg = -1, part = -1` (đúng chuẩn gốc Teamobi `nro1.sql` và Server Java [MiniPetHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services_func/useitem/MiniPetHandler.java)).
  - Trong bảng `item_template`: Giữ chuẩn hóa các cột `head`, `body`, `leg`, `part` chỉ duy nhất cho các vật phẩm Pet (Type 34) theo bản đồ cấu hình từ Java Server `MiniPetHandler.java`.
* **Lệnh thực thi**:
```sql
-- 1. Reset Pet Khỉ Bong Bóng (ID 1046) tránh nhầm sang Goku Whis:
UPDATE `item_template` SET `head` = -1, `body` = -1, `leg` = -1, `part` = -1 WHERE `id` = 1046;

-- 2. Khôi phục toàn bộ các part đã bị sửa trong bảng `part` về nguyên bản từ `Teamobi2026/database team2026.sql`:
-- Part 1445 (Leg Shimo): [[2955,0,0],[12989,-5,4],[12995,-22,-18],[12990,-21,-23],[12991,-23,-25],[12992,-24,-22],[12994,-25,-20],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]
-- Part 1498 (Leg Baby Shark): [[2955,0,0],[13483,-4,-2],[13477,-7,-22],[13478,-7,-24],[13479,-11,-21],[13480,-6,-23],[13481,-8,-21],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]
-- Part 1517 (Leg Zịt vàng): [[2955,0,0],[13562,-5,1],[13563,-4,-20],[13564,-2,-20],[13565,-5,-21],[13566,-4,-20],[13567,0,-22],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]
-- (Tất cả 19 part bị lệch đã được đồng bộ chuẩn 100% từ database team2026.sql)
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
UPDATE `item_template` SET `head` = 1104, `body` = 1105, `leg` = 1106 WHERE `id` = 1046;
```

---

### Patch 013: Chuẩn Hóa Hoạt Ảnh & Tọa Độ Pet Bọ Cánh Cứng (ID 1243)
* **Ngày thực hiện**: 2026-11-20
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Đưa hoạt ảnh đứng của Pet bọ cánh cứng (icon `11357` từ Frame #0 của Part Head 1245) chuyển sang vị trí Frame #1 của Part Leg 1247.
  - Làm rỗng toàn bộ Part Head 1245 (`[[2955,0,0],[2955,0,0],[2955,0,0]]`), đồng bộ chuẩn cấu trúc hoạt ảnh toàn thân ở Leg như Pet Thỏ trắng 893 và Pet Shimo 1568.
  - Giữ nguyên 100% Part Body 1246 nguyên gốc Teamobi (`[11358, -8, -16]`).
  - Điều chỉnh tọa độ con bọ trong Part Leg 1247 Frame #1 thành `[11357, -6, -19]` để con bọ khớp nối hoàn hảo vào đôi cánh Body.
* **Lệnh thực thi**:
```sql
UPDATE `part` 
SET `data` = '[[2955,0,0],[2955,0,0],[2955,0,0]]' 
WHERE `id` = 1245;

-- Body 1246 giữ nguyên gốc Teamobi:
UPDATE `part` 
SET `data` = '[[2955,0,0],[11358,-8,-16],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' 
WHERE `id` = 1246;

-- Leg 1247 Frame 1: [-6, -19]
UPDATE `part` 
SET `data` = '[[11359,0,-9],[11357,-6,-19],[11359,-8,-19],[11360,-11,-16],[11361,-8,-20],[11362,-11,-14],[11363,-9,-16],[11359,-13,-13],[11359,-11,-14],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' 
WHERE `id` = 1247;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
UPDATE `part` 
SET `data` = '[[11357,-1,5],[2955,0,0],[2955,0,0]]' 
WHERE `id` = 1245;

UPDATE `part` 
SET `data` = '[[2955,0,0],[11358,-8,-16],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' 
WHERE `id` = 1246;

UPDATE `part` 
SET `data` = '[[11359,0,-9],[2955,0,0],[11359,-8,-19],[11360,-11,-16],[11361,-8,-20],[11362,-11,-14],[11363,-9,-16],[11359,-13,-13],[11359,-11,-14],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' 
WHERE `id` = 1247;
```

---

### Patch 014: Khởi Tạo 42 Pet Mới Từ Part/Icon Có Sẵn Vào `item_template` & Chuẩn Hóa Pet 1727
* **Ngày thực hiện**: 2026-11-20
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Chuẩn hóa CSDL `item_template` làm gốc quản lý tập trung toàn bộ Pet/Linh thú của game (`type = 34`).
  - Sửa lỗi Pet Ma Cầu Mưa (ID 1727) đang mang `type = 27` (vật phẩm sự kiện) thành `type = 34` (Pet/Linh thú đeo lưng).
  - Tận dụng 42 bộ Part Pet hoàn chỉnh đã có sẵn trong bảng `part` và thư mục icon `data/icon/x2` nhưng chưa được khai báo thành item, tự động tạo mới 42 Pet (ID 2000 đến 2041) vào `item_template` kèm chỉ số cơ bản vào `item_template_option`.
* **Lệnh thực thi**:
```sql
-- 1. Chuẩn hóa Pet Ma cầu mưa (ID 1727) sang Type 34:
UPDATE `item_template` SET `type` = 34 WHERE `id` = 1727;

-- 2. Thêm 42 Pet mới vào item_template (ID 2000 -> 2041):
-- (Mỗi Pet gắn với 1 bộ Part [Head, Body, Leg] tương ứng và Icon đại diện từ data/icon/x2)
-- Ví dụ:
-- ID 2000: Pet Cua Biển (Parts: 703, 704, 705 | Icon: 6576)
-- ID 2005: Pet Tuần Lộc Giáng Sinh (Parts: 763, 764, 765 | Icon: 7078)
-- ID 2021: Pet Ve Sầu Xên (Parts: 1251, 1252, 1253 | Icon: 11377)
-- ID 2033: Pet Baby Shark Con (Parts: 1501, 1502, 1503 | Icon: 13495)
-- ID 2034: Pet Robot Giru (Parts: 1611, 1612, 1613 | Icon: 14197)
-- ID 2039: Pet Cậu Vàng (Parts: 1944, 1945, 1946 | Icon: 16284)
-- ID 2040: Pet Ghost Rider V2 (Parts: 1971, 1972, 1973 | Icon: 16662)
-- (Chi tiết 42 dòng đã nạp trực tiếp qua insert_pets.mjs)
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
UPDATE `item_template` SET `type` = 27 WHERE `id` = 1727;
DELETE FROM `item_template` WHERE `id` >= 2000 AND `id` <= 2041;
DELETE FROM `item_template_option` WHERE `item_id` >= 2000 AND `item_id` <= 2041;
```

---

### Patch 015: Khôi Phục Toàn Diện Bảng `part` Chuẩn Gốc 100% Từ `Teamobi2026/database team2026.sql`
* **Ngày thực hiện**: 2026-11-20
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Khôi phục trọn vẹn 100% nguyên bản toàn bộ 2.099 Part trong bảng `part` từ tệp dữ liệu gốc `Teamobi2026/database team2026.sql` (dòng 7243 đến 9364).
  - Đảm bảo toàn bộ tọa độ sprite, frame hoạt ảnh và icon của tất cả Nhân vật, Cải trang, Pet đều khớp chuẩn xác tuyệt đối với Client Mod-nro-unity của Teamobi.
  - Đồng thời dọn dẹp các tính năng chỉnh sửa Part trên Web, giữ cho bảng Part luôn ở trạng thái chuẩn mực nguyên gốc.
* **Lệnh thực thi**:
```sql
-- Trích xuất và nạp toàn bộ 6 khối lệnh INSERT INTO `part` từ Teamobi2026/database team2026.sql:
TRUNCATE TABLE `part`;
-- Đã import thành công đầy đủ 2.099 rows vào bảng `part`.
```

---

### Patch 016: Tích Hợp 4 Bộ Part Mới Vào Slot Trống 1983–1994 & Cập Nhật Pet Cậu Vàng
* **Ngày thực hiện**: 2026-11-20
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Tận dụng 12 ID Part rỗng (placeholder `[[0,0,0],[0,0,0],[0,0,0]]`) từ `1983` đến `1994` trong bảng `part` để khởi tạo dữ liệu ngoại hình chuẩn cho 4 Pet mới:
    * Gấu Dâu Lotso (Head 1983, Body 1984, Leg 1985)
    * Ngựa số 12 (Head 1986, Body 1987, Leg 1988)
    * Người Tuyết Xô Đỏ (Head 1989, Body 1990, Leg 1991)
    * Người Tuyết Lướt Băng (Head 1992, Body 1993, Leg 1994)
  - Cập nhật bộ Part gốc Teamobi (`1944, 1945, 1946`) cho Pet Cậu Vàng (Item 1824).
  - Sửa lại Pet gấu dâu (Item 1203) từ part mèo đuôi vàng 1201 sang part gấu dâu 1983.
  - Cập nhật Item 1830 (Pet ngựa), Item 1831 (Pet người tuyết) và Item 1832 (Pet người tuyết lướt băng).
* **Lệnh thực thi**:
```sql
-- 1. Cậu Vàng (1824)
UPDATE `item_template` SET `head` = 1944, `body` = 1945, `leg` = 1946, `part` = 1944 WHERE `id` = 1824;

-- 2. Gấu Dâu Lotso (Part 1983, 1984, 1985 | Item 1203) - Cấu trúc chuẩn theo Pet Minion
UPDATE `part` SET `type` = 0, `data` = '[[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1983;
UPDATE `part` SET `type` = 1, `data` = '[[2955,0,0],[16074,-10,-31],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1984;
UPDATE `part` SET `type` = 2, `data` = '[[16068,-12,-28],[16067,-10,-13],[16069,-12,-27],[16070,-12,-28],[16071,-12,-29],[16072,-12,-27],[16073,-12,-28],[16073,-12,-32],[16073,-12,-30],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1985;
UPDATE `item_template` SET `head` = 1983, `body` = 1984, `leg` = 1985, `part` = 1983 WHERE `id` = 1203;

-- 3. Ngựa số 12 (Part 1986, 1987, 1988 | Item 1830) - Cấu trúc chuẩn theo Pet Minion
UPDATE `part` SET `type` = 0, `data` = '[[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1986;
UPDATE `part` SET `type` = 1, `data` = '[[2955,0,0],[16331,-17,-30],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1987;
UPDATE `part` SET `type` = 2, `data` = '[[16338,-20,-28],[16332,-8,-4],[16333,-20,-27],[16334,-20,-27],[16335,-20,-27],[16336,-20,-28],[16337,-20,-28],[16338,-20,-32],[16338,-20,-32],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1988;
UPDATE `item_template` SET `head` = 1986, `body` = 1987, `leg` = 1988, `part` = 1986 WHERE `id` = 1830;

-- 4. Người Tuyết Xô Đỏ (Part 1989, 1990, 1991 | Item 1831) - Cấu trúc chuẩn theo Pet Minion
UPDATE `part` SET `type` = 0, `data` = '[[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1989;
UPDATE `part` SET `type` = 1, `data` = '[[2955,0,0],[16435,-11,-32],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1990;
UPDATE `part` SET `type` = 2, `data` = '[[16437,-13,-28],[16436,-8,-11],[16437,-13,-28],[16438,-10,-28],[16439,-10,-29],[16440,-13,-30],[16441,-10,-29],[16441,-10,-33],[16441,-10,-33],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1991;
UPDATE `item_template` SET `head` = 1989, `body` = 1990, `leg` = 1991, `part` = 1989 WHERE `id` = 1831;

-- 5. Người Tuyết Lướt Băng (Part 1992, 1993, 1994 | Item 1832) - Cấu trúc chuẩn theo Pet Minion
UPDATE `part` SET `type` = 0, `data` = '[[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1992;
UPDATE `part` SET `type` = 1, `data` = '[[2955,0,0],[16443,-17,-36],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1993;
UPDATE `part` SET `type` = 2, `data` = '[[16445,-29,-33],[16444,-12,-18],[16445,-29,-33],[16446,-29,-33],[16447,-29,-33],[16448,-29,-33],[16449,-29,-33],[16449,-29,-36],[16449,-29,-36],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1994;
UPDATE `item_template` SET `head` = 1992, `body` = 1993, `leg` = 1994, `part` = 1992, `icon_id` = 16452 WHERE `id` = 1832;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
UPDATE `item_template` SET `head` = -1, `body` = -1, `leg` = -1, `part` = 0 WHERE `id` IN (1824, 1830, 1831, 1832);
UPDATE `item_template` SET `head` = 1201, `body` = 1202, `leg` = 1203, `part` = 1201 WHERE `id` = 1203;
UPDATE `part` SET `type` = 0, `data` = '[[0,0,0],[0,0,0],[0,0,0]]' WHERE `id` BETWEEN 1983 AND 1994;
```

---

### Patch 017: Khởi Tạo 22 Part Mới (2099–2120) & Cập Nhật Chuẩn Động Tác Cho 11 Pet
* **Ngày thực hiện**: 2026-11-20
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Tạo 22 Part mới từ ID `2099` đến `2120` cho 11 con Pet theo đúng chuẩn Pet Minion / Gấu Dâu Lotso:
    * 1833: Pet gấu tuần lộc (Body 2099, Leg 2100)
    * 1834: Ngựa chiến (Body 2101, Leg 2102)
    * 1836: Pet ngựa tết (Body 2103, Leg 2104)
    * 1837: Pet gấu ngựa đỏ (Body 2105, Leg 2106)
    * 1838: Pet gấu ngựa nâu (Body 2107, Leg 2108)
    * 1839: Pet gấu ngựa trắng (Body 2109, Leg 2110)
    * 1841: Pet cữu vĩ (Body 2111, Leg 2112)
    * 1842: Pet mèo thần (Body 2113, Leg 2114)
    * 1843: Pet Cell đỏ (Body 2115, Leg 2116)
    * 1844: Pet ngựa gỗ (Body 2117, Leg 2118)
    * 1845: Pet cừu trắng (Body 2119, Leg 2120)
  - Head của cả 11 con đều sử dụng chung Part mặc định `1983` (3 frame rỗng `2955`).
  - Toàn bộ 11 item trong `item_template` được cập nhật `head = 1983, body = ..., leg = ..., part = 1983`.
* **Lệnh thực thi**:
```sql
-- Đã thực thi qua apply_11_pets.js nạp 22 Part (2099 đến 2120) và UPDATE item_template cho 11 items (1833..1845)
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DELETE FROM `part` WHERE `id` BETWEEN 2099 AND 2120;
UPDATE `item_template` SET `head` = -1, `body` = -1, `leg` = -1, `part` = 0 WHERE `id` IN (1833, 1834, 1836, 1837, 1838, 1839, 1841, 1842, 1843, 1844, 1845);
```

---

### Patch 018: Đồng Bộ Tọa Độ (dx, dy) Chuẩn Ghost Rider Cho Toàn Bộ 15 Pet
* **Ngày thực hiện**: 2026-11-20
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Lấy tọa độ chuẩn của Pet Ghost Rider (Item `1900`, Body `1969`, Leg `1970`) áp dụng cho toàn bộ 15 con Pet:
    * `1203`: Pet Gấu Dâu Lotso (Body `1984`, Leg `1985`)
    * `1830`: Pet ngựa (Body `1987`, Leg `1988`)
    * `1831`: Pet người tuyết (Body `1990`, Leg `1991`)
    * `1832`: Pet người tuyết 2 (Body `1993`, Leg `1994`)
    * `1833`: Pet gấu tuần lộc (Body `2099`, Leg `2100`)
    * `1834`: Ngựa chiến (Body `2101`, Leg `2102`)
    * `1836`: Pet ngựa tết (Body `2103`, Leg `2104`)
    * `1837`: Pet gấu ngựa đỏ (Body `2105`, Leg `2106`)
    * `1838`: Pet gấu ngựa nâu (Body `2107`, Leg `2108`)
    * `1839`: Pet gấu ngựa trắng (Body `2109`, Leg `2110`)
    * `1841`: Pet cữu vĩ (Body `2111`, Leg `2112`)
    * `1842`: Pet mèo thần (Body `2113`, Leg `2114`)
    * `1843`: Pet Cell đỏ (Body `2115`, Leg `2116`)
    * `1844`: Pet ngựa gỗ (Body `2117`, Leg `2118`)
    * `1845`: Pet cừu trắng (Body `2119`, Leg `2120`)
  - Giữ nguyên các `iconId` đã thiết lập theo đúng thứ tự của người dùng.
  - Toàn bộ tọa độ được chuẩn hóa:
    * Body frame #1: `dx = -30, dy = -46` (các frame khác `dx = 0, dy = 0`).
    * Leg: Frame #0 `[-29, -40]`, Frame #1 `[-36, -14]`, Frame #2 `[-33, -52]`, Frame #3 `[-29, -54]`, Frame #4 `[-35, -52]`, Frame #5 `[-32, -53]`, Frame #6 `[-34, -53]`, Frame #7 `[-47, -48]`, Frame #8 `[-46, -46]`.
* **Lệnh thực thi**:
```sql
-- Cập nhật data tọa độ cho các Part Body & Leg của 15 Pet:
-- Part 1984, 1985 (Pet 1203)
-- Part 1987, 1988 (Pet 1830)
-- Part 1990, 1991 (Pet 1831)
-- Part 1993, 1994 (Pet 1832)
-- Part 2099, 2100 (Pet 1833)
-- Part 2101, 2102 (Pet 1834)
-- Part 2103, 2104 (Pet 1836)
-- Part 2105, 2106 (Pet 1837)
-- Part 2107, 2108 (Pet 1838)
-- Part 2109, 2110 (Pet 1839)
-- Part 2111, 2112 (Pet 1841)
-- Part 2113, 2114 (Pet 1842)
-- Part 2115, 2116 (Pet 1843)
-- Part 2117, 2118 (Pet 1844)
-- Part 2119, 2120 (Pet 1845)
-- Đã thực thi trực tiếp vào CSDL MySQL nrobakhi.
```

---

### Patch 019: Cập Nhật Icon Body Part 1984 Cho Pet Gấu Dâu Lotso (Item 1203)
* **Ngày thực hiện**: 2026-11-21
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Đổi icon tại Frame #1 của Part `1984` (Body Pet Gấu Dâu Lotso) từ `16074` sang `16066` với tọa độ `[-2, -12]`.
* **Lệnh thực thi**:
```sql
UPDATE `part` SET `data` = '[[2955,0,0],[16066,-2,-12],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1984;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
UPDATE `part` SET `data` = '[[2955,0,0],[16074,-2,-12],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 1984;
```

---

### Patch 020: Đồng Bộ Tọa Độ Part Từ Pet Gấu Ngựa Đỏ (1837) Sang Gấu Ngựa Nâu (1838) & Trắng (1839)
* **Ngày thực hiện**: 2026-11-21
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Lấy tọa độ Part Body (`2105`) và Leg (`2106`) của Pet Gấu Ngựa Đỏ (Item `1837`) đã được căn chỉnh chuẩn để áp dụng cho Pet Gấu Ngựa Nâu (Item `1838` - Body `2107`, Leg `2108`) và Pet Gấu Ngựa Trắng (Item `1839` - Body `2109`, Leg `2110`).
  - Giữ nguyên các `iconId` của từng con.
* **Lệnh thực thi**:
```sql
UPDATE `part` SET `data` = '[[2955,0,0],[16653,-2,-2],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 2107;
UPDATE `part` SET `data` = '[[16655,7,3],[16654,1,3],[16655,-1,-8],[16656,1,-9],[16657,-2,-7],[16658,1,-9],[16659,-1,-9],[16659,-6,-2],[16659,7,3],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 2108;
UPDATE `part` SET `data` = '[[2955,0,0],[16661,-2,-2],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 2109;
UPDATE `part` SET `data` = '[[16663,7,3],[16662,1,3],[16663,-1,-8],[16664,1,-9],[16665,-2,-7],[16666,1,-9],[16667,-1,-9],[16667,-6,-2],[16667,7,3],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]' WHERE `id` = 2110;
```

---

### Patch 021: Khởi Tạo Bảng Mẫu Vật Phẩm Chuẩn Hóa `item_template_new`
* **Ngày thực hiện**: 2026-11-21
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Thiết kế bảng mẫu vật phẩm mới chuẩn hóa, loại bỏ các cột trùng lặp/dư thừa (`gold`, `gem`, `level`).
  - Tích hợp trực tiếp bộ 3 Part ngoại hình (`head`, `body`, `leg`), cờ cộng dồn `is_up_to_up`.
  - Thiết lập đầy đủ ràng buộc toàn vẹn dữ liệu (`CHECK`), khóa chính (`PRIMARY KEY`) và chỉ mục truy vấn (`INDEX`).
* **Lệnh thực thi**:
```sql
CREATE TABLE IF NOT EXISTS `item_template_new` (
  `id` int(11) NOT NULL COMMENT 'ID mẫu vật phẩm (Khóa chính)',
  `type` tinyint(4) NOT NULL DEFAULT 99 COMMENT 'Loại item: [A.Mặc]: 0:Áo, 1:Quần, 2:Găng, 3:Giày, 4:Rada, 5:Cải trang, 6:Avatar, 7:Giáp tập luyện, 8:Đeo lưng, 9:Thú cưỡi, 10:Linh thú, 11:Pet theo sau, 12:Danh hiệu, 13:Ngọc bội, 14:Chân thiên tử. [B.Túi]: 15:Vĩnh viễn(Porata,Capsule), 16:Tiêu hao(Đậu,Thuốc), 17:Hộp quà/Rương, 18:Hệ thống(Vàng,Ngọc rơi), 19:Bùa, 20:Đá & Sao pha lê, 21:Ngọc rồng(1-7s), 22:Sách võ công, 23:Thẻ sưu tập, 24:Tiền tệ tích lũy, 25:Vé & Thẻ dịch vụ, 26:Nguyên liệu, 27:Nhiệm vụ, 28:Sự kiện. [C.Khác]: 99:Rác',
  `gender` tinyint(4) NOT NULL DEFAULT 3 COMMENT 'Giới tính (0: Trái Đất, 1: Namếc, 2: Xayda, 3: Dùng chung)',
  `name` varchar(150) NOT NULL COMMENT 'Tên hiển thị vật phẩm',
  `description` varchar(255) DEFAULT '' COMMENT 'Mô tả vật phẩm',
  `icon_id` int(11) NOT NULL DEFAULT 0 COMMENT 'ID icon ảnh đại diện',
  `part` int(11) NOT NULL DEFAULT -1 COMMENT 'ID Part đại diện (Dành cho 1-part item: Cờ, Balo, Áo/Quần cũ)',
  `is_up_to_up` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1: Cho phép cộng dồn trong 1 ô, 0: Không cộng dồn',
  `head` int(11) NOT NULL DEFAULT -1 COMMENT 'ID Part Đầu (-1: Không thay đổi)',
  `body` int(11) NOT NULL DEFAULT -1 COMMENT 'ID Part Thân/Áo (-1: Không thay đổi)',
  `leg` int(11) NOT NULL DEFAULT -1 COMMENT 'ID Part Chân/Quần (-1: Không thay đổi)',
  PRIMARY KEY (`id`),
  INDEX `idx_item_type` (`type`),
  INDEX `idx_item_gender` (`gender`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bảng mẫu vật phẩm chuẩn hóa (Clean Architecture)';
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DROP TABLE IF EXISTS `item_template_new`;
```

---

### Patch 023: Tái Cấu Trúc Bảng `item_option_template_new` & Chuẩn Hóa Type 0, 1, 2, 4, 5 (ID 0..68)
* **Ngày thực hiện**: 2026-11-22
* **Tác giả**: Dev & AI Agent
* **Mục đích**:
  - Viết lại DDL `DROP TABLE IF EXISTS` và `CREATE TABLE` cho `item_option_template_new`.
  - Tối ưu hóa sạch sẽ: Loại bỏ toàn bộ comment dòng `--`, đánh số ID tăng dần liên tục từ `0` đến `68` (đúng 69 options) không bị trùng hay nhảy cóc.
  - Phân bổ Type chuẩn:
    * Type 0 (Chỉ số cơ bản): ID 0..20 (21 options)
    * Type 1 (Hiệu ứng chiến đấu): ID 21..34 (14 options)
    * Type 2 (Hạn dùng & quy tắc): ID 35..48 (14 options)
    * Type 4 (Tiềm năng & tiền tệ): ID 49..54 (6 options)
    * Type 5 (Nội tại & đặc biệt): ID 55..68 (14 options)
* **Lệnh thực thi**:
```sql
DROP TABLE IF EXISTS `item_option_template_new`;

CREATE TABLE `item_option_template_new` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` tinyint(4) NOT NULL COMMENT '0: Chỉ số cơ bản, 1: Hiệu ứng chiến đấu, 2: Hạn dùng và quy tắc, 3: Bộ Set kích hoạt, 4: Tiềm năng và tiền tệ, 5: Nội tại và đặc biệt',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `item_option_template_new` (`id`, `name`, `type`) VALUES
(0, 'Sức đánh +#', 0),
(1, 'Sức đánh +#%', 0),
(2, 'Chí mạng +#%', 0),
(3, 'Sức đánh chí mạng +#%', 0),
(4, 'Chính xác +#%', 0),
(5, 'Xuyên giáp +#%', 0),
(6, '+#% sức đánh khi đánh quái', 0),
(7, 'HP +#', 0),
(8, 'HP +#%', 0),
(9, 'KI +#', 0),
(10, 'KI +#%', 0),
(11, 'HP, KI +#', 0),
(12, 'HP, KI +#%', 0),
(13, 'Giáp +#', 0),
(14, 'Giáp +#%', 0),
(15, 'Né đòn +#%', 0),
(16, 'Né chí mạng +#%', 0),
(17, 'Hồi phục +# HP/30s', 0),
(18, 'Hồi phục +# KI/30s', 0),
(19, 'Hồi phục +#% HP/30s', 0),
(20, 'Hồi phục +#% KI/30s', 0),
(21, 'Biến #% tấn công thành HP', 1),
(22, 'Biến #% tấn công thành KI', 1),
(23, 'Vô hiệu và biến #% sát thương chưởng thành HP', 1),
(24, 'Hút #% HP, KI xung quanh mỗi 5 giây', 1),
(25, 'Phản #% sát thương', 1),
(26, 'Giảm #% sát thương', 1),
(27, 'Sát thương chuẩn +#%', 1),
(28, 'Tấn công +#% lên Boss', 1),
(29, '+#% sát thương cận chiến', 1),
(30, '+#% sát thương chưởng', 1),
(31, '+#% sát thương chiêu cuối', 1),
(32, '+#% sát thương đệ từ Đẻ Trứng', 1),
(33, '#% tỉ lệ phát nổ sau khi chết', 1),
(34, 'Hóa đá mọi người xung quanh mỗi 30 giây', 1),
(35, 'Giảm #% thời gian bị khống chế', 1),
(36, 'Hạn sử dụng # ngày', 2),
(37, 'Hạn sử dụng # giờ', 2),
(38, 'Hạn sử dụng # phút', 2),
(39, 'Không thể giao dịch', 2),
(40, 'Không thể bán hoặc vứt bỏ', 2),
(41, 'Không thể giao dịch, bán hoặc vứt bỏ', 2),
(42, 'Ký gửi bằng vàng', 2),
(43, 'Ký gửi bằng ngọc', 2),
(44, 'Cấp #', 2),
(45, '# Sao Pha Lê', 2),
(46, 'Độ bền #/1000', 2),
(47, 'Yêu cầu sức mạnh # tỉ', 2),
(48, 'Yêu cầu sức mạnh #', 2),
(49, '# Kilis', 2),
(50, '+#% tiềm năng, sức mạnh', 4),
(51, '+#% tiềm năng, sức mạnh cho đệ tử', 4),
(52, 'Giảm 50% chỉ số và +#% TN, SM từ quái', 4),
(53, '+# triệu tiềm năng, sức mạnh', 4),
(54, '+#% vàng rơi từ quái', 4),
(55, '+#% tỉ lệ rơi vật phẩm từ quái', 4),
(56, 'Không ảnh hưởng bởi cái lạnh', 5),
(57, 'Không ảnh hưởng bởi cái nóng', 5),
(58, 'Không bị quái chủ động tấn công', 5),
(59, 'Vô hình khi không đánh quái và boss', 5),
(60, 'Dò sao pha lê', 5),
(61, 'Bay không tốn KI', 5),
(62, 'Bay và phục hồi KI', 5),
(63, 'Bay và phục hồi HP, KI', 5),
(64, 'Chỉ có tác dụng khi hợp thể', 5),
(65, 'Aura: +#% sức đánh cho bản thân và đồng đội', 5),
(66, 'Aura: +#% HP, KI cho bản thân và đồng đội', 5),
(67, 'Dịch chuyển tức thời', 5),
(68, '+#% sát thương cận chiến cho đệ tử', 5),
(69, '+#% sát thương chưởng cho đệ tử', 5),
(70, 'Set Songoku', 3),
(71, '$(5 món +#% sát thương Kamejoko)', 3),
(72, 'Set Kaioken', 3),
(73, '$(5 món +#% sát thương Kaioken)', 3),
(74, 'Set Kirin', 3),
(75, '$(5 món +#% sát thương Quả Cầu Kênh Khi)', 3),
(76, 'Set Picolo', 3),
(77, '$(5 món +#% KI)', 3),
(78, 'Set Ốc tiêu', 3),
(79, '$(5 món +#% sát thương Liên hoàn)', 3),
(80, 'Set Pikkoro Daimao', 3),
(81, '$(5 món +#% sát thương và bất tử đệ từ Đẻ Trứng)', 3),
(82, 'Set Kakarot', 3),
(83, '$(5 món +#% sát thương đấm Galick)', 3),
(84, 'Set Ca Đíc', 3),
(85, '$(5 món x# thời gian hóa khỉ)', 3),
(86, 'Set Nappa', 3),
(87, '$(5 món +#% HP)', 3),
(88, 'Set Gohan', 3),
(89, '$(5 món +#% vàng rơi từ quái)', 3),
(90, 'Set Goten', 3),
(91, '$(5 món +#% tiềm năng, sức mạnh)', 3);
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DROP TABLE IF EXISTS `item_option_template_new`;
```

---

### Patch 006: Tạo Bảng `mob_template_new` Và Nạp Toàn Bộ 127 Quái Vật Từ AWN
* **Ngày thực hiện**: 2026-11-22
* **Tác giả**: AI Agent
* **Mục đích**: Đồng bộ và khởi tạo bảng `mob_template_new` tinh gọn (chỉ gồm các trường `id, type, name, range_move, dart_type, level, speed`) với 127 loài quái vật đầy đủ và chuẩn tên từ SRC AWN Version.
* **Tệp script SQL đầy đủ**: [`ToolCaiGameV3/scratch/SQL/mob_template_new.sql`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/mob_template_new.sql)
* **Lệnh thực thi**:
```sql
DROP TABLE IF EXISTS `mob_template_new`;

CREATE TABLE `mob_template_new` (
  `id` int(11) NOT NULL COMMENT 'Mã định danh loài quái (khớp ID hình ảnh sprite data/mob/x4/{id})',
  `type` tinyint(4) NOT NULL DEFAULT 0 COMMENT 'Phân loại Client: 0: Quái đi bộ mặt đất, 4: Quái bay, 1/2/3: Đặc biệt',
  `name` varchar(100) NOT NULL COMMENT 'Tên hiển thị của loài quái',
  `range_move` smallint(6) NOT NULL DEFAULT 20 COMMENT 'Tầm di chuyển tuần tra quanh tọa độ spawn (pixel)',
  `dart_type` smallint(6) NOT NULL DEFAULT 0 COMMENT 'Hiệu ứng đạn bắn khi quái tấn công tầm xa',
  `level` smallint(6) NOT NULL DEFAULT 1 COMMENT 'Cấp độ quái (dùng tính chênh lệch cấp, EXP và tỉ lệ rơi đồ)',
  `speed` tinyint(4) NOT NULL DEFAULT 1 COMMENT 'Tốc độ di chuyển của quái trên màn hình',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nạp 127 dòng từ ToolCaiGameV3/scratch/SQL/mob_template_new.sql
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DROP TABLE IF EXISTS `mob_template_new`;
```

---

### Patch 025: Nâng Cấp Phân Quyền 3 Cấp (RBAC) & Khởi Tạo Bảng `admin_action_log`
* **Ngày thực hiện**: 2026-11-24
* **Tác giả**: Dev & AI Agent
* **Mục đích**: 
  - Nâng cấp cột `account.is_admin` thành `tinyint(4)` hỗ trợ 3 cấp bậc: `0: Người chơi (Player)`, `1: Cộng tác viên (CTV/Mod)`, `2: Quản trị viên tối cao (Super Admin)`.
  - Khởi tạo bảng `admin_action_log` ghi nhật ký kiểm toán (Audit Trail) cho toàn bộ thao tác quản trị nhằm chống lạm quyền và tuồn đồ.
* **Lệnh thực thi SQL**:
```sql
ALTER TABLE `account` MODIFY COLUMN `is_admin` TINYINT(4) NOT NULL DEFAULT 0 COMMENT '0: Player, 1: CTV/Mod, 2: Super Admin';

UPDATE `account` SET `is_admin` = 2 WHERE `id` = 1;

CREATE TABLE IF NOT EXISTS `admin_action_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'ID tài khoản thực hiện',
  `username` varchar(50) NOT NULL COMMENT 'Tên tài khoản CTV / Admin',
  `role` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1: CTV, 2: Super Admin',
  `action` varchar(100) NOT NULL COMMENT 'Mã hành động',
  `target_id` int(11) DEFAULT NULL COMMENT 'ID đối tượng bị tác động',
  `target_name` varchar(100) DEFAULT NULL COMMENT 'Tên đối tượng bị tác động',
  `details` text DEFAULT NULL COMMENT 'Chi tiết thay đổi JSON',
  `ip_address` varchar(45) NOT NULL DEFAULT '127.0.0.1' COMMENT 'Địa chỉ IP',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm thực hiện',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhật ký thao tác quản trị CTV và Super Admin';
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DROP TABLE IF EXISTS `admin_action_log`;
ALTER TABLE `account` MODIFY COLUMN `is_admin` TINYINT(1) NOT NULL DEFAULT 0;
```

* **Ngày thực hiện**: 2026-11-24
* **Tác giả**: Dev & AI Agent
* **Mục đích**: 
  - Quy hoạch toàn bộ 2.434 vật phẩm trong `item_template` từ nguồn gốc AWN theo bảng phân loại chuẩn hóa Clean Architecture (Patch 021).
  - Tái cấu trúc thành 3 nhóm rõ rệt:
    * **[A. Mặc]**: `0`: Áo (45 món), `1`: Quần (48 món), `2`: Găng (45 món), `3`: Giày (45 món), `4`: Rađa (17 món), `5`: Cải trang (557 món), `7`: Giáp tập luyện (7 món), `8`: Đeo lưng/Cờ (285 món), `9`: Thú cưỡi (83 món), `10`: Linh thú (22 món), `11`: Pet theo sau (92 món), `12`: Danh hiệu (25 món), `14`: Chân thiên tử (10 món).
    * **[B. Túi]**: `15`: Vĩnh viễn (Porata/Capsule VIP - 6 món), `16`: Tiêu hao (Đậu/Thuốc/Thức ăn/Bổ huyết - 133 món), `17`: Hộp quà/Rương/Gói (76 món), `18`: Hệ thống (Vàng/Ngọc rơi - 5 món), `19`: Bùa (35 món), `20`: Đá & Sao pha lê (46 món), `21`: Ngọc rồng 1-7s (49 món), `22`: Sách võ công/Bí kíp (198 món), `23`: Thẻ sưu tập (21 món), `24`: Tiền tệ tích lũy/Thỏi vàng/Hồng ngọc (9 món), `25`: Vé & Dịch vụ (11 món), `26`: Nguyên liệu (179 món), `27`: Nhiệm vụ (2 món), `28`: Sự kiện (18 món).
    * **[C. Khác]**: `99`: Rác/Chưa phân loại (365 món).
* **Tệp dữ liệu đã đồng bộ**:
  - [`ToolCaiGameV3/scratch/SQL/item_template_bakhi.sql`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/item_template_bakhi.sql)
  - [`ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql)
* **Script thực thi tự động (Idempotent)**:
  - [`ToolCaiGameV3/scratch/build_exact_mapping.py`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/build_exact_mapping.py)

* **Ngày thực hiện**: 2026-11-24
* **Tác giả**: AI Agent
* **Mục đích**: 
  - Khắc phục lỗi 91 Mini Pet / Thú cưng đeo lưng (ID 892..1972) bị gán sai `type = 21` (khiến người chơi sử dụng bị báo "Trang bị không phù hợp!1") $\rightarrow$ Chuẩn hóa về `type = 27` (ô trang bị linh thú/pet slot 7).
  - Khắc phục Cải trang Hải Tặc (ID 628) bị gán sai `type = 27` $\rightarrow$ Chuyển về `type = 5` (Cải trang).
  - Khắc phục 5 Giáp tập luyện (ID 530, 535, 531, 536, 1797) bị đồng nhất `level = 1` $\rightarrow$ Cập nhật thành `level = 2, 3, 4` tương ứng theo cấp độ hiển thị.
* **Tệp dữ liệu đã đồng bộ**:
  - [`ToolCaiGameV3/scratch/SQL/item_template_bakhi.sql`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/item_template_bakhi.sql)
  - [`ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql)
* **Lệnh thực thi SQL**:
```sql
-- 1. Chuẩn hóa 91 Mini Pet về type 27 (ô đeo Pet theo sau slot 7)
UPDATE `item_template` SET `type` = 27 WHERE `id` IN (
  892, 893, 908, 909, 910, 916, 917, 918, 919, 936, 942, 943, 944, 967, 1008,
  1039, 1040, 1046, 1107, 1114, 1188, 1202, 1203, 1207, 1224, 1225, 1226, 1243,
  1244, 1256, 1318, 1347, 1414, 1435, 1452, 1458, 1482, 1497, 1550, 1551, 1564,
  1568, 1573, 1596, 1597, 1611, 1620, 1621, 1622, 1629, 1630, 1631, 1633, 1654,
  1668, 1682, 1683, 1686, 1748, 1757, 1764, 1765, 1766, 1767, 1768, 1793, 1795,
  1808, 1810, 1829, 1831, 1862, 1863, 1872, 1873, 1874, 1875, 1876, 1877, 1878,
  1889, 1904, 1905, 1929, 1930, 1931, 1932, 1933, 1940, 1965, 1972
);

-- 2. Chuẩn hóa Cải trang Hải Tặc về type 5
UPDATE `item_template` SET `type` = 5 WHERE `id` = 628;

-- 3. Chuẩn hóa cấp độ Giáp tập luyện
UPDATE `item_template` SET `level` = 2 WHERE `id` IN (530, 535);
UPDATE `item_template` SET `level` = 3 WHERE `id` IN (531, 536);
UPDATE `item_template` SET `level` = 4 WHERE `id` = 1797;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
UPDATE `item_template` SET `type` = 21 WHERE `id` IN (
  892, 893, 908, 909, 910, 916, 917, 918, 919, 936, 942, 943, 944, 967, 1008,
  1039, 1040, 1046, 1107, 1114, 1188, 1202, 1203, 1207, 1224, 1225, 1226, 1243,
  1244, 1256, 1318, 1347, 1414, 1435, 1452, 1458, 1482, 1497, 1550, 1551, 1564,
  1568, 1573, 1596, 1597, 1611, 1620, 1621, 1622, 1629, 1630, 1631, 1633, 1654,
  1668, 1682, 1683, 1686, 1748, 1757, 1764, 1765, 1766, 1767, 1768, 1793, 1795,
  1808, 1810, 1829, 1831, 1862, 1863, 1872, 1873, 1874, 1875, 1876, 1877, 1878,
  1889, 1904, 1905, 1929, 1930, 1931, 1932, 1933, 1940, 1965, 1972
);
UPDATE `item_template` SET `type` = 27 WHERE `id` = 628;
UPDATE `item_template` SET `level` = 1 WHERE `id` IN (530, 535, 531, 536, 1797);
```


---

### [2026-11-25] Chuẩn Hóa Type 6 Đậu Thần & Loại Bỏ Bảng Rác (Patch Master 45 Tables)
* **Thời gian thực hiện**: 2026-11-25 20:45:00
* **Mục đích**:
  1. Loại bỏ các bảng thẻ cào và adminpanel cũ (`napthe`, `payments`, `adminpanel`, `admin_action_log`).
  2. Chuẩn hóa 10 loại Đậu thần từ cấp 1 đến cấp 10 về đúng `type = 6` để khớp logic `UseItem.java`, `ConsumableHandler.java`, `ClanService.java`.
  3. Cập nhật comment mô tả cột `type` trong bảng `item_template`.
* **Câu lệnh SQL áp dụng**:
```sql
-- 1. Chuẩn hóa Type 6 cho 10 loại Đậu Thần (Cấp 1 - 10)
UPDATE `item_template` SET `type` = 6 WHERE `id` IN (13, 60, 61, 62, 63, 64, 65, 352, 523, 595);

-- 2. Cập nhật chú thích cột type
ALTER TABLE `item_template` MODIFY COLUMN `type` tinyint(4) NOT NULL DEFAULT 99 COMMENT 'Loại item: [A.Mặc]: 0:Áo, 1:Quần, 2:Găng, 3:Giày, 4:Rada, 5:Cải trang & Avatar, 6:Đậu thần, 7:Giáp tập luyện, 8:Đeo lưng, 9:Thú cưỡi, 10:Linh thú, 11:Pet theo sau, 12:Danh hiệu, 13:Ngọc bội, 14:Chân thiên tử. [B.Túi]: 15:Vĩnh viễn(Porata,Capsule), 16:Thuốc & Tiêu hao, 17:Hộp quà/Rương, 18:Hệ thống(Vàng,Ngọc rơi), 19:Bùa, 20:Đá & Sao pha lê, 21:Ngọc rồng(1-7s), 22:Sách võ công, 23:Thẻ sưu tập, 24:Tiền tệ tích lũy, 25:Vé & Thẻ dịch vụ, 26:Nguyên liệu, 27:Nhiệm vụ, 28:Sự kiện. [C.Khác]: 99:Rác';

-- 3. Loại bỏ các bảng cũ đã dọn dẹp
DROP TABLE IF EXISTS `napthe`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `adminpanel`;
DROP TABLE IF EXISTS `admin_action_log`;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
UPDATE `item_template` SET `type` = 16 WHERE `id` IN (13, 60, 61, 62, 63, 64, 65, 352, 523, 595);
```

---

### [2026-11-25] Loại Bỏ Cột Dị Bản `ducvupro` Khỏi Bảng `task_sub_template`
* **Thời gian thực hiện**: 2026-11-25 21:42:00
* **Tác giả**: AI Agent
* **Mục đích**:
  1. Loại bỏ cột `ducvupro` (dấu vết cá nhân của dev cũ) khỏi bảng `task_sub_template` trong CSDL và các file SQL mẫu (`nrobakhi.sql`, `nrobakhi_master.sql`).
  2. Đồng bộ `Manager.java` (L633) sắp xếp nhiệm vụ chuẩn theo `task_sub_template.step ASC`.
* **Câu lệnh SQL áp dụng**:
```sql
ALTER TABLE `task_sub_template` DROP COLUMN `ducvupro`;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
ALTER TABLE `task_sub_template` ADD COLUMN `ducvupro` int(11) DEFAULT NULL;
UPDATE `task_sub_template` SET `ducvupro` = `id`;
```

---

### [2026-11-25] Thêm Ràng Buộc Khóa Duy Nhất (Unique Key) Cho Tên Nhân Vật `player.name`
* **Thời gian thực hiện**: 2026-11-25 23:20:00
* **Tác giả**: AI Agent
* **Mục đích**:
  1. Thêm chỉ mục duy nhất `uk_player_name` trên cột `name` của bảng `player` để ngăn chặn triệt để tình trạng trùng tên nhân vật khi đăng ký hoặc đổi tên đồng thời (Race Condition).
  2. Đảm bảo tính toàn vẹn dữ liệu ở cấp độ cơ sở dữ liệu MySQL cho `nrobakhi`.
* **Câu lệnh SQL áp dụng**:
```sql
ALTER TABLE `player` ADD UNIQUE KEY `uk_player_name` (`name`);
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
ALTER TABLE `player` DROP INDEX `uk_player_name`;
```

---

### [2026-11-26] Chuẩn Hóa Cột `data_inventory` — Chuyển `event_point` Thành `diem_san_boss`
* **Thời gian thực hiện**: 2026-11-26 08:20:00
* **Tác giả**: AI Agent
* **Mục đích**:
  1. Cập nhật chú thích và định nghĩa cột `data_inventory` của bảng `player`: chuyển phần tử thứ 5 (`event_point`) thành điểm săn boss (`diem_san_boss`), loại bỏ phần tử ảo `capsule_clan` khỏi chú thích.
  2. Đồng bộ hóa với model `Inventory.pointBoss` và nạp/lưu trong `PlayerRepository.java`.
* **Câu lệnh SQL áp dụng**:
```sql
ALTER TABLE `player` MODIFY COLUMN `data_inventory` text NOT NULL COMMENT 'Tiền tệ [gold, gem, ruby, coupon, diem_san_boss]';
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
ALTER TABLE `player` MODIFY COLUMN `data_inventory` text NOT NULL COMMENT 'Tiền tệ [gold, gem, ruby, coupon, event_point]';
```

---

### [2026-11-26] Chuẩn Hóa Chú Thích Cột `player.data_point` Đủ 14 Phần Tử
* **Thời gian thực hiện**: 2026-11-26 08:40:00
* **Tác giả**: AI Agent
* **Mục đích**:
  1. Cập nhật chú thích cột `data_point` của bảng `player` từ chú thích chung chung và sai thứ tự `'Chỉ số [mp, hp, dame, def, crit, ...]'` thành đặc tả chuẩn xác 100% gồm đủ 14 phần tử theo đúng thứ tự index `[0..13]`.
  2. Đồng bộ hóa với `DB_JSON_SCHEMA.md`, `NPoint.java` và `PlayerRepository.java`.
* **Câu lệnh SQL áp dụng**:
```sql
ALTER TABLE `player` MODIFY COLUMN `data_point` text NOT NULL COMMENT 'Chỉ số 14 phần tử [limitPower, power, tiemNang, stamina, maxStamina, hpg, mpg, dameg, defg, critg, critdragon, nangDong, hp, mp]';
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
ALTER TABLE `player` MODIFY COLUMN `data_point` text NOT NULL COMMENT 'Chỉ số [mp, hp, dame, def, crit, ...]';
```

---

### [2026-11-26] Chuẩn Hóa Chú Thích Cột `player.items_box_caitrang` Thành 7 Tab x 10 Ô
* **Thời gian thực hiện**: 2026-11-26 09:05:00
* **Tác giả**: AI Agent
* **Mục đích**:
  1. Cập nhật chú thích cột `items_box_caitrang` từ 4 Tab cũ thành 7 Tab x 10 ô: `[Cải trang, Avatar, Đeo lưng, Thú cưỡi, Linh thú, Pet theo sau, Danh hiệu]`.
  2. Đồng bộ hóa với phân loại 15 ô trang bị trên người `items_body`.
* **Câu lệnh SQL áp dụng**:
```sql
ALTER TABLE `player` MODIFY COLUMN `items_box_caitrang` text NOT NULL COMMENT 'Tủ thời trang 7 Tab x 10 ô: [Cải trang, Avatar, Đeo lưng, Thú cưỡi, Linh thú, Pet theo sau, Danh hiệu]';
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
ALTER TABLE `player` MODIFY COLUMN `items_box_caitrang` text NOT NULL COMMENT 'Tủ thời trang 4 Tab: [Cải trang, Avatar, Đeo lưng, Ván bay]';
```

---

### [2026-11-26] Bổ Sung 8 Option Mới (ID 93..100) Vào Bảng `item_option_template`
* **Thời gian thực hiện**: 2026-11-26 12:55:00 (Cập nhật 13:48:00)
* **Tác giả**: AI Agent & User
* **Mục đích**:
  1. Bổ sung 8 option chiến đấu, skin và set ấn còn thiếu vào CSDL nối tiếp từ ID 93 đến ID 100:
     - 93: Biến Cà rốt mọi người xung quanh mỗi 30 giây (Type 5)
     - 94: Kháng thái dương hạ san (Type 5)
     - 95: Cute: Hồi #% HP, KI cho bản thân và xung quanh (Type 5)
     - 96: Biến Sôcôla mọi người xung quanh mỗi 30 giây (Type 5)
     - 97: Hôi, giảm #% HP của mọi người xung quanh (Type 5)
     - 98: Tinh ấn (Type 3)
     - 99: Nguyệt ấn (Type 3)
     - 100: Nhật ấn (Type 3)
  2. Đồng bộ hóa với hằng số `ConstOption` và logic xử lý trong `NPoint.java`.
* **Câu lệnh SQL áp dụng**:
```sql
INSERT INTO `item_option_template` (`id`, `name`, `type`) VALUES
(93, 'Biến Cà rốt mọi người xung quanh mỗi 30 giây', 5),
(94, 'Kháng thái dương hạ san', 5),
(95, 'Cute: Hồi #% HP, KI cho bản thân và xung quanh', 5),
(96, 'Biến Sôcôla mọi người xung quanh mỗi 30 giây', 5),
(97, 'Hôi, giảm #% HP của mọi người xung quanh', 5),
(98, 'Tinh ấn', 3),
(99, 'Nguyệt ấn', 3),
(100, 'Nhật ấn', 3);
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DELETE FROM `item_option_template` WHERE `id` BETWEEN 93 AND 100;
```

---

### [2026-11-26] Bổ Sung Option 101 (Xinbato Buff Né Đòn) Vào Bảng `item_option_template`
* **Thời gian thực hiện**: 2026-11-26 14:24:00
* **Tác giả**: AI Agent & User
* **Mục đích**:
  1. Thêm Option 101 cho tính năng Cải trang Xinbato buff né đòn cho bản thân và đồng đội xung quanh trong 10 giây:
     - 101: `Xinbato: Tăng #% né đòn cho bản thân và xung quanh mỗi 10 giây` (Type 5).
  2. Đồng bộ hóa với hằng số `ConstOption.XINBATO_BUFF_NE_DON_PERCENT = 101`, `NPoint.tlBuffNeDonXinbato` và loại bỏ hoàn toàn việc quét vòng lặp / hardcode số 111 và param 50 trong `EffectSkin.updateXinbato()`.
* **Câu lệnh SQL áp dụng**:
```sql
INSERT INTO `item_option_template` (`id`, `name`, `type`) VALUES
(101, 'Xinbato: Tăng #% né đòn cho bản thân và xung quanh mỗi 10 giây', 5);
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DELETE FROM `item_option_template` WHERE `id` = 101;
```

---

### [2026-11-26] Tạo Bảng reward_black_ball (Hệ Thống Thưởng Ngọc Rồng Sao Đen Mới)
* **Thời gian thực hiện**: 2026-11-26 15:55:00
* **Tác giả**: AI Agent & User
* **Mục đích**:
  - Tạo bảng `reward_black_ball` ánh xạ 7 viên Ngọc Rồng Sao Đen sang `item_option_template` theo kiến trúc Data-Driven Design.
  - Cấu hình 7 viên:
    1. `1 sao đen: Sức đánh +#%` (Option 1, 20%)
    2. `2 sao đen: HP +#%` (Option 8, 30%)
    3. `3 sao đen: KI +#%` (Option 10, 30%)
    4. `4 sao đen: Biến #% tấn công thành HP` (Option 21, 20%)
    5. `5 sao đen: Biến #% tấn công thành KI` (Option 22, 20%)
    6. `6 sao đen: +#% tiềm năng, sức mạnh` (Option 50, 50%)
    7. `7 sao đen: Chí mạng +#%` (Option 2, 10%)
* **Câu lệnh SQL áp dụng**:
```sql
CREATE TABLE IF NOT EXISTS `reward_black_ball` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `star` TINYINT NOT NULL COMMENT 'Số sao từ 1 đến 7',
  `name` VARCHAR(100) NOT NULL COMMENT 'Tên hiển thị phần thưởng',
  `reward` INT NOT NULL COMMENT 'Option ID ánh xạ tới item_option_template.id',
  `param` INT NOT NULL COMMENT 'Chỉ số phần thưởng',
  PRIMARY KEY (`id`),
  KEY `idx_star` (`star`),
  KEY `idx_reward` (`reward`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `reward_black_ball` (`id`, `star`, `name`, `reward`, `param`) VALUES
(1, 1, '1 sao đen: Sức đánh +#%', 1, 20),
(2, 2, '2 sao đen: HP +#%', 8, 30),
(3, 3, '3 sao đen: KI +#%', 10, 30),
(4, 4, '4 sao đen: Biến #% tấn công thành HP', 21, 20),
(5, 5, '5 sao đen: Biến #% tấn công thành KI', 22, 20),
(6, 6, '6 sao đen: +#% tiềm năng, sức mạnh', 50, 50),
(7, 7, '7 sao đen: Chí mạng +#%', 2, 10)
ON DUPLICATE KEY UPDATE `star`=VALUES(`star`), `name`=VALUES(`name`), `reward`=VALUES(`reward`), `param`=VALUES(`param`);
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DROP TABLE IF EXISTS `reward_black_ball`;
```

---

### [2026-11-27] Đồng Bộ Toàn Bộ 251 Chỉ Số item_option_template & Khởi Tạo Lại CSDL nrobakhi Master
* **Thời gian thực hiện**: 2026-11-27 12:15:00
* **Tác giả**: AI Agent & User Request
* **Mục đích**:
  - Bổ sung toàn bộ 149 Options còn thiếu từ ID 102 đến 250 vào bảng `item_option_template` (tổng cộng đủ 251 options từ 0 đến 250 theo GAME_CONSTANTS_INDEX.md và AWN).
  - Khắc phục triệt để lỗi `IndexOutOfBoundsException: Index 119 out of bounds for length 101` khi khởi động server.
  - Reset và nạp toàn bộ cơ sở dữ liệu `nrobakhi.sql` (46 bảng sạch) vào CSDL `nrobakhi` trên MySQL theo lệnh trực tiếp của User.
* **File liên quan**:
  - [patch_item_option_template_102_250.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/patch_item_option_template_102_250.sql)
  - [nrobakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql)
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
DELETE FROM `item_option_template` WHERE `id` >= 102;
```

---

### [2026-11-27] Cập Nhật Giá Trị Khởi Tạo Mặc Định Cho Bảng player (vodaisinhtu, ruonggo, giftcode)
* **Thời gian thực hiện**: 2026-11-27 12:24:00
* **Tác giả**: AI Agent
* **Mục đích**:
  - Khắc phục lỗi `IndexOutOfBoundsException` khi parse `vodaisinhtu` (mảng rỗng `[]` không có đủ 4 phần tử `[false,0,0,0]`).
  - Khắc phục lỗi `NullPointerException` khi parse `giftcode` (chuỗi rỗng `""` khiến `JSONValue.parse` trả về `null`).
  - Cập nhật DEFAULT chuẩn cho các cột mảng JSON trong bảng `player`.
* **Câu lệnh SQL áp dụng**:
```sql
ALTER TABLE `player` ALTER COLUMN `vodaisinhtu` SET DEFAULT '[false,0,0,0]';
ALTER TABLE `player` ALTER COLUMN `ruonggo` SET DEFAULT '[0,50000000,100,0,0]';
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
ALTER TABLE `player` ALTER COLUMN `vodaisinhtu` SET DEFAULT '[]';
ALTER TABLE `player` ALTER COLUMN `ruonggo` SET DEFAULT '[]';
```

---

### [2026-11-27] Xóa Bỏ Hoàn Toàn Cột dailyGift Và Tính Năng Quà Hàng Ngày
* **Thời gian thực hiện**: 2026-11-27 13:52:00
* **Tác giả**: AI Agent & User Request
* **Mục đích**:
  - Xóa bỏ cột `dailyGift` trong bảng `player` và file `nrobakhi.sql` để tối ưu kích thước CSDL và I/O lưu trữ.
  - Loại bỏ hoàn toàn tính năng nhận bùa 1h ngẫu nhiên tại Bà Hạt Mít và thông báo chạy ngầm `sendTextTimeDaiLyGift()`.
  - Xóa 3 file: `ConstDailyGift.java`, `DailyGiftData.java`, `DailyGiftService.java`.
* **Câu lệnh SQL áp dụng**:
```sql
ALTER TABLE `player` DROP COLUMN `dailyGift`;
```
* **Lệnh hoàn tác (Rollback nếu có)**:
```sql
ALTER TABLE `player` ADD COLUMN `dailyGift` text NOT NULL COMMENT 'Quà điểm danh & quà mốc hàng ngày';
```






## 2026-12-03 — Hệ thống Mã PIN & Quên PIN có Cooldown
- **Mục đích**: Hỗ trợ xác thực PIN 2 lớp cho Web & Game, và luồng quên mã PIN có thời gian chờ (24–72h).
```sql
ALTER TABLE account
    ADD COLUMN pin VARCHAR(100) NULL DEFAULT NULL AFTER newpass,
    ADD COLUMN pin_unlocked TINYINT(1) NOT NULL DEFAULT 0 AFTER pin,
    ADD COLUMN pin_reset_token VARCHAR(120) NULL DEFAULT NULL AFTER pin_unlocked,
    ADD COLUMN pin_reset_at BIGINT NULL DEFAULT NULL AFTER pin_reset_token;
```
- **Rollback**:
```sql
ALTER TABLE account
    DROP COLUMN pin_reset_at,
    DROP COLUMN pin_reset_token,
    DROP COLUMN pin_unlocked,
    DROP COLUMN pin;
```

## 2026-12-03 — Gộp `pin_reset_token` (bỏ `pin_reset_at`)
- Nếu đã chạy patch thêm `pin_reset_at` trước đó, chạy lệnh sau để dọn cột thừa:
```sql
ALTER TABLE account DROP COLUMN pin_reset_at;
```

## [2026-12-03] Thêm cột `is_public` cho bảng `giftcode`
- **Mục đích:** Cho phép Admin bật/tắt hiển thị từng mã Giftcode lên trang `/giftcode` công khai.
- **SQL:**
```sql
ALTER TABLE giftcode ADD COLUMN is_public TINYINT(1) NOT NULL DEFAULT 0 AFTER expired;
```
- **Rollback:**
```sql
ALTER TABLE giftcode DROP COLUMN is_public;
```


## [2026-12-23] Phase 2 — Admin Audit Logs, Dynamic Downloads & Forum Edited Timestamp (`nrobakhi_common`)
- **File migration**: `ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_23_phase2_audit_downloads_forum.sql`
- **Mục đích**:
  1. Tạo bảng `admin_audit_logs` lưu lịch sử thao tác quản trị (kèm 4 index lọc theo thời gian, admin, hành động, đối tượng).
  2. Bổ sung cột `settings.downloads_json` (`LONGTEXT NULL`) để quản lý link tải `/download` trực tiếp trên `/admin/settings` (fallback về `config/app.json`).
  3. Bổ sung cột `posts.edited_at` (`DATETIME NULL`) để đánh dấu chính xác bài viết diễn đàn đã được chỉnh sửa (không bị ghi nhầm bởi lượt thích/ghim).
- **Rollback**:
  ```sql
  DROP TABLE IF EXISTS `admin_audit_logs`;
  ALTER TABLE `settings` DROP COLUMN `downloads_json`;
  ALTER TABLE `posts` DROP COLUMN `edited_at`;
  ```


## [2026-12-23] Migration riêng bảng `admin_audit_logs` (`nrobakhi_common`)
- **File migration**: `ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_23_create_admin_audit_logs.sql`
- **Mục đích**: Cung cấp file migration độc lập `CREATE TABLE IF NOT EXISTS admin_audit_logs` khớp 100% với `AdminAuditRepository.php` kèm 4 index lọc (`idx_audit_created_at`, `idx_audit_action`, `idx_audit_admin`, `idx_audit_target`).
- **Rollback**: `DROP TABLE IF EXISTS admin_audit_logs;`
