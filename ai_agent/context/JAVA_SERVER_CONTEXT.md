# JAVA_SERVER_CONTEXT.md — Kiến Trúc Game Server (`NroBaKhi`)

- **Đường dẫn:** `ToolCaiGameV3/Source/NroBaKhi` (Java 21, NetBeans Ant `build.xml`, build ra `NroBaKhi.jar`).
- **Kết nối DB:** MySQL qua HikariCP (`nro.data.LocalManager`: `getCommonConnection()` cho `nrobakhi_common` và `getConnection()` cho DB server riêng). Cấu hình tại `Config.properties`.
- **Mạng & Vòng lặp:** `Thread.ofVirtual()` cho kết nối mạng; `Manager.initMap()` điều phối tập trung `Zone.update()` theo batch 10 khu/giây (**TUYỆT ĐỐI KHÔNG gọi `map.run()`**).

## 1. HTTP Admin API nội bộ (`nro.server.admin.LocalAdminApi`)
Xác thực bằng `AdminAuthGuard` (Secret + Timestamp ±30s + HMAC-SHA256). Các endpoint đang hoạt động:
- `GET /api/admin/health` (`AdminServerHandler.health`) — online players, `rate_exp_server`, `max_player`, `maintenance_running`, `vs_item`.
- `POST /api/admin/server/config`, `/api/admin/server/maintenance` (`AdminServerHandler`).
- `POST /api/admin/player/kick`, `/api/admin/player/sync-account` (có `PlayerLockManager.withAccountLock` + `idempotency_key` TTL 24h), `/api/admin/player/send-gift` (hỗ trợ cả online vào hành trang/rương phụ lẫn offline transaction `FOR UPDATE`), `/api/admin/broadcast` (`AdminPlayerHandler`).
- `POST /api/admin/reload/{item-options,items,shops,giftcodes,events,notifies,tasks,recipes,bosses,npcs,mob-drops}` (`AdminReloadHandler` — atomic swap thread-safe).

## 2. Danh sách trắng 14 file `.jar` (`lib/`)
Chỉ dùng JDK 21 chuẩn và đúng 14 `.jar` sau (cấm `commons-lang3` hay lib ngoài):
`HikariCP-5.1.0.jar`, `apache-commons-lang.jar` (2.x), `gson-2.8.2.jar`, `json-simple-1.1.jar`, `java-json.jar`, `lombok.jar`, `mysql-connector-java8-5.1.23.jar`, `bson-5.1.3.jar`, `mongodb-driver-core-5.1.3.jar`, `mongodb-driver-sync-5.1.3.jar`, `log4j-1.2.17.jar`, `slf4j-api-2.0.0-alpha1.jar`, `slf4j-simple-2.0.0-alpha1.jar`.

## 3. Anti-God-Class & Cặp File Ràng Buộc (Paired Files)
- **Không viết dồn logic mới** vào các God Class: `ConstTask.java`, `Service.java`, `BossesData.java`, `NPoint.java`, `Player.java`.
- **Logic mới cho `UseItem.java`** tách vào 5 Handler trong `nro.models.services_func.useitem`: `ConsumableHandler`, `GiftBoxHandler`, `MiniPetHandler`, `SkillAndPetHandler`, `TeleportAndRadarHandler`.
- **Công thức ghép đồ:** Ưu tiên dùng `combine_recipes` / `CombineRecipeManager` (Single Source of Truth từ DB).
- **Cặp file phải sửa đồng bộ:**
  - `PlayerDAO.java` ↔ `MrBlue.java` & `ai_agent/context/db_json_schema.md` (39 cột JSON).
  - `BossesData.java` ↔ `BossID.java` & `BossManager.java`.
  - `ConstNpc.java` ↔ `NpcFactory.java`.
  - `ItemTime.java` ↔ `ItemTimeService.java` & `PlayerDAO.java` & `MrBlue.java`.

## 4. Lệnh kiểm chứng bắt buộc
```cmd
cmd /c "cd /d ToolCaiGameV3\Source\NroBaKhi && compile_check.bat"
```
Chỉ báo hoàn thành khi biên dịch sạch (`[COMPILE_SUCCESS]` hoặc 0 lỗi mới trên mọi file vừa chạm).
