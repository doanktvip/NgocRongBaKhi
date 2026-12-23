# JAVA_SERVER_CONTEXT.md — Kiến Trúc Game Server (`NroBaKhi`)

- **Đường dẫn:** `ToolCaiGameV3/Source/NroBaKhi` (Java 21, NetBeans Ant `build.xml`, xuất `NroBaKhi.jar`).
- **Bản đồ tự động (luôn chuẩn 100%):** Tra cứu package, số dòng và chỉ mục hàm tại `ai_agent/generated/java_map.md` (sinh tự động bằng `ai_agent/scripts/refresh_context.bat`).
- **Kết nối DB:** MySQL qua HikariCP (`nro.data.LocalManager`: `getCommonConnection()` cho `nrobakhi_common` và `getConnection()` cho DB server riêng). Cấu hình tại `Config.properties`.
- **Mạng & Vòng lặp:** `Thread.ofVirtual()` cho kết nối mạng; `Manager.initMap()` điều phối tập trung `Zone.update()` theo batch 10 khu/giây (**TUYỆT ĐỐI KHÔNG gọi `map.run()`**).

## 1. HTTP Admin API nội bộ (`nro.server.admin.LocalAdminApi`)
Xác thực bằng `AdminAuthGuard` (Secret + Timestamp ±30s + HMAC-SHA256). Các endpoint hiện hành (xem chi tiết tự động ở `ai_agent/generated/java_map.md`):
- `GET /api/admin/health` (`AdminServerHandler.health`).
- `POST /api/admin/server/config`, `/api/admin/server/maintenance` (`AdminServerHandler`).
- `POST /api/admin/player/kick`, `/api/admin/player/sync-account` (khóa `PlayerLockManager.withAccountLock` + `idempotency_key` TTL 24h), `/api/admin/player/send-gift` (hỗ trợ cả online & offline `FOR UPDATE`), `/api/admin/broadcast` (`AdminPlayerHandler`).
- `POST /api/admin/reload/{item-options,items,shops,giftcodes,events,notifies,tasks,recipes,bosses,npcs,mob-drops}` (`AdminReloadHandler` — atomic swap thread-safe).

## 2. Danh sách trắng `.jar` thực tế trong `lib/` (9 files)
Chỉ dùng JDK 21 chuẩn và đúng 9 file `.jar` hiện có trong `ToolCaiGameV3/Source/NroBaKhi/lib/` (cấm `commons-lang3`, MongoDB hay lib ngoài):
`HikariCP-5.1.0.jar`, `apache-commons-lang.jar` (2.x), `gson-2.8.2.jar`, `json-simple-1.1.jar`, `log4j-1.2.17.jar`, `lombok.jar`, `mysql-connector-java8-5.1.23.jar`, `slf4j-api-2.0.0-alpha1.jar`, `slf4j-simple-2.0.0-alpha1.jar`.

## 3. Anti-God-Class & Kiến Trúc Tầng Hiện Hành
- **Không viết dồn logic mới** vào các file lớn (`BossesData.java`, `NPoint.java`, `Player.java`, `Service.java`).
- **Tầng lưu trữ:** Đã chuyển sang `nro/repositories/` (`PlayerRepository`, `AccountRepository`, `ShopRepository`, `BossRepository`, `MapRepository`, `MobDropRepository`...) — không tìm `PlayerDAO.java`, `MrBlue.java` hay `ShopDAO.java` cũ.
- **Logic mới cho `nro/services/func/UseItem.java`:** Tách vào 5 Handler trong `nro/services/func/useitem/`: `ConsumableHandler`, `GiftBoxHandler`, `MiniPetHandler`, `SkillAndPetHandler`, `TeleportAndRadarHandler`.
- **Công thức ghép đồ:** Dùng `combine_recipes` / `CombineRecipeManager` (Single Source of Truth từ DB).
- **Cặp file cần giữ đồng bộ:** `BossesData.java` ↔ `BossID.java` & `BossManager.java`; `ConstNpc.java` ↔ `NpcFactory.java`; cấu trúc JSON `player` ↔ `PlayerRepository` & `ai_agent/context/db_json_schema.md`.

## 4. Lệnh kiểm chứng bắt buộc
```cmd
cmd /c "cd /d ToolCaiGameV3\Source\NroBaKhi && compile_check.bat"
```
