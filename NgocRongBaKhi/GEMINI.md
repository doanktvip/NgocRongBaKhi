# GEMINI.md — Bộ Quy Tắc Thực Thi Bắt Buộc Cho AI Agent (NgocRongBaKhi)

> **Chốt chặn phạm vi (Read-Only Legacy):** Toàn bộ các thư mục nằm ngoài `NgocRongBaKhi/` (`ToolCaiGameV3/`, `PRJ_2Tab_550K/`, `GEMINI.md` gốc...) chỉ dùng để đối chiếu **read-only** — **TUYỆT ĐỐI KHÔNG sửa, xóa hay di chuyển** bất kỳ file nào trong đó. Chỉ làm việc bên trong `NgocRongBaKhi/`.
> **Phạm vi dự án:** `server/` (Java 21 Server), `web/` (PHP 8.x MVC Web Portal & Admin), `client/` (Unity C#), `database/` (`schema/` + `migrations/`), `ops/`.
> **Nguyên tắc tối thượng:** **Mã nguồn thực tế là chân lý cuối cùng.** Các bản đồ trong `ai_agent/generated/` được sinh tự động từ code thật — nếu thấy dấu hiệu lệch sau đợt refactor lớn, hãy chạy `python ai_agent/scripts/refresh_context.py` (mất ~1 giây) thay vì đoán.

## 1. Giao Thức Ngữ Cảnh & Tiết Kiệm Token (Zero-Scan & Token Budget)
| Mảng công việc | Bắt buộc đọc trước | Tra cứu bằng `grep` (CẤM đọc nguyên file lớn) |
| :--- | :--- | :--- |
| **Mọi phiên làm việc** | `ai_agent/tracking/CURRENT_STATE.md` (≤ 120 dòng) | `ai_agent/INDEX.md` |
| **Web (`web/`)** | `ai_agent/context/WEBBAKHI_CONTEXT.md` | `ai_agent/generated/web_map.md`, `ai_agent/generated/db_tables.md` |
| **Server (`server/`)** | `ai_agent/context/JAVA_SERVER_CONTEXT.md` | `ai_agent/generated/java_map.md`, `ai_agent/context/GAME_CONSTANTS_INDEX.md`, `ai_agent/context/WORKFLOW_RECIPES.md` |
| **SQL / JSON Schema** | `ai_agent/tracking/SQL_PATCHES.md` | `ai_agent/generated/db_tables.md`, `ai_agent/context/db_json_schema.md` |

- **CẤM đọc mặc định** thư mục `ai_agent/tracking/archive/` (chỉ `grep` khi cần tìm lịch sử cũ).
- **CẤM đọc nguyên file** với các file ≥ 500 dòng (`BossesData.java`, `NPoint.java`, `Player.java`, `Service.java`, `GAME_CONSTANTS_INDEX.md`, `database/schema/nrobakhi_common.sql`...). Luôn `grep` từ khóa hoặc đọc đúng khoảng dòng từ `ai_agent/generated/java_map.md`.
- **Cô lập ngữ cảnh:** Làm task Web không đọc file Java (trừ `LocalAdminApi` khi đụng đồng bộ); làm task Java không đọc file Web.

## 2. Phạm Vi Thực Thi & Kỷ Luật Viết Code
- **Đúng 100% yêu cầu (Zero-Invention):** Chỉ sửa đúng phần phục vụ task. Cấm tự đẻ task phụ, đổi tên biến/hàm không liên quan, format lại cả file gây nhiễu diff, hay bịa bảng/cột/ID không có trong DB. Nếu thiếu thông tin bắt buộc, hỏi ngắn 1 câu.
- **Thực thi trước — không thuyết giáo:** Viết code chạy được ngay trên kiến trúc hiện có, không từ chối khéo để khuyên đổi framework.
- **Sửa chọn lọc & toàn vẹn (Surgical Edit):** Với file > 150 dòng, sửa theo khối dòng. **CẤM** viết comment cắt cụt (`// ... giữ nguyên ...`, `// existing code`).
- **Chuẩn file & lỗi:** Mọi file dùng **UTF-8 (no BOM)**. **CẤM** nuốt ngoại lệ (`catch (Exception ignored) {}`) — phải xử lý nguyên nhân gốc và dùng guard clauses.
- **Cấm hardcode:** Không ghi cứng IP, port, tài khoản DB hay secret trong code; đọc qua `server/Config.properties` (Java) hoặc `web/.env` / `web/config/app.json` (Web).
- **An toàn SQL:** Tuyệt đối **KHÔNG** tự ý import/chạy file `.sql` vào DB đang chạy và **KHÔNG** sửa tay file dump `database/schema/nrobakhi_common.sql`. Mọi migration mới đặt tại `database/migrations/` theo chuẩn `YYYY_MM_DD_NN_<mo_ta>.sql` (idempotent) và ghi vào `ai_agent/tracking/SQL_PATCHES.md`. Không chạy `DELETE FROM` không có `WHERE` xác định.

## 3. Chốt Chặn Riêng Cho Java Server (`server/`)
- **Classpath & Import:** Chỉ dùng JDK 21 chuẩn và đúng các file `.jar` hiện có trong `server/lib/` (xem `ai_agent/generated/java_map.md`; cấm `commons-lang3` hay lib ngoài). Mọi class ngoại package phải `import` tường minh ở đầu file — **CẤM** inline FQN trong thân code và cấm `import .*` bừa bãi.
- **Giao thức nhị phân bất biến:** Không đổi kiểu dữ liệu (`writeByte`/`Short`/`Int`/`UTF`), thứ tự ghi trong `Message`, hay phân nhánh `session.version`.
- **Đa luồng & vòng lặp game:**
  - Không tạo `new Thread` + `Thread.sleep` trong skill/pet/event; không gọi `map.run()` (game loop điều phối tập trung ở `Manager.initMap()`).
  - Duyệt danh sách `players`/`mobs`/`items` trong `Zone`/`Map` phải duyệt ngược (`for (int i = size - 1; i >= 0; i--)`) kèm check `null`.
  - Mọi giao dịch (`Trade`, `ShopService`, `ConsignShopService`, `InventoryService`) phải nguyên tử và khóa `synchronized` / `PlayerLockManager` để chống dup.
- **Toàn vẹn dữ liệu & biên số:** `item.itemOptions` không bao giờ `null` (khởi tạo `new ArrayList<>()`). Kiểm tra trần vàng `getLimitGold()` / `LIMIT_GOLD_MAX` (tránh tràn số âm), dùng `long` cho tiềm năng/sức mạnh, kiểm tra `size >= N` trước khi đọc/ghi mảng JSON `player`.
- **Anti-God-Class:** Logic mới của `UseItem` đưa vào 5 Handler trong `nro/services/func/useitem/`.

## 4. Chốt Chặn Riêng Cho Web Portal (`web/`)
- **Chuẩn PHP 8.x MVC:** 100% file trong `web/app/` và `web/tests/` có `declare(strict_types=1);` chuẩn `@PSR12`. **0 `SELECT *`**, **0 SQL trong Controller/Middleware**, không dùng superglobals ngoài `app/Core/`.
- **CSP & Bảo mật:** Cấm inline `<script>` thực thi và thuộc tính `on*` trong `views/`. Truyền dữ liệu PHP → JS qua `<script type="application/json">` hoặc `data-*`. Không lộ raw ID nội bộ; bảo vệ admin bằng `AdminMiddleware` + Admin PIN và `RateLimitMiddleware::adminWrite()`.
- **Đồng bộ Game (`GameServerBridge` ↔ `LocalAdminApi`):**
  - Dữ liệu gameplay/nội dung dùng cơ chế chờ đồng bộ thủ công `GameSyncQueue::syncOrQueue()` (đẩy theo thứ tự `item_options → items → shops → còn lại` khi bấm nút **Đồng bộ Game**).
  - Tác vụ tiền tệ/tài khoản/bảo trì giữ đồng bộ tức thời: khi player online (`server_login > 0`), khóa nguyên tử (`claimForOnlineSync`) + gọi `LocalAdminApi` kèm `idempotency_key`.

## 5. Kiểm Chứng Tự Động & Cập Nhật Bộ Nhớ Cuối Task (Definition of Done)
1. **Bắt buộc chạy kiểm tra trước khi báo hoàn thành:**
   - Java: `cmd /c "cd /d server && compile_check.bat"`; sinh const khi đổi dữ liệu: `python scripts/generate_consts.py` (chạy trong `server/`).
   - Web: `cd /d web` → `composer analyse`, `composer test`, và `node --check` trên các file JS đã sửa.
2. **Cập nhật bộ nhớ & bản đồ:**
   - Ghi thêm **3–5 dòng** vào `ai_agent/tracking/CURRENT_STATE.md`; nếu vượt **120 dòng**, đẩy mục cũ sang `ai_agent/tracking/archive/`.
   - Nếu có thêm/xóa file, route hoặc refactor lớn: chạy `python ai_agent/scripts/refresh_context.py` để làm mới `ai_agent/generated/`.
