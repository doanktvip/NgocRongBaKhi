# WEBBAKHI_CONTEXT.md — Tóm Tắt Kiến Trúc Web Portal & Admin (`WebBaKhi`)

* **Đường dẫn**: `ToolCaiGameV3/Source/WebBaKhi` (PHP 8.x MVC thuần, chạy Apache/XAMPP + MySQL).
* **DocumentRoot local**: Trỏ thẳng vào `public/` → URL gốc là `http://localhost/...` (không có tiền tố `/WebBaKhi/public`).
* **Entry point**: `public/index.php` (autoload PSR-4 `App\`, `.env`, security headers CSP/HSTS/COOP, `Router::dispatch`).

## 1. Cấu trúc lớp chính
* `app/Core/`: `Router`, `Controller`, `Request` (`cookie`, `referer`, `host`, `header` có fallback `REDIRECT_HTTP_` & `getallheaders`), `Response` (`json`, `redirect`, `abort`, `file`, `notModified`, `empty`), `Database`, `Session`, `Csrf`, `RateLimiter`, `FileCache`, `Settings`, `Config`, `Validator`, `Paginator`, `Logger`, `ErrorHandler`, `View`.
* `app/Middlewares/`: `AuthMiddleware`, `AdminMiddleware`, `GuestMiddleware`, `CsrfMiddleware` (miễn `/api/webhook`, `/api/sepay`), `MaintenanceMiddleware`, `RateLimitMiddleware`.
* `app/Controllers/`:
  * User: `HomeController`, `AuthController`, `PasswordResetController`, `AccountController`, `PinController`, `ForumController`, `RankingController`, `GiftcodeController`, `DownloadController`, `TopupController`, `SepayWebhookController`.
  * Admin: `AdminDashboardController`, `AdminAccountController`, `AdminMapController`, `AdminBossController`, `AdminNpcController`, `ItemCrudController`, `ItemMediaController`, `ItemOptionController`, `FlagBagController`, `AdminShopController`, `AdminTaskController`, `AdminGiftcodeController`, `AdminTopupPackageController`, `AdminContentController`, `AdminServerController`, `AdminSettingsController`, `AdminTransferController`.
* `app/Services/`: `AuthService` (`PBKDF2-HMAC-SHA256` tương thích Java 21), `TopupService` (VietQR + SePay `hash_equals`), `GameServerBridge` (HMAC sync live sang Java Server), `PinService`, `ResetTokenService`, `MailService`, `CaptchaService`, `HtmlSanitizer`, `ContentFilter`, `GameIconService`, `PlayerJsonParser`, `Admin/*`.

## 2. Hệ thống Nạp VNĐ & Quy đổi Hồng Ngọc (100% CSDL)
* **Migration**: `database/migrations/2026_12_21_topup_and_packages.sql` (DB `nrobakhi_common`).
* **Bảng `settings`**: thêm `topup_prefix`, `topup_min_amount`, `topup_promo_percent`, `vietqr_template` (chỉnh tại `/admin/settings`).
* **Bảng `hong_ngoc_packages`**: bảng giá quy đổi trực tiếp VNĐ → Hồng Ngọc (chỉnh tại `/admin/packages`, cache key `topup:packages:active` TTL 300s).
* **Bảng `vnd_exchange_logs`**: lịch sử quy đổi.
* **Webhook SePay**: `POST /api/webhook/sepay` (`Authorization: Apikey <SEPAY_WEBHOOK_TOKEN>`).
  * Offline (`server_login <= 0`): cộng `vnd` + `tongnap` trực tiếp trong transaction `FOR UPDATE`.
  * Online (`server_login > 0`): lưu `bank_transfers` pending + gọi `GameServerBridge` `/api/admin/player/sync-account`.
  * Chống trùng `transaction_id` (check `FOR UPDATE` + catch SQLSTATE `23000`).

## 3. Ràng buộc kỹ thuật bắt buộc
* 100% file `app/` và `tests/` có `declare(strict_types=1);` & chuẩn PSR-12.
* Không dùng `SELECT *`, không truy cập superglobals ngoài `app/Core/`, không `catch` rỗng.
* **CSP nghiêm ngặt**: `script-src` đã gỡ `'unsafe-inline'`. Cấm inline `<script>` thực thi & inline `onclick=`/`onchange=`/`onerror=`. Truyền dữ liệu PHP → JS qua `<script type="application/json">` (`JSON_HEX_TAG | JSON_HEX_AMP`) hoặc `data-*`.
* File CSS admin tách gọn tại `public/assets/css/pages/`: `admin-base.css`, `admin-items.css`, `admin-giftcodes.css`, `admin-tasks.css`.

## 4. Bộ lệnh kiểm chứng (Definition of Done)
```cmd
cd /d ToolCaiGameV3\Source\WebBaKhi
scripts\check_quality.bat
composer test
composer analyse
```
CS-Fixer (khi chạy trong môi trường hạn chế temp dir):
```powershell
$env:TEMP = "D:\NgocRongBaKhi\ToolCaiGameV3\Source\WebBaKhi\storage\cache"; $env:TMP = $env:TEMP
php vendor\friendsofphp\php-cs-fixer\php-cs-fixer fix --dry-run --diff --sequential --using-cache=no
```
