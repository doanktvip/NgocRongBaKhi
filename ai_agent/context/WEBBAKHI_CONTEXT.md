# WEBBAKHI_CONTEXT.md — Kiến Trúc Web Portal & Admin (`WebBaKhi`)

- **Đường dẫn:** `ToolCaiGameV3/Source/WebBaKhi` (PHP 8.x MVC thuần, Apache/XAMPP + MySQL).
- **DocumentRoot:** Trỏ thẳng vào `public/` (URL gốc `http://localhost/...`). Entry point: `public/index.php` (PSR-4 `App\` fallback + Composer, `.env`, CSP/HSTS/COOP, lazy `Session::start()`, `Router::dispatch()`).
- **Multi-DB:** `nrobakhi_common` (35+ bảng game + `settings`, `posts`, `comments`, `post_likes`, `bank_transfers`, `hong_ngoc_packages`, `vnd_exchange_logs`, `admin_audit_logs`) và DB từng server (`nrobakhi_sv1` chỉ đọc qua `Database::serverConnection($serverId)` + `FileCache`).

## 1. Các tầng chính
- `app/Core/`: `Router`, `Controller`, `Request` (`ip()` chỉ tin `TRUSTED_PROXIES`, mặc định `127.0.0.1,::1` khi `TRUST_PROXY=true`), `Response`, `Database`, `Session` (`releaseLockIfReadOnly()` cho GET công khai), `Csrf`, `RateLimiter`, `FileCache` (atomic + stale-while-revalidate + `cleanupExpired()`), `Settings`, `Config`, `Validator`, `Paginator`, `Logger` (theo ngày `app-YYYY-MM-DD.log`), `ErrorHandler`, `View`.
- `app/Middlewares/`: `AuthMiddleware` (đồng bộ session mỗi 15s cho GET, luôn check DB cho POST), `AdminMiddleware` (bắt buộc `is_admin=1` + Admin PIN), `GuestMiddleware`, `CsrfMiddleware` (miễn `/api/webhook`, `/api/sepay`), `MaintenanceMiddleware`, `RateLimitMiddleware` (`adminWrite()` 45 req/60s cho `/admin`; `sensitive()` cho tác vụ tài khoản; miễn `/admin/items/*` preview & `/admin/maps/tileset/`).
- `app/Controllers/`:
  - **Public:** `HomeController` (kèm trạng thái server live), `AuthController` (`sanitizeRedirect()` chặn `//`, `\`, control chars), `PasswordResetController`, `AccountController`, `PinController`, `ForumController` (có `edit`/`update`, bắt buộc `requireAdminPinForForum()` khi dùng quyền Admin), `RankingController`, `GiftcodeController`, `GuideController` (tìm kiếm tách token + `relevance_score` + `AbortController` ở `guide.js`), `DownloadController` (đọc `settings.downloads_json`, fallback `config/app.json`), `TopupController`, `SepayWebhookController`, `SitemapController` (`/sitemap.xml` cache 600s).
  - **Admin:** `AdminDashboardController` (biểu đồ canvas 7/30 ngày + live health), `AdminSyncController` (`/admin/sync` & `/admin/sync/push`), `AdminAuditController` (`/admin/audit-logs`), `AdminAccountController` (xem nhân vật đa server + `sendGift`), `AdminBossController`, `AdminNpcController`, `AdminMapController`, `AdminShopController`, `AdminTaskController`, `AdminRecipeController`, `AdminGuideController`, `AdminGiftcodeController`, `AdminTopupPackageController`, `AdminContentController`, `AdminServerController`, `AdminSettingsController`, `AdminTransferController`, `ItemCrudController`, `ItemOptionController`, `ItemMediaController`, `FlagBagController`.
- `app/Services/`: `AuthService` (PBKDF2-HMAC-SHA256), `TopupService`, `GameServerBridge` (HMAC-SHA256 + circuit breaker 15s + phân biệt `uncertain` timeout), `ServerHealthService` (`/api/admin/health` cache 12s), `InlineIconSheet` (CSS base64 sprite chống scrape), `GuideService` + 6 Hydrator trong `app/Services/Guide/Hydrators/`, `HtmlSanitizer`, `ContentFilter`, `Admin/GameSyncQueue` (`flock` LOCK_EX), `Admin/AdminAuditService`.

## 2. Luồng Tiền Tệ & Đồng Bộ Game (Bắt buộc giữ nguyên)
- **Nạp SePay & Duyệt nạp online (Chống Double Credit):**
  - Offline (`server_login <= 0`): cộng `vnd` + `tongnap` trong transaction `FOR UPDATE`.
  - Online (`server_login > 0`): khóa nguyên tử `AdminTransferRepository::claimForOnlineSync()` (`status: 0 -> 2`) → gọi `/api/admin/player/sync-account` kèm `idempotency_key` (`transfer_<id>`) → thành công thì `markApprovedAfterOnlineVndSync()` (`2 -> 1`, cộng `tongnap` + `hong_ngoc`); lỗi kết nối chắc chắn chưa gửi tới Java mới `releaseOnlineSyncClaim()` (`2 -> 0`).
- **Đồng bộ dữ liệu Game thủ công (`GameSyncQueue`):**
  - `config/app.json` → `game_bridge.auto_sync_data: false`. 10 Controller dữ liệu game chỉ lưu DB + `GameSyncQueue::syncOrQueue()`. Admin bấm nút **Đồng bộ Game** (`/admin/sync`) sẽ đẩy đúng thứ tự: `item_options → items (bump_vs_item: true) → shops → giftcodes → recipes → tasks → events → notifies → bosses → npcs → mob_drops`.
  - Tác vụ nạp tiền, ban/kick, kích hoạt, bảo trì, broadcast giữ đồng bộ tức thời.

## 3. Ràng buộc & Lệnh kiểm chứng (DoD)
- 100% file `app/` và `tests/` có `declare(strict_types=1);`, `@PSR12`, 0 `SELECT *`, 0 SQL trong Controller/Middleware, 0 inline `<script>` / `on*` trong `views/`.
- Cron dọn dẹp: `php scripts/cleanup_cache.php` (đã có PSR-4 fallback + tự xóa `storage/logs/app-*.log` > 30 ngày).
- **Kiểm chứng bắt buộc:**
```cmd
cd /d ToolCaiGameV3\Source\WebBaKhi
scripts\check_quality.bat
composer test
composer analyse
```
