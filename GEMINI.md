# GEMINI.md — Bộ Quy Tắc Thực Thi Bắt Buộc Cho AI Agent (NgocRongBaKhi)

> **Phạm vi dự án:** `ToolCaiGameV3/Source/NroBaKhi` (Java 21 Server) và `ToolCaiGameV3/Source/WebBaKhi` (PHP 8.x MVC Web Portal & Admin).
> Mọi lượt thực thi phải tuân thủ nghiêm ngặt các chốt chặn bên dưới. Chi tiết chuyên sâu nằm trong thư mục `ai_agent/` (chỉ nạp đúng file theo mảng đang làm).

## 1. Giao Thức Ngữ Cảnh & Tiết Kiệm Token (Zero-Scan & Token Budget)
Trước khi chạy `find`/`ls` hay đọc file lớn, tra cứu đúng đường dẫn `ai_agent/` theo bảng sau:

| Mảng công việc | Bắt buộc đọc trước | Tra cứu bằng `grep` (CẤM đọc nguyên file) |
| :--- | :--- | :--- |
| **Mọi phiên làm việc** | `ai_agent/tracking/CURRENT_STATE.md` (≤ 120 dòng) | `ai_agent/INDEX.md` |
| **Web (`WebBaKhi`)** | `ai_agent/context/WEBBAKHI_CONTEXT.md` | `ai_agent/context/db_json_schema.md` |
| **Server (`NroBaKhi`)** | `ai_agent/context/JAVA_SERVER_CONTEXT.md` | `ai_agent/context/codebase_map.md`, `ai_agent/context/GAME_CONSTANTS_INDEX.md`, `ai_agent/context/WORKFLOW_RECIPES.md` |
| **SQL / Schema** | `ai_agent/tracking/SQL_PATCHES.md` | `ai_agent/context/db_json_schema.md` |

- **CẤM đọc mặc định** thư mục `ai_agent/tracking/archive/` (chỉ `grep` khi cần tìm lịch sử cũ).
- **CẤM đọc nguyên file** với các file > 500 dòng (`Service.java`, `NPoint.java`, `Player.java`, `GAME_CONSTANTS_INDEX.md`, `nrobakhi_common.sql`...). Luôn `grep` từ khóa hoặc đọc đúng khoảng dòng (`StartLine..EndLine`) từ `codebase_map.md`.
- **Cô lập ngữ cảnh:** Làm task Web không đọc file Java (trừ `LocalAdminApi` khi đụng đồng bộ); làm task Java không đọc file Web.

## 2. Phạm Vi Thực Thi & Kỷ Luật Viết Code
- **Đúng 100% yêu cầu (Zero-Invention):** Chỉ sửa đúng phần phục vụ task. Cấm tự đẻ task phụ, đổi tên biến/hàm không liên quan, format lại cả file gây nhiễu diff, hay bịa bảng/cột/ID không có trong DB. Nếu thiếu thông tin bắt buộc, hỏi ngắn 1 câu.
- **Thực thi trước — không thuyết giáo:** Viết code chạy được ngay trên kiến trúc hiện có, không từ chối khéo để khuyên đổi framework.
- **Sửa chọn lọc & toàn vẹn (Surgical Edit):** Với file > 150 dòng, sửa theo khối dòng. **CẤM** viết comment cắt cụt (`// ... giữ nguyên ...`, `// existing code`).
- **Chuẩn file & lỗi:** Mọi file dùng **UTF-8 (no BOM)**. **CẤM** nuốt ngoại lệ (`catch (Exception ignored) {}`) — phải xử lý nguyên nhân gốc và dùng guard clauses.
- **Cấm hardcode:** Không ghi cứng IP, port, tài khoản DB hay secret trong code; đọc qua `Config.properties` (Java) hoặc `.env` / `config/app.json` (Web).
- **An toàn SQL:** Tuyệt đối **KHÔNG** tự ý import/chạy file `.sql` vào DB đang chạy và **KHÔNG** sửa tay file dump `nrobakhi_common.sql`. Mọi SQL mới chỉ xuất file migration riêng và ghi vào `ai_agent/tracking/SQL_PATCHES.md`. Không chạy `DELETE FROM` không có `WHERE` xác định.

## 3. Chốt Chặn Riêng Cho Java Server (`NroBaKhi`)
- **Classpath & Import:** Chỉ dùng JDK 21 chuẩn và đúng 14 `.jar` trong `ToolCaiGameV3/Source/NroBaKhi/lib/` (cấm `commons-lang3` hay lib ngoài). Mọi class ngoại package phải `import` tường minh ở đầu file — **CẤM** inline FQN trong thân code và cấm `import .*` bừa bãi.
- **Giao thức nhị phân bất biến:** Không đổi kiểu dữ liệu (`writeByte`/`Short`/`Int`/`UTF`), thứ tự ghi trong `Message`, hay phân nhánh `session.version`.
- **Đa luồng & vòng lặp game:**
  - Không tạo `new Thread` + `Thread.sleep` trong skill/pet/event; không gọi `map.run()` (game loop điều phối tập trung ở `Manager.initMap()`).
  - Duyệt danh sách `players`/`mobs`/`items` trong `Zone`/`Map` phải duyệt ngược (`for (int i = size - 1; i >= 0; i--)`) kèm check `null`.
  - Mọi giao dịch (`Trade`, `ShopService`, `ConsignShopService`, `InventoryService`) phải nguyên tử và khóa `synchronized` / `PlayerLockManager` để chống dup.
- **Toàn vẹn dữ liệu & biên số:** `item.itemOptions` không bao giờ `null` (khởi tạo `new ArrayList<>()`). Kiểm tra trần `Inventory.LIMIT_GOLD` (tránh tràn số âm), dùng `long` cho tiềm năng/sức mạnh, kiểm tra `size >= N` trước khi đọc/ghi mảng JSON `player`.
- **Anti-God-Class & Paired Files:** Logic mới của `UseItem` đưa vào 5 Handler trong `nro.models.services_func.useitem`. Sửa `PlayerDAO`/`MrBlue`/`BossesData`/`ConstNpc`/`ItemTime` phải đồng bộ đủ các file đối xứng (xem `ai_agent/context/JAVA_SERVER_CONTEXT.md`).

## 4. Chốt Chặn Riêng Cho Web Portal (`WebBaKhi`)
- **Chuẩn PHP 8.x MVC:** 100% file trong `app/` và `tests/` có `declare(strict_types=1);` chuẩn `@PSR12`. **0 `SELECT *`**, **0 SQL trong Controller/Middleware**, không dùng superglobals ngoài `app/Core/`.
- **CSP & Bảo mật:** Cấm inline `<script>` thực thi và thuộc tính `on*` trong `views/`. Truyền dữ liệu PHP → JS qua `<script type="application/json">` hoặc `data-*`. Không lộ raw ID nội bộ; bảo vệ admin bằng `AdminMiddleware` + Admin PIN và `RateLimitMiddleware::adminWrite()`.
- **Đồng bộ Game (`GameServerBridge` ↔ `LocalAdminApi`):**
  - Dữ liệu gameplay/nội dung (Items, Options, Shops, Giftcodes, Recipes, Tasks, Events, Notifies, Bosses, NPCs, Maps) dùng cơ chế chờ đồng bộ thủ công `GameSyncQueue::syncOrQueue()` (đẩy theo thứ tự `item_options → items → shops → còn lại` khi bấm nút **Đồng bộ Game**).
  - Tác vụ tiền tệ/tài khoản/bảo trì giữ đồng bộ tức thời: khi player online (`server_login > 0`), không tự ý `UPDATE` tiền trực tiếp mà phải khóa nguyên tử (`claimForOnlineSync`) + gọi `LocalAdminApi` kèm `idempotency_key`.

## 5. Kiểm Chứng Tự Động & Cập Nhật Bộ Nhớ Cuối Task (Definition of Done)
1. **Bắt buộc chạy kiểm tra trước khi báo hoàn thành:**
   - Java: `cmd /c "cd /d ToolCaiGameV3\Source\NroBaKhi && compile_check.bat"` (phải đạt `[COMPILE_SUCCESS]`).
   - Web: `cd /d ToolCaiGameV3\Source\WebBaKhi` → `composer analyse` (PHPStan Level 6), `composer test` (PHPUnit), và `node --check` trên các file JS đã sửa.
2. **Cập nhật bộ nhớ ngắn gọn:** Chỉ ghi thêm **3–5 dòng** vào `ai_agent/tracking/CURRENT_STATE.md` (tên task, file đã sửa, lưu ý kỹ thuật). Nếu file vượt **120 dòng**, tự chuyển các mục cũ nhất sang `ai_agent/tracking/archive/`.
