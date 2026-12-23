# SQL_PATCHES.md — Sổ Theo Dõi Bản Vá SQL Chưa Gộp

> Chỉ ghi nhận các câu lệnh SQL mới **chưa được gộp** vào `nrobakhi_common.sql` (kèm ngày, mục đích và lệnh rollback).
> Khi người dùng đã gộp vào dump chuẩn, chuyển mục đó sang `ai_agent/tracking/archive/sql_patches_2026_12.md`.
> **Tuyệt đối không tự ý chạy import SQL vào DB đang hoạt động.**

## Bản vá đang chờ gộp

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
