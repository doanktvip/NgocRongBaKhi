# CURRENT_STATE.md — Trạng Thái Hiện Hành (Giới hạn ≤ 120 dòng)

> **Quy tắc:** Đọc file này đầu mỗi phiên. Cuối task chỉ thêm **3–5 dòng** vào mục 3; nếu file vượt 120 dòng, cắt các mục cũ nhất sang `ai_agent/tracking/archive/`.

## 1. Snapshot Kiến Trúc (Cập nhật: 2026-12-23)
- **Java Server (`ToolCaiGameV3/Source/NroBaKhi`):** Java 21 + HikariCP, `LocalAdminApi` đầy đủ 15 endpoint (gồm `health`, `send-gift`, `sync-account` có `idempotency_key`, và đủ 11 endpoint `reload/*` gồm `bosses`, `npcs`, `mob-drops`).
- **Web Portal (`ToolCaiGameV3/Source/WebBaKhi`):** PHP 8.x MVC thuần, CSP chặt (0 inline script/handler), 0 `SELECT *`, 15 bộ PHPUnit test (`SecurityFixesTest` mới nhất), PHPStan Level 6, `@PSR12`.
- **Cơ sở dữ liệu:** `nrobakhi_common` (đã gộp bảng `admin_audit_logs`, `settings.downloads_json`, `posts.edited_at`) + DB từng server (`nrobakhi_sv1`). **Không tự ý import SQL hoặc sửa tay `nrobakhi_common.sql`.**
- **Đồng bộ Web ↔ Game:** Dữ liệu gameplay dùng nút **Đồng bộ Game** thủ công (`/admin/sync`, `GameSyncQueue` có `flock`, `auto_sync_data: false`); tiền tệ/tài khoản/bảo trì giữ đồng bộ tức thời.

## 2. Checklist Trước Khi Lên Production (Go-Live)
- `.env`: đặt `APP_DEBUG=false`, điền `ADMIN_API_SECRET`, `SEPAY_WEBHOOK_TOKEN`, `TRUSTED_PROXIES` (nếu chạy sau Nginx/Cloudflare với `TRUST_PROXY=true`).
- `config/app.json`: bật `auth.reject_weak_password: true` và `auth.reject_weak_pin: true`.

## 3. Các Task Hoàn Thành Gần Nhất
- **[2026-12-23] Seed SQL & tích hợp WebBaKhi cho hệ thống Ngọc Bội:** Tạo migration idempotent `WebBaKhi/database/migrations/2026_12_23_seed_ngoc_boi_recipes_and_guide.sql` (`tao_ngoc_boi`, `nang_cap_ngoc_boi` 8 bậc, bài `/guide/huong-dan-ngoc-boi`, chưa đụng Java/Unity); bổ sung nhóm `'ngoc_boi'` ở `/admin/recipes`, bảo toàn `weight` của kết quả trong `AdminRecipeController::readPayload()`, hỗ trợ hydrate & render `sub_option_pool`, `main_option_pool`, `protect_item_id`, `main_stat_up` trong `GuideService`, `RecipeRefHydrator`, `views/guide/show.php`.
- **[2026-12-23] Tích hợp `npc_template.layer_mode` trên 3 lớp (`NroBaKhi` + `PRJ_2Tab_550K` + `WebBaKhi`):** Thêm `layerMode` vào `Template.NpcTemplate`, đọc `layer_mode` ở `MapRepository`, gửi cuối gói `NRmap` (`GameDataPresenter.updateMap`, tăng `DataGame.vsMap = 3`); đồng bộ đọc & vẽ phân lớp (`0`: Leg→Body→Head, `1`: Head→Leg→Body) ở Unity `Game1/` & `Game2/` (`NpcTemplate.cs`, `Controller.cs`, `Npc.cs`); thêm chọn/lưu/preview `layer_mode` trên `/admin/npcs` (`AdminNpcRepository`, `AdminNpcController`, `index.php`, `form.php`, `admin-npcs-shops.js`).
- **[2026-12-23] Tối ưu tìm kiếm & giao diện Cẩm nang (`/guide`):** Xóa hàng nút gợi ý `.guide-quick-keywords` ở `views/guide/index.php` & `guide.css`; nâng `GuideRepository::searchGuides()` tách token ASCII (`GuideService::extractSearchTokens`) + fallback `ceil(N/2)` + chấm điểm `relevance_score`; thêm `AbortController` cho `public/assets/js/pages/guide.js`.
- **[2026-12-23] Vá 6 lỗi bảo mật & logic (`WebBaKhi` + `NroBaKhi`):** Chống Double Credit khi nạp online (`claimForOnlineSync` status `0->2` + `idempotency_key` + `PlayerLockManager.withAccountLock`); khóa mặc định `TRUSTED_PROXIES` (`127.0.0.1,::1`) trong `Request::ip()`; bắt buộc Admin PIN ở `ForumController` (`edit`/`update`/`delete`/`deleteComment`); chặn `\` trong `AuthController::sanitizeRedirect()`; thêm `flock(LOCK_EX)` trong `GameSyncQueue`; bổ sung `SecurityFixesTest.php`.
- **[2026-12-23] Nâng cấp Giai đoạn 3 (`WebBaKhi` + `NroBaKhi`):** Thêm `POST /api/admin/player/send-gift` (online/offline) + xem nhân vật đa server ở `/admin/accounts/{id}` (`AdminAccountDetailRepository`); tách `GuideService::hydrateSections()` thành 6 Hydrator trong `app/Services/Guide/Hydrators/` (882 → 358 dòng); bổ sung 5 bộ unit test mới.
- **[2026-12-23] Nâng cấp Giai đoạn 2 (`WebBaKhi`):** Tích hợp `GET /api/admin/health` qua `ServerHealthService` (cache 12s) lên Dashboard/Sync/Trang chủ; thêm `AdminAuditService` & `/admin/audit-logs`; thêm biểu đồ canvas 7/30 ngày trên `/admin`; thêm sửa bài Diễn đàn (`/forum/{id}/edit`) và quản lý link tải động (`settings.downloads_json`).
- **[2026-12-23] Nâng cấp Giai đoạn 1 (`WebBaKhi` + `NroBaKhi`):** Tách `RateLimitMiddleware::adminWrite()` (45 req/60s); thêm `/api/admin/reload/{bosses,npcs,mob-drops}` bên Java; xây dựng nút **Đồng bộ Game** thủ công (`GameSyncQueue`, `AdminSyncController`, `/admin/sync`); sửa `cleanup_cache.php` (PSR-4 fallback + xóa log > 30 ngày); thêm `robots.txt`, `/sitemap.xml`, OpenGraph/canonical.

*(Lịch sử các phiên trước 2026-12-23 được lưu trữ tại `ai_agent/tracking/archive/task_memory_2026_12.md` — chỉ `grep` khi cần.)*
