# Quy Ước SQL Migrations (`database/migrations/`)

## 1. Quy ước đặt tên file
Mọi file migration đặt trực tiếp trong `database/migrations/` theo mẫu:

```text
YYYY_MM_DD_NN_<mo_ta>.sql
```

- `YYYY_MM_DD`: Ngày tạo migration.
- `NN`: Số thứ tự trong ngày (`01`, `02`, `03`, ...).
- `<mo_ta>`: Mô tả ngắn gọn dạng `snake_case` không dấu.
- **Tách DB khi cần:** Nếu thay đổi ảnh hưởng cả 2 database hoặc cần chạy riêng từng DB, thêm hậu tố `_common` (cho `nrobakhi_common`) hoặc `_sv1` (cho `nrobakhi_sv1` / DB từng server), ví dụ:
  - `2026_12_26_01_them_bang_abc_common.sql`
  - `2026_12_26_02_them_cot_xyz_sv1.sql`

## 2. Nguyên tắc bắt buộc
- **Idempotent:** Có thể chạy lại nhiều lần mà không gây lỗi hoặc nhân bản dữ liệu (`CREATE TABLE IF NOT EXISTS`, `INSERT ... ON DUPLICATE KEY UPDATE`, kiểm tra `INFORMATION_SCHEMA` trước khi `ALTER TABLE` thêm cột/index).
- **Không sửa tay schema gốc:** Không chỉnh sửa trực tiếp `database/schema/nrobakhi_common.sql` hay `database/schema/nrobakhi_sv1.sql`.
- **Không tự ý chạy vào DB production/local đang hoạt động:** Mọi migration mới chỉ lưu file tại đây và ghi nhận đầy đủ vào `ai_agent/tracking/SQL_PATCHES.md`.
- **An toàn dữ liệu:** Không dùng `DELETE FROM` không có mệnh đề `WHERE` xác định; thống nhất engine `InnoDB` và collation `utf8mb4_unicode_ci`.
