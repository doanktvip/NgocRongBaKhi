# SQL_PATCHES.md — Sổ Theo Dõi Bản Vá SQL Chưa Gộp

> Chỉ ghi nhận các câu lệnh SQL mới **chưa được gộp** vào `nrobakhi_common.sql` (kèm ngày, mục đích và lệnh rollback).
> Khi người dùng đã gộp vào dump chuẩn, chuyển mục đó sang `ai_agent/tracking/archive/sql_patches_2026_12.md`.
> **Tuyệt đối không tự ý chạy import SQL vào DB đang hoạt động.**

## Bản vá đang chờ gộp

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
