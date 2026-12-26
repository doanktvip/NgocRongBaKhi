# SQL_PATCHES.md — Sổ Theo Dõi Bản Vá SQL Chưa Gộp

> Chỉ ghi nhận các câu lệnh SQL mới **chưa được gộp** vào `nrobakhi_common.sql` (kèm ngày, mục đích và lệnh rollback).
> Khi người dùng đã gộp vào dump chuẩn, chuyển mục đó sang `ai_agent/tracking/archive/sql_patches_2026_12.md`.
> **Tuyệt đối không tự ý chạy import SQL vào DB đang hoạt động.**

## Bản vá đang chờ gộp

### [2026-12-26] Công thức Nâng cấp Giáp tập luyện (Cấp 1 → Cấp 5) và Cẩm nang (`nrobakhi_common`)
- **File migration:** `ToolCaiGameV3/Source/NroBaKhi/sql/migrations/05_nang_cap_giap_tap_luyen.sql`
  - Bổ sung idempotent option gốc `(92, 0)` vào `item_template_option` cho Giáp cấp 4 (`#1716`) và Cấp 5 (`#1869`).
  - Seed idempotent công thức `nang_cap_giap_tap_luyen` (`combine_recipes`, `group_code = 'trang_bi'`, `recipe_type = 'tiered'`, NPC `#21`, Map `[42,43,44,84]`) và 4 bậc trong `combine_recipe_tiers` (`529 → 530 → 531 → 1716 → 1869`, `#1842` Tinh Cầu Trọng Lực `10/20/30/40`, vàng `100/200/300/400M`, hồng ngọc `10/20/30/40`, `rate_scaling = 'proportional_to_option'`, `preserve_star_sockets = true`, `apply_base_options_from_template = true`).
  - Seed idempotent bài Cẩm nang `huong-dan-nang-cap-giap-tap-luyen` trong bảng `guides` (`category_id = 2`, `status = 'published'`, 3 block `callout info` + `recipe_ref` + `callout warn`).
- **Rollback:**
  ```sql
  DELETE FROM `guides` WHERE `slug` = 'huong-dan-nang-cap-giap-tap-luyen';
  DELETE t FROM `combine_recipe_tiers` t
  INNER JOIN `combine_recipes` r ON r.id = t.recipe_id
  WHERE r.code = 'nang_cap_giap_tap_luyen';
  DELETE FROM `combine_recipes` WHERE `code` = 'nang_cap_giap_tap_luyen';
  DELETE FROM `item_template_option` WHERE `item_id` IN (1716, 1869) AND `option_id` = 92 AND `param` = 0;
  ```

### [2026-12-26] Bổ sung `reward_type = 'CLAN_POINT'` cho bảng `daily_task_reward` (`nrobakhi_common`)
- **File migration:** `ToolCaiGameV3/Source/NroBaKhi/sql/migrations/04_add_clan_point_daily_reward.sql`
  - Mở rộng ENUM `daily_task_reward.reward_type` thêm `'CLAN_POINT'` (cộng trực tiếp `clan.power_point` trong `nrobakhi_sv1`).
  - Seed idempotent 5 dòng thưởng `CLAN_POINT` (`item_id = NULL`, `rate = 100.00`) cho nhiệm vụ `CLAN` độ khó `1..5` (`50..100`, `100..200`, `250..400`, `500..800`, `1000..1500`).
- **Rollback:**
  ```sql
  DELETE FROM `daily_task_reward` WHERE `reward_type` = 'CLAN_POINT';
  ALTER TABLE `daily_task_reward`
    MODIFY COLUMN `reward_type`
      ENUM('GOLD','GEM','RUBY','CAPSULE_BANG','ITEM') NOT NULL;
  ```

### [2026-12-25] Chuẩn hóa `side_task_template`, `clan_task_template` và tạo bảng `daily_task_reward` (`nrobakhi_common`)
- **File migration:** `ToolCaiGameV3/Source/NroBaKhi/sql/migrations/03_daily_and_clan_tasks_rewards.sql`
  - Làm lại `clan_task_template` (4 dòng chuẩn `id = 0..3`: `PICK_GOLD`, `KILL_MOB`, `KILL_BOSS`, `DONATE_PEA`, có `objective_type` và `is_active`).
  - Bổ sung cột `objective_type` và `is_active` cho `side_task_template` (idempotent `ADD COLUMN IF NOT EXISTS`) và gán mapping chuẩn cho 4 dòng `0..3`.
  - Tạo mới và seed bảng `daily_task_reward` (`SIDE` và `CLAN`, độ khó `1..5`, hỗ trợ `GOLD`, `GEM`, `RUBY`, `CAPSULE_BANG`, `ITEM`, kèm `CHECK` ràng buộc `min_amount`/`max_amount`, `rate` và `item_id`).
- **Rollback:**
  ```sql
  DROP TABLE IF EXISTS `daily_task_reward`;
  ALTER TABLE `side_task_template` DROP COLUMN IF EXISTS `is_active`, DROP COLUMN IF EXISTS `objective_type`;
  ```

### [2026-12-25] Bộ SQL dọn sạch 7 lỗi toàn vẹn CSDL (`nrobakhi_common` & `nrobakhi_sv1`) trước khi đóng băng Schema
- **File migration 1 (`nrobakhi_common`):** `ToolCaiGameV3/Source/NroBaKhi/sql/migrations/01_cleanup_nrobakhi_common.sql`
  - Xóa 50 dòng `item_shop` mồ côi (`9` `temp_id` + `41` `tab_id`) & dòng `item_template_option` mồ côi (`#2430`); remap `option_id 204 → 28` trên 9 dòng `boss_drop_template`; xóa sạch 16 option legacy ngoài `0..112` khỏi `item_template_option` & 139 dòng `item_shop.options_json`.
  - Chèn placeholder `map_template.id = 205` (`is_active = 0`) cho dãy liên tục `0..248` (`249` dòng); chuẩn hóa 4 map `type` legacy (`#165 → 0`, `#207..#209 → 3`).
  - Remap skill `27, 28, 29` của 5 boss (`-133`, `-101..-98`) về skill hợp lệ `18, 19, 22` trong `skill_template`.
  - Gán `type = 99` + `[RESERVED_<id>]` cho 107 item tên rỗng & tắt `is_sell = 0` trên dòng shop trỏ item `type = 99`; chuẩn hóa 20 bảng về `InnoDB + utf8mb4_unicode_ci`.
- **File migration 2 (`nrobakhi_sv1`):** `ToolCaiGameV3/Source/NroBaKhi/sql/migrations/02_cleanup_nrobakhi_sv1.sql`
  - Xóa 4 cột legacy/trùng lặp trên `player` (`nhiem_vu_kol`, `captcha`, `rank`, `data_task`), chuẩn hóa mọi cột JSON sang `LONGTEXT` + `CHECK (json_valid(...))`, chuẩn hóa cả 5 bảng về `InnoDB + utf8mb4_unicode_ci`.
- **Script kiểm chứng:** `ToolCaiGameV3/Source/NroBaKhi/sql/migrations/verify_db_integrity.py` (`7/7 PASS`).

### [2026-12-25] Hệ thống Nhiệm vụ KOL Theo Tháng (`nrobakhi_common` + `nrobakhi_sv1`) & Sửa Danh hiệu KOL (`#1297`)
- **File migration (`nrobakhi_common`):** `ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_25_kol_monthly_tasks_common.sql`
  - Cập nhật `task_badges_template` (`id = 9, id_item = 1297`) thành `'Hoàn thành 30 nhiệm vụ KOL'` (`maxCount = 30`).
  - Thiết kế lại `task_kol_template` (10 mốc song song 2 nhánh Thường `#1835` / VIP `#1825`) + tạo bảng `kol_monthly_boxes` (12 tháng).
  - Chuẩn hóa `item_template.gender = 3` cho 13 hộp quà tháng (`196..208`), cập nhật mô tả vé `#1835` / `#1825` và thêm bán 2 vé vào Shop Santa (`tab_id = 26`).
- **File migration (`nrobakhi_sv1`):** `ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_25_kol_monthly_tasks_sv1.sql`
  - Thêm cột `player.kol_task_data LONGTEXT NULL` (có `json_valid`).
- **Rollback:**
  ```sql
  -- Trên nrobakhi_sv1:
  ALTER TABLE `player` DROP COLUMN IF EXISTS `kol_task_data`;
  -- Trên nrobakhi_common:
  DELETE FROM `item_shop` WHERE `tab_id` = 26 AND `temp_id` IN (1835, 1825);
  DROP TABLE IF EXISTS `kol_monthly_boxes`;
  UPDATE `task_badges_template` SET `name` = 'Fan cứng KOL', `maxCount` = 1 WHERE `id` = 9 AND `id_item` = 1297;
  ```

### [2026-12-24] Tạo bảng `item_box_drop_template` (Quản lý Drop Hộp Quà `type = 18`)
- **File migration:** `ToolCaiGameV3/Source/NroBaKhi/sql/migrations/create_item_box_drop_template.sql`
- **Mục đích:** Tạo bảng `item_box_drop_template` (idempotent `CREATE TABLE IF NOT EXISTS`, InnoDB `utf8mb4_unicode_ci`, hỗ trợ nhóm `group_code`, 4 loại phần thưởng `reward_type`, hành tinh `gender`, `options_json` có `json_valid`, `is_broadcast`, 2 index `idx_box_active_group` và `idx_reward_item`).
- **Rollback:**
  ```sql
  DROP TABLE IF EXISTS `item_box_drop_template`;
  ```

### [2026-12-23] Seed công thức `nhap_ngoc_rong_den` & cập nhật Cẩm nang Nhập Ngọc Rồng (`huong-dan-nhap-ngoc-rong`)
- **File migration:** `ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_23_seed_nhap_ngoc_rong_den_and_guide.sql`
- **Mục đích:** Seed idempotent công thức `nhap_ngoc_rong_den` (7 bậc: Ngọc đen 7 sao `#813` → 1 sao `#807` → Ngọc rồng Siêu Cấp `#1015`, NPC `#21`, 4 map `[42,43,44,84]`, `group_code = 'ngoc_rong'`) vào `combine_recipes` + `combine_recipe_tiers` và cập nhật bài viết `huong-dan-nhap-ngoc-rong` (`category_id = 2`) gộp đủ 2 block `recipe_ref` (`nhap_ngoc_rong` và `nhap_ngoc_rong_den`).
- **Rollback:**
  ```sql
  DELETE t FROM combine_recipe_tiers t
  INNER JOIN combine_recipes r ON r.id = t.recipe_id
  WHERE r.code = 'nhap_ngoc_rong_den';
  DELETE FROM combine_recipes WHERE code = 'nhap_ngoc_rong_den';
  ```

### [2026-12-23] Seed công thức & Cẩm nang Sao Pha Lê Linh Thú (`pha_le_hoa_linh_thu`, `ep_sao_linh_thu`, `huong-dan-sao-pha-le-linh-thu`)
- **File migration:** `ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_23_seed_linh_thu_sao_pha_le.sql`
- **Mục đích:** Seed idempotent 2 công thức Sao Pha Lê Linh Thú (`pha_le_hoa_linh_thu` 5 tiers + `ep_sao_linh_thu` 5 tiers, NPC `#21 Bà Hạt Mít`, 4 map `[42,43,44,84]` Vách núi Aru/Moori/Kakarot & Siêu thị, `group_code = 'linh_thu'`, không tạo tẩy sao) vào `combine_recipes` + `combine_recipe_tiers` và bài viết `huong-dan-sao-pha-le-linh-thu` (`category_id = 2`) vào `guides`.
- **Rollback:**
  ```sql
  DELETE FROM guides WHERE slug = 'huong-dan-sao-pha-le-linh-thu';
  DELETE t FROM combine_recipe_tiers t
  INNER JOIN combine_recipes r ON r.id = t.recipe_id
  WHERE r.code IN ('pha_le_hoa_linh_thu', 'ep_sao_linh_thu');
  DELETE FROM combine_recipes WHERE code IN ('pha_le_hoa_linh_thu', 'ep_sao_linh_thu');
  ```

### [2026-12-23] Seed công thức & Cẩm nang Ngọc Bội (`tao_ngoc_boi`, `nang_cap_ngoc_boi`, `huong-dan-ngoc-boi`)
- **File migration:** `ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_23_seed_ngoc_boi_recipes_and_guide.sql`
- **Mục đích:** Seed idempotent 2 công thức ghép/nâng cấp Ngọc Bội (`tao_ngoc_boi` 1 tier + `nang_cap_ngoc_boi` 8 tiers, NPC `#119 Thợ Ngọc`, Map `#5 Đảo Kame`, `group_code = 'ngoc_boi'`) vào `combine_recipes` + `combine_recipe_tiers` và bài viết `huong-dan-ngoc-boi` (`category_id = 2`) vào `guides`.
- **Rollback:**
  ```sql
  DELETE FROM guides WHERE slug = 'huong-dan-ngoc-boi';
  DELETE t FROM combine_recipe_tiers t
  INNER JOIN combine_recipes r ON r.id = t.recipe_id
  WHERE r.code IN ('tao_ngoc_boi', 'nang_cap_ngoc_boi');
  DELETE FROM combine_recipes WHERE code IN ('tao_ngoc_boi', 'nang_cap_ngoc_boi');
  ```
