# SQL_PATCHES.md — Sổ Theo Dõi Bản Vá SQL Chưa Gộp

> Chỉ ghi nhận các câu lệnh SQL mới **chưa được gộp** vào `nrobakhi_common.sql` (kèm ngày, mục đích và lệnh rollback).
> Khi người dùng đã gộp vào dump chuẩn, chuyển mục đó sang `ai_agent/tracking/archive/sql_patches_2026_12.md`.
> **Tuyệt đối không tự ý chạy import SQL vào DB đang hoạt động.**

## Bản vá đang chờ gộp
*(Hiện chưa có bản vá nào chờ gộp — toàn bộ schema `admin_audit_logs`, `settings.downloads_json`, `posts.edited_at` đã được gộp vào `nrobakhi_common` ngày 2026-12-23.)*
