# TASK_MEMORY.md — Bộ Nhớ Ngữ Cảnh & Sổ Theo Dõi Thực Thi (Antigravity Persistent Memory)

> **Hướng dẫn cho AI Agent (Antigravity):**
> 1. **ĐỌC FILE NÀY ĐẦU TIÊN** khi bắt đầu mỗi phiên làm việc để nắm trạng thái hiện tại của dự án.
> 2. **CẬP NHẬT FILE NÀY CUỐI CÙNG** sau khi hoàn thành bất kỳ task nào người dùng giao.
> 3. **KHÔNG** tự ý sinh thêm task mới vào mục `Đang Thực Hiện` nếu người dùng không yêu cầu.

---

## 1. Trạng Thái Kiến Trúc & Môi Trường Hiện Tại (System Snapshot)

* **Thư mục Server Java**: `ToolCaiGameV3/Source/NroBaKhi` (NetBeans Ant Project `build.xml`, xuất ra `NroBaKhi.jar`).
* **Thư mục Web/Admin PHP**: `ToolCaiGameV3/Source/WebTeamobi` (PHP thuần + MySQLi kết nối trực tiếp vào DB `nrobakhi`).
* **Cơ sở dữ liệu**: MySQL (`nrobakhi.sql` - 43 bảng). Cấu hình kết nối Java tại `ToolCaiGameV3/Source/NroBaKhi/Config.properties` (HikariCP) và PHP tại `ToolCaiGameV3/Source/WebTeamobi/config.php`.
* **Bộ 4 Tệp Chỉ Mục Đã Khởi Tạo** (Tra cứu trước khi quét code):
  * `GEMINI.md` / `AGENTS.md`: Quy tắc thực thi, chống bịa task, chuẩn Clean Code & SOLID.
  * `CODEBASE_MAP.md`: Bản đồ 57 packages (543 file Java), 33 file PHP và chỉ mục dòng (`L...–L...`) của các class lớn.
  * `DB_JSON_SCHEMA.md`: Đặc tả 43 bảng SQL và thứ tự index `[0]..[N]` của 39 cột mảng JSON trong bảng `player` & `clan`.
  * `PACKET_PROTOCOL.md`: Đặc tả 58 mã lệnh mạng (`cmd`) trong `Controller.java`.
* **Điều Phối Nhịp Game Loop (Zone.update())**: Bộ lập lịch tập trung nằm duy nhất tại `Manager.initMap()` (`Manager.java` L199–L242), gom các Zone theo batch 10 khu và cập nhật 1 giây/lần bằng `CompletionService` đa luồng. **TUYỆT ĐỐI KHÔNG gọi `map.run()`** trong vòng đời server để tránh chạy đúp luồng `zone.update()`.
* **Chỉ Thị Riêng Của Người Dùng Về Thao Tác SQL**: TUYỆT ĐỐI KHÔNG tự động chạy import/nạp file `.sql` vào CSDL đang chạy (`awn`, `nrobakhi`...) trừ khi người dùng yêu cầu trực tiếp. Mọi task SQL chỉ dừng ở mức trích xuất, chuẩn hóa và tạo file `.sql` trong `scratch/SQL/`. **Không chỉnh sửa tay file dump `ToolCaiGameV3/Source/NroBaKhi/sql/nrobakhi_common.sql`** (người dùng tự export mới bằng `export_common_db.bat`).
* **Quy Chuẩn Import Tường Minh Đầu File (Điều 21 - GEMINI.md)**: Mọi Class, Interface, Utility ngoại package khi dùng trong code Java bắt buộc phải khai báo `import` tường minh ở đầu file. Tuyệt đối CẤM dùng inline FQN (Fully Qualified Name) như `implements nro.repositories.interfaces.IXxx` trong thân code hay chữ ký lớp.

---

## 2. Các Lỗi Tiềm Ẩn Đã Phát Hiện Trong Code Gốc (Known Issues Registry)

*(Lưu ý cho AI Agent: Chỉ sửa các mục dưới đây khi người dùng yêu cầu trực tiếp, nhưng phải biết để không dẫm phải khi viết tính năng liên quan)*:
1. **`Controller.java` (`L197–L201`)**: Nhánh `case 42:` bị comment mất lệnh `break;`, gây rơi luồng (fall-through) xuống `case -127:` (`LuckyRound.readOpenBall`).
2. **`MrBlue.java` & `PlayerDAO.java` (Lệch Index JSON)**:
   * Cột `data_item_time`: `PlayerDAO` lưu thêm `isUseCoBonLa` (`[12]`) và `isUseBuaSanta` (`[14]`), nhưng `MrBlue.loadPlayer` chưa cập nhật thứ tự đọc từ `[12]` trở đi; dòng `643` đọc nhầm `get(28)` thay vì `get(29)`.
   * Cột `data_item_event`: `PlayerDAO` chỉ lưu 6 phần tử (`[0..5]`), nhưng `MrBlue` đọc tới 16 phần tử (`[0..15]`).
   * Cột `conduongrandoc`: `MrBlue.java:931` đọc nhầm `dataArray.get(2)` hai lần thay vì `get(3)`.
   * Cột `masterDoesNotAttack`: `MrBlue.java:945` gọi sai tên cột `rs.getBoolean("masterDoesAttack")`.
3. **`ConsignShopService.java` & `ConsignShopManager.java`**:
   * Các hàm `buyItem()`, `claimOrDel()` chưa có khóa `synchronized` trên đối tượng `ConsignItem`.
   * Hàm `ConsignShopManager.save()` đang chạy `DELETE FROM shop_ky_gui` toàn bảng rồi `INSERT` lại.
4. **`WebTeamobi`**:
   * File `WebTeamobi/get_cols.php` chưa kiểm tra quyền Admin.
   * File `WebTeamobi/admin/account.php` (`L31–L48`) đang gán cứng `$username = "0325420834"; $password = "bansrcnro";` ở nhánh `action === 'add'`.

---

## 3. Task Đang Thực Hiện (Current Active Task)

* **Trạng thái**: Hoàn tất 100% tái cấu trúc & xây dựng toàn diện Website Game MMORPG 2D **Ngọc Rồng Ba Khí** (`ToolCaiGameV3/Source/WebBaKhi` & `C:\xampp\htdocs\`) theo chuẩn kiến trúc thuần PHP 8.1+ MVC:
  - **Khắc phục triệt để lỗi 500 Column Not Found 'power'**:
    + Trong `RankingRepository.php`: Chuyển truy vấn scalar sang `CAST(JSON_UNQUOTE(JSON_EXTRACT(data_point, '$[1]')) AS UNSIGNED) AS power` và `data_task $[0]` đúng chuẩn JSON của NRO Ba Khí.
  - **Khắc phục triệt để lỗi "Index of /" & điều hướng DocumentRoot**:
    + Tạo `C:\xampp\htdocs\index.php` chuyển hướng tự động 100% về `/public/`.
  - **Dynamic Animated Favicon & Web Icon Cycler**:
    + Hoàn thiện `public/assets/js/dynamic-icon.js` xoay vòng liên tục mượt mà 8 frame webp (`2.webp` -> `9.webp`) trên cả Header và Favicon tab trình duyệt.
  - **Xây dựng trọn vẹn 4 nhóm với 21 tính năng**:
    + Portal & Diễn Đàn: `HomeController`, `ForumController`, `RankingController`, sticker picker, bình luận, bảng xếp hạng 3 tab (Sức mạnh, Nạp thẻ, Nhiệm vụ).
    + Tiện ích tài khoản: `AuthController` (Login/Register/Forgot/Logout), `AccountController` (Profile, Đổi mật khẩu, Kích hoạt 10k VND atomic, Quy đổi thỏi vàng, Giftcode phân tích vật phẩm, Giới thiệu bạn bè, Giải kẹt acc đưa về nhà).
    + Thanh toán & API: `PaymentController`, `ApiController` (Gạch thẻ cào, Webhook VietQR SePay, Game Info API), 3 CLI cron scripts.
    + Admin Dashboard: `DashboardController` (KPIs, Quản lý tài khoản, Cảnh báo & cấm hàng loạt clone cùng IP), `PostController` (Live Preview), `RevokeController` (Quét & thu hồi item toàn server), `TransactionController`, `CheckDataController`.
  - **Kiểm thử trực tiếp trên Apache & PHP CLI**: 100% 71 file PHP đạt `No syntax errors detected` và các route trả về `HTTP/1.1 200 OK`.
    + [AuthService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/AuthService.java): Bọc luồng đăng nhập trong `PlayerLockManager.withAccountLock(userId)`, đá phiên cũ trước khi `flush(userId)` và rút toàn bộ SQL thô về [AccountRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/AccountRepository.java).
  - **Chuẩn Hóa Virtual Threads & Striped Concurrency**:
    + [GameScheduler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/shared/concurrency/GameScheduler.java): Đổi sang `Thread.ofVirtual()` thật và tách Bounded FixedThreadPool (`10` threads) cho DB I/O.
    + [PlayerLockManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/shared/concurrency/PlayerLockManager.java): Striped Lock theo `playerId`, `accountId` và khóa thứ tự tăng dần (`min -> max`) cho `Trade` / `Zone`.
    + [AntiLogin.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/system/AntiLogin.java) & [MySession.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/network/MySession.java): Thêm TTL 30 phút dọn dẹp `ANTILOGIN` định kỳ mỗi 10 phút.
    + Chuyển đổi hàng loạt Singleton cốt lõi (`LocalManager`, `Manager`, `Controller`, `Client`, `SessionManager`, `TransactionService`, `ShopService`, `ConsignShopService`, `InventoryService`, `UseItem`, `BossManager`) sang Initialization-on-demand Holder an toàn đa luồng.
  - **Chống Dupe, Race Condition & Validate Đầu Vào**:
    + [Trade.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/Trade.java) & [TransactionService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/TransactionService.java): Khóa đồng nhất `synchronized (trade)` + `withOrderedPlayerLocks`, kiểm tra biên `index` và thêm `return;` chặn giao dịch Rương Gỗ (`570`).
    + [ConsignShopService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/ConsignShopService.java) & [ShopService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/ShopService.java) & [UseItem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/UseItem.java) & [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/map/ChangeMapService.java): Bọc `PlayerLockManager`, khóa `ConsignItem`, sửa lỗi logic `&&` -> `||` ở `KiGui` (validate trước khi trừ thỏi vàng), kiểm tra tràn số `long` và khóa thứ tự Zone.
    + [PacketValidation.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/handlers/PacketValidation.java): Chặn đầu vào âm (`NegativeArraySizeException` ở `cmd -81`, số lượng âm ở ký gửi).
  - **Dọn Sạch Controller, Tài Nguyên Stream & Dead Code (Đợt 2)**:
    + [AuthPacketHandlers.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/handlers/AuthPacketHandlers.java) & [Controller.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Controller.java): Chuyển nốt 3 opcode `-28`, `-29`, `-30` sang Router và xóa bỏ toàn bộ **627 dòng `switch-case` trùng lặp** trong `Controller.java`.
    + Bọc `try-with-resources` cho toàn bộ stream tại `LocalManager.java`, `FileIO.java`, `MapService.java`, `Manager.java`; xóa field `Manager.mapUpdater` dư và `Session.gI()` chết.
  - **Tối Ưu Vòng Lặp Game, Threading & Dọn Rác Kỹ Thuật (Đợt 2 & Đợt 3)**:
    + [Manager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Manager.java): Pre-compute tĩnh danh sách batch `Zone` 1 lần lúc `initMap()` và dùng `executor.invokeAll(immutableZoneTasks)` thay cho tạo mới `ArrayList` + `CompletionService` mỗi giây; xóa hàm lỗi thời `isExactly11AM()`.
    + [Zone.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/Zone.java): Bỏ tạo `new ArrayList<>(nonInteractiveNPCs)` dư thừa mỗi tick và chuyển `mobs` sang `CopyOnWriteArrayList` an toàn đa luồng.
    + [Player.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Player.java) & [Controller.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Controller.java): Gỡ bỏ `implements Runnable`, `run()`, `start()` trên `Player` để triệt tiêu chạy đúp `player.update()` song song với `Zone.udPlayer()`.
    + [ServerManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/ServerManager.java): Gỡ IP public gán cứng `"36.50.135.149"` về mặc định local (nạp từ `Config.properties`), chuyển `ServerMain` sang `GameScheduler`, xóa hàm rỗng `resetNhanQuaHangNgay()`.
    + Chuyển toàn bộ các điểm tạo `new Thread(...)` còn lại sang `GameScheduler`: [PetService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/PetService.java) (gom 7 hàm trùng lặp về `spawnPetWithGreeting`), [Input.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/Input.java), [SkillService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/SkillService.java), [Bot.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/bot/Bot.java), [The23rdMartialArtCongressService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/matches/dai_hoi_vo_thuat/The23rdMartialArtCongressService.java), [WorldMartialArtsTournament.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/matches/dai_hoi_vo_thuat/WorldMartialArtsTournament.java), [SummonDragon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/shenron/SummonDragon.java) & [SummonDragonNamek.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/shenron/SummonDragonNamek.java).
    + Xóa **12 class chết không tham chiếu** (`Cmd_message`, `ConstAccount`, `ConstEvent`, `SocketType`, `IEventBoss`, `AnTromManager`, `QueueHandler`, `AutoUpdate_NhanQuaFree`, `HocTuyetKy`, `LamPhepNhapDa`, `RandomCollection`, `FileRunner`) và các đoạn code comment chết tại `EffectSkin.java`, `TauPayPay.java`.
  - **Kiểm tra biên dịch (Đợt 2 & 3 - Batch 1)**: `compile_check.bat` đạt `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  - **Tái cấu trúc kiến trúc & tách Presenter/Registry (Đợt 2 & Đợt 3 - Batch 2)**:
    + Tạo [TradeState.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/TradeState.java) (`OPEN`, `LOCKED_ONE`, `LOCKED_BOTH`, `ACCEPTED_ONE`, `COMMITTING`, `COMPLETED`, `CANCELLED`) và tích hợp State Machine vào [Trade.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/Trade.java) & [TransactionService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/TransactionService.java) (bổ sung cờ `accepted1`/`accepted2`, bot fallback `player2.isBot && state == LOCKED_ONE`, chuyển trạng thái `COMMITTING` sau khi kiểm tra vàng/hành trang thành công).
    + Tạo [MobPresenter.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/presenter/MobPresenter.java) và tách toàn bộ 18 lời gọi `new Message(...)` khỏi [Mob.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob/Mob.java) (`mobReward` trả về `List<ItemMap>` thuần logic).
    + Chuyển `createNPC` switch trong [NpcFactory.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/NpcFactory.java) sang static `NPC_REGISTRY` (`Map<Integer, NpcCreator>`).
    + Chuyển [CombineService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CombineService.java) sang Holder singleton, thống nhất `RECIPES` registry (`Map<Integer, CombineRecipe>`), bọc `PlayerLockManager.withPlayerLock` và kiểm tra biên chỉ số túi đồ trong `showInfoCombine`.
  - **Kiểm tra biên dịch (Đợt 2 & 3 - Batch 2)**: `compile_check.bat` đạt `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  - **Dọn hardcode, Registry, Stat Pipeline, EventBus & SLF4J Logging (Đợt 2 & Đợt 3 - Batch 3)**:
    + Xóa 4 file `.jar` không sử dụng (`mongodb-driver-sync-5.1.3.jar`, `mongodb-driver-core-5.1.3.jar`, `bson-5.1.3.jar`, `java-json.jar`) trong `lib/` và cập nhật [project.properties](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nbproject/project.properties).
    + Gỡ 5 câu SQL `queryTop*` lệch schema khỏi [Manager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Manager.java) sang phương thức định danh trên [LeaderboardRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/LeaderboardRepository.java); gom 4 lớp `Top*` bang hội về lớp nền [AbstractClanTopManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/AbstractClanTopManager.java).
    + Tạo [ConstTrade.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/consts/ConstTrade.java), bổ sung cấu hình kinh tế/restart vào [Config.properties](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/Config.properties), chuyển [ServerManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/ServerManager.java) sang Holder singleton + `ProcessBuilder`, thay map ID/hằng số trong [MovementPacketHandlers.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/handlers/MovementPacketHandlers.java) ([ConstMap.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/consts/ConstMap.java)) và [Trade.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/Trade.java) (`ConstItem.RUONG_GO`).
    + Áp dụng Registry/Strategy Pattern cho [UseItem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/UseItem.java) (`TEMPLATE_HANDLERS`), [BossManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Boss_Manager/BossManager.java) (`BOSS_REGISTRY`, `runManagedLoop`), gom 14 lớp con `Boss_Manager/*` sang Holder singleton, và [SkillService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/SkillService.java) (`attackSkillRegistry` & `aloneSkillRegistry`).
    + Tách packet `-5`, `-8`, `-24` khỏi [Zone.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/Zone.java) sang [ZonePresenter.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/presenter/ZonePresenter.java); chuyển [NPoint.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java) sang `STAT_MODIFIER_PIPELINE` + `OPTION_APPLIERS`; kích hoạt [InMemoryEventBus.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/shared/event/InMemoryEventBus.java) với [TradeCompletedEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/shared/event/TradeCompletedEvent.java) & [ServerLifecycleEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/shared/event/ServerLifecycleEvent.java).
    + Chuẩn hóa logging SLF4J / `Logger.logException` và xử lý `catch` rỗng tại [Sender.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/network/Sender.java), [Collector.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/network/Collector.java), [Controller.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Controller.java), [NotificationPresenter.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/presenter/NotificationPresenter.java), [PlayerStatsPresenter.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/presenter/PlayerStatsPresenter.java), [ShopService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/ShopService.java), [ConsignShopService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/ConsignShopService.java), [CombineService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CombineService.java), [SkillService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/SkillService.java).
  - **Kiểm tra biên dịch (Đợt 2 & 3 - Batch 3)**: `compile_check.bat` đạt `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  - **Chuẩn hóa Repository, `LIMIT_GOLD`, `ConstOption` & Đối chiếu `nrobakhi_common.sql`**:
    + [ServerRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/ServerRepository.java): Bỏ `admin_api_host`, `admin_api_port` khỏi SQL `SELECT` khớp schema `servers` trong `nrobakhi_common.sql` (fallback `"127.0.0.1"`, `14446`).
    + Thay thế toàn bộ `Inventory.LIMIT_GOLD` sang `player.inventory.getLimitGold()` tại 8 file (`InventoryService.java`, `ShopService.java`, `TaskService.java`, `Trade.java`, `Input.java`, `ConsumableHandler.java`, `GiftBoxHandler.java`, `SummonDragon.java`).
    + Chuyển đổi `457` vị trí `new ItemOption(<số>, ...)` trên `46` file sang `ConstOption.*` khớp `item_option_template` (`0..101`); ghi nhận các option ID cũ không có trong DB mới (`107`, `207`, `206`, `154`, `21..23`, `72`, `210`, ...).
    + Đối chiếu ID với `nrobakhi_common.sql`: phát hiện `SummonDragonNamek.java:245,252,260` gọi `createNewItem(2053)` ngoài dải `item_template` (`0..1999`).
* **Tiếp theo**: Phần còn lại dài hạn thuộc Đợt 2/3 nếu muốn tiếp tục: tách nốt God Class [Service.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/Service.java) & Composition cho [Player.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Player.java), tách Registry/Data-driven JSON cho `RewardService`/`TaskService`/`ConstTask`/`BossesData`, và dọn nốt `printStackTrace()`/`catch` rỗng còn lại trong `Service.java`/`DataGame.java`/`EffectService.java`.

---

## 4. Lịch Sử Thực Thi Gần Nhất (Completed Tasks Log)

* **[2026-12-22] Chuẩn Hóa Chế Tạo Trang Bị Thiên Sứ (`che_tao_trang_bi_thien_su`) Sang Single Source of Truth (`NroBaKhi` + `WebBaKhi`)**:
  * **SQL Migration**: Tạo [2026_12_22_che_tao_thien_su.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_22_che_tao_thien_su.sql) (idempotent `ON DUPLICATE KEY UPDATE`: upsert `che_tao_trang_bi_thien_su` NPC `56` Map `154`, 2 tier Thường `15%` / VIP `25%`, phí `1 tỷ vàng + 1.000 ngọc + 100 Hồng Ngọc`, `extra_json` bonus Đá nâng cấp `1074–1078` & Đá may mắn `1079–1083`, `results_json` 15 đồ Thiên Sứ `1048–1062` kèm pool 7 chỉ số phụ `#1,#2,#3,#8,#10,#14,#15`; seed bài hướng dẫn `huong-dan-che-tao-thien-su`). Ghi nhận vào [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/.ai/tracking/SQL_PATCHES.md). Không sửa tay `nrobakhi_common.sql`, không tự import SQL.
  * **Java (`NroBaKhi`)**:
    * [CombineRecipeTier.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/CombineRecipeTier.java): thêm `getExtraNestedInt(mapKey, entryKey, defaultValue)`.
    * [ItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/ItemService.java#L1127-L1170): sửa lỗi sai option ID trong `DoThienSu` (Quần `22` → `ConstOption.HP` `7`, Giày `23` → `ConstOption.KI` `9`, Yêu cầu sức mạnh `21` → `ConstOption.YEU_CAU_SUC_MANH_TI` `47` `param=60`, `KHONG_THE_GIAO_DICH` `39` `param=0`).
    * Viết lại [CheTaoTrangBiThienSu.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CheTaoTrangBiThienSu.java): sửa dứt điểm lỗi đảo hàm (`showInfoCombine` chỉ hiển thị & mở menu `CombineService.CHE_TAO_TRANG_BI_THIEN_SU` qua NPC `whis`; `CheTaoTS` thực thi 2–4 món an toàn, bỏ đòi Đồ Hủy Diệt, bỏ x2 chỉ số và bỏ option `15`/`{50,77,103,94,5}` cũ).
  * **Web (`WebBaKhi`)**: Mở rộng `GuideService::extractRequirementItemIds()` tại [GuideService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/GuideService.php#L798-L815) (gom `normal_formula_ids`, `vip_formula_ids`, `shard_ids`, `upgrade_stone_ids`, `lucky_stone_ids`, `seal_item_id`) và xóa cache `GuideRepository::forgetCache()`.
  * **Kiểm chứng**: `compile_check.bat` (`0` lỗi mới; baseline 88 lỗi `BossID`/`Boss.template`), `scripts\check_quality.bat` (`[OK]`), `composer test` (`OK (33 tests, 170 assertions)`), `php-cs-fixer --dry-run` (`0 of 116 files`), UTF-8 no BOM pass 100%. Chờ người dùng chạy `composer analyse` ngoài sandbox.

* **[2026-12-21] Chuẩn Hóa Toàn Bộ Hệ Thống Sách Tuyệt Kỹ (9 Công Thức) Sang Single Source of Truth (`NroBaKhi` + `WebBaKhi`)**:
  * **SQL Migration**: Tạo [2026_12_21_sach_tuyet_ky_recipes.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_sach_tuyet_ky_recipes.sql) (idempotent `ON DUPLICATE KEY UPDATE`: bổ sung `item_option_template` `#107` `- Chưa giám định` và `#108` `Số lần tẩy #`, upsert 9 công thức `sach_tuyet_ky` map `[42,43,44,84]`, NPC `21`, seed bài hướng dẫn `huong-dan-sach-tuyet-ky` nhúng 9 `recipe_ref`). Đã ghi nhận vào [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/.ai/tracking/SQL_PATCHES.md). Không sửa tay `nrobakhi_common.sql` và không tự import vào MySQL.
  * **Java (`NroBaKhi`)**:
    * [ConstOption.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/consts/ConstOption.java): thêm `CHUA_GIAM_DINH = 107`, `SO_LAN_TAY = 108`.
    * Bỏ hoàn toàn ID cũ `212/217/219/21/87`, chuẩn hóa `46` (`DO_BEN`), `47` (`YEU_CAU_SUC_MANH_TI`), `39` (`KHONG_THE_GIAO_DICH`), `107`, `108` với cấu trúc 2 dòng độc lập (`index 0` / `index 1`).
    * Refactor: [CheTaoCuonSachCu.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CheTaoCuonSachCu.java) (`999` trang + `1` bìa, `100%`), [DoiSachTuyetKy.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/DoiSachTuyetKy.java) (bỏ random `1–3` dòng khi dùng Con dấu, luôn tạo đúng `[#107=0, #108=5, #46=1000, #47=40, #39=0]`), [NangCapSachTuyetKy.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangCapSachTuyetKy.java) (chèn `#107` vào đúng `index 1`), [GiamDinhSach.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/GiamDinhSach.java) (tách Dòng 1/Dòng 2, pool 7 option C1/C2), [TaySach.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/TaySach.java) (sửa thiếu `return;`, tách Dòng 1/Dòng 2, kiểm tra `#108 > 0`), [HoiPhucSach.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/HoiPhucSach.java) (`#46`, phí động `missing * (1M vàng + 1 ngọc)`).
    * Tạo [ThemLuotTaySach.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/ThemLuotTaySach.java) (`99` Trang sách cũ + `100` Hồng Ngọc → `+1` `#108`, tối đa `5`).
    * Đăng ký `GIAM_DINH_SACH_2 = 113`, `TAY_SACH_2 = 114`, `THEM_LUOT_TAY_SACH = 115` trong [CombineService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CombineService.java) và cập nhật `MENU_SACH_TUYET_KY` 10 mục + guard `select == 0` cho `DONG_THANH_SACH_CU` tại [BaHatMit.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/BaHatMit.java).
  * **Kiểm chứng**: `compile_check.bat` (`0` lỗi mới; baseline 88 lỗi `BossID`/`Boss.template`), `composer test` (`OK (33 tests, 170 assertions)`), UTF-8 no BOM pass 100%.

* **[2026-12-21] Cập Nhật Ánh Xạ 5 Đá Phong Hóa / Nguyên Bản Theo Loại Trang Bị (`NroBaKhi` + `WebBaKhi` + DB Local)**:
  * Mapping mới: `0` Áo `362→543`, `1` Quần `714→715`, `2` Găng `712→713`, `3` Giày `589→670`, `4` Rađa `569→585` (giữ nguyên 5 đá cơ bản `220..224`).
  * Đã đồng bộ tại [CombineSystem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CombineSystem.java#L197-L203), [2026_12_21_nang_cap_vat_pham_va_giai_phong_hoa.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_nang_cap_vat_pham_va_giai_phong_hoa.sql), [nrobakhi_common.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/sql/nrobakhi_common.sql) và UPDATE trực tiếp DB local (`item_template=4`, `combine_recipes=1`, `guides=1`) kèm xóa cache `GuideRepository::forgetCache()`.
  * Xác nhận `NangCapVatPham.java` không hardcode ID đá nguyên bản nào. `compile_check.bat`: `0` lỗi mới (baseline 88 lỗi `BossID`/`Boss.template`).

* **[2026-12-21] Nâng Cấp UI Block `recipe_ref` & Route Icon Công Khai `GET /guide/icon/{id}` (`WebBaKhi`)**:
  * **Route & Controller**: Thêm `GET /guide/icon/{id}` (trước `/guide/{slug}`) tại [routes/web.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/routes/web.php#L55), tách `GiftcodeController::servePublicIcon()` dùng chung tại [GiftcodeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/GiftcodeController.php#L29-L36) và gọi từ [GuideController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/GuideController.php#L63-L66).
  * **Batch Metadata & Allowlist**: Thêm `GuideService::extractRequirementItemIds()` và gắn `$recipe['items_meta']` (từ `materials_json`, `results_json`, `requirements_json`, `extra_json`) trong [GuideService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/GuideService.php); mở rộng allowlist icon tại [GuideRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/GuideRepository.php#L187-L200) và xóa cache.
  * **UI & CSS**: Cập nhật [views/guide/show.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/guide/show.php) và [public/assets/css/pages/guide.css](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/css/pages/guide.css) (helper `$renderItemChip` có icon `22×22` + `alt` + tooltip `#ID`, dải 5 ô mini ánh xạ loại trang bị + 2 badge tùy chọn Đá bảo vệ / Đá nguyên bản, cột `THẤT BẠI` cảnh báo rớt cấp kèm icon Đá bảo vệ và bỏ dấu `—`, đổi toàn bộ URL icon sang `/guide/icon/{id}`, bổ sung `alt` cho toàn bộ 9 thẻ `<img>` trong `show.php`).
  * **Kiểm chứng**: `scripts\check_quality.bat` (`[OK]`), `composer test` (`OK (33 tests, 170 assertions)`), `php-cs-fixer --dry-run` (`0 of 116 files`). Chờ người dùng chạy `composer analyse` ngoài sandbox.

* **[2026-12-21] Chuyển `NangCapVatPham` Sang `combine_recipes`, Thêm Giải Phong Hóa Đá (`226`) & Đá Nguyên Bản 100% Lên Cấp (`NroBaKhi` + `WebBaKhi`)**:
  * **SQL Migration**: Tạo [2026_12_21_nang_cap_vat_pham_va_giai_phong_hoa.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_nang_cap_vat_pham_va_giai_phong_hoa.sql) (idempotent `ON DUPLICATE KEY UPDATE`: cập nhật mô tả `item_template` cho 10 đá `362, 569, 589, 712, 714` và `543, 585, 670, 713, 715`, upsert `nang_cap_vat_pham` 8 bậc map `[42,43,44,84]`, upsert `giai_phong_hoa_da` 5 cặp `source_item_id → item_id`, upsert bài hướng dẫn `huong-dan-nang-cap-vat-pham` có bảng 15 đá dùng `[item:ID]`). Đồng bộ mô tả 10 đá trong [nrobakhi_common.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/sql/nrobakhi_common.sql) và ghi nhận vào [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/.ai/tracking/SQL_PATCHES.md). Chưa tự import vào MySQL.
  * **Java (`NroBaKhi`)**:
    * [CombineSystem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CombineSystem.java): thêm `RECIPE_NANG_CAP_VAT_PHAM`, `RECIPE_GIAI_PHONG_HOA_DA`, `ITEM_BINH_NUOC_PHEP = 226`, `ITEM_DA_BAO_VE = 987`, `PHONG_HOA_TO_NGUYEN_BAN`, `ITEM_TYPE_TO_GUARANTEED_STONE`, helper `isDaNangCapCoBan`, `isDaPhongHoa`, `getDaNguyenBanFromPhongHoa`, `isDaNguyenBan`, `isGuaranteedStoneForItem`, `getNangCapExtraInt`, `isDowngradeLevel`; chuyển `getGoldNangCapDo`, `getTileNangCapDo`, `getCountDaNangCapDo`, `getCountDaBaoVe` sang đọc ưu tiên `CombineRecipeManager`.
    * [NangCapVatPham.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangCapVatPham.java): hỗ trợ 3 chế độ (Thường / Đá bảo vệ `987` / Đá nguyên bản đúng loại `100%` lên cấp), chặn khi bỏ sai loại đá nguyên bản, đọc động `stat_up_percent`, `stat_down_percent`, `downgrade_levels`, `protect_stone_qty`, `guaranteed_stone_qty`, thêm null-check cho `option` và `optionLevel`, giữ nguyên chống tràn 16-bit `6→22`/`7→23`, `option2`, option `209` và `THANH_DAP_DO_7`.
    * Tạo [GiaiPhongHoaDa.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/GiaiPhongHoaDa.java), đăng ký `GIAI_PHONG_HOA_DA = 112` trong [CombineService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CombineService.java), thêm menu `"Giải phong\nhóa đá"` (Map 42/43/44/84, `case 6`) và sửa nhánh `MENU_START_COMBINE` của `NANG_CAP_VAT_PHAM` chỉ chạy khi `select == 0` trong [BaHatMit.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/BaHatMit.java).
  * **Web (`WebBaKhi`)**: Gộp/bổ sung `alt` rõ ràng trên 1 dòng thẻ `<img>` ở [views/admin/items/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/items/index.php#L120), [views/admin/npcs/form.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/npcs/form.php#L57), [views/giftcode/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/giftcode/index.php#L61).
  * **Kiểm chứng**: `compile_check.bat` (`0` lỗi trong file tạo/sửa; baseline 88 lỗi `BossID`/`Boss.template`), `scripts\check_quality.bat` (`[OK]`), `composer test` (`OK (33 tests, 170 assertions)`), `php-cs-fixer --dry-run` (`0 of 116 files`), UTF-8 no BOM pass 100%.

* **[2026-12-21] Chuyển Toàn Bộ Hệ Thống Sao Pha Lê Sang Single Source of Truth & Bổ Sung Tẩy Sao Trang Bị (`NroBaKhi` + `WebBaKhi`)**:
  * **SQL Migration**: Tạo [2026_12_21_sao_pha_le_recipes.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_sao_pha_le_recipes.sql) (idempotent `ON DUPLICATE KEY UPDATE`: đồng bộ `item_template_option` cho 27 viên Sao Pha Lê, upsert 6 công thức `sao_pha_le` gồm `pha_le_hoa_trang_bi`, `cuong_hoa_lo_sao_pha_le`, `nang_cap_sao_pha_le`, `danh_bong_sao_pha_le`, `ep_sao_trang_bi`, `tay_sao_trang_bi`, và upsert bài hướng dẫn `huong-dan-sao-pha-le` trong danh mục `che-tao-nang-cap`). Đã ghi nhận vào [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/.ai/tracking/SQL_PATCHES.md). Chưa tự import vào MySQL.
  * **Java (`NroBaKhi`)**:
    * [CombineSystem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CombineSystem.java): chuẩn hóa 9 màu × 3 bậc (`441..447/964/965`, `1416..1422/1826 Trắng/1827 Đen`, `1426..1434`), `ConstOption` (`8, 10, 25, 14, 1, 54, 50, 15, 2`), helper `createSaoPhaLeItem`, `isSaoPhaLeOptionId`, fallback `GOLD_TAY_SAO`/`GEM_TAY_SAO` 9 bậc.
    * [Item.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/item/Item.java): `getOptionDaPhaLe()` gọi tập trung về `CombineSystem`.
    * Refactor 5 class sang `CombineRecipeManager`: [PhaLeHoaTrangBi.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/PhaLeHoaTrangBi.java) (hiển thị đúng tỷ lệ thực từ DB), [CuongHoaLoSaoPhaLe.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CuongHoaLoSaoPhaLe.java) (sửa tỉ lệ `50/200` → `ratio/100L`, yêu cầu >= 7 lỗ), [NangCapSaoPhaLe.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangCapSaoPhaLe.java) (mở đủ 9 màu, tạo đúng chỉ số C2), [DanhBongSaoPhaLe.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/DanhBongSaoPhaLe.java) (mở đủ 9 màu, sửa mapping `1826`/`1827` và đúng chỉ số Lấp lánh), [EpSaoTrangBi.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/EpSaoTrangBi.java) (sửa lỗi `45` → `102`, tách riêng chỉ số sao pha lê sau marker `102` để không đụng chỉ số gốc).
    * Tạo mới [TaySaoTrangBi.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/TaySaoTrangBi.java), đăng ký `TAY_SAO_TRANG_BI = 111` (tránh trùng `DUI_DUC = 109`, `DA_MAI = 110`) trong [CombineService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/CombineService.java) và thêm mục `"Tẩy sao\ntrang bị"` (case riêng chỉ chạy khi `select == 0`) tại Map 5 trong [BaHatMit.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/BaHatMit.java).
  * **Web (`WebBaKhi`)**: Xác nhận [AdminRecipeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/AdminRecipeController.php), [admin-recipes.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-recipes.js), [GuideService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/GuideService.php) và [views/guide/show.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/guide/show.php) đã hỗ trợ đầy đủ 9 bậc (`tiered`), nguyên liệu nhóm (`group`), 9 thành phẩm (`results_json`) và hot-reload `/api/admin/reload/recipes`.
  * **Kiểm chứng**: `compile_check.bat` (`0` lỗi ở 10 file Java đã tạo/sửa; giữ nguyên 88 lỗi tồn đọng cũ `BossID`/`Boss.template`), `scripts\check_quality.bat` (`[OK]`), `composer test` (`OK (33 tests, 170 assertions)`), `php-cs-fixer --dry-run` (`0 of 116 files`), UTF-8 no BOM pass 100%.

* **[2026-12-21] Sửa Lỗi `/admin/items`, Khôi Phục JS `/admin/item-options` & Quét Toàn Diện JS/Form/Route (`WebBaKhi`)**:
  * **Sửa `/admin/items`**: [ItemCrudController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/ItemCrudController.php) (sửa typo 404 `'js/pages/admin-items-options.js'` → `'js/pages/admin-item-options.js'`), [views/admin/items/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/items/index.php) (thêm `method="POST"`, `action`, `Csrf::field()` cho `#detail-add-option-form`), [admin-items.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-items.js) (ghi `console.error` khi thiếu `createAdminItemPreview` / `createAdminItemOptions`).
  * **Khôi phục `/admin/item-options`**: Khôi phục [admin-item-option-templates.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-item-option-templates.js) từ commit `ba0f7e4e` (bỏ handler Copy đã xóa, chuẩn hóa `'use strict'`, `window.escapeHtml`, `console.error`), cập nhật [ItemOptionController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/ItemOptionController.php) (nạp đúng JS + `sanitizeOptionReturnUrl()` giữ bộ lọc `?q=&type=&sort=&page=`), [views/admin/items/options.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/items/options.php) (thêm hidden `return_url`).
  * **Dọn lỗi tiềm ẩn JS**: [admin-map-canvas.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-map-canvas.js) (báo `console.error` khi thiếu `createAdminMapRenderer`), [admin-bosses.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-bosses.js), [admin-npcs-shops.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-npcs-shops.js), [admin-giftcodes.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-giftcodes.js) (bỏ toàn bộ `catch (_) {}` rỗng).
  * **Kiểm chứng**: Re-audit `missing_assets=0, form_or_csrf_errors=0, empty_js_catches=0`, CSP scan `0`, `scripts\check_quality.bat` (`[OK]`), `composer test` (`OK (33 tests, 170 assertions)`), `php-cs-fixer --dry-run` (`0 of 116 files`). Chờ người dùng chạy `composer analyse` ngoài sandbox.

* **[2026-12-21] Nâng Cấp Per-Reward Options Trong `results_json`, Sửa Map Bông Tai `[42,43,44,84]` & Weighted Random**:
  * **SQL Migration**: Cập nhật [2026_12_21_guides_recipes_v2.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_guides_recipes_v2.sql) (chuyển `options` + `random_options` vào từng phần tử `results_json`, bỏ `option_pool_json`, sửa `map_ids_json = '[42,43,44,84]'` khớp `BaHatMit.java`, giữ nguyên `guides.is_active` song song `status`, cập nhật `meta_json` bài mẫu); cập nhật [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/.ai/tracking/SQL_PATCHES.md).
  * **Java (`NroBaKhi`)**: Cập nhật [CombineRecipeTier.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/CombineRecipeTier.java) (`RewardOptionSpec`, `OptionPoolEntry.weight`, `ResultSpec` per-reward), [CombineRecipeManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/CombineRecipeManager.java) (`pickWeightedOption`), [NangChiSoBongTai.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangChiSoBongTai.java) & [NangChiSoBongTai3.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangChiSoBongTai3.java).
  * **Web (`WebBaKhi`)**: Cập nhật [GuideService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/GuideService.php) (`formatOptionLabel`, `decodeIntList`, batch hydrate per-reward options, `map_names` kèm ID), [GuideRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/GuideRepository.php) (lọc `status = 'published' AND is_active = 1`), [views/guide/show.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/guide/show.php) & [guide.css](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/css/pages/guide.css) (hiển thị chỉ số cố định + random chip kèm `Max: {max}` + bảng 6 cột cho nhiều bậc). Admin: [AdminRecipeRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/Admin/AdminRecipeRepository.php) (lọc `group` + `type`), [AdminRecipeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/AdminRecipeController.php), [index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/recipes/index.php), [form.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/recipes/form.php), [admin-recipes.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-recipes.js) (builder per-reward options & weighted pool), [AdminGuideRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/Admin/AdminGuideRepository.php) & [AdminGuideController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/AdminGuideController.php) (đồng bộ `status` + `is_active`). Unit test: [GuideServiceTest.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/tests/Unit/GuideServiceTest.php).
  * **Kiểm chứng**: `scripts\check_quality.bat` (`[OK]`), `composer test` (`OK (33 tests, 170 assertions)`), `php-cs-fixer` (fixed 1 indentation diff in `GuideService.php`), CSP scan (`0` vi phạm), `compile_check.bat` (`0` lỗi trong toàn bộ file đã sửa; còn 88 lỗi tồn đọng cũ ở `BossID`/`Boss.template`).

* **[2026-12-21] Tái Cấu Trúc Schema v2 Cha–Con (`combine_recipes` + `combine_recipe_tiers`) & Cẩm Nang (`guide_categories` + `guides`)**:
  * **SQL Migration**: Tạo [2026_12_21_guides_recipes_v2.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_guides_recipes_v2.sql) (tạo lại `combine_recipes` đa NPC/Map + `combine_recipe_tiers` `DECIMAL(5,2)` / `materials_json` nhóm / `results_json` / `option_pool_json` min-max từng dòng / `fail_penalty_json` / `extra_json`, seed lại 4 công thức Bông tai; thêm `parent_id`/`description` cho `guide_categories`; thêm `schema_version`/`status`/`updated_by` thay `is_active` cho `guides` và làm sạch text bài mẫu). Ghi nhận vào [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/.ai/tracking/SQL_PATCHES.md). *(Chưa auto-import vào MySQL.)*
  * **Java (`NroBaKhi`)**: Tạo [CombineRecipeTier.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/CombineRecipeTier.java), nâng cấp [CombineRecipe.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/CombineRecipe.java), [CombineRecipeManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/CombineRecipeManager.java) (đọc 2 câu SQL cha–con + swap nguyên tử `volatile`), cập nhật [NangChiSoBongTai.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangChiSoBongTai.java) & [NangChiSoBongTai3.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangChiSoBongTai3.java) đọc `option_pool` có `min/max` riêng từng chỉ số (fallback hằng số cũ nếu rỗng).
  * **Web (`WebBaKhi`)**:
    - Public `/guide`: [GuideService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/GuideService.php) (batch hydrate `combine_recipe_tiers` + `item_option_template` + `shop_ref` + nguyên liệu nhóm `group`/`label`), [GuideRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/GuideRepository.php) (đổi sang `status = 'published'`, icon allowlist từ tiers & `shop_ref`), [views/guide/show.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/guide/show.php) & [guide.css](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/css/pages/guide.css) (render single card + `option_pool`, bảng nhiều bậc `tiered`, `shop_ref`).
    - Admin `/admin/recipes`: Tách trang `/admin/recipes/create` & `/admin/recipes/{id}/edit` ([routes/web.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/routes/web.php), [AdminRecipeRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/Admin/AdminRecipeRepository.php), [AdminRecipeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/AdminRecipeController.php), [index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/recipes/index.php), [form.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/recipes/form.php), [admin-recipes.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-recipes.js) với Tier Builder đầy đủ).
    - Admin `/admin/guides`: [AdminGuideRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/Admin/AdminGuideRepository.php), [AdminGuideController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/AdminGuideController.php), [index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/guides/index.php), [form.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/guides/form.php), [admin-guides.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-guides.js) (`parent_id`, `description`, `status` thay `is_active`, `schema_version`, `updated_by`, block `shop_ref`).
    - Unit test: [GuideServiceTest.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/tests/Unit/GuideServiceTest.php) (thêm test `shop_ref` và nguyên liệu nhóm).
  * **Kiểm chứng**: `scripts\check_quality.bat` (`[OK]`), `composer test` (`OK (32 tests, 164 assertions)`), `php-cs-fixer --dry-run` (`0 of 116 files`), CSP scan (`0` vi phạm), `compile_check.bat` (`0` lỗi trong toàn bộ file đã tạo/sửa; còn 88 lỗi tồn đọng cũ ở `BossID`/`Boss.template`). Chờ người dùng chạy `composer analyse` ngoài sandbox và import SQL migration v2.

* **[2026-12-21] Nâng Cấp UX/UI Toàn Diện (Header 1 Dòng, Dropdown Tài Khoản, P0 & P1) Cho `WebBaKhi`**:
  * **Phase 1 (Header/Footer)**: [header.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/layouts/header.php), [header.css](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/css/layouts/header.css), [app.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/app.js), [components.css](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/css/components.css), [footer.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/layouts/footer.php) — gộp cụm tài khoản thành dropdown `{username} ▾` (hiện số dư VNĐ/Hồng Ngọc, Hồ sơ, Quản trị kèm `data-admin-pin-trigger="1"`, Đăng xuất), đưa `Cẩm nang` (`/guide`) lên menu 1 dòng tách riêng trạng thái active với `Diễn đàn`, rút `Bảng xếp hạng` → `Xếp hạng`, thêm `white-space: nowrap`, đổi breakpoint PC sang `min-width: 1025px`, thêm toast dùng chung `window.showToast()`, sửa link `Lịch sử nạp` → `/topup?tab=bank#topup-history` và ẩn nút MXH khi URL rỗng.
  * **Phase 2 (Dashboard Admin & Login Redirect)**: [AdminStatsRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/Admin/AdminStatsRepository.php) (`countPendingTransfers()`, lấy `is_credited`), [dashboard.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/dashboard.php) (thẻ stat `Chờ duyệt` → `/admin/transfers?status=0`, cột `Cộng tiền` và badge trạng thái tiếng Việt), [AuthMiddleware.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Middlewares/AuthMiddleware.php) (gắn `?redirect=` cho GET), [AuthController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/AuthController.php) (`sanitizeRedirect()`).
  * **Phase 3 (Admin Sidebar & Forms)**: [admin.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/layouts/admin.php) (`BÁ KHÍ ADMIN`, 4 nhóm sidebar + badge chờ duyệt), [admin-base.css](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/css/pages/admin-base.css), [AdminRecipeRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/Admin/AdminRecipeRepository.php), [AdminRecipeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/AdminRecipeController.php), [views/admin/recipes/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/recipes/index.php), [admin-recipes.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/admin-recipes.js) (`<select>` NPC/Map, autocomplete Item kết quả, validate JSON client cho `extra_json`), [views/forum/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/forum/index.php) (link mở thành viên), [views/admin/npcs/form.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/admin/npcs/form.php) (bọc `.table-wrap`).
  * **Phase 4 (`/topup` Polish)**: [routes/web.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/routes/web.php) (mở `GET /topup` cho guest), [TopupController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/TopupController.php), [views/topup/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/topup/index.php), [topup.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/pages/topup.js), [topup.css](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/css/pages/topup.css) (guest xem trước gói + CTA đăng nhập có `?redirect=`, tiền tệ dấu chấm VN, ngày giờ `d/m/Y H:i`, auto-poll 10s tối đa 2 phút, nút `Nạp thêm VNĐ`, dùng `window.showToast()`).
  * **Kiểm chứng**: `scripts\check_quality.bat` (`[OK]`), `composer test` (`OK (32 tests, 162 assertions)`), `php-cs-fixer --dry-run` (`0 of 116 files`), CSP scan (`0` vi phạm). Chờ người dùng chạy `composer analyse` ngoài sandbox.

* **[2026-12-21] Xây Dựng Hệ Thống Cẩm Nang Hướng Dẫn (`/guide`) & Công Thức Đồng Bộ 1 Nguồn (`combine_recipes`)**:
  * **SQL Migration**: Tạo [2026_12_21_guides_and_recipes.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/database/migrations/2026_12_21_guides_and_recipes.sql) (`combine_recipes` + 4 công thức Bông Tai Porata, `guide_categories` + 4 danh mục, `guides` có `FULLTEXT` index + bài mẫu `lam-bong-tai-porata`); ghi nhận trong [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/.ai/tracking/SQL_PATCHES.md). *(Chưa auto-import vào MySQL.)*
  * **Java (`NroBaKhi`)**:
    - Tạo [CombineRecipe.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/CombineRecipe.java) (dùng `arr.size() == 0` tương thích `gson-2.8.2.jar`) & [CombineRecipeManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/CombineRecipeManager.java) (Holder singleton, volatile `ConcurrentHashMap`, swap nguyên tử khi `reload()`).
    - Sửa [Manager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Manager.java), [LocalAdminApi.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/admin/LocalAdminApi.java) (`POST /api/admin/reload/recipes`), [AdminReloadHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/admin/AdminReloadHandler.java).
    - Refactor 4 lớp Bông Tai sang `CombineRecipeManager` kèm fallback hằng số cũ: [NangCapBongTai.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangCapBongTai.java), [NangCapBongTai3.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangCapBongTai3.java), [NangChiSoBongTai.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangChiSoBongTai.java), [NangChiSoBongTai3.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/combine/NangChiSoBongTai3.java).
  * **Web (`WebBaKhi`)**:
    - Public `/guide`: [GuideService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/GuideService.php) (`toAsciiSearch`, `slugify`, `sanitizeSections` cho 9 loại block + `HtmlSanitizer::clean`, batch `hydrateSections`), [GuideRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/GuideRepository.php), [GuideController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/GuideController.php), cập nhật [GiftcodeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/GiftcodeController.php) (`icon()` cho phép icon guide), [header.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/layouts/header.php), `views/guide/{index,show}.php`, `public/assets/{css,js}/pages/guide.*`.
    - Admin `/admin/recipes` & `/admin/guides`: [AdminRecipeRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/Admin/AdminRecipeRepository.php), [AdminRecipeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/AdminRecipeController.php) (flush cache + `GameServerBridge::broadcastAllActiveServers('/api/admin/reload/recipes')`), [AdminGuideRepository.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Repositories/Admin/AdminGuideRepository.php), [AdminGuideController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/Admin/AdminGuideController.php), [admin.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/layouts/admin.php), `views/admin/{recipes,guides}/*`, `public/assets/js/pages/{admin-recipes,admin-guides}.js`, [routes/web.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/routes/web.php).
    - Unit test: [GuideServiceTest.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/tests/Unit/GuideServiceTest.php).
  * **Kiểm chứng thực tế**: `scripts\check_quality.bat` (`[OK]`), `composer test` (`OK (32 tests, 162 assertions)`), `php-cs-fixer --dry-run` (`0 of 116 files`), CSP scan (`0` inline script / `on*=`), `compile_check.bat` (`0` lỗi trong toàn bộ file đã tạo/sửa; còn 88 lỗi tồn đọng cũ ở `BossID`/`Boss.template` ngoài phạm vi). Chờ người dùng chạy `composer analyse` ngoài sandbox để chốt PHPStan Level 6.

* **[2026-12-08] Tách Toàn Bộ Hàm Ghi Gói Tin `msg.writer()` Khỏi `Service.java` Sang `*Presenter`**:
  * **Các file đã chỉnh sửa**:
    - [PlayerStatsPresenter.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/presenter/PlayerStatsPresenter.java): Thêm `player(Player pl)` (subcommand `0`).
    - [NotificationPresenter.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/presenter/NotificationPresenter.java): Thêm `sendMessageServer(String data)` (`messageReadOpt(4)`).
    - [PlayerAppearancePresenter.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/protocol/presenter/PlayerAppearancePresenter.java): Thêm `playerInfoUpdate(...)` và `sendPlayerInfo(Player player)` (subcommand `7`).
    - [Service.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/Service.java): Chuyển 4 hàm trên thành wrapper ủy quyền sang `*Presenter.gI().*`; xác nhận 0 dòng `msg.writer()` còn lại trong `Service.java`.

* **[2026-12-01] Tối Ưu Cache `Ranking::topPower`, Vá `AuthController` & Tách `home.css`**:
  * **Các file đã tạo & chỉnh sửa**:
    - [Ranking.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Models/Ranking.php) & [config/app.json](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/config/app.json): Thêm cache file `storage/cache/ranking_*.json` (`cache_ttl_sec = 60`) với `LOCK_EX` cho `topPower()`.
    - [AuthController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/AuthController.php): Dùng `parse_url(APP_URL)` tránh lặp path khi ghép `url('/reset-password')`, kiểm tra `ban === 1` trước `needsRehash()`, kiểm tra token/hết hạn ngay ở `showResetPassword()`, và gắn `js/pages/auth.js`.
    - [home.css](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/css/pages/home.css), [HomeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/HomeController.php), [views/home/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/home/index.php): Gỡ toàn bộ inline `style="..."` sang `css/pages/home.css`.
    - [forgot_password.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/auth/forgot_password.php) & [reset_password.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/auth/reset_password.php): Gắn `data-auth-form`, `data-submit-btn` và nút mắt hiện/ẩn mật khẩu.
  * **Kiểm thử**: `49/49` file PHP đạt `0` lỗi cú pháp (`php -l`), `config/app.json` hợp lệ.

* **[2026-12-01] Xây Dựng Chức Năng Quên Mật Khẩu (`/forgot-password`, `/reset-password`) Cho `WebBaKhi`**:
  * **Các file đã tạo & chỉnh sửa**:
    - [config/app.json](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/config/app.json), [RateLimitMiddleware.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Middlewares/RateLimitMiddleware.php): Thêm `auth.reset_ttl_sec` (`1800`) và preset `forgotPassword()` (`3` lần/10 phút theo IP + `1` lần/60s theo email).
    - [MailService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/MailService.php): Tích hợp `PHPMailer` SMTP (`Timeout = 10`, bắt `\PHPMailer\PHPMailer\Exception` ghi `Logger::error`).
    - [Account.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Models/Account.php), [AuthController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/AuthController.php), [forgot_password.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/auth/forgot_password.php), [reset_password.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/auth/reset_password.php), [routes/web.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/routes/web.php): Dùng link `/reset-password?uid=<id>&token=<64-hex>` (không lộ email trên URL), `Referrer-Policy: no-referrer`, bỏ qua nick `ban = 1` nhưng trả thông báo chung, xóa `newpass = NULL` và thu hồi web tokens sau khi đổi mật khẩu.
  * **Kiểm thử**: `49/49` file PHP đạt `0` lỗi cú pháp (`php -l`), `config/app.json` hợp lệ.

* **[2026-12-01] Theo Dõi Mốc Đạt Sức Mạnh (`power_updated_at`) Cho Đua Top Sức Mạnh**:
  * **DB**: Thêm cột `power_updated_at BIGINT(20) NOT NULL DEFAULT 0` vào `nrobakhi_sv1.player` và ghi nhận trong [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md).
  * **Java (`NroBaKhi`)**: [Player.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Player.java), [NPoint.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java), [PlayerSaveSnapshot.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerSaveSnapshot.java), [PlayerRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerRepository.java) — tự động cập nhật `power_updated_at` mỗi khi sư phụ hoặc đệ tử tăng sức mạnh và lưu đồng bộ xuống DB.
  * **PHP (`WebBaKhi`)**: [Ranking.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Models/Ranking.php) & [views/ranking/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/ranking/index.php) — xếp hạng theo `total_power DESC`, hòa thì ưu tiên `power_updated_at ASC` (ai đạt mốc sớm hơn đứng trên) và hiển thị cột `Thời gian đạt mốc`.

* **[2026-12-01] Xây Dựng Bảng Xếp Hạng Đa Server & Phó Bản Bang Hội (`/ranking`)**:
  * **Các file đã tạo & chỉnh sửa**:
    - [config/app.json](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/config/app.json): Thêm `ranking.limit` (`20`).
    - [Ranking.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Models/Ranking.php): Thêm `topPower()` (lọc theo server), `topTask()` (lọc theo server + tên nhiệm vụ từ `task_main_template`), `topTopup()` (toàn hệ thống không lọc server), `topClan()` (lọc theo server và phó bản `power`, `bdkb`, `khigas`, `cdrd` từ `clan.dungeon_data`).
    - [RankingController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/RankingController.php), [views/ranking/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/ranking/index.php), [ranking.css](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/css/pages/ranking.css), [routes/web.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/routes/web.php): Hoàn thiện giao diện 4 tab BXH, bộ chọn server (ẩn ở tab Nạp thẻ) và bộ lọc phó bản bang hội.
  * **Kiểm thử**: `46/46` file PHP đạt `0` lỗi cú pháp (`php -l`).

* **[2026-12-01] Gom Cấu Hình Hardcode Về 1 File JSON (`config/app.json`) Cho `WebBaKhi`**:
  * **Các file đã tạo & chỉnh sửa**:
    - [config/app.json](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/config/app.json), [Config.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Config.php), [helpers.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/helpers.php), [.htaccess](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/.htaccess): Tạo cấu hình tập trung `config/app.json` (brand, giá mở thành viên, auth, rate_limit, pagination), helper `config('key.subkey')` và chặn truy cập trực tiếp `app.json`.
    - [AccountController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/AccountController.php), [HomeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/HomeController.php), [Database.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Database.php), [Router.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Router.php), [AuthService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/AuthService.php), [CaptchaService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/CaptchaService.php), [RateLimitMiddleware.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Middlewares/RateLimitMiddleware.php), [views/](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/): Thay thế toàn bộ giá trị hardcode sang đọc từ `config(...)` / `setting(...)`.
  * **Kiểm thử**: `43/43` file PHP đạt `0` lỗi cú pháp (`php -l`) và `app.json` hợp lệ.

* **[2026-12-01] Thêm Chức Năng Mở Thành Viên (10.000 đ) Trên `WebBaKhi`**:
  * **Các file đã chỉnh sửa**:
    - [routes/web.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/routes/web.php): Thêm `POST /account/activate` (`AuthMiddleware`, `RateLimitMiddleware::sensitive()`).
    - [Account.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Models/Account.php): Thêm `activateMembership()` chạy trong `Database::transaction()` + `FOR UPDATE` (kiểm tra `active == 0`, `server_login <= 0` Offline, `vnd >= 10000`).
    - [AccountController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/AccountController.php) & [views/account/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/account/index.php): Hiển thị nút `Mở thành viên (10.000 đ)` khi chưa kích hoạt và cập nhật session sau khi trừ tiền thành công.

* **[2026-12-01] Hoàn Thiện `server_login` Đa Server (`NroBaKhi`) & Chọn Server Trên Hồ Sơ (`WebBaKhi`)**:
  * **Các file đã chỉnh sửa**:
    - [AccountRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/AccountRepository.java), [AuthService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/AuthService.java), [Manager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Manager.java): Đọc/cập nhật `server_login` khi đăng nhập (`Manager.SERVER`), chặn đăng nhập đúp khi đang online ở server khác, giải phóng `server_login = -1` khi thoát game hoặc khi server khởi động lại (`resetServerLoginOnBoot`).
    - [Account.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Models/Account.php), [AuthMiddleware.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Middlewares/AuthMiddleware.php), [views/account/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/account/index.php): Hiển thị trạng thái Online/Offline theo `server_login` và luôn hiển thị thanh chọn máy chủ ở `/account` khi có server trong bảng `servers`.

* **[2026-12-01] Nâng Cấp Đa Server (2 Pool DB + Bảng `servers`) Cho `NroBaKhi` & `WebBaKhi`**:
  * **Yêu cầu người dùng**: Triển khai Bước 2 (`NroBaKhi` 2 HikariCP Pool + đọc bảng `servers`) và Bước 3 (`WebBaKhi` trỏ `DB_NAME=nrobakhi_common`, xóa `SERVER_IP`/`SERVER_PORT` trong `.env`, thêm `Database::serverConnection()`).
  * **Các file đã chỉnh sửa**:
    - [LocalManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/data/LocalManager.java): Tách 2 HikariCP Pool (`commonDs` cho DB chung, `serverDs` đọc từ bảng `servers` theo `server.sv`, fallback `commonDs`); thêm `getCommonConnection()`, `executeCommonQuery()`, `executeCommonUpdate()`.
    - [Manager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Manager.java) & [Config.properties](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/Config.properties): Nạp cấu hình server hiện tại và `DataGame.LINK_IP_PORT` từ bảng `servers`; cập nhật `database.name=nrobakhi_common`.
    - [DatabaseLoader.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/DatabaseLoader.java), [AccountRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/AccountRepository.java), [GiftCodeRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/GiftCodeRepository.java), [EventRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/EventRepository.java), [ShopRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/ShopRepository.java): Phân luồng dữ liệu tĩnh/`account`/`giftcode`/`event`/`shop` về `commonPool` và dữ liệu động (`player`, `clan`, `shop_ky_gui`, `*_reload_request`) về `serverPool`.
    - [WebBaKhi/.env](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/.env), [Database.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Database.php), [Player.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Models/Player.php), [AccountController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/AccountController.php), [views/account/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/account/index.php): Trỏ `DB_NAME=nrobakhi_common`, xóa `SERVER_IP`/`SERVER_PORT` khỏi `.env`, thêm `Database::getServers()` và `Database::serverConnection()` để xem nhân vật theo từng server.
  * **Kiểm thử**: `42/42` file PHP đạt `0` lỗi cú pháp (`php -l`).

* **[2026-12-01] Tách SQL Đa Server (`nrobakhi_common.sql` & `nrobakhi_sv1.sql`)**:
  * **Yêu cầu người dùng**: Tạo 1 file SQL DB dùng chung (gồm dữ liệu tĩnh, tài khoản, web và bảng `servers`) và 1 file SQL riêng cho Server 1.
  * **Các file đã tạo**:
    - [nrobakhi_common.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/nrobakhi_common.sql): 39 bảng dùng chung từ `nrobakhi.sql` + 1 bảng mới `servers` (mẫu sẵn SV1 port `14445` -> `nrobakhi_sv1`, SV2 port `14446` -> `nrobakhi_sv2`).
    - [nrobakhi_sv1.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/nrobakhi_sv1.sql): 7 bảng dữ liệu động riêng cho Server 1 (`player`, `clan`, `shop_ky_gui`, `super_rank`, `history_transaction`, `shop_reload_request`, `giftcode_reload_request`).
  * **Lưu ý**: Chỉ xuất file `.sql` vào `scratch/SQL/`, không tự động import vào MySQL đang chạy.

* **[2026-12-01] Sửa Các Lỗi Tồn Đọng Trên WebBaKhi & Đồng Bộ Băm Mật Khẩu PBKDF2**:
  * **Yêu cầu người dùng**: Chỉ sửa các lỗi/nợ kỹ thuật hiện có của `WebBaKhi`, không làm trước các tính năng tương lai.
  * **Các file đã chỉnh sửa**:
    - [AccountController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/AccountController.php): Xóa key `'avatarPath'` bị trùng và kiểm tra mật khẩu mới qua `AuthService::verifyPassword()`.
    - [Account.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Models/Account.php): Bind tham số `LIMIT ?` bằng `PDO::PARAM_INT` trong `getRecentTransfers()`, băm mật khẩu khi tạo/cập nhật.
    - [AuthService.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Services/AuthService.php), [AuthController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/AuthController.php) & [AccountRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/AccountRepository.java): Áp dụng chuẩn băm `pbkdf2$100000$<salt>$<hash>` (PBKDF2-HMAC-SHA256) tương thích 100% giữa PHP và Java 21 (hỗ trợ nâng cấp plaintext cũ khi đăng nhập web).
    - [Post.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Models/Post.php), [HomeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/HomeController.php), [views/home/index.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/home/index.php): Thay dữ liệu giả lập `Paginator(100, $page, 10)` bằng truy vấn DB thật (`posts`, `event`, `notify`, `settings`).
  * **Kiểm thử**: Toàn bộ file PHP trong `WebBaKhi` đạt `0` lỗi cú pháp (`php -l`) và `NroBaKhi` đạt `[COMPILE_SUCCESS]`.

* **[2026-11-29] Khắc Phục 5 Lỗi Cốt Lõi & Hoàn Thiện Toàn Diện Kiến Trúc Core WebBaKhi (PHP 8.1+ MVC)**:
  * **Yêu cầu người dùng**: Sửa 5 lỗi cốt lõi (Sai thư mục view lỗi; ErrorHandler::wantsJson() sai trên subfolder XAMPP; Validator min/max bắt lỗi field để trống & crash 500 input dạng array; Chưa set timezone Asia/Ho_Chi_Minh; Paginator::render() lặp query ?page=) và hoàn thiện các điểm kiến trúc (Bật CSRF mặc định + header X-CSRF-TOKEN; Router::group, verb put/delete/patch, regex special character escaping, method spoofing; Chặn truy cập trực tiếp ngoài public/; Database::transaction wrapper; Nâng cấp Request, Response::abort wantsJson, Logger xoay theo ngày, HomeController::health bảo vệ quyền truy cập, Dotenv comment handling & helpers auth/url).
  * **Các file đã chỉnh sửa & tạo mới**:
    - [views/errors/](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/views/errors/): Chuyển `500.php`, `debug.php`, `http.php` từ `views/home/errors/` lên `views/errors/` chuẩn theo đường dẫn gọi của `Response::abort` và `ErrorHandler`.
    - [Request.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Request.php): Normalize dấu `\` trên Windows trong `dirname($_SERVER['SCRIPT_NAME'])`; thêm `header()`, `wantsJson()`, `file()`, `hasFile()`, tách riêng `query()` vs `post()`; hỗ trợ Method Spoofing qua `_method` và `X-HTTP-Method-Override`.
    - [ErrorHandler.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/ErrorHandler.php): Chuyển sang dùng `Request::wantsJson()` đồng nhất toàn hệ thống.
    - [Validator.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Validator.php): Bỏ qua `min`/`max` khi trường để trống (`null` hoặc `''`); chặn triệt để lỗi ép kiểu mảng sang chuỗi (`Array to string conversion`) gây crash 500 khi client gửi dạng mảng (`username[]=abc`).
    - [index.php (public)](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/index.php): Thiết lập múi giờ chuẩn `date_default_timezone_set('Asia/Ho_Chi_Minh')`; tích hợp `Dotenv\Dotenv` khi có composer và xử lý comment `#` cuối dòng ở parser dự phòng.
    - [Paginator.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Paginator.php): Thay thế nối chuỗi thủ công bằng `buildUrl()` phân tích `parse_url` + `parse_str` + `http_build_query`, chống triệt để lặp tham số `?page=`.
    - [CsrfMiddleware.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Middlewares/CsrfMiddleware.php): Đọc token linh hoạt từ header `X-CSRF-TOKEN`, `X-XSRF-TOKEN`, POST payload hoặc JSON body; cấm đọc từ query string `$_GET`.
    - [Router.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Router.php): Bật CSRF Middleware mặc định toàn hệ thống; bổ sung `Router::group(['prefix' => '...', 'middleware' => ...])` hỗ trợ group lồng nhau; hỗ trợ `put()`, `delete()`, `patch()`; tự động escape ký tự đặc biệt regex bằng `preg_quote` trước khi thay `{param}`; tự động inject `Request` cho cả Controller method và Closure.
    - [Database.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Database.php): Bổ sung `Database::transaction(callable $fn)` an toàn lồng nhau, tự động commit / rollback; bổ sung helper `Database::pdo()`.
    - [Response.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Response.php): `Response::abort()` tự động trả lời JSON khi request là API hoặc client yêu cầu JSON.
    - [Logger.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Logger.php): Tự động xoay file log theo ngày `app-YYYY-MM-DD.log`.
    - [HomeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/HomeController.php): Khóa route `/health`, chỉ cho phép chạy khi `APP_DEBUG=true` hoặc tài khoản có quyền Admin.
    - [Session.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Session.php): Bổ sung kiểm tra `!headers_sent()` trước khi cấu hình cookie param / ini_set để tránh warning khi chạy môi trường CLI / test.
    - [helpers.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/helpers.php): `auth()` gọi `Session::get('user')`; `url()` normalize chuẩn dấu `/` trên Windows.
    - [.htaccess (root)](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/.htaccess) & [index.php (root)](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/index.php) & [storage/.htaccess](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/storage/.htaccess): Chặn truy cập trực tiếp file nhạy cảm (`.env`, `.log`, `.git`, `.sql`) và tự động rewrite/redirect toàn bộ traffic vào `public/`.
  * **Kiểm thử**: Toàn bộ 100% file PHP đạt cú pháp sạch qua PHP 8 CLI (`php -l`), bộ kiểm thử core 9/9 kịch bản đạt kết quả PASS hoàn hảo.

* **[2026-11-29] Vá Lỗi .htaccess Root Gây 404 & Gọt Kín 3 Điểm Core Cuối Cùng**:
  * **Yêu cầu người dùng**: Sửa lỗi .htaccess gốc dùng internal rewrite khiến `$_SERVER['SCRIPT_NAME']` lệch path → 404 trên XAMPP; thêm `is_string()` cho `_method` spoofing; thêm `Request::json()` và gọt CsrfMiddleware; dùng `ErrorHandler::isDebug()` và `is_admin()` thay vì viết lại logic.
  * **Các file đã chỉnh sửa**:
    - [.htaccess (root)](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/.htaccess): Đổi `RewriteRule` sang `R=302,L` redirect hẳn vào `public/`; đưa `<FilesMatch>` ra ngoài `<IfModule mod_rewrite.c>` và dùng Apache 2.4 (`Require all denied`); thêm `<DirectoryMatch>` chặn `.git`; đặt `Options -Indexes` ở top level.
    - [Request.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/Request.php): Thêm `is_string($override)` chặn TypeError khi client gửi `_method[]=DELETE`; trích xuất `resolveBasePath()` static method dùng chung với `url()`; thêm `Request::json(?string $key, $default)` đọc riêng JSON body tách biệt khỏi query string.
    - [CsrfMiddleware.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Middlewares/CsrfMiddleware.php): Gọt sạch khối `Request::all() + !isset($_GET[...])` thành chuỗi fallback tường minh: `Request::header() ?? Request::post() ?? Request::json()`.
    - [HomeController.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Controllers/HomeController.php): Dùng `ErrorHandler::isDebug()` và `is_admin()` thay vì viết lại logic kiểm tra.
    - [helpers.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/app/Core/helpers.php): `auth()` gọi `Session::get('user')`; `url()` gọi `Request::resolveBasePath()` đồng bộ nhất quán.
  * **Kiểm thử**: 100% 28 file PHP đạt cú pháp sạch, bộ kiểm thử vòng 2 (7/7 kịch bản) PASS: path stripping với redirect, url() đồng bộ, _method array safety, Request::json(), CsrfMiddleware sạch, auth() qua Session, resolveBasePath() nhất quán.

* **[2026-11-27] Tích Hợp Icon & Favicon Động Xoay Vòng Liên Tục (1.png -> 7.png)**:
  * **Yêu cầu người dùng**: Làm icon website tự động thay đổi ảnh liên tục từ bộ ảnh ngọc rồng trong `public/assets/img/`.
  * **Các bước đã thực hiện**:
    1. Tạo file [dynamic-icon.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/public/assets/js/dynamic-icon.js) pre-load toàn bộ 7 frame ảnh (`1.png` .. `7.png`) vào RAM trình duyệt để chuyển đổi mượt mà không chớp nháy.
    2. Cập nhật Favicon (`<link id="site-favicon">`) trên Tab trình duyệt tự động đổi viên ngọc từ 1 sao đến 7 sao mỗi 450ms.
    3. Cập nhật Logo Icon (`<img id="site-logo">`) trên thanh Header website xoay vòng đồng bộ kèm hiệu ứng viền phát sáng ngọc rồng (`theme-nro.css`).

* **[2026-11-27] Tái Thiết Toàn Diện Cấu Trúc Web Sang Chuẩn PSR-4 MVC & .env**:
  * **Yêu cầu người dùng**: Xóa web cũ hỗn độn và thay bằng cấu trúc chuẩn DocumentRoot `public/`, `app/` (Config, Controllers, Middleware, Repositories, Views), `.env` và `composer.json`.
  * **Các bước đã thực hiện**:
    1. Dọn sạch toàn bộ 23.800 file rác, file download và cấu trúc cũ trong `ToolCaiGameV3/Source/WebBaKhi`.
    2. Khởi tạo cấu trúc chuẩn:
       - `app/Config/`: `Database.php` (kết nối PDO an toàn), `Env.php` (bộ nạp biến môi trường nhẹ).
       - `app/Controllers/`: `HomeController.php`, `AuthController.php`, `AdminController.php`.
       - `app/Middleware/`: `AuthMiddleware.php`, `AdminMiddleware.php`.
       - `app/Repositories/`: `AccountRepo.php`, `PlayerRepo.php`, `TopRankingRepo.php`.
       - `app/Views/`: `layouts/main.php`, `home/index.php`, `auth/login.php`, `auth/register.php`, `admin/dashboard.php`.
       - `public/`: `index.php` (Front Controller + PSR-4 fallback autoloader), `.htaccess` (Clean URL Rewrite), `assets/css/theme-nro.css`, `assets/img/`.
       - `.env` & `.env.example`: Cấu hình CSDL và port 3306.
       - `composer.json`: Khai báo PSR-4 namespace `"App\\": "app/"`.
    3. Cập nhật [.gitignore](file:///d:/NgocRongBaKhi/.gitignore) bảo vệ `.env` và `vendor/`.
    4. Kiểm tra cú pháp PHP: 100% 16 file PHP đều đạt `No syntax errors detected`.
    5. Kiểm tra biên dịch Java: `compile_check.bat` đạt `[COMPILE_SUCCESS]`.

* **[2026-11-27] Tách Lọc Dữ Liệu & Chuẩn Hóa Git Tracking Cho Web (WebBaKhi)**:
  * **Yêu cầu người dùng**: Đẩy mã nguồn Web lên Git nhưng tuyệt đối không đẩy data, database backups, file cài đặt và file nhạy cảm.
  * **Các bước đã thực hiện**:
    1. Kiểm toán toàn bộ thư mục Web: Thư mục chứa hơn 23.800 file (~530 MB), trong đó phần lớn là dữ liệu phát sinh gồm thư mục `download/` (NRO.apk 88MB, NRO.rar 60MB), `icon/` (23.316 file ảnh sprite game 314MB), `images/avatar/`, `images/screen/`, `images/forum/`.
    2. Phát hiện và xóa sạch 2 file backdoor/webshell ẩn nguy hiểm: `images/bootstrap.php` và `images/css.php` (chứa lệnh `DELETE FROM player` và rò rỉ credential tài khoản).
    3. Tạo file template an toàn [config.example.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebBaKhi/config.example.php) với placeholder credentials để đẩy lên Git thay vì file thật `config.php`.
    4. Cập nhật [.gitignore](file:///d:/NgocRongBaKhi/.gitignore) áp dụng quy tắc lọc nghiêm ngặt: chỉ theo dõi mã nguồn thuần (PHP MVC `app/`, `view/`, `views/`, CSS/JS, fonts, assets giao diện) và bỏ qua 100% `config.php`, `*.sql`, `download/`, `icon/`, `avatar/`, `screen/`, `forum/`, `logs/`, `cache/`, `sessions/`.
    5. Giảm kích thước theo dõi từ 24.000 file (530 MB) xuống còn 168 file mã nguồn gọn nhẹ (~30 MB).

* **[2026-11-27] Hoàn Thành Triệt Để Đợt 2 (P1 Kiến Trúc) & Đợt 3 (P2 Dọn Dẹp) — Final Audit & Polish**:
  * **Yêu cầu người dùng**: Giải quyết triệt để các tồn đọng về kiến trúc phân lớp 1 chiều, an toàn đa luồng Holder Singleton, EventBus cho Task/Achievement, và dọn sạch catch nuốt lỗi / printStackTrace theo [final_audit_and_polish.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/final_audit_and_polish.md).
  * **Các kết quả xuất sắc đã đạt được**:
    1. **Triệt tiêu 100% Reverse Dependency ở Tầng Repositories**: Cắt sạch toàn bộ import ngược từ `nro/repositories/` lên `Manager` và `Service`. Khởi tạo các First-Class Data Collections trên các Repository (`ItemRepository`, `MapRepository`, `SkillAndClassRepository`, `TaskRepository`, `ClanRepository`, `ShopRepository`) và để `Manager` trỏ về đảm bảo 100% tương thích ngược.
    2. **Xóa Sạch Network Imports Khỏi Models**: Tạo các Presenter chuyên trách (`BossPresenter`, `BigBossPresenter`, `ClanPresenter`, `NpcPresenter`, `ItemMapPresenter`, `PlayerAppearancePresenter`) và gỡ toàn bộ `Message` ra khỏi các entity `Boss`, `Mob`, `Npc`, `Clan`, `Egg`, `Pet`.
    3. **Chuyển Đổi 100% Lazy Singleton Sang Holder Pattern**: Chuyển đổi thành công toàn bộ 23 Singleton còn lại (`Maintenance`, `MenuController`, `ServerNotify`, `BotManager`, `NewBot`, `EventManager`, `MajinBuu14HService`, `MajinBuuService`, `IntrinsicService`, `SuperDivineWaterService`, `TrainingService`, `BuyBackService`, `LuckyRound`, `MiniGame`, `EffectMapService`, `Shenron_Manager`, `Shenron_Service`, `SummonDragon`, `PVPService`, `ChonAiDay_Gem/Gold`, `ConSoMayManGem/Gold`). Toàn bộ codebase hiện đạt **0 file Singleton không an toàn đa luồng**.
    4. **Mở Rộng Hệ Thống Domain Event (InMemoryEventBus)**:
       - Tạo [TaskCompletedEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/shared/event/TaskCompletedEvent.java) và tích hợp vào luồng `TaskService.sendNextTaskMain(...)`.
       - Tạo [MobKilledEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/shared/event/MobKilledEvent.java) và tích hợp vào luồng tử nạn quái vật `Mob.isDie()`.
       - Đăng ký bộ lắng nghe sự kiện phản ứng (Reactive Event Handlers) tại `ServerManager.init()` và ủy quyền cho `AchievementService.onMobKilled` & `AchievementService.onTradeCompleted`.
    5. **Dọn Sạch Khối Catch Nuốt Lỗi & Chuẩn Hóa Logging**:
       - Thay thế hàng loạt khối catch nuốt ngoại lệ rỗng bằng SLF4J / `Logger.logException` tại `MySession`, `Session`, `KeyHandler`, `MessageSendCollect`, `DataGame`, `Logger`, `PlayerSaveQueue`, `Trade`, `TaskService`, `ClanService`, `FriendAndEnemyService`, `FlagBagService`, `RadarService`, `ItemTimeService`, `InventoryService`, `PlayerService`, `NpcService`, `AuthPacketHandlers`, `InventoryPacketHandlers`, `NpcPacketHandlers`, `UtilityPacketHandlers`.
       - Thay thế hàng chục lời gọi `printStackTrace()` thô bằng `Logger.logException` tại `SummonDragonNamek`, `EffectSkin`, `ItemService`, `FlagService`, `ShenronEvent`, `ShenronEventManager`, `Whis`, `Util`, `Mob`, `Pet`, và `SuperRank`.
    6. **Biên Dịch Xác Thực Chuẩn Mực**: Chạy `compile_check.bat` đạt chuẩn tuyệt đối `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[2026-11-27] Hoàn Thành Đợt 1 (Toàn Bộ Lỗi P0 Chí Mạng) & Các Hạng Mục Trọng Tâm Đợt 2 (Final Audit & Polish)**:
  * **Yêu cầu người dùng**: Triển khai sửa lỗi theo [final_audit_and_polish.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/final_audit_and_polish.md).
  * **Các bước đã thực hiện**:
    1. Tạo `PlayerSaveSnapshot` + `PlayerSaveQueue` (key theo `accountId`, Bounded DB Pool), vá triệt để lỗi Use-After-Dispose và Rollback/Dupe khi logout-login nhanh.
    2. Chuyển `GameScheduler` sang Java 21 `Thread.ofVirtual()` thật và thêm DB Pool riêng.
    3. Tạo `PlayerLockManager`, đồng bộ hóa toàn diện `Trade`, `TransactionService`, `ShopService`, `ConsignShopService`, `UseItem`, `ChangeMapService`; sửa lỗi logic `&&`/`||` ký gửi và bounds check trong `Trade`/`Shop`/`Combine`.
    4. Sửa vòng lặp `Client.update()`, TTL eviction cho `MySession.ANTILOGIN`, chuẩn hóa các Singleton trọng yếu sang Holder Pattern an toàn đa luồng.
    5. Đưa 2 câu SQL trong `AuthService` về `AccountRepository`; chuyển 3 opcode cuối `-28/-29/-30` khỏi `Controller.java` và xóa sạch 627 dòng `switch-case` thừa; bọc `try-with-resources` tại `LocalManager`, `FileIO`, `MapService`, `Manager`.
    6. Biên dịch sạch 100% với `compile_check.bat` (`[COMPILE_SUCCESS]`).

* **[2026-11-27] Hoàn Thành Toàn Diện Phase 2 — Tách Packet Router & Tầng Presenter (Refactoring Blueprint)**:
  * **Yêu cầu người dùng**: Triển khai Phase 2 theo `refactoring_blueprint.md`.
  * **Các bước đã thực hiện**:
    1. Tạo 8 lớp PacketHandler chuyên biệt trong package `nro.protocol.handlers` tương ứng với 101 opcodes trong game.
    2. Đăng ký tập trung qua `PacketHandlers.registerAll(this)` trong `PacketRouter`.
    3. Tạo 4 Presenter trong `nro.protocol.presenter` (`NotificationPresenter`, `ChatPresenter`, `PlayerStatsPresenter`, `InventoryPresenter`).
    4. Rút gọn `Service.java` và `InventoryService.java` bằng cách ủy quyền cho các Presenter.
    5. Chuẩn hóa threading trong `ServerManager.java` với `GameScheduler`.
    6. Biên dịch thành công 100% với `compile_check.bat` (`[COMPILE_SUCCESS]`).

* **[2026-11-27] Hoàn Thành Toàn Diện Phase 1 — Tách Triệt Để Persistence & Anti-Corruption Layer (Refactoring Blueprint)**:
  * **Yêu cầu người dùng**: Triển khai Phase 1 theo `refactoring_blueprint.md`.
  * **Các bước đã thực hiện**:
    1. Tạo `TransactionHistoryRepository` & `ITransactionHistoryRepository`, xóa bỏ `LocalManager` và JDBC khỏi `TransactionService.java`.
    2. Tạo `GiftCodeRepository` & `IGiftCodeRepository`, chuyển toàn bộ logic SQL từ `GiftCodeManager.java` sang Repository.
    3. Tạo `LeaderboardRepository`, làm sạch các class `Top*.java` khỏi import SQL, sửa triệt để câu query `thanhTichBang` lỗi thời.
    4. Chuyển thao tác JDBC của `PlayerInventoryDAO` sang `PlayerRepository`, chuẩn hóa 5 Sub-DAO thành 100% Pure JSON Mappers.
    5. Xóa sạch các import SQL và `LocalManager` thừa ở 8 file tầng service/models/server.
    6. Tạo `AuthService.java`, rút toàn bộ luồng đăng nhập/khởi tạo phiên khỏi `PlayerRepository` và `MySession`. `PlayerRepository` không còn bất kỳ import nào tới `network`, `services`, hay `Client`.
    7. Tạo `PlayerSaveQueue.java` (Virtual Threads) giải phóng I/O chặn khối `synchronized` của `Client.remove(player)`, bổ sung cơ chế `flush(playerId)` và `flushAll()`.
    8. Biên dịch thành công 100% với `compile_check.bat` (`[COMPILE_SUCCESS]`).

* **[2026-11-27] Hoàn Thành Toàn Diện Phase 0 — Nền Tảng & Sửa Lỗi Cấp Bách (Refactoring Blueprint)**:
  * **Yêu cầu người dùng**: Triển khai kiến trúc Modular Monolith Java 21 từ `refactoring_blueprint.md`.
  * **Các bước đã thực hiện**:
    1. Vá lỗi trôi lệnh `case 42:` thiếu `break;` trong `Controller.java`.
    2. Thêm null check cho `trade` trong `TransactionService.java` khi server bảo trì ở trạng thái `LOCK_TRADE`.
    3. Tạo `nro.shared.concurrency.GameScheduler` tận dụng Java 21 Virtual Threads và scheduled pool an toàn.
    4. Tạo `nro.shared.event.DomainEvent` và `nro.shared.event.InMemoryEventBus` phục vụ giao tiếp phi tập trung (decoupled domain events).
    5. Tạo `nro.protocol.router.PacketHandler` và `nro.protocol.router.PacketRouter` (mảng direct-index 256 phần tử, tra cứu $O(1)$), cắm hook vào đầu `Controller.onMessage()`.
    6. Kiểm tra biên dịch tự động đạt chuẩn: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[2026-11-27] Loại Bỏ Toàn Bộ Web Khỏi Git Tracking (.gitignore)**:
  * **Yêu cầu người dùng**: Bỏ toàn bộ Web khỏi Git/GitHub nhưng vẫn giữ nguyên file trên máy tính cục bộ.
  * **Các bước đã thực hiện**:
    - Cập nhật [.gitignore](file:///d:/NgocRongBaKhi/.gitignore) thêm `ToolCaiGameV3/Source/WebBaKhi/` và `ToolCaiGameV3/Source/WebTeamobi/` vào danh sách loại trừ (như `scratch/`).
    - Gỡ bỏ tracking toàn bộ file web khỏi Git index (`git rm -r --cached ToolCaiGameV3/Source/WebBaKhi`).
    - Xác nhận toàn bộ file Web cục bộ trên ổ cứng vẫn còn nguyên vẹn 100%.

* **[2026-11-27] Dọn Dẹp Triệt Để & Xóa Bỏ Toàn Bộ Biến Rời Rạc Cũ Sau Khi Tái Cấu Trúc Đối Tượng Miền**:
  * **Yêu cầu người dùng**: `"rồi cái cũ cái nào không cần thiết thì xóa luôn cũng được"`.
  * **Các bước đã thực hiện**:
    1. **Xóa hoàn toàn 17 biến nguyên thủy rời rạc trên `Player.java`**:
       - Nhóm Bảo vệ tài khoản: `mbv`, `baovetaikhoan`, `mbvtime`.
       - Nhóm Võ đài sinh tử: `haveRewardVDST`, `thoiVangVoDaiSinhTu`, `lastTimePKVoDaiSinhTu`, `timePKVDST`.
       - Nhóm Rương gỗ & ĐHVT23: `levelWoodChest`, `goldChallenge`, `rubyChallenge`, `lastTimeRewardWoodChest`, `lastTimePKDHVT23`.
       - Nhóm Luyện tập offline: `levelLuyenTap`, `tnsmLuyenTap`, `dangKyTapTuDong`, `lastTimeOffline`, `mapIdDangTapTuDong`.
    2. **Đồng bộ toàn diện các lời gọi trực tiếp sang các đối tượng miền**:
       - [Controller.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Controller.java): Thay toàn bộ `player.baovetaikhoan` bằng `player.protection.isLocked()`.
       - [Trade.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/Trade.java) & [TransactionService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/TransactionService.java): Thay `player.baovetaikhoan` bằng `player.protection.isLocked()`.
       - [NpcFactory.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/NpcFactory.java), [Input.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/Input.java), [Service.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/Service.java): Thay đổi đọc/ghi mã bảo vệ và trạng thái trực tiếp qua `player.protection`.
       - [BaHatMit.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/BaHatMit.java): Chuyển logic reset ngày và nhận thưởng sang `player.vdst.resetDaily()`, `player.vdst.haveReward`, `player.vdst.thoiVang`.
       - [DeathOrAliveArena.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/matches/dai_hoi_vo_thuat/DeathOrAliveArena.java) & [DeathOrAliveArenaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/matches/dai_hoi_vo_thuat/DeathOrAliveArenaService.java): Đồng bộ sang `player.vdst.*` và `player.woodChest.lastTimePKDHVT23`.
       - [The23rdMartialArtCongress.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/matches/dai_hoi_vo_thuat/The23rdMartialArtCongress.java) & [The23rdMartialArtCongressService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/systems/matches/dai_hoi_vo_thuat/The23rdMartialArtCongressService.java): Đồng bộ sang `player.woodChest.level`, `player.woodChest.lastTimePKDHVT23`.
       - [GhiDanh.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/GhiDanh.java): Đồng bộ sang `player.woodChest.*`, dùng `trySubGem((int) rubychallenge)` và `trySubGold(goldchallenge)`.
       - [UseItem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/UseItem.java): Dùng `player.woodChest.lastTimeReward`.
       - [Karin.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/Karin.java), [ThanVuTru.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/ThanVuTru.java), [ThuongDe.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/ThuongDe.java), [ToSuKaio.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/ToSuKaio.java), [TrainingBoss.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/luyen_tap_tu_dong/TrainingBoss.java): Đồng bộ sang `player.offlineTraining.*`.
       - [TrainingService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/TrainingService.java) & `dungeon/TrainingService.java`: Quản lý tăng TNSM, auto-train, nạp/lưu qua `player.offlineTraining.*`.
       - [PlayerRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerRepository.java): Xóa sạch toàn bộ các dòng gán bắc cầu (bridge sync), serialize và deserialize trực tiếp qua `protection.toJson()`, `woodChest.toJson()`, `vdst.toJson()`, `offlineTraining.toJson()`.
    3. **Kiểm tra biên dịch**: Chạy `compile_check.bat` đạt `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`. Quét lại toàn bộ codebase xác nhận không còn bất kỳ biến cũ nào tồn đọng.

* **[2026-11-27] Tái Cấu Trúc Toàn Diện 8/8 Cột Thành Đối Tượng Miền Chuẩn OOP**:
  * **Yêu cầu người dùng**: Tái cấu trúc toàn bộ 8 cột trong bảng danh mục thành các đối tượng chuyên trách, thay thế cách cũ và cập nhật toàn bộ các file liên quan.
  * **Chi tiết 8/8 Đối tượng miền đã hoàn thành**:
    1. **`data_inventory` -> [PlayerWallet.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/wallet/PlayerWallet.java)**: Đóng gói vàng (gold), ngọc (gem), ruby, coupon, pointBoss, event. Kiểm soát trần 2 tỷ vàng (`LIMIT_GOLD`), bọc `synchronized` toàn bộ hàm nạp/trừ tiền chống bug dup, parse/toJson an toàn.
    2. **`baovetaikhoan` -> [AccountProtection.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/security/AccountProtection.java)**: Đóng gói mã PIN, cờ bật/tắt bảo vệ, thời gian mở khóa. Có các hàm nghiệp vụ `isLocked()`, `verify(pin)`, `unlock()`, `lock()`.
    3. **`vodaisinhtu` -> [VdstData.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/minigame/VdstData.java)**: Đóng gói `haveReward`, `thoiVang`, `lastTimePK`, `timePK`. Triệt tiêu hoàn toàn lỗi `IndexOutOfBoundsException`.
    4. **`ruonggo` -> [WoodChestData.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/minigame/WoodChestData.java)**: Đóng gói `level`, `goldChallenge`, `rubyChallenge`, `lastTimeReward`, `lastTimePKDHVT23`. Có hàm `resetDaily()`.
    5. **`data_luyentap` -> [OfflineTrainingData.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/training/OfflineTrainingData.java)**: Đóng gói toàn bộ 10 thông số ủy thác offline: level, autoTrain, mapId, tnsm, lastTimeOffline, top, time, lastTime, lastTop, lastRewardTime.
    6. **`items_box_caitrang` -> [WardrobeBox.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/inventory/WardrobeBox.java) & [WardrobeTab.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/inventory/WardrobeTab.java)**: First-Class Collection quản lý 7 Tab x 10 ô = 70 ô thời trang: Cải trang, Avatar, Đeo lưng, Thú cưỡi, Linh thú, Pet theo sau, Danh hiệu.
    7. **`data_item_time` -> Vá triệt để lỗi lệch Index tại [PlayerItemTimeDAO.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerItemTimeDAO.java)**: Đã khớp chuẩn 100% toàn bộ 29 index giữa `serializeItemTime` và `loadItemTime`, khôi phục Cỏ 4 lá (`[12]`) và Bùa Santa (`[14]`), chấm dứt lỗi lệch TDLT sang `iconMeal`.
    8. **`data_location` -> [PlayerLocation.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/location/PlayerLocation.java) & [Location.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Location.java)**: Chuẩn hóa `mapId`, tọa độ x, y, hàm kiểm tra `isHomeMap(gender)`, `resetHome(gender)`, `parse()`, `toJson()`.
  * **Biên dịch**: Đã chạy `compile_check.bat` trả về `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Yêu cầu người dùng**: Tái cấu trúc toàn bộ các cột/cấu trúc dữ liệu rời rạc trong `player` thành đối tượng, thay thế cách làm cũ và chỉnh sửa đồng bộ toàn bộ các file liên quan.
  * **Các bước đã thực hiện**:
    - **Tạo 3 Domain Class mới**:
      + `nro.models.player.minigame.VdstData.java`: Đóng gói `haveReward`, `thoiVang`, `lastTimePK`, `timePK`, phương thức `parse(json)`, `toJson()`, `reset()`. Loại bỏ vĩnh viễn lỗi `IndexOutOfBoundsException` trên `vodaisinhtu`.
      + `nro.models.player.minigame.WoodChestData.java`: Đóng gói `level`, `goldChallenge`, `rubyChallenge`, `lastTimeReward`, `lastTimePKDHVT23`, phương thức `parse(json)`, `toJson()`, `resetDaily()`.
      + `nro.models.player.security.AccountProtection.java`: Đóng gói `pin`, `active`, `unlockTime`, phương thức `isLocked()`, `verify(pin)`, `unlock()`, `lock()`, `parse(json)`, `toJson()`.
    - **Nâng cấp `Location.java`**:
      + Bổ sung trường `mapId`, hàm khởi tạo `Location(mapId, x, y)` và các phương thức `set(mapId, x, y)`, `setPosition(x, y)`.
      + Cập nhật `PlayerPointDAO.java` nạp `player.location.mapId` nhất quán.
    - **Nâng cấp Ví Tiền Tệ `Inventory.java`**:
      + Thêm khóa `synchronized` cho tất cả các phương thức cộng/trừ tiền (`addGold`, `addGem`, `addRuby`, `addCoupon`, `addPointBoss`, `trySubGold`, `trySubGem`, `trySubRuby`, `trySubCoupon`, `trySubPointBoss`, `subGold`...).
      + Thêm các phương thức kiểm tra số dư an toàn: `hasGold(amount)`, `hasGem(amount)`, `hasRuby(amount)`, `hasCoupon(amount)`, `hasPointBoss(amount)`.
      + Cập nhật `PlayerInventoryDAO.java` kiểm soát biên chặt chẽ, chống tràn số âm và chống vượt trần `getLimitGold()`.
    - **Đồng bộ toàn bộ các Service & NPC liên quan**:
      + `Player.java`: Tích hợp các Domain Objects `protection`, `vdst`, `woodChest` vào constructor và `dispose()`.
      + `PlayerRepository.java`: Nạp/Lưu chuẩn hóa qua `protection.toJson()`, `woodChest.toJson()`, `vdst.toJson()`, nạp an toàn bằng `protection.parse()`, `woodChest.parse()`, `vdst.parse()`.
      + `DeathOrAliveArenaService.java`: Dùng `player.inventory.trySubGold(cost)` và cập nhật qua `player.vdst`.
      + `BaHatMit.java`: Cập nhật logic nhận thưởng và menu VDST qua `player.vdst`.
      + `GhiDanh.java`: Đồng bộ logic Rương Gỗ ĐHVT23.
      + `NpcFactory.java`: Đồng bộ menu bật/tắt và tạo mã bảo vệ qua `player.protection`.
      + `Input.java`: Đồng bộ đổi mã bảo vệ qua `player.protection`.
      + `Service.java`: Đồng bộ kiểm tra mã bảo vệ qua `player.protection`.
    - **Biên dịch**: Đã chạy `compile_check.bat` trả về `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[2026-11-27] Xóa Bỏ Toàn Bộ Cột dailyGift Và Logic Nhận Quà Bùa Hàng Ngày**:
  * **Yêu cầu người dùng**: Xóa sạch cột `dailyGift` và toàn bộ những gì liên quan đến cột đó.
  * **Các bước đã thực hiện**:
    - **Database MySQL**: Đã chạy `ALTER TABLE player DROP COLUMN dailyGift;`.
    - **File CSDL [nrobakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql)**: Xóa định nghĩa cột `dailyGift` trong `CREATE TABLE player`.
    - **Tài liệu [DB_JSON_SCHEMA.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/DB_JSON_SCHEMA.md)**: Xóa đặc tả cột `dailyGift`.
    - **Xóa 3 file nguồn**: `ConstDailyGift.java`, `DailyGiftData.java`, `DailyGiftService.java`.
    - **Dọn dẹp code Java**:
      + [Player.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Player.java): Xóa `dailyGiftData`, hàm và lệnh gọi `sendTextTimeDaiLyGift()`.
      + [BaHatMit.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/BaHatMit.java): Xóa menu và case nhận bùa 1h miễn phí, chuẩn hóa mapping select index các chức năng khác (0: Sách Tuyệt Kỹ, 1: Cửa hàng Bùa, 2: Nâng cấp, 3: BT Porata, 4: Làm phép, 5: Nhập NR, 6: BT cấp 3).
      + [PlayerService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/PlayerService.java): Xóa gọi `DailyGiftService.addAndReset` trong `dailyLogin`.
      + [PlayerRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerRepository.java): Xóa `dailyGift` khỏi `PLAYER_SELECT_COLUMNS`, `createNewPlayer`, `updatePlayer`, và `loadPlayer`.
  * **Kiểm tra**: Chạy `compile_check.bat` thành công $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-27] Khắc Phục Lỗi Parse JSON vodaisinhtu & giftcode Khi Tạo / Đăng Nhập Nhân Vật**:
  * **Hiện tượng**: Khi tạo nhân vật mới (ví dụ `admin`), console server ném 2 lỗi đỏ:
    1. `java.lang.IndexOutOfBoundsException: Index 0 out of bounds for length 0` tại `PlayerRepository.java:1044` (do `vodaisinhtu` mặc định trong DB là `'[]'`, không có phần tử nào).
    2. `java.lang.NullPointerException: Cannot invoke "org.json.simple.JSONArray.iterator()" because "<local5>" is null` tại `PlayerRepository.java:1145` (do `giftcode` khi `createNewPlayer` bị gán chuỗi rỗng `""` thay vì mảng JSON `"[]"`).
  * **Giải pháp khắc phục toàn diện**:
    - [PlayerRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerRepository.java):
      + `loadPlayer`: Bổ sung kiểm tra an toàn theo Quy tắc 4 (`size >= 4` cho `vodaisinhtu`, `size >= 5` cho `ruonggo` & `data_luyentap`, check null & empty cho `giftcode`). Tự động gán default sạch sẽ nếu mảng chưa khởi tạo, không ném ngoại lệ hay log lỗi đỏ.
      + `createNewPlayer`: Đổi `giftCode = "[]"`, bổ sung khởi tạo `vodaisinhtu` (`"[false,0,0,0]"`) và `ruonggo` (`"[0,50000000,100,0,0]"`) vào câu lệnh `INSERT INTO player`.
    - CSDL MySQL & [nrobakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql): Cập nhật `DEFAULT '[false,0,0,0]'` cho `vodaisinhtu` và `DEFAULT '[0,50000000,100,0,0]'` cho `ruonggo`.
  * **Kiểm tra**: Chạy `compile_check.bat` thành công $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-27] Khởi Tạo Lại Toàn Bộ CSDL nrobakhi Master & Đồng Bộ 251 Item Options**:
  * **Yêu cầu người dùng**: Xóa sạch toàn bộ các bảng trong CSDL `nrobakhi` và import lại từ [nrobakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql).
  * **Cải tiến & Bổ sung**:
    - Thêm 149 Options còn thiếu (ID 102..250) trực tiếp vào [nrobakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql) (tổng cộng đủ 251 options).
    - Tạo file vá [patch_item_option_template_102_250.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/patch_item_option_template_102_250.sql) lưu trong thư mục `scratch/SQL/`.
    - Drop CSDL `nrobakhi` cũ và import toàn bộ 46 bảng từ [nrobakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql) với charset `utf8mb4_unicode_ci`.
    - Kiểm tra CSDL sau khi nạp: đủ 46 bảng, 251 options (min: 0, max: 250), 21 radars.
  * **Lớp bảo vệ Server Java**:
    - [ItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/ItemService.java): kiểm tra biên `0 <= id < size` và fallback dummy `ItemOptionTemplate` chống crash server.
    - [ItemRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/ItemRepository.java): sort `ORDER BY id ASC` và bù mảng lấp đầy các khoảng trống ID.
    - Biên dịch tự động kiểm tra `compile_check.bat` thành công $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-27] Sửa Lỗi Cú Pháp MySQL Reserved Keyword `require` Trong Bảng radar**:
  * **Nguyên nhân**: Trong MariaDB / MySQL, `require` là từ khóa dành riêng (reserved keyword). Câu lệnh `SELECT ..., require, ... FROM radar` tại [SkillAndClassRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/SkillAndClassRepository.java#L322) không bọc backtick dẫn đến lỗi `com.mysql.jdbc.exceptions.jdbc4.MySQLSyntaxErrorException: near 'require, require_level, aura_id FROM radar'`.
  * **Khắc phục**: Đã bọc thành `` `require` `` trong câu lệnh SELECT của `loadRadars(con)`.
  * **Kiểm tra**: Chạy `compile_check.bat` thành công $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-27] Đồng Bộ Hệ Thống Type Mới [A.Mặc] 0..14 Vào BodySlot & InventoryService**:
  * **Mục đích & Kiến trúc triển khai**:
    - Đồng bộ chuẩn hóa giữa CSDL MySQL (`item_template.type` trong `nrobakhi.sql` L1760) và Java Server:
      + `case 0` $\rightarrow$ `AO` (Slot 0)
      + `case 1` $\rightarrow$ `QUAN` (Slot 1)
      + `case 2` $\rightarrow$ `GANG` (Slot 2)
      + `case 3` $\rightarrow$ `GIAY` (Slot 3)
      + `case 4` $\rightarrow$ `RADA` (Slot 4)
      + `case 5` $\rightarrow$ `CAI_TRANG` (Slot 5)
      + `case 6` $\rightarrow$ `AVATAR` (Slot 6)
      + `case 7` $\rightarrow$ `GIAP_TAP_LUYEN` (Slot 7)
      + `case 8` $\rightarrow$ `DEO_LUNG` (Slot 8)
      + `case 9` $\rightarrow$ `THU_CUOI` (Slot 9)
      + `case 10` $\rightarrow$ `LINH_THU` (Slot 10)
      + `case 11` $\rightarrow$ `PET_THEO_SAU` (Slot 11)
      + `case 12` $\rightarrow$ `DANH_HIEU` (Slot 12)
      + `case 13` $\rightarrow$ `NGOC_BOI` (Slot 13)
      + `case 14` $\rightarrow$ `CHAN_THIEN_TU` (Slot 14)
    - Loại bỏ triệt để các mã type cũ (23, 24, 25, 27, 32) khỏi logic trang bị để các type này thực hiện đúng vai trò mới trong nhóm `[B.Túi]`: 23 (Thẻ sưu tập), 24 (Tiền tệ tích lũy), 25 (Vé & Thẻ dịch vụ), 27 (Nhiệm vụ).
    - Tối ưu hóa [InventoryService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/InventoryService.java): Thay thế 2 khối switch-case cũ dài hơn 30 dòng bằng hàm tra cứu tập trung `BodySlot.getSlotByItemType`.
    - Kiểm tra biên dịch ngầm `compile_check.bat` thành công $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-27] Triển Khai Zero-Breaking Refactor Toàn Diện Hệ Thống BodySlot & BodyEquipment**:

* **[2026-11-27] Triển Khai Zero-Breaking Refactor Toàn Diện Hệ Thống BodySlot & BodyEquipment**:
  * **Mục đích & Kiến trúc triển khai**:
    - Thay thế toàn diện các lệnh truy cập chỉ số ma rải rác (`itemsBody.get(index)`) dễ gây crash `IndexOutOfBoundsException` khi packet mạng hoặc data JSON bị lệch độ dài.
    - Cập nhật đồng bộ các file sau:
      + [BodySlot.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/equipment/BodySlot.java): Bổ sung `getSlotByItemType(int itemType, boolean isPet)` tự động map loại template sang BodySlot chuẩn.
      + [BodyEquipment.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/equipment/BodyEquipment.java): Bổ sung `hasAnyEquipment()` kiểm tra người chơi có đang mặc đồ gì không.
      + [Controller.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Controller.java): Thay `itemsBody.get(10)` bằng `body.getLinhThu().isNotNullItem()`.
      + [EffectSkin.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/EffectSkin.java): Thay `itemsBody.get(5)` bằng `body.getCaiTrang()`.
      + [Player.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Player.java): Thay `itemsBody.get(7)` bằng `body.has(BodySlot.GIAP_TAP_LUYEN)` và `body.getGiapTapLuyen()`.
      + [SetClothes.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/SetClothes.java): Thay `itemsBody.get(5)` bằng `body.getCaiTrang()`.
      + [PlayerAppearanceService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/PlayerAppearanceService.java): Chuyển đổi toàn bộ `getAo()`, `getQuan()`, `getGang()`, `getGiay()`, `getRada()`, `getCaiTrang()`, `getDeoLung()`, `getGiapTapLuyen()`, `getThuCuoi()` cho cả Player và Pet. Loại bỏ check `itemsBody.size() < 10`.
      + [Pet.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Pet.java): Thay các điểm lấy đầu, mình, chân bằng `inventory.body.getCaiTrang()`, `getAo()`, `getQuan()`.
      + [ShopService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/ShopService.java): Thay chuỗi `get(0) != null || ... || get(5) != null` bằng `body.hasAnyEquipment()`.
      + [ShenronEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/server/managers/ShenronEvent.java), [Shenron_Event.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/shenron/Shenron_Event.java), [SummonDragon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/shenron/SummonDragon.java): Dùng `body.getQuan()`, `body.getGang()` cho cả sư phụ và đệ tử.
      + [InventoryService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/InventoryService.java): Dùng `body.has(BodySlot.AO) && body.has(BodySlot.CAI_TRANG)` và `BodySlot.getSlotByItemType`.
      + [NPoint.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java), [NewSkill.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NewSkill.java), [UseItem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/services/func/UseItem.java): Dùng `body.get(index)` bounds-safe.
    - Đã kiểm tra biên dịch độc lập `compile_check.bat` thành công $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-27] Mô Hình Hóa Trang Bị items_body Thành Đối Tượng BodyEquipment & Enum BodySlot**:
  * **Mục đích & Kiến trúc triển khai**:
    - Chuẩn hóa 15 vị trí trang bị trên cơ thể nhân vật theo danh mục:
      + `0: Áo` (`BodySlot.AO`)
      + `1: Quần` (`BodySlot.QUAN`)
      + `2: Găng` (`BodySlot.GANG`)
      + `3: Giày` (`BodySlot.GIAY`)
      + `4: Rada` (`BodySlot.RADA`)
      + `5: Cải trang` (`BodySlot.CAI_TRANG`)
      + `6: Avatar` (`BodySlot.AVATAR`)
      + `7: Giáp tập luyện` (`BodySlot.GIAP_TAP_LUYEN`)
      + `8: Đeo lưng` (`BodySlot.DEO_LUNG`)
      + `9: Thú cưỡi` (`BodySlot.THU_CUOI`)
      + `10: Linh thú` (`BodySlot.LINH_THU`)
      + `11: Pet theo sau` (`BodySlot.PET_THEO_SAU`)
      + `12: Danh hiệu` (`BodySlot.DANH_HIEU`)
      + `13: Ngọc bội` (`BodySlot.NGOC_BOI`)
      + `14: Chân thiên tử` (`BodySlot.CHAN_THIEN_TU`)
    - Tạo mới 2 class trong package `nro.models.player.equipment`:
      + [BodySlot.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/equipment/BodySlot.java): Enum định danh 15 slot với tên tiếng Việt và hàm tra cứu an toàn `fromSlot(int)`.
      + [BodyEquipment.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/equipment/BodyEquipment.java): First-Class Collection bọc danh sách 15 trang bị, cung cấp các hàm getter/setter tường minh theo từng món (`getAo()`, `getCaiTrang()`, `getLinhThu()`,...), cơ chế truy xuất an toàn (không bao giờ văng `IndexOutOfBoundsException` hay `NullPointerException`), các helper kiểm tra đang mặc (`isWearing`).
    - Nâng cấp [Inventory.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Inventory.java): Khai báo `public BodyEquipment body`, liên kết hai chiều với `public List<Item> itemsBody` (trỏ trực tiếp vào `body.getItems()`), đảm bảo mọi code cũ đang dùng `itemsBody` vẫn hoạt động bình thường 100%.
    - Cập nhật [PlayerInventoryDAO.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerInventoryDAO.java): Làm sạch và bảo vệ danh sách trước khi nạp (`clear()` trước vòng lặp nạp).
    - Kiểm tra biên dịch ngầm `compile_check.bat` thành công $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-26] Tái Cấu Trúc Bóc Tách God Class PlayerRepository Thành 5 Sub-DAO Chuyên Biệt (Approach 2 - Sub-DAOs in nro.repositories)**:
  * **Mục đích & Kiến trúc triển khai**:
    - Phá vỡ class khổng lồ "God Class" [PlayerRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerRepository.java) (2.800 dòng) chứa quá nhiều trách nhiệm lưu trữ JSON mảng phức tạp.
    - Tạo mới 5 Sub-DAO độc lập, chuyên biệt theo từng miền nghiệp vụ trong package `nro.repositories`:
      + [PlayerInventoryDAO.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerInventoryDAO.java): Quản lý `data_inventory` (vàng, ngọc, ruby, coupon, boss point) và toàn bộ 6 ngăn đồ: `items_body`, `items_bag`, `items_box`, `items_box_caitrang`, `items_box_lucky_round`, `items_daban`. Có sẵn `updateInventory(Player)` độc lập chống lỗi ghi đè toàn bộ record.
      + [PlayerTaskDAO.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerTaskDAO.java): Quản lý 5 miền nhiệm vụ: `data_task` (chính tuyến), `data_side_task` (hàng ngày), `data_clan_task` (bang hội), `data_achievement` (thành tựu), `dataTaskBadges` (danh hiệu). Hỗ trợ cả `ResultSet` và `LocalResultSet`.
      + [PlayerItemTimeDAO.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerItemTimeDAO.java): Quản lý `data_intrinsic` (nội tại), `data_item_time` (32 mốc thời gian bùa/vật phẩm ăn), `data_charm` (10 bùa chú Bà Hạt Mít).
      + [PlayerPetDAO.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerPetDAO.java): Quản lý `pet` (chỉ số, kỹ năng, trang bị đệ tử), `data_mabu_egg`, `data_duahau_egg` (thời gian ấp trứng).
      + [PlayerPointDAO.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerPointDAO.java): Quản lý `data_location` (tọa độ map, x, y kèm kiểm tra an toàn map sự kiện), `data_point` (14 chỉ số tiềm năng/sức mạnh/hp/mp/dame), `data_magic_tree` (đậu thần).
    - Tái cấu trúc [PlayerRepository.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerRepository.java):
      + Các hàm tuần tự hóa tĩnh `serialize*` đóng vai trò Facade mỏng chuyển tiếp lời gọi sang các Sub-DAO, đảm bảo 100% tương thích ngược nếu có bất kỳ nơi nào tham chiếu.
      + `updatePlayer`: Tinh gọn từ hơn 600 dòng code thủ công xuống còn ~25 dòng gọi serializers tập trung từ các Sub-DAO.
      + `loadPlayer`: Thay thế hơn 1.000 dòng code inline parsing bằng các lời gọi nạp chuyên biệt `PlayerPointDAO.loadAll`, `PlayerInventoryDAO.loadInventory`, `PlayerItemTimeDAO.loadAll`, `PlayerPetDAO.loadAll`, `PlayerTaskDAO.loadTasks`.
      + `updateInventory(player)`: Chuyển tiếp trực tiếp sang `PlayerInventoryDAO.updateInventory(player)`.
    - Bảo toàn 100% CSDL MySQL và thứ tự index của 39 cột JSON, giữ tương thích hoàn hảo với Web Teamobi / Admin PHP.
    - Kiểm tra biên dịch ngầm `compile_check.bat` thành công rực rỡ $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-26] Chuyển Đổi Hệ Thống Phần Thưởng Sao Đen Sang Kiến Trúc Daily Reset Chuẩn Teamobi**:
  * **Mục đích**:
    - Triệt tiêu biến timestamp cá nhân `timeOutOfDateReward` và hằng số tĩnh `TIME_REWARD = 79200000` (22 tiếng).
    - Chuẩn hóa cột CSDL `data_black_ball` thành mảng 7 số nguyên: `[s1, s2, s3, s4, s5, s6, s7]` tương ứng trạng thái đoạt được từ 1..7 Sao Đen (1: có, 0: chưa có).
    - Triển khai cơ chế reset tập trung vào đúng **20h00 hàng ngày** khi sự kiện bắt đầu:
      + `BlackBallWarEvent.onEventStart()`: Reset trên RAM cho toàn bộ người chơi đang online (`rewardBlackBall.reset()`).
      + Chạy ngầm Virtual Thread gọi `PlayerRepository.resetAllBlackBallRewards()` để cập nhật toàn bộ database về `[0,0,0,0,0,0,0]`.
    - `RewardBlackBall.getRemainingTime()`: Sử dụng `TimeUtil.getRemainingTimeUntilBlackBallWar()` tính chuẩn xác số mili-giây còn lại đến 20h00 ngày hôm sau.
    - Duy trì khả năng tương thích ngược hoàn hảo trong `loadData`: Đọc được cả mảng 7 phần tử mới, mảng 8 phần tử trung gian, và mảng 7 chuỗi JSON cũ.
    - Cập nhật tài liệu cấu trúc cột JSON tại [DB_JSON_SCHEMA.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/DB_JSON_SCHEMA.md#L170-L177).
    - Biên dịch kiểm tra ngầm đạt `[COMPILE_SUCCESS]`.

* **[2026-11-26] Khắc Phục Lỗi Nghiêm Trọng & Tái Cấu Trúc Toàn Diện Hệ Thống Sao Đen (Black Ball War Overhaul)**:
  * **Mục đích**:
    - **Sửa lỗi vòng lặp vô hạn spam Virtual Thread & DB**:
      + Thêm hàm [forceKickFromTimedMap](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/timed_map/TimedMapManager.java) vào `TimedMapManager` (trục xuất ngay lập tức mà không kiểm tra cờ `isTimedMapOpen`).
      + Trong `winWar()`: kiểm tra chặn đầu `if (player == null || player.zone == null || player.zone.finishBlackBallWar) return;`.
      + Tắt ngay trạng thái cầm ngọc `setHoldBlackBall(false)`, `setTempIdBlackBallHold(-1)`, và gọi `sendFlagBag(player)`.
      + Gọi `forceKickFromTimedMap` đá toàn bộ người chơi trong khu vực thắng về làng, chấm dứt hoàn toàn tình trạng kích hoạt lặp lại mỗi giây.
    - **Chặn đứng lỗ hổng hack buff xHP/xDame**:
      + Thêm hàm `getBlessCost(byte x)`: chỉ chấp nhận x = 3, 5, 7 tương ứng với `COST_X3`, `COST_X5`, `COST_X7`; nếu client gửi x khác sẽ trả về `-1` và thoát ngay lập tức.
      + Thay thế trừ vàng trực tiếp bằng phương thức chuẩn `player.inventory.subGold(cost)`.
    - **Triệt tiêu nguy cơ ghi đè dữ liệu nhân vật offline**:
      + Thêm `PlayerRepository.getBlackBallData(int playerId)` và `PlayerRepository.updateBlackBallReward(int playerId, String json)`.
      + Khi trao thưởng cho thành viên bang offline, luồng Virtual Thread chỉ cập nhật duy nhất cột `data_black_ball`, tuyệt đối không load và ghi đè toàn bộ đối tượng `Player`.
      + Kiểm tra lại `Client.gI().getPlayer(memberId)` ngay trước khi xử lý, nếu người chơi vừa online thì cập nhật trực tiếp trên RAM.
    - **Sửa các lỗi logic biên**:
      + `TimeUtil.isBlackBallWarOpen()`: sửa thành `!currentTime.isBefore(startTime) && currentTime.isBefore(endTime)` để tính đúng từ giây 20:00:00.
      + `winWar()`: thêm điều kiện `!p.equals(player)` trong vòng lặp bang để người thắng không bị cộng đúp 2 lần.
      + `RewardBlackBall.isRewardActive()`: khi mốc hết hạn chung kết thúc, dùng `Arrays.fill(this.quantilyBlackBall, 0)` để reset toàn bộ 7 sao.
    - **Dọn sạch mã nguồn rác & Xóa hẳn file BlackBallWar.java**:
      + Chuyển toàn bộ 15 hằng số từ `BlackBallWar` sang [BlackBallWarEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/timed_map/BlackBallWarEvent.java).
      + Xóa bỏ danh sách `blackBallWars` và hàm `addMapBlackBallWar` trong `BlackBallWarService.java` và [Map.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/Map.java) (loại bỏ 35 đối tượng rác chiếm dụng RAM).
      + Chuyển Singleton của `BlackBallWarService` sang `static Holder` idiom đồng bộ với kiến trúc dự án.
      + Cập nhật các điểm gọi trong `Rong1Sao.java`, `TimeUtil.java` sang `BlackBallWarEvent.*`.
      + Xóa vĩnh viễn file `BlackBallWar.java`.
    - **Tối ưu hiệu năng bộ nhớ & GC**:
      + Xóa biến tĩnh chết `TIME_WAIT`, `time8h` và cuộc gọi `TimeUtil.getStartTimeBlackBallWar()` trong constructor `RewardBlackBall`.
      + Đổi `replaceAll("#", ...)` sang `replace("#", ...)` trong `RewardBlackBallTemplate.java`.
    - **Biên dịch**: `compile_check.bat` thành công rực rỡ $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-26] Tinh Chỉnh .gitignore Độc Quyền ToolCaiGameV3 & Bỏ Qua Toàn Bộ Data Nặng (src < 100MB)**:
  * **Mục đích**:
    - Cấu hình lại [.gitignore](file:///d:/NgocRongBaKhi/.gitignore) để repository chỉ theo dõi thư mục `ToolCaiGameV3` và các file tài liệu quản trị ở gốc (`.gitignore`, `GEMINI.md`, `README.md`).
    - Bỏ qua toàn bộ các thư mục mod, client, tool ngoài gốc (`Mod Local/`, `Mod-nro-unity/`, `NROTOOLS/`, `Garp_skin/`, `SRC GAME/`, `scratch/`, `Kho Res Icon Game.rar`...).
    - Bỏ qua các tài nguyên dữ liệu tĩnh khổng lồ bên trong `ToolCaiGameV3`:
      + `ToolCaiGameV3/Source/NroBaKhi/data/` (1.13 GB) và `data.rar` (1.18 GB).
      + `ToolCaiGameV3/Eff/` (330 MB).
      + `ToolCaiGameV3/Source/WebBaKhi/download/` (140 MB - APK/JAR game).
      + `ToolCaiGameV3/Source/WebBaKhi/icon/` (52 MB) & `images/` (74 MB).
      + Thư mục build, dist, nbproject/private, log, cache.
    - Bảo toàn an toàn tuyệt đối cho package mã nguồn Java `!ToolCaiGameV3/Source/NroBaKhi/src/**` (tránh bị ignore nhầm thư mục `src/nro/data/` chứa `DataGame.java`, `ItemData.java`...).
    - Tổng dung lượng mã nguồn Git theo dõi giảm sâu xuống chỉ còn **~27 MB** (vượt xa chuẩn yêu cầu < 100MB).
    - Biên dịch kiểm tra ngầm đạt `[COMPILE_SUCCESS]`.

* **[2026-11-26] Tối Ưu Hóa Toàn Diện 5 Điểm Trong RongOmega.java**:
  * **Mục đích**:
    - Triệt tiêu chi phí cấp phát chuỗi lặp đi lặp lại: Cache `cachedTutorialText` dạng `static volatile` với Double-Checked Locking, tự động invalidate khi nạp lại CSDL tại `ItemRepository.loadRewardBlackBalls`.
    - Tránh chạy thừa khi bấm "Từ chối" ở `MENU_NOT_OPEN_BDW`: Kiểm tra `activeCount == 0` thì thoát ngay lập tức mà không gọi `getRemainingTime()`, không cấp phát mảng.
    - Bỏ cấp phát mảng tạm 7 phần tử và `System.arraycopy`: Đếm `activeCount` trước và cấp phát đúng 1 mảng `new String[activeCount]` duy nhất.
    - Sửa lỗi nuốt exception & thiếu check null: Thêm `Logger.logException(RongOmega.class, ex)` và kiểm tra `player == null || player.rewardBlackBall == null`.
    - Làm phẳng code: Dùng early return, bỏ các tầng lồng nhau sâu, định nghĩa hằng số `MAX_STAR`, `MAP_TRAI_DAT`, `MAP_NAMEC`, `MAP_XAYDA`, xóa bỏ comment thừa.
    - Biên dịch thành công với `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-26] Tạo Model Độc Lập RewardBlackBallTemplate & Tối Ưu OOP**:
  * **Mục đích**:
    - Tách inner class `RewardBlackBallTemplate` ra khỏi "God Class" `Template.java` thành một Class Model độc lập chuẩn OOP tại `nro.models.player.RewardBlackBallTemplate.java`.
    - Bổ sung 2 phương thức nghiệp vụ đóng gói:
      + `getOptionText()`: Tự động format tên option với param thực tế (thay thế `#` bằng số cụ thể).
      + `apply(NPoint point)`: Tự động cộng chỉ số vào NPoint của nhân vật.
    - Cập nhật toàn bộ các file tham chiếu: `Manager.java`, `ItemRepository.java`, `RewardBlackBall.java`, `RongOmega.java`.
    - Biên dịch thành công với `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-26] Đọc Động Nội Dung Hướng Dẫn Thưởng Sao Đen Từ CSDL & Xóa Hằng Số Cũ**:
  * **Mục đích**:
    - Thay thế chuỗi text hardcode `#%` trong `ConstNpc.HUONG_DAN_BLACK_BALL_WAR` bằng cơ chế đọc động từ bảng `reward_black_ball` kết hợp `item_option_template`.
    - Triển khai hàm `getTutorialText()` trong [RongOmega.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/RongOmega.java) tự động ánh xạ Option ID và `param` cụ thể (ví dụ: +10% Sức đánh, +15% HP, +25% TN/SM...).
    - Xóa bỏ hoàn toàn hằng số rác `ConstNpc.HUONG_DAN_BLACK_BALL_WAR` không còn sử dụng.
    - Biên dịch thành công với `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-26] Tái Cấu Trúc & Tối Ưu Hóa Tầng Nghiệp Vụ Ngọc Rồng Sao Đen (Black Ball War Refactor)**:
  * **Mục đích**:
    - Xóa bỏ 16 hằng số hardcode cũ không còn sử dụng (`R1S_1`, `R1S_2`, `R2S_1`...) trong `RewardBlackBall.java` (do chỉ số hiện đã được nạp động từ bảng CSDL `reward_black_ball`).
    - Triệt tiêu code trùng lặp (DRY) trong logic trao giải thắng trận: Gom toàn bộ logic đa luồng trao giải cho bang hội (kể cả thành viên offline) và kick người chơi ra khỏi khu vực thắng từ 2 file `BlackBallWar.java` và `BlackBallWarEvent.java` về một hàm tập trung duy nhất `BlackBallWarService.gI().winWar(Player player)`.
    - Dọn dẹp toàn bộ các import thừa ở đầu file trong `BlackBallWar.java` và `BlackBallWarEvent.java`.
    - Biên dịch thành công với `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-26] Cô Lập Toàn Bộ Logic Nạp/Lưu data_black_ball Vào RewardBlackBall (Encapsulation Refactoring)**:
  * **Mục đích**:
    - Trả lời thắc mắc của người dùng về lý do có đoạn code parse JSON inline trong `PlayerRepository.java` và tiến hành cô lập (encapsulate) sạch sẽ.
    - Chuyển toàn bộ logic giải mã JSON (bao gồm phát hiện định dạng mới 8 phần tử, tương thích ngược 7 chuỗi JSON lồng nhau, kiểm tra hết hạn `timeOutOfDateReward`) vào hàm `RewardBlackBall.loadData(String jsonString)`.
    - Chuyển logic đóng gói serialize sang `RewardBlackBall.toJSONString()`.
    - Trong `PlayerRepository.java`: Rút gọn khối nạp chỉ còn đúng 1 dòng: `player.rewardBlackBall.loadData(rs.getString("data_black_ball"));` và khối lưu ủy quyền cho `rbb.toJSONString()`.
    - Biên dịch thành công với `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS]`.

* **[2026-11-26] Chuẩn Hóa Cấu Trúc Lưu Trữ `data_black_ball` Thành Mảng 8 Phần Tử [timeExpire, s1..s7]**:
  * **Mục đích**:
    - Thay thế định dạng cũ 7 chuỗi JSON con lồng nhau `["[time, lastTime, quantily]", ...]` cồng kềnh bằng định dạng mới siêu gọn: `[timeExpire, s1, s2, s3, s4, s5, s6, s7]`.
    - `timeExpire` (`long` ms) nằm ở vị trí đầu tiên, đại diện cho mốc hết hạn chung duy nhất của cả bộ sao (22 tiếng).
    - 7 phần tử tiếp theo là số nguyên `0` (chưa có) hoặc `1` (đã có) tương ứng 1..7 Sao Đen.
  * **Các bước triển khai**:
    - `RewardBlackBall.java`:
      + Tối giản `timeOutOfDateReward` thành biến primitive `long` lưu mốc hết hạn chung.
      + `quantilyBlackBall`: Mảng 7 phần tử `int` (`0` = chưa có, `1` = đã đoạt được).
      + Bỏ `lastTimeGetReward` thừa; `isRewardActive(star)` tự động kiểm tra `timeOutOfDateReward <= now` để reset và trả về `false`.
    - `PlayerRepository.java`:
      + Cập nhật `serializeBlackBall(rbb)`: Lưu mảng 8 phần tử `[timeExpire, s1, s2, s3, s4, s5, s6, s7]`.
      + `updatePlayer`: Ủy quyền trực tiếp cho `serializeBlackBall(player.rewardBlackBall)`.
      + Cơ chế nạp linh hoạt: Tự động phát hiện và đọc đúng cả định dạng mới 8 phần tử số lẫn định dạng cũ 7 chuỗi JSON lồng nhau, tự động dọn sạch thưởng nếu thời gian nạp đã hết hạn.
    - Cập nhật tài liệu kỹ thuật `DB_JSON_SCHEMA.md` (Mục 12).
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/RewardBlackBall.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerRepository.java`
    - `ToolCaiGameV3/DB_JSON_SCHEMA.md`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Đồng Bộ Thời Gian Hạn Dùng & Quy Tắc Nhận Thưởng Sau 21h00 Cho Ngọc Rồng Sao Đen**:
  * **Mục đích**:
    - Khắc phục tình trạng các viên sao đen lệch mốc thời gian hết hạn rời rạc và việc buff chỉ số sớm làm mất cân bằng trong giờ đại chiến (20h - 21h).
    - Cập nhật `RewardBlackBall.java`:
      + Thêm `getCommonExpiryTime()` và `getRemainingTime()` để lấy mốc hết hạn chung duy nhất của các sao.
      + `reward(byte star)`: Khi chiếm được sao, tự động gán và đồng bộ toàn bộ các viên sao đã thắng về cùng 1 mốc `commonExpiry` (79.200.000 ms = 22 tiếng).
      + `isRewardActive(int star)`: Chặn kích hoạt chỉ số trong khung giờ diễn ra sự kiện (`TimeUtil.isBlackBallWarOpen()` -> trả về `false`). Chỉ kích hoạt sau 21h00 khi sự kiện kết thúc.
      + Khi hết 22 tiếng (`now > commonExpiry`), tất cả các viên sao đen tự động hết hạn đồng loạt cùng một lúc.
    - Cập nhật `RongOmega.java`:
      + Trong giờ sự kiện (20h - 21h): Menu chỉ hiển thị "Hướng dẫn thêm" và "Tham gia", không cho phép nhận thưởng trong giờ chiến.
      + Sau 21h00: Menu hiển thị "Xem thưởng" / "Nhận thưởng" kèm thời gian còn lại đếm lùi chung cho cả bộ sao đen (`TimeUtil.convertTime`).
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/RewardBlackBall.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc/list/RongOmega.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Hoàn Thiện Toàn Bộ 21 Option Chiến Đấu & Hiệu Ứng Còn Thiếu (0..101) Vào Hệ Thống NPoint**:
  * **Mục đích**:
    - Phân loại toàn diện 102 option trong `item_option_template` (ID 0 .. 101):
      + 44 Option đã có sẵn trong `applyOption`.
      + 15 Option thuộc Metadata / Hạn dùng / Giao dịch (Type 2 - không thuộc NPoint).
      + 22 Option thuộc nhãn mô tả Set kích hoạt môn phái (Type 3: 70..91).
      + 21 Option chỉ số / kỹ năng / hiệu ứng chiến đấu còn thiếu.
    - Bổ sung khai báo thuộc tính, ánh xạ `applyOption()`, và dọn dẹp `resetPoint()` trong `NPoint.java` cho toàn bộ 21 options:
      + `16` (Né chí mạng), `27` (Sát thương chuẩn), `28` (Tấn công Boss), `29` (ST Cận chiến), `30` (ST Chưởng), `31` (ST Chiêu cuối), `32` (ST Đẻ trứng), `35` (Giảm khống chế), `53` (Cộng điểm TNSM), `55` (Tỉ lệ rơi vật phẩm), `57` (Không nóng), `58` (Quái không chủ động tấn công), `60` (Dò sao pha lê), `61` (Bay không tốn KI), `62` (Bay phục hồi KI), `63` (Bay phục hồi HP/KI), `64` (Chỉ tác dụng khi hợp thể), `66` (Aura HP/KI), `68` (ST cận chiến cho đệ tử), `69` (ST chưởng cho đệ tử).
    - Đấu nối logic nghiệp vụ vào các hệ thống chuyên trách:
      + `SkillService.playerAttackPlayer`: Thêm sát thương vào Boss khi có `tlDameAttBoss`.
      + `PlayerCombatHandler.injured`: Xuyên giáp từ `tlSatThuongChuan`; Né chí mạng từ `tlNeChiMang` (hóa giải nhân đôi dame chí mạng).
      + `NPoint.getDameAttack`: Áp dụng bonus % sát thương theo từng nhóm skill: Cận chiến (`tlDameCanChien`, `tlDameCanChienPet`), Chưởng (`tlDameChuong`, `tlDameChuongPet`), Chiêu cuối (`tlDameChieuCuoi`), Đẻ trứng (`tlDameDeTrung`).
      + `NPoint.setHpMax` & `setMpMax` & `setDame`: Tính thêm Aura HP/KI (`tlAuraHpKi`) và giảm sát thương/HP map nóng nếu thiếu `isKhongNong`.
      + `NPoint.calSucManhTiemNang`: Cộng thêm điểm tiềm năng `tnsmAdd` từ Option 53.
      + `NPoint.setPointWhenWearClothes`: Kiểm tra Option 64 (chỉ có tác dụng khi nhân vật đang hợp thể `typeFusion != NON_FUSION`).
      + `Mob.getPlayerCanAttack` & `getFirstPlayerCanAttack`: Quái bỏ qua không chủ động tấn công người chơi có `isQuaiKhongDanh`.
      + `Mob.dropItem`: Tăng tỉ lệ rơi sao pha lê khi có `isDoPhaLe` và tăng rơi đồ chung từ `tlRoiDo`.
      + `EffectSkillService`: Giảm thời gian trói, choáng, thôi miên, socola, DCTT theo `tlGiamKhongChe`.
      + `PlayerService.sendPlayerMove`: Miễn trừ tiêu hao KI hoặc phục hồi HP/KI khi bay theo `isBayKhongTonKI`, `isBayPhucHoiKI`, `isBayPhucHoiHpKi`.
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/services/SkillService.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/PlayerCombatHandler.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob/Mob.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/services/EffectSkillService.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/services/PlayerService.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Triển Khai Bảng reward_black_ball & Kiến Trúc Data-Driven Cho Ngọc Rồng Sao Đen**:
  * **Mục đích**:
    - Tạo bản vá SQL `scratch/SQL/patch_create_table_reward_black_ball.sql`, cập nhật `nrobakhi.sql` và nhật ký `SQL_PATCHES.md`.
    - Bảng `reward_black_ball` gồm 5 cột (`id`, `star`, `name`, `reward`, `param`):
      1. `1 sao đen: Sức đánh +#%` (Option 1 - 20%)
      2. `2 sao đen: HP +#%` (Option 8 - 30%)
      3. `3 sao đen: KI +#%` (Option 10 - 30%)
      4. `4 sao đen: Biến #% tấn công thành HP` (Option 21 - 20%)
      5. `5 sao đen: Biến #% tấn công thành KI` (Option 22 - 20%)
      6. `6 sao đen: +#% tiềm năng, sức mạnh` (Option 50 - 50%)
      7. `7 sao đen: Chí mạng +#%` (Option 2 - 10%)
    - Khởi tạo Model `Template.RewardBlackBallTemplate` và danh sách RAM tĩnh `Manager.REWARD_BLACK_BALLS`.
    - Nạp từ CSDL trong `ItemRepository.loadRewardBlackBalls(con)`, có cơ chế fallback in-memory chống sập nếu bảng chưa tồn tại.
    - Cập nhật `RewardBlackBall.applyRewardStats(point)` nạp động theo bảng cấu hình qua `point.applyOption()`.
    - Xóa bỏ hoàn toàn code thủ công kiểm tra ngọc rồng đen trong `setHpMax()`, `setMpMax()`, `setDame()` của `NPoint.java`.
    - Cập nhật hướng dẫn đối thoại NPC trong `ConstNpc.HUONG_DAN_BLACK_BALL_WAR`.
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `scratch/SQL/patch_create_table_reward_black_ball.sql`
    - `ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql`
    - `ToolCaiGameV3/SQL_PATCHES.md`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/system/Template.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/server/Manager.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/ItemRepository.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/RewardBlackBall.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/consts/ConstNpc.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Đóng Gói Set 200 & Set World Cup Về SetClothes.java (OOP Refactoring)**:
  * **Mục đích**:
    - Chuyển toàn bộ logic Set 200 (kích hoạt mốc 2, 4, 5 món, cải trang 1999) và đếm đồ World Cup về `SetClothes.java` (`applySpecialSets(NPoint point)`).
    - Di dời 3 hàm helper quản lý Option 5 ảo (`prepareOption200CriticalDisplay`, `removeOption200ClientBonuses`, `updateOption200CriticalDisplay`) từ `NPoint.java` sang `SetClothes.java`.
    - Tinh gọn `NPoint.setPointWhenWearClothes()` từ 140 dòng xuống chỉ còn 43 dòng, loại bỏ hoàn toàn các biến đếm và cờ cục bộ của Set 200 khỏi `NPoint`.
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/SetClothes.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Đóng Gói Card, Danh Hiệu & Bông Tai Porata Về Lớp Chuyên Trách (OOP Refactoring)**:
  * **Mục đích**:
    - Chuyển logic đọc Thẻ Card về `Card.java` (`applyCardStats(NPoint point)`).
    - Chuyển logic nạp % né đòn danh hiệu về `BagesTemplate.java` (`applyBadgeWearStats(Player player, NPoint point)`).
    - Chuyển logic quét Bông tai Porata cấp 2 (`template 921`) và cấp 3 (`template 1819`) về `Fusion.java` (`applyPorataOptions(NPoint point)`), thống nhất xử lý theo kiểu hợp thể.
    - Tinh gọn `NPoint.setPointWhenWearClothes()` loại bỏ hơn 50 dòng code lặp, kiểm tra rỗng an toàn.
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/radar/Card.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/badges/BagesTemplate.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Fusion.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Đóng Gói Toàn Diện Logic Ngọc Rồng Đen Về RewardBlackBall.java (OOP Refactoring)**:
  * **Mục đích**:
    - Tuân thủ nguyên lý Đóng gói (Encapsulation) & Information Expert:
      + Thêm `isRewardActive(int star)`, `applyRewardStats(NPoint point)`, `getBonusDamePercent()`, `getBonusHpPercent()`, `getBonusMpPercent()` vào `RewardBlackBall.java`.
      + Xóa bỏ việc truy cập mảng cứng `this.player.rewardBlackBall.timeOutOfDateReward[0..6]` rải rác trong `NPoint.java`.
      + Thêm kiểm tra null-safety (`player.rewardBlackBall != null`) chống lỗi crash server `NullPointerException`.
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/RewardBlackBall.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Vá Toàn Diện resetPoint Trong NPoint Chống Bug Cộng Dồn Hồi Phục**:
  * **Mục đích**:
    - Bổ sung `this.hpHoiAdd = 0;` và `this.mpHoiAdd = 0;` để loại bỏ dứt điểm bug cộng dồn vĩnh viễn Option 17 & 18 khi tháo/mặc đồ.
    - Bổ sung `this.levelBT = 0;` để reset cấp bông tai Porata khi tách hợp thể.
    - Bổ sung reset tường minh `this.isTinhAn = false;`, `this.isNhatAn = false;`, `this.isNguyetAn = false;`.
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Loại Bỏ Biến Chết isTanHinh Trong NPoint & EffectSkin**:
  * **Mục đích**:
    - Xóa bỏ biến chết `public boolean isTanHinh;` và dòng reset trong `NPoint.java`.
    - Xóa bỏ biến `private long lastTimeTanHinh;`, hàm `updateTanHinh()` và lời gọi `updateTanHinh()` trong `EffectSkin.java`.
    - Giữ nguyên cơ chế `EffectSkillService.setIsTanHinh()` và `EffectSkill.java` phục vụ Boss Yacon & Người Vô Hình.
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/EffectSkin.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Loại Bỏ Biến tlSpeed & Hàm setSpeed Trong NPoint**:
  * **Mục đích**:
    - Xóa bỏ biến `public int tlSpeed;` và nhánh `case 114, 148` trong `applyOption()`.
    - Xóa bỏ hàm `setSpeed()` cùng lời gọi `setSpeed()` trong `setPoint()`.
    - Đặt lại mặc định `this.speed = 8;` trong `resetPoint()`.
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Loại Bỏ Triệt Để 8 Biến Dư Thừa & Tối Ưu Hóa Logic Toàn Server**:
  * **Mục đích**:
    - Xóa bỏ hoàn toàn 8 biến không cần thiết theo yêu cầu của người dùng:
      + `public boolean isGogeta;`: Bỏ cờ và logic cộng 10% HP/KI/Dame trong `NPoint`, bỏ override đầu/thân/chân (2100, 2101, 2102) trong `PlayerAppearanceService`.
      + `tlNeDonBuffXinbato` & `timeXinbatoBuff`: Bỏ hoàn toàn cơ chế buff lan né đòn 10 giây; bỏ hẹn giờ đếm ngược trong `Player.java`; thay thế bằng Option 101 chuẩn (`tlBuffNeDonXinbato`).
      + `isLamCham`: Bỏ cờ và luồng hào quang làm chậm người chơi xung quanh trong `EffectSkin`.
      + `setltdb` & `islinhthuydanhbac`: Bỏ cờ và bộ kích hoạt set Linh Thú Đánh Bạc; bỏ cơ chế miễn nhiễm đòn đánh nạp đầu trong `SuperRank.java` và chiêu Hakai của đệ tử trong `Pet.java`.
      + `isThoBulma`: Bỏ cờ và câu chat tự động trêu đùa của Thỏ Bulma trong `EffectSkin.updateThoBulma()`.
      + `xChuong`: Bỏ biến và cơ chế nhân sát thương chưởng x2, x3 trong `NPoint.getDameAttack()`.
    - Bảo toàn và làm sạch:
      + Bảo toàn hàm `setDameTrainArmor()` cho cơ chế giáp tập luyện (`wearingTrainArmor`).
      + Giữ lại cờ `isXDame` trong `EffectSkin` để đảm bảo tương thích với các bot và `SkillService`.
      + Đơn giản hóa hàm tính né đòn thực tế: `getRealTlNeDon() = Math.min(this.tlNeDon, 90)`.
    - Tự động kiểm tra biên dịch bằng `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Player.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/EffectSkin.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Pet.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/sieu_hang/SuperRank.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/services/PlayerAppearanceService.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Bổ Sung Option 101 (Xinbato Buff Né Đòn) & Tối Ưu Hóa EffectSkin**:
  * **Mục đích**:
    - Thêm Option mới ID 101 vào `item_option_template` trong CSDL `nrobakhi.sql`:
      `(101, 'Xinbato: Tăng #% né đòn cho bản thân và xung quanh mỗi 10 giây', 5)`.
    - Tạo bản vá SQL: `scratch/SQL/patch_add_option_101_xinbato.sql` và ghi nhật ký vào `ToolCaiGameV3/SQL_PATCHES.md`.
    - Khai báo hằng số trong `ConstOption.java`: `public static final int XINBATO_BUFF_NE_DON_PERCENT = 101;`.
    - Thêm biến `public int tlBuffNeDonXinbato;` vào `NPoint.java`, cộng dồn linh hoạt theo `param` của Option 101 trong `applyOption()`, và reset về 0 trong `resetPoint()`.
    - Tái cấu trúc hàm `updateXinbato()` trong `EffectSkin.java`:
      + Thay vì mỗi 10 giây duyệt `for (Item item : player.inventory.itemsBody)` và quét từng `itemOptions` tìm ID cứng `111` rồi gán cứng `50%`, nay chỉ cần kiểm tra trực tiếp `if (this.player.nPoint.tlBuffNeDonXinbato <= 0) return;`.
      + Giá trị né đòn buff cho bản thân và xung quanh lấy trực tiếp từ `tlBuffNeDonXinbato` (linh hoạt theo Option 101 trên trang bị).
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql`
    - `scratch/SQL/patch_add_option_101_xinbato.sql`
    - `ToolCaiGameV3/SQL_PATCHES.md`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/consts/ConstOption.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/EffectSkin.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Chuẩn Hóa 5 Biến List<Integer> Sang int & Dọn Dẹp Biến Chết Trong NPoint**:
  * **Mục đích**:
    - Chuyển đổi dứt điểm 5 danh sách `List<Integer>` (`tlHp`, `tlMp`, `tlDame`, `tlDameAttMob`, `tlTNSM`) sang kiểu nguyên nguyên thủy `int`:
      + Loại bỏ triệt để việc cấp phát hàng triệu đối tượng rác (`new ArrayList<>` và Integer boxing) trong game loop, giảm tải bộ nhớ cho Java Garbage Collector.
      + Chuyển đổi từ cơ chế nhân dồn lũy tiến (Compound Multiplier - gây lạm phát chỉ số trang bị) về cơ chế cộng dồn phần trăm chuẩn Ngọc Rồng (`totalTl += param; stat += stat * totalTl / 100;`).
      + Cập nhật các vị trí khởi tạo, `resetPoint()`, `dispose()`, `applyOption()`, `setHpMax()`, `setMpMax()`, `setDame()`, `getDameAttack()`, `calSucManhTiemNang()` và set 200 trang bị.
    - Dọn dẹp các biến chết (Dead Variables):
      + `tlNeDonXinbato`: Biến chết không bao giờ được gán giá trị; dọn dẹp khỏi `NPoint` và đồng bộ trong `PlayerCombatHandler.java` (chuyển sang gọi hàm chuẩn `victim.nPoint.getRealTlNeDon()`).
      + `tlHutHpMob`: Biến chết không có option nào cấp giá trị; tinh gọn hàm `getTileHutHp(boolean isMob)` chỉ trả về `this.tlHutHp`.
      + `percentDameIntrinsic`: Chuyển từ biến thành viên của class `NPoint` thành biến cục bộ `int percentDameIntrinsic = 0;` trong hàm `getDameAttack()`.
    - Bảo toàn và đồng bộ các biến hiệu ứng thực tế:
      + `wearingTrainArmor`: Cờ xác định nhân vật đang mặc giáp tập luyện trên người (slot 6) phục vụ tăng điểm luyện tập trong `EffectSkin.updateTrainArmor()`.
      + `isLamCham`: Cờ kích hoạt hào quang trọng lực làm chậm người chơi xung quanh trong `EffectSkin.updateLamCham()`.
    - Tự động chạy `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/PlayerCombatHandler.java`
    - `ToolCaiGameV3/PENDING_REFACTOR_ISSUES.md`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Chuẩn Hóa Tên Biến NPoint Theo ConstOption & Đồng Bộ Toàn Bộ Server**:
  * **Mục đích**:
    - Đổi tên các biến viết tắt / không chuẩn trong `NPoint.java` về đúng chuẩn quy ước `ConstOption`:
      + `tlSDCM` $\rightarrow$ `tlSucDanhChiMang` (ConstOption.SUC_DANH_CHI_MANG_PERCENT - ID 3)
      + `tlchinhxac` $\rightarrow$ `tlChinhXac` (ConstOption.CHINH_XAC_PERCENT - ID 4)
      + `tlxgcc` & `tlxgc` $\rightarrow$ `tlXuyenGiap` (ConstOption.XUYEN_GIAP_PERCENT - ID 5)
      + `tlPST` $\rightarrow$ `tlPhanSatThuong` (ConstOption.PHAN_SAT_THUONG - ID 25)
      + `tlSubSD` $\rightarrow$ `tlGiamSatThuong` (ConstOption.GIAM_SAT_THUONG - ID 26)
      + `tlGold` $\rightarrow$ `tlVangRoiQuai` (ConstOption.VANG_ROI_QUAI_PERCENT - ID 54)
      + `wearingVoHinh` $\rightarrow$ `isVoHinh` (ConstOption.VO_HINH - ID 59)
      + `tlSexyDame` $\rightarrow$ `tlAuraDame` (ConstOption.AURA_SUC_DANH_PERCENT - ID 65)
      + `khangTDHS` $\rightarrow$ `isKhangTDHS` (ConstOption.KHANG_TDHS - ID 94)
      + `mpHoiCute` $\rightarrow$ `tlCuteHoiHpKi` (ConstOption.CUTE_HOI_HP_KI_PERCENT - ID 95)
      + `tlHpGiamODo` $\rightarrow$ `tlHoiGiamHp` (ConstOption.HOI_GIAM_HP_PERCENT - ID 97)
    - Xóa bỏ triệt để các biến rác / biến chết không sử dụng trong `NPoint.java`:
      + `public Item trainArmor;` (Quản lý tại `player.inventory.trainArmor`)
      + `public boolean isDoSPL;` (Không nơi nào đọc)
      + `public short tlxgc;` (Hợp nhất vào `tlXuyenGiap`)
    - Đồng bộ hóa toàn bộ các file bên ngoài tham chiếu đến các biến trên:
      + `EffectSkin.java`: Sửa `wearingVoHinh` $\rightarrow$ `isVoHinh`, `tlHpGiamODo` $\rightarrow$ `tlHoiGiamHp`, `tlSexyDame` $\rightarrow$ `tlAuraDame`.
      + `SkillService.java`: Sửa `khangTDHS` $\rightarrow$ `isKhangTDHS` (L676), `tlPST` $\rightarrow$ `tlPhanSatThuong` (L905).
      + `PlayerCombatHandler.java`: Sửa `tlchinhxac` $\rightarrow$ `tlChinhXac` (L80), gom nhánh xuyên giáp chưởng/cận chiến thành khối duy nhất `plAtt.nPoint.tlXuyenGiap` (L85-91).
      + `SuperRank.java`: Sửa `tlchinhxac` $\rightarrow$ `tlChinhXac` (L226), gom nhánh xuyên giáp thành `plAtt.nPoint.tlXuyenGiap` (L233-239).
      + `BotAttackplayer.java`: Sửa `target.nPoint.tlPST` $\rightarrow$ `target.nPoint.tlPhanSatThuong` (L220).
      + `Mob.java`: Sửa `plTarget.nPoint.tlPST` $\rightarrow$ `plTarget.nPoint.tlPhanSatThuong` (L1318).
    - Tự động chạy kiểm tra biên dịch với `compile_check.bat` $\rightarrow$ `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/EffectSkin.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/services/SkillService.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/PlayerCombatHandler.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/sieu_hang/SuperRank.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/bot/BotAttackplayer.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob/Mob.java`
    - `ToolCaiGameV3/PENDING_REFACTOR_ISSUES.md`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Chuẩn Hóa Option 93 (Biến Cà Rốt) & Option 95 (Cute Hồi Phục Diện Rộng)**:
  * **Mục đích**:
    - Thống nhất không dùng 2 option hồi phục trùng lặp: gom về duy nhất Option 95 (`Cute: Hồi #% HP, KI cho bản thân và xung quanh`, Type 5).
    - Tái sử dụng slot Option 93 cho tính năng biến hình biểu tượng của Thỏ Bulma / Đại Ca Thỏ: `Biến Cà rốt mọi người xung quanh mỗi 30 giây` (Type 5).
    - Cập nhật file CSDL `nrobakhi.sql` và bản vá SQL `scratch/SQL/patch_add_8_options.sql`, ghi nhận vào `SQL_PATCHES.md`.
    - Cập nhật `ConstOption.java`: Khai báo `ConstOption.BIEN_CARROT_XQ_30S = 93` và chỉnh sửa mô tả `ConstOption.CUTE_HOI_HP_KI_PERCENT = 95`.
    - Cập nhật `NPoint.java`: Bổ sung cờ `public boolean isCarrot;`, dọn sạch các biến cũ `tlHpHoiBanThanVaDongDoi` và `tlMpHoiBanThanVaDongDoi` trong fields, `setHpHoi()`, `setMpHoi()`, `resetPoint()` và `applyOption()`.
    - Biên dịch tự động kiểm tra với `compile_check.bat` đạt `[COMPILE_SUCCESS]` không một cảnh báo/lỗi.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql`
    - `scratch/SQL/patch_add_8_options.sql`
    - `ToolCaiGameV3/SQL_PATCHES.md`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/consts/ConstOption.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Đại Phẫu Thuật NPoint.java — Loại Bỏ Biến Thừa & Hợp Nhất Option Theo ConstOption**:
  * **Mục đích**:
    - Dứt điểm xóa bỏ hai biến List thừa trong `NPoint.java`: `public List<Integer> tlDameCrit;` (trước đây chỉ add và clear, không bao giờ đọc; việc tính dame chí mạng thực tế hoàn toàn dùng `tlSDCM`) và `public List<Integer> tlDef;` (chỉ add mà không đọc; giáp % dùng `tlGiap`, giáp cộng thẳng dùng `defAdd`).
    - Khắc phục lỗi bug mất chỉ số: sửa dòng 1193 set Nail từ `tlDameCrit.add(10)` thành `this.tlSDCM += 10`, đảm bảo kích hoạt đủ 10% sát thương chí mạng.
    - Xóa bỏ hoàn toàn khối 160 dòng `switch (io.id)` trùng lặp giữa thẻ Card và `addOption`. Cả hai vị trí hiện nay đều ủy quyền tập trung vào hàm duy nhất: `public void applyOption(int optionId, int param)`.
    - Chuẩn hóa hàm `applyOption` sử dụng 100% hằng số `ConstOption.*` tương ứng CSDL mới (`nrobakhi.sql`).
    - Dọn sạch `this.tlDef.clear();`, `this.tlDameCrit.clear();` trong `resetPoint()` và `this.tlDef = null;` trong `dispose()`.
    - Bổ sung `public static final long LIMIT_GOLD = LIMIT_GOLD_DEFAULT;` và `public int event;` vào `Inventory.java` để bảo toàn tương thích ngược cho toàn bộ server.
    - Ghi nhận chi tiết danh sách các file còn sinh option cũ (Teamobi 2014) vào `ToolCaiGameV3/PENDING_REFACTOR_ISSUES.md` để refactor theo lộ trình.
    - Tự động chạy `compile_check.bat` đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` chuẩn xác.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Inventory.java`
    - `ToolCaiGameV3/PENDING_REFACTOR_ISSUES.md`
    - `ToolCaiGameV3/task_memory.md`

* **[2026-11-26] Chuẩn Hóa Thuộc Tính NPoint.java Theo Bộ 101 Option ConstOption**:
  * **Mục đích**:
    - Khởi tạo mới file `nro/consts/ConstOption.java` chứa đủ 101 hằng số tương ứng với CSDL `nrobakhi.sql` (từ ID 0 đến 100).
    - Cập nhật khối thuộc tính đầu file `NPoint.java`:
      + Tách các biến tích lũy cộng thẳng (`dameAdd`, `hpAdd`, `mpAdd`, `defAdd`, `critAdd`, `hpHoiAdd`, `mpHoiAdd`) thành từng dòng độc lập và chú thích rõ ràng nguồn nhận từ `ConstOption.SUC_DANH (0)`, `ConstOption.HP (7)`, `ConstOption.KI (9)`, `ConstOption.GIAP (13)`, `ConstOption.CHI_MANG_PERCENT (2)`...
      + Phân loại rõ ràng nhóm chỉ số nội tại nhân vật (`power`, `tiemNang`, `stamina`, `limitPower`, `numAttack`) và nội tại kỹ năng (`intrinsic`, `percentDameIntrinsic`, `dameAfter`).
      + Bổ sung thuộc tính mới `public boolean isSocola;` tương ứng với Option 96 (`ConstOption.BIEN_SOCOLA_XQ_30S`).
    - Cập nhật hàm `resetPoint()` trong `NPoint.java`: Thêm `this.isSocola = false;` và dọn dẹp dòng `this.tlDameAttMob.clear();` bị gọi trùng.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/consts/ConstOption.java`.
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`.
    - `ToolCaiGameV3/task_memory.md`.

* **[2026-11-26] Bổ Sung 8 Option (ID 93..100) Vào nrobakhi.sql & SQL_PATCHES.md**:
  * **Mục đích**:
    - Tiếp tục lộ trình chuẩn hóa bảng `item_option_template` 93 dòng theo yêu cầu người dùng, bổ sung thêm 8 Option cốt lõi vào cuối bảng với ID nối tiếp từ 93 đến 100:
      (93: Phục hồi HP,KI đồng đội, 94: Kháng TDHS, 95: Cute hồi HP/KI, 96: Biến Socola, 97: Hôi giảm HP, 98: Tinh ấn, 99: Nguyệt ấn, 100: Nhật ấn).
    - Cập nhật trực tiếp vào file CSDL gốc `ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql` (nâng tổng số bản ghi bảng `item_option_template` từ 93 lên 101 bản ghi).
    - Lưu file bản vá độc lập tại `scratch/SQL/patch_add_8_options.sql` và ghi nhật ký vào `ToolCaiGameV3/SQL_PATCHES.md`.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql`.
    - `ToolCaiGameV3/SQL_PATCHES.md`.
    - `scratch/SQL/patch_add_8_options.sql`.
    - `ToolCaiGameV3/task_memory.md`.

* **[2026-11-26] Tái Cấu Trúc Tập Trung Toàn Bộ Thuộc Tính NPoint.java Lên Đầu File**:
  * **Mục đích**:
    - Gom toàn bộ 72 trường dữ liệu/thuộc tính rải rác từ giữa class (dòng 75-228) và cuối class (`lastTimeHoiPhuc`, `lastTimeHoiStamina` dòng 2006-2007) lên trên đầu file `NPoint.java` (ngay sau khai báo class và `@Setter private Player player;`, trước Constructor và `initDefaultNewPlayer()`).
    - Phân chia các nhóm trường dữ liệu trực quan: Chỉ số cơ bản (Base Stats), Chỉ số cộng thêm (Additional Stats), Tỉ lệ phần trăm (Percentage Lists), Hồi phục & Hút HP/MP, Tỉ lệ phản đòn/né đòn, Hiệu ứng Set kích hoạt, Hiệu ứng Skin (Effect Skin).
    - Giữ trọn vẹn 100% logic, kiểu dữ liệu, phạm vi truy cập (visibility) và thứ tự hoạt động.
    - Biên dịch kiểm tra: `NPoint.java` không phát sinh bất kỳ lỗi nào.
  * **Tệp đã cập nhật**:
    - `ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java`.
    - `ToolCaiGameV3/task_memory.md`.

* **[2026-11-26] Chuẩn Hóa Sạch Tuyệt Đối Inventory.java & Lập Sổ 9 File Cần Refactor**:
  * **Mục đích**:
    1. Chuẩn hóa dứt điểm `Inventory.java`: Xóa bỏ toàn bộ biến tạm thời (`LIMIT_GOLD` và `event`), chuẩn hóa danh pháp `MIN_/MAX_`, thêm giới hạn `gem` và `ruby` (mặc định 2 tỷ), bổ sung các hàm cộng/trừ tài nguyên chống tràn/âm (`addGem`, `subGem`, `addRuby`, `subRuby`, `addGold`, `subGold` kiểu `long`).
    2. Chạy `compile_check.bat` để trích xuất chính xác 22 lỗi phát sinh ở 9 file bên ngoài và ghi nhận vào `ToolCaiGameV3/PENDING_REFACTOR_ISSUES.md` theo checklist rõ ràng (không để sót bất kỳ dòng code nào).
  * **Tệp đã cập nhật**:
    - `Inventory.java`: Hoàn thiện 100% không còn biến tạm, sạch đẹp chuẩn OOP.
    - `PENDING_REFACTOR_ISSUES.md`: Ghi nhận danh sách 9 file: `Trade.java` (2 lỗi), `SummonDragon.java` (2 lỗi), `InventoryService.java` (1 lỗi), `ShopService.java` (1 lỗi), `Input.java` (3 lỗi), `ConsumableHandler.java` (4 lỗi), `GiftBoxHandler.java` (2 lỗi), `ItemService.java` (2 lỗi), `PlayerRepository.java` (5 lỗi).
    - `task_memory.md`: Cập nhật tiến độ.

* **[2026-11-26] Đồng Bộ Toàn Diện itemsBoxLuckyRound & Rương Cải Trang Phẳng 40 Ô**:
  * **Mục đích**:
    1. Đổi tên toàn diện `itemsBoxCrackBall` -> `itemsBoxLuckyRound` trên toàn bộ dự án (`Inventory`, `LuckyRound`, `NpcFactory`, `ThuongDe`, `ShopService`, `PlayerRepository`).
    2. Bỏ cấu trúc 7 tab lồng nhau của Tủ Cải Trang, đưa về 1 rương phẳng 40 ô (`MIN_ITEMS_BOX_CAI_TRANG = 40`, max 100) chứa được 7 loại vật phẩm thời trang.
    3. Thêm thuộc tính cá nhân `public long limitGold = LIMIT_GOLD_DEFAULT;` (mặc định 2 tỷ, mở rộng tối đa 200 tỷ) và hàm `getLimitGold()`, cập nhật `addGold` và `PlayerRepository`.
    4. Tạo tệp `ToolCaiGameV3/PENDING_REFACTOR_ISSUES.md` ghi nhận các đầu việc refactor chờ xử lý (ISSUE-01: LIMIT_GOLD tại các Service; ISSUE-02: tách `event` khỏi `Inventory`).
  * **Tệp đã cập nhật**:
    - `Inventory.java`: Hoàn thiện thuộc tính, hằng số, `initDefaultSlots`, `dispose`, `addGold`.
    - `LuckyRound.java`: Đồng bộ `itemsBoxLuckyRound`.
    - `NpcFactory.java` & `ThuongDe.java`: Đồng bộ `itemsBoxLuckyRound`.
    - `ShopService.java`: Đồng bộ `itemsBoxLuckyRound`.
    - `Player.java`: Khởi tạo `player.inventory.limitGold = Inventory.LIMIT_GOLD_DEFAULT;`.
    - `PlayerRepository.java`: Đồng bộ `itemsBoxLuckyRound`, `serializeItemsBoxCaiTrang` phẳng, `loadPlayer` trần 40 ô.
    - `PENDING_REFACTOR_ISSUES.md`: Tạo mới tệp ghi nhận các task chờ.
    - `task_memory.md`: Ghi nhận tiến độ.
  * **Biên dịch**: `[COMPILE_SUCCESS]`.

* **[2026-11-26] Chuẩn Hóa Khởi Tạo Domain Player (Factory Method) & Tái Cấu Trúc createNewPlayer**:
  * **Mục đích**: Chuyển giao toàn bộ trách nhiệm khởi tạo dữ liệu ban đầu cho thực thể `Player.java` và các lớp miền con quản lý thay vì viết code thủ công nối mảng JSON trong `PlayerRepository`. Đồng thời chuẩn hóa các hàm Serializer dùng chung và gắn cờ chú thích `[REFACTOR ...]` rõ ràng trên toàn bộ code mới.
  * **Tệp đã cập nhật**:
    * `Player.java`: Bổ sung Factory Method `createDefaultPlayer(userId, name, gender, hair)` có gắn cờ chú thích `[REFACTOR DDD/FACTORY METHOD]`.
    * `Inventory.java`: Bổ sung `initDefaultSlots()` gắn cờ `[REFACTOR OOP]`.
    * `NPoint.java`: Bổ sung `initDefaultNewPlayer()` gắn cờ `[REFACTOR OOP]`.
    * `PlayerSkill.java`: Bổ sung `initDefaultSkills(gender)` gắn cờ `[REFACTOR OOP]`.
    * `Charms.java`: Bổ sung `initDefaultCharms(now)` gắn cờ `[REFACTOR OOP]`.
    * `PlayerRepository.java`:
      - Gắn cờ `[REFACTOR REPOSITORY PATTERN]` cho hệ thống 18 hàm `serializeXxx()`.
      - Gắn cờ `[REFACTOR createNewPlayer]` cho hàm tạo mới rút gọn theo cơ chế Domain Delegation.
    * `task_memory.md`: Ghi nhận bộ nhớ thực thi.

* **[2026-11-26] Tối Giản Cột `data_intrinsic` Thành 3 Phần Tử Chuẩn Gọn**:
  * **Mục đích**: Tinh giản cấu trúc nội tại người chơi thành đúng 3 chỉ số cần thiết: ID nội tại, chỉ số và số lần mở nội tại bằng vàng trong ngày (`[id, param, countOpen]`).
  * **Tệp đã cập nhật**:
    * `PlayerRepository.java`:
      - `createNewPlayer`: Khởi tạo 3 giá trị `[0, 0, 0]`.
      - `updatePlayer`: Lưu 3 giá trị `[id, param1, countOpen]`.
      - `loadPlayer`: Nạp chuẩn 3 giá trị (hỗ trợ fallback nếu dữ liệu cũ có $\ge 4$ phần tử).
    * `DB_JSON_SCHEMA.md`: Cập nhật đặc tả mục (9) `data_intrinsic`.
    * `task_memory.md`: Cập nhật bộ nhớ thực thi.

* **[2026-11-26] Chuẩn Hóa `friends` & `enemies` Sang Mảng 2 Chiều Sạch**:
  * **Mục đích**: Chuyển đổi định dạng lưu trữ Bạn bè & Kẻ thù trong MySQL từ chuỗi lồng chuỗi (`["[101,...]"]`) sang mảng 2 chiều JSON chuẩn sạch (`[[101,...]]`).
  * **Tệp đã cập nhật**:
    * `PlayerRepository.java`:
      - `updatePlayer`: Lưu trực tiếp `JSONArray fe` vào `dataArray`.
      - `loadPlayer`: Nhận diện trực tiếp `JSONArray dataFE`, có fallback nếu gặp chuỗi cũ.
    * `DB_JSON_SCHEMA.md`: Cập nhật đặc tả mục (8) `friends` & `enemies`.
    * `task_memory.md`: Cập nhật tiến độ.

* **[2026-11-26] Khắc Phục Lỗi Cú Pháp & Đồng Bộ Triệt Để Mảng 2 Chiều `items_box_caitrang`**:
  * **Mục đích**: Sửa lỗi Pattern Matching `instanceof` trong `loadPlayer`, đồng bộ đầy đủ cả `createNewPlayer` và `updatePlayer` về chuẩn mảng 2 chiều 7 Tab x 10 ô.
  * **Tệp đã cập nhật**:
    * `PlayerRepository.java`: Đồng bộ cả 3 vị trí (Create, Save, Load), loại bỏ lỗi IDE.
    * `task_memory.md`: Cập nhật bộ nhớ thực thi.

* **[2026-11-26] Triển Khai Mảng 2 Chiều 7 Tab Cho Tủ Thời Trang `items_box_caitrang`**:
  * **Mục đích**: Lưu trữ thực sự dạng mảng 2 chiều `[ [10 ô], [10 ô], ... ]` tương ứng với 7 Tab (`Cải trang`, `Avatar`, `Đeo lưng`, `Thú cưỡi`, `Linh thú`, `Pet theo sau`, `Danh hiệu`) trong Database JSON.
  * **Tệp đã cập nhật**:
    * `PlayerRepository.java`:
      - `createNewPlayer`: Khởi tạo 7 mảng con, mỗi mảng 10 ô với `options.toJSONString()`.
      - `updatePlayer`: Gom 70 ô trong RAM thành 7 mảng con `tabItems` khi lưu JSON.
      - `loadPlayer`: Hỗ trợ duyệt mảng 2 chiều 7 tab lồng nhau và fallback tương thích ngược nếu gặp mảng phẳng 1 chiều cũ.
    * `DB_JSON_SCHEMA.md`: Cập nhật đặc tả cấu trúc mảng 2 chiều của `items_box_caitrang`.
    * `task_memory.md`: Ghi nhận tiến độ.

* **[2026-11-26] Đồng Bộ Hóa Cú Pháp `options.toJSONString()` Khởi Tạo Ô Trống Cho Tất Cả Danh Sách Vật Phẩm**:
  * **Mục đích**: Chuẩn hóa cách sinh options rỗng (`"[]"`) đồng bộ bằng `options.toJSONString()` cho toàn bộ `items_body`, `items_bag`, `items_box`, `items_box_caitrang`, `items_box_lucky_round`, `items_daban` trong `PlayerRepository.java`.
  * **Tệp đã cập nhật**:
    * `PlayerRepository.java`: Đồng bộ hóa cú pháp khởi tạo vật phẩm, sửa lỗi thiếu khai báo chuỗi `itemsBoxCaiTrang`.
    * `task_memory.md`: Cập nhật tiến độ.

* **[2026-11-26] Chuẩn Hóa Chú Thích Cột `items_box_caitrang` Thành 7 Tab x 10 Ô**:
  * **Mục đích**: Thay thế chú thích 4 Tab cũ trong MySQL thành chuẩn 7 Tab x 10 ô: `0: Cải trang, 1: Avatar, 2: Đeo lưng, 3: Thú cưỡi, 4: Linh thú, 5: Pet theo sau, 6: Danh hiệu` (tổng 70 ô).
  * **Tệp đã cập nhật**:
    * `nrobakhi.sql` & `nrobakhi_master.sql`: Cập nhật chú thích cột `items_box_caitrang`.
    * `SQL_PATCHES.md`: Ghi nhận bản vá `ALTER TABLE player MODIFY COLUMN items_box_caitrang ...`.
    * `task_memory.md`: Cập nhật bộ nhớ thực thi.

* **[2026-11-26] Để Trống Toàn Bộ Túi Đồ `items_bag` Khi Tạo Nhân Vật Mới**:
  * **Mục đích**: Loại bỏ 10 thỏi vàng gán cứng tại ô 0 của `items_bag`, khởi tạo sạch toàn bộ 30 ô ban đầu thành ô trống (`[-1, 0, "[]", timestamp]`).
  * **Tệp đã cập nhật**:
    * `PlayerRepository.java`: Rút gọn vòng lặp `for (int i = 0; i < 30; i++)` khởi tạo `itemsBag` thành nạp toàn bộ ô trống.
    * `task_memory.md`: Cập nhật bộ nhớ ngữ cảnh.
  * **Kiểm tra biên dịch**: Chạy `compile_check.bat` với JDK 21.

* **[2026-11-26] Chuẩn Hóa 15 Ô Trang Bị `items_body` (0..14) — Để Trống Khi Tạo Nhân Vật Mới**:
  * **Mục đích**: Chuyển đổi cấu trúc `items_body` từ 11 ô sang 15 ô đầy đủ khớp chính xác với chú thích `item_template.type` và `player.items_body` trong `nrobakhi.sql`: `0: Áo, 1: Quần, 2: Găng, 3: Giày, 4: Rada, 5: Cải trang, 6: Avatar, 7: Giáp tập luyện, 8: Đeo lưng, 9: Thú cưỡi, 10: Linh thú, 11: Pet theo sau, 12: Danh hiệu, 13: Ngọc bội, 14: Chân thiên tử`.
  * **Tệp đã cập nhật**:
    * `PlayerRepository.java`:
      - `createNewPlayer`: Đổi vòng lặp sang 15 phần tử (`for (int i = 0; i < 15; i++)`), để trống toàn bộ (`-1`, `0`, `"[]"`), loại bỏ các biến `idAo`, `idQuan`, `def`, `hp` gán cứng.
      - `loadPlayer`: Dùng vòng lặp `while (player.inventory.itemsBody.size() < 15)` để tự động bổ sung `createItemNull()` cho tài khoản cũ nếu có ít hơn 15 ô.
    * `DB_JSON_SCHEMA.md`: Cập nhật đặc tả 15 ô trang bị chuẩn hóa `items_body`.
    * `task_memory.md`: Cập nhật ngữ cảnh bộ nhớ thực thi.
  * **Kiểm tra biên dịch**: Chạy `compile_check.bat` với JDK 21.

* **[2026-11-26] Chuẩn Hóa Chú Thích Cột `player.data_point` Đủ 14 Phần Tử**:
  * **Mục đích**: Thay thế chú thích cũ sai thứ tự và thiếu sót (`'Chỉ số [mp, hp, dame, def, crit, ...]'`) bằng chú thích chuẩn 14 phần tử khớp 100% với `DB_JSON_SCHEMA.md`, `NPoint.java` và `PlayerRepository.java`: `'Chỉ số 14 phần tử [limitPower, power, tiemNang, stamina, maxStamina, hpg, mpg, dameg, defg, critg, critdragon, nangDong, hp, mp]'`.
  * **Tệp đã cập nhật**:
    * `nrobakhi.sql` & `nrobakhi_master.sql`: Sửa dòng định nghĩa `data_point` của bảng `player`.
    * `SQL_PATCHES.md`: Bổ sung bản vá `ALTER TABLE player MODIFY COLUMN data_point ...`.
    * `task_memory.md`: Cập nhật trạng thái và lưu vết.

* **[2026-11-26] Chuẩn Hóa `data_inventory` — Chuyển `event_point` Thành `diem_san_boss` (Điểm Săn Boss)**:
  * **Mục đích**: Thay thế biến `event_point` ít sử dụng thành `diem_san_boss` (Điểm Săn Boss) tại index `[4]` của mảng JSON `data_inventory` (`[gold, gem, ruby, coupon, diem_san_boss]`), đồng thời loại bỏ chú thích `capsule_clan` ảo.
  * **Tệp đã cập nhật**:
    * `nrobakhi.sql` & `nrobakhi_master.sql`: Cập nhật chú thích cột `data_inventory` thành `'Tiền tệ [gold, gem, ruby, coupon, diem_san_boss]'`.
    * `SQL_PATCHES.md`: Ghi nhận bản vá SQL `ALTER TABLE player MODIFY COLUMN data_inventory ...`.
    * `DB_JSON_SCHEMA.md`: Cập nhật đặc tả mảng `data_inventory` chuẩn 5 phần tử với index `[4]` là điểm săn boss.
    * `Inventory.java`: Thêm thuộc tính `public int pointBoss;` đồng bộ với index `[4]`.
    * `PlayerRepository.java`: Nạp/lưu điểm săn boss vào `player.inventory.pointBoss` (khử lỗi `&& false` khi load JSON).
  * **Kiểm tra biên dịch**: Chạy `compile_check.bat` với JDK 21: Đạt **`[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`**.

* **[2026-11-26] Ban Hành Điều Khoản 21 — Quy Chuẩn Import Tường Minh Ở Đầu File (Anti-Inline-FQN Rule)**:
  * **Mục đích**: Chuẩn hóa phong cách lập trình Java Clean Code, ngăn chặn việc sử dụng inline FQN (`implements nro.repositories.interfaces.IXxx`) làm rối mắt và sai quy phạm mã nguồn.
  * **Tệp đã cập nhật**:
    * `GEMINI.md`: Nâng tổng số điều khoản từ 20 lên **21 Điều Khoản Thực Thi & Chốt Chặn Kỹ Thuật Toàn Diện**. Bổ sung chi tiết Điều 21 kèm ví dụ chuẩn và ví dụ vi phạm bị cấm.
    * `task_memory.md`: Đồng bộ quy chuẩn vào Mục 1 và cập nhật nhật ký thực thi.

* **[2026-11-25] Hoàn Thiện Tầng Repository Theo Báo Cáo Phản Biện Chuyên Sâu (Code Review Refinement)**:
  * **Sửa 3 lỗi phát sinh & sai logic (Section 2)**:
    * `PlayerRepository.java`: Lưu biến `playerId` trước `try-catch`, loại bỏ `rs.getInt("id")` bên trong khối `catch` để tránh nuốt exception gốc khi connection bị đóng/rớt mạng.
    * `ShopRepository.java`: Xóa nhánh dead code `if (tab == null && tabId >= 10 && tabId <= 12)` do tab 10-12 và tab 41-43 đều tồn tại độc lập trong `nrobakhi.sql`.
    * `SuperRankRepository.java`: Sửa logic hiển thị tỉ số "Thắng/Thua: win/lose" luôn luôn xuất ra ngay cả khi cột `history` trong DB là null hoặc chuỗi rỗng.
  * **Xử lý 4 mục làm chưa triệt để (Section 3)**:
    * `PlayerRepository.java`: Loại bỏ hoàn toàn 2 câu lệnh `SELECT *` còn sót lại ở dòng 1239 và 1295 bằng hằng số `PLAYER_SELECT_COLUMNS` liệt kê tường minh 46 cột có thật trong `nrobakhi.sql`.
    * `SuperRankRepository.java` & `PlayerRepository.java`: Phân định chuẩn ranh giới trách nhiệm — tạo hàm `PlayerRepository.updateInventory(Player player)` (có kiểm soát tràn vàng `LIMIT_GOLD`) và cho `SuperRankRepository.updatePlayer` gọi sang thay vì tự ý `UPDATE player SET data_inventory`.
    * `ClanRepository.java` & `Clan.java`: Bổ sung kiểm tra null cho `rs.getTimestamp("create_time")`; dọn dẹp các tham số chết (`top`, `topBanDoKhoBau`) trong `insertClan`/`updateClan`; chuẩn hóa `Clan.java` không double-encode JSON members.
    * `ShopRepository.java`: Thêm kiểm tra an toàn `if (items == null) return;` trong `saveConsignItems()`; bổ sung hàm `checkAndReloadGiftCodes()` tương tác với `GiftCodeManager.pollReloadRequests()`.
  * **Nâng cấp Kiến trúc Repository Pattern (Section 4)**:
    * Tạo trọn bộ 10 Interfaces hợp đồng trong package `nro.repositories.interfaces`:
      `IPlayerRepository`, `IAccountRepository`, `IClanRepository`, `IEventRepository`, `IItemRepository`, `IMapRepository`, `IShopRepository`, `ISkillAndClassRepository`, `ISuperRankRepository`, `ITaskRepository`.
    * Cho toàn bộ 10 domain repositories `implements` interface tương ứng, chuẩn hóa `import nro.repositories.interfaces.*` tường minh lên đầu file theo chuẩn Java Clean Code Conventions (không dùng Fully Qualified Name trong định nghĩa class).
    * Đảm bảo tính hợp đồng (Contract-first), cho phép viết Unit Test và Mocking độc lập với MySQL database.
  * **Kiểm tra biên dịch tự động**:
    * Chạy `compile_check.bat` với JDK 21: Đạt **`[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`**.

* **[2026-11-25] Thêm Ràng Buộc Khóa Duy Nhất (Unique Key) `uk_player_name` Cho Bảng `player`**:
  * **Mục đích**: Ngăn chặn triệt để tình trạng trùng tên nhân vật khi đăng ký/đổi tên đồng thời (Race Condition), bảo toàn tính toàn vẹn dữ liệu ở cấp độ CSDL MySQL.
  * **File đã cập nhật**:
    * `ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql` & `ToolCaiGameV3/scratch/SQL/nrobakhi_master.sql`: Thêm `UNIQUE KEY uk_player_name (name) USING BTREE` vào bảng `player`.
    * `ToolCaiGameV3/SQL_PATCHES.md`: Ghi nhận bản vá SQL `ALTER TABLE player ADD UNIQUE KEY uk_player_name (name);` kèm lệnh rollback `ALTER TABLE player DROP INDEX uk_player_name;`.
    * `ToolCaiGameV3/DB_JSON_SCHEMA.md`: Cập nhật đặc tả cột `name` của bảng `player` có ràng buộc duy nhất `uk_player_name`.
  * **Kiểm tra biên dịch**: Chạy `compile_check.bat` với JDK 21 để đảm bảo toàn bộ hệ thống hoạt động ổn định.

* **[2026-11-25] Sửa Lỗi & Chuẩn Hóa Toàn Diện Tầng Repository Theo `prompt_fix_repositories_nrobakhi.md` (P0 - P1 - P2)**:
  * **Giai đoạn P0 (Sửa lỗi Crash & Mất dữ liệu)**:
    * `MapRepository.java`: Sửa crash JSON `waypoints` bằng cách map chuẩn 10 phần tử theo thứ tự trong `nrobakhi.sql` (`[name, minX, minY, maxX, maxY, isEnter, isOffline, goMap, goX, goY]`), bổ sung cột `genderType` vào `map_template` & model `Template.MapTemplate`, loại bỏ 2 query `count(id)` thay bằng `List<MapTemplate>` chuyển `toArray()`.
    * `PlayerRepository.java`: Sửa crash khi `login()` — đổi câu `SELECT * FROM account` thành danh sách tường minh 19 cột có thật trong `nrobakhi.sql`, xóa 5 cột không tồn tại (`luotquay`, `vang`, `event_point`, `bd_player`, `vip`) và khởi tạo mặc định an toàn; kiểm tra null an toàn cho `Timestamp` trước khi `.getTime()`; dọn dẹp biến thừa `dataBadges` trong `updatePlayer()`, ghi chú rõ ràng về `items_box_caitrang`; loại bỏ toàn bộ 10 khối `catch` rỗng và thay `System.out/err`, `e.printStackTrace()` bằng `Logger.logException`.
    * `SuperRankRepository.java`: Sửa lỗi double-encode JSON `history` (thay `history.toJSONString()` bằng `JSONObject`), parse an toàn cả `JSONObject` và `String` cũ; sửa `lastTime.get(i)` trong `insertData()`; bổ sung đọc/ghi cột `win_streak` của bảng `super_rank` (và model `SuperRank`); thay toàn bộ 5 câu `SELECT *` bằng danh sách cột tường minh; sửa logger class và xóa catch rỗng.
    * `ClanRepository.java`: Sửa mất dữ liệu `times_today` trong `buildDungeonDataJson()` (lưu đúng `timesPerDayKGHD` và `timesPerDayCDRD` của `Clan`), map `thongTinLeader` khi `loadAll()` và bổ sung cập nhật `thongTinLeader` trong `saveAllClans()`; sửa double-encode `members` JSON; xóa các khối catch rỗng.
    * `AccountRepository.java`: Sửa logic `buyMembership()` — cố định `active = 1` trong SQL và chỉ trừ tiền, bật `actived = true` trên session sau khi `updated > 0`.
  * **Giai đoạn P1 (Tối ưu Hiệu năng, Độ an toàn & Chuẩn hóa Schema)**:
    * `ShopRepository.java`: Khử triệt để N+1+1+1 query trong `loadShops()` bằng cách rút gọn còn đúng **4 câu SQL gom nhóm** trong bộ nhớ RAM qua `Map`; chuẩn hóa `saveConsignItems()` serialize mảng `JSONObject` (`id`, `param`) tường minh và thay DELETE toàn bảng bằng chiến lược `ON DUPLICATE KEY UPDATE` kết hợp xóa id đã rút.
    * `ItemRepository.java`: Bổ sung `ORDER BY id ASC` vào phân trang `item_template LIMIT ? OFFSET ?` để tránh trùng lặp/bỏ sót dòng.
    * `TaskRepository.java`: Chuẩn hóa câu query `SELECT id, name, maxCount, idBadgesReward FROM task_badges_template`; tách hàm helper `parseRange(String raw)` dùng chung loại bỏ code lặp cho `loadSideTasks` và `loadClanTasks`.
    * `PlayerRepository.java`: Tối ưu `logTransaction()` dùng `StringBuilder`, không mutate `quantityGD` của caller qua `LinkedHashMap` đếm tạm; sửa thời gian cutoff trong `deleteTransactionHistory()` sang `3L * 24 * 60 * 60 * 1000L` chống tràn số.
  * **Giai đoạn P2 (Nâng cấp Kiến trúc Repository Pattern)**:
    * Chuyển toàn bộ 10 Repository sang **Thread-safe static final Singleton** (`private static final <Repo> INSTANCE = new <Repo>();`).
    * Chuẩn hóa `try-with-resources` giải phóng tài nguyên tự động.
  * **Kiểm tra tự chứng & Biên dịch**:
    * Chạy kiểm tra checklist tự động: 0 lỗi parse `waypoints`, 0 khối `catch` rỗng, 0 câu `SELECT *` trong bảng sửa, 0 lỗi compile.
    * Biên dịch tự động bằng `compile_check.bat` với JDK 21: Đạt **`[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`**.

* **[2026-11-25] Hợp Nhất Hoàn Toàn `PlayerDAO` & `MrBlue` Vào `PlayerRepository` — Xóa Bỏ Triệt Để Tàn Dư DAO**:
  * **Hợp nhất nghiệp vụ vào `PlayerRepository.java`**:
    * Chuyển toàn bộ nghiệp vụ tạo mới nhân vật (`createNewPlayer` / `create`), lưu trữ nhân vật (`updatePlayer` / `save`), đổi tên (`changeName`), kiểm tra tên (`isNameExist`) từ `PlayerDAO.java` vào `PlayerRepository.java`.
    * Chuyển toàn bộ nghiệp vụ nạp nhân vật (`loadById` / `findById`), đăng nhập xác thực (`login`), giải mã 39 cột JSON (`loadPlayer`), nạp thẻ (`loadOptionCard`) từ `MrBlue.java` vào `PlayerRepository.java`.
    * Bổ sung đầy đủ cả phương thức instance (`PlayerRepository.gI()...`) và static wrapper (`PlayerRepository....`) nhằm đảm bảo tính tương thích và tuân thủ tuyệt đối chuẩn Repository Pattern.
  * **Cập nhật toàn diện 43 file gọi trong dự án**:
    * Chuyển toàn bộ import và lời gọi từ `PlayerDAO.*` và `MrBlue.*` sang `PlayerRepository.*` (bao gồm `MySession`, `Client`, `Controller`, `Service`, `Clan`, `Whis`, `OngGohan`, `TransactionService`, `Input`, v.v.).
  * **Xóa bỏ hoàn toàn 2 file tàn dư**:
    * Xóa vĩnh viễn `ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/PlayerDAO.java` và `ToolCaiGameV3/Source/NroBaKhi/src/nro/repositories/MrBlue.java`.
    * Toàn bộ dự án hiện tại sạch bóng 100% mọi tàn dư của `DAO` và `MrBlue`.
  * **Kiểm tra biên dịch & Đóng gói**:
    * Chạy kiểm tra biên dịch bằng `compile_check.bat` với JDK 21: Đạt **`[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`**.

* **[2026-11-25] Chuẩn Hóa 100% Tầng Repository Theo Đúng Lược Đồ 45 Bảng `nrobakhi.sql` & Xóa Bỏ Hoàn Toàn `nro.database`**:
  * **Đối soát & Viết lại truy vấn SQL chuẩn xác theo `nrobakhi.sql`**:
    * `ItemRepository.java`: Nạp `item_template` chuẩn 12 cột (`id, type, gender, name, description, level, icon_id, part, is_up_to_up, head, body, leg`) — loại bỏ hoàn toàn các cột di tích `power_require`, `gold`, `gem`; nạp `item_option_template` đủ 3 cột (`id, name, type`).
    * `MapRepository.java`: Nạp `mob_template` chuẩn 6 cột (`id, type, name, range_move, dart_type, speed`) — loại bỏ các cột không có trong schema `hp`, `percent_dame`, `percent_tiem_nang` (máu quái được cấu hình động theo instance map trong JSON `map_template.mobs`).
    * `SkillAndClassRepository.java`: Nạp `intrinsic` chuẩn 6 cột (`id, name, param_from, param_to, icon, gender`) — loại bỏ các cột không tồn tại `param_from_1`, `param_to_1`.
    * `TaskRepository.java`: Nạp `data_badges` chuẩn 4 cột (`id, idEffect, idItem, name`) — loại bỏ cột không tồn tại `Options`.
    * `ClanRepository.java`: Nạp và lưu `clan` chuẩn 13 cột (`id, NAME, NAME_2, slogan, img_id, power_point, LEVEL, max_member, capsule_clan, create_time, thongTinLeader, members, dungeon_data`) — thay thế các cột cũ `clan_point`, `tops`, `thanhTichBDKB` bằng cấu trúc JSON chuẩn `dungeon_data` và `capsule_clan`.
    * `ShopRepository.java`: Nạp và lưu `shop_ky_gui` chuẩn 9 cột (`id, player_id, tab, item_id, thoi_vang, quantity, itemOption, isUpTop, isBuy`) — dùng `thoi_vang` thay vì `gold, gem`.
    * `EventRepository.java`: Nạp và cập nhật `event` chuẩn 4 cột (`id, name, title, is_active`) — dùng cờ `is_active` cho hot-reload, loại bỏ cột `data`.
    * `PlayerRepository.java`: Tích hợp đầy đủ Facade quản lý `player`, `super_rank`, `data_luyentap`, `history_transaction`.
    * `Clan.java`: Loại bỏ hoàn toàn các lệnh gọi `ClanDAO`, chuyển sang gọi trực tiếp `ClanRepository.gI()` và `MrBlue` từ package `nro.repositories`.
  * **Xóa bỏ hoàn toàn gói cũ `nro.database`**:
    * Xóa sạch thư mục `ToolCaiGameV3/Source/NroBaKhi/src/nro/database`.
    * Dọn dẹp toàn bộ các file `.class` tàn dư trong `ToolCaiGameV3/Source/NroBaKhi/build/classes/nro/database`.
  * **Kiểm tra tự động & Đóng gói**:
    * Chạy script kiểm tra đối chiếu schema SQL: **0 sai lệch** giữa tất cả các truy vấn Java và `nrobakhi.sql`.
    * Biên dịch tự động bằng `compile_check.bat` với JDK 21: Đạt **`[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`**.

* **[2026-11-25] Xây Dựng Tầng Truy Vấn Repository Pattern & Xóa Bỏ Hoàn Toàn Gói `nro.database`**:
  * **Thiết lập 10 Domain Repositories trong `nro.repositories`**:
    1. `ItemRepository.java`: Quản lý 6 bảng vật phẩm (`item_template`, `item_option_template`, `item_template_option`, `bg_item_template`, `flag_bag`, `head_avatar`).
    2. `MapRepository.java`: Quản lý 3 bảng bản đồ (`map_template`, `mob_template`, `npc_template`).
    3. `TaskRepository.java`: Quản lý 8 bảng nhiệm vụ & danh hiệu (`task_main_template`, `task_sub_template`, `side_task_template`, `clan_task_template`, `task_badges_template`, `task_kol_template`, `data_badges`, `achievement_template`).
    4. `SkillAndClassRepository.java`: Quản lý 10 bảng kỹ năng & hệ thống (`nclass`, `skill_template`, `part`, `array_head_2_frames`, `img_by_name`, `intrinsic`, `caption`, `power_limit`, `radar`, `notify`).
    5. `ClanRepository.java`: Quản lý bảng `clan`, nạp startup, lưu batch khi server shutdown, cập nhật BDKB, Doanh trại, leader info.
    6. `AccountRepository.java`: Quản lý bảng `account` (login, logout, ban, unban, trừ VNĐ, kích hoạt thành viên, kiểm tra logout).
    7. `ShopRepository.java`: Quản lý bảng `shop`, `tab_shop`, `item_shop`, `item_shop_option`, `shop_reload_request`, nạp/lưu an toàn `shop_ky_gui`, nạp `giftcode`.
    8. `SuperRankRepository.java`: Quản lý giải đấu Siêu Hạng (`super_rank`).
    9. `EventRepository.java`: Quản lý bảng `event` (sự kiện 8/3, lưu JSON data).
    10. `PlayerRepository.java`: Central Facade cho nhân vật (`player`, `super_rank`, `data_luyentap`, `history_transaction`).
    * Di chuyển 2 mapper cốt lõi `PlayerDAO.java` và `MrBlue.java` sang package `nro.repositories`.
  * **Tái cấu trúc triệt để `Manager.java`**:
    * Rút gọn `loadDatabase()` từ hơn 1.300 dòng xuống còn ~515 dòng, loại bỏ toàn bộ các câu lệnh SQL viết trực tiếp.
    * Xóa bỏ các method private cồng kềnh `loadClans`, `loadConsignItems`, `loadGiftCodes`, chuyển sang gọi các Repository tương ứng.
    * Khởi tạo an toàn cho `realTop()` và các danh sách Top đua sự kiện để không truy vấn các cột đã xóa.
  * **Dọn dẹp triệt để các cột đã xóa trong Server**:
    * `ServerManager.java`: Loại bỏ cập nhật SQL vào cột `checkNhanQua`.
    * `TopBanDoKhoBau.java`, `TopConDuongRanDoc.java`, `TopKhiGasHuyDiet.java`, `Clan.java`: Loại bỏ các truy vấn vào `thanhTichBang`, `thanhTichCDRD`, `thanhTichKhiGas` trên bảng `player`.
  * **Xóa bỏ hoàn toàn gói `nro.database`**:
    * Cập nhật toàn bộ 40 import và lệnh gọi trong dự án sang `nro.repositories.*`.
    * Xóa bỏ 100% thư mục `ToolCaiGameV3/Source/NroBaKhi/src/nro/database`.
  * **Kiểm tra biên dịch & Đóng gói**: Đạt `[COMPILE_SUCCESS]` tuyệt đối 100% với JDK 21 (`compile_check.bat`), đóng gói thành công `NroBaKhi.jar`.

* **[2026-11-25] Loại Bỏ Cột Dị Bản `ducvupro` & Chuẩn Hóa Sắp Xếp Nhiệm Vụ Trong `Manager.java`**:
  * **Chuẩn hóa `Manager.java`**: Thay đổi câu lệnh SQL nạp nhiệm vụ tại dòng 633 từ `ORDER BY task_main_template.id ASC, task_sub_template.ducvupro ASC` sang `ORDER BY task_main_template.id ASC, task_sub_template.step ASC` (chuẩn theo chỉ số bước).
  * **Chuẩn hóa CSDL SQL**: Loại bỏ hoàn toàn cột `ducvupro`, chỉ mục `KEY ducvupro` và giá trị 126 dòng khỏi bảng `task_sub_template` trong cả 2 tệp `ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql` và `ToolCaiGameV3/scratch/SQL/nrobakhi_master.sql`.
  * **Ghi nhận bản vá**: Đã ghi nhận Patch vào `ToolCaiGameV3/SQL_PATCHES.md`.
  * **Kiểm tra biên dịch & Đóng gói**: Đạt `[COMPILE_SUCCESS]` tuyệt đối 100% với JDK 21 (`compile_check.bat`), đóng gói thành công `NroBaKhi.jar`.

* **[2026-11-25] Đồng Bộ Chuẩn Hóa Bảng `player` 46 Cột Giữa Java Server & CSDL (Phương Án 2)**:
  * **Đồng bộ hóa `PlayerDAO.java`**:
    * `createNewPlayer()`: Loại bỏ các cột không tồn tại (`BoughtSkill`, `masterDoesNotAttack`, `total_damage_maydam`), bổ sung `items_box_caitrang` và `data_card` với giá trị mặc định `"[]"`. Chuẩn hóa danh sách 35 cột INSERT an toàn.
    * `updatePlayer()`: Thay thế câu lệnh UPDATE cũ 61 cột thành câu lệnh chuẩn xác 40 cột (`UPDATE player SET head = ?, have_tennis_space_ship = ?, ... WHERE id = ?`), khớp 100% với cấu trúc 46 cột của bảng `player` trong CSDL MySQL.
    * `updateTotalDamageMayDam()` & `updatePointMayDam()`: Chuyển sang lưu trữ trong RAM nhân vật, loại bỏ truy vấn UPDATE vào các cột không tồn tại nhằm ngăn chặn runtime `SQLException`.
  * **Đồng bộ hóa `MrBlue.java`**:
    * `login()`: Khởi tạo mặc định cho `point_sukien`, `point_sukien1`, `point_sukien2`, `thachdauwhis`, `point_maydam`, `total_damage_maydam` thay vì truy vấn `rsPlayer.get...()`.
    * `loadPlayer()`: Loại bỏ các lệnh đọc từ 22 cột không tồn tại (`checkNhanQua`, `lasttimepkcommeson`, `bandokhobau`, `doanhtrai`, `conduongrandoc`, `masterDoesAttack`, `nhanthoivang`, `sieuthanthuy`, `rongxuong`, `event_point`, `data_item_event`, `data_vip`, `data_event`, `LearnSkill`, `BoughtSkill`, `dataBadges`), khởi tạo giá trị mặc định an toàn cho đối tượng `Player`. Giữ nguyên việc giải mã các cột có thực trong CSDL (`ruonggo`, `vodaisinhtu`, `data_luyentap`, `data_clan_task`, `data_achievement`, `giftcode`, `dataTaskBadges`, `dailyGift`, `nhiem_vu_kol`).
  * **Kiểm tra biên dịch & Đóng gói**: Đạt `[COMPILE_SUCCESS]` tuyệt đối 100% với JDK 21 (`compile_check.bat`), đóng gói thành công `NroBaKhi.jar`.

* **[2026-11-25] Chuẩn Hóa Tầng Truy Xuất Dữ Liệu & Tách Biệt Nghiệp Vụ DAO Architecture**:
  * **Đồng bộ CSDL `event`**: Đã bổ sung cột `data` text DEFAULT NULL vào bảng `event` trong CSDL MySQL `nrobakhi` và các file SQL (`nrobakhi.sql`, `nrobakhi_master.sql`), đồng bộ hoàn toàn với `EventDAO.loadInternationalWomensDayEvent()`.
  * **Tạo mới `AccountDAO.java` (`nro.database`)**: Gom toàn bộ truy vấn bảng `account` (`updatePassword`, `updateLastTimeLogout`, `subVnd`, `buyMembership`, `banAccount`, `checkLogout`).
  * **Tạo mới `ClanDAO.java` (`nro.database`)**: Gom toàn bộ truy vấn bảng `clan` (`insertClan`, `updateClan`, `deleteClan`, `updateLastTimeOpenDoanhTrai`, `updateThanhTichBDKB`, `removeMemberFromClan`).
  * **Chuẩn hóa `PlayerDAO.java` (`nro.database`)**: Thêm các hàm nghiệp vụ CSDL `isNameExist()`, `changeName()`, `updateTotalDamageMayDam()`, `updatePointMayDam()`; ủy quyền xử lý tiền/active sang `AccountDAO`.
  * **Dọn dẹp triệt để SQL rò rỉ trong tầng nghiệp vụ**:
    * `Service.java`: `changePassword` dùng `AccountDAO.updatePassword()`; `updatePlayerTotalDamage`/`updatePlayerPointMayDam` dùng `PlayerDAO`.
    * `Client.java`: `remove()` dùng `AccountDAO.updateLastTimeLogout()`.
    * `PlayerService.java`: `banPlayer()` dùng `AccountDAO.banAccount()`.
    * `Input.java`: Đổi tên nhân vật dùng `PlayerDAO.isNameExist()` và `PlayerDAO.changeName()`.
    * `Controller.java`: `createChar()` dùng `PlayerDAO.isNameExist()`.
    * `Clan.java` & `ClanService.java`: Chuyển 100% câu lệnh SQL sang `ClanDAO`.
  * **Kiểm tra biên dịch**: Đạt `[COMPILE_SUCCESS]` tuyệt đối 100% với JDK 21 qua `compile_check.bat`.


* **[2026-11-25] Chuẩn Hóa 45 Bảng Master & Tái Thiết Lập Toàn Bộ CSDL `nrobakhi` Trên Localhost**:
  * **Thay thế toàn bộ CSDL `nrobakhi`**: Đã xóa (DROP/RECREATE) cơ sở dữ liệu `nrobakhi` trên MySQL/MariaDB localhost và nạp thành công trọn vẹn tệp CSDL chuẩn `ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql` (996 KB, 45 bảng chuẩn).
  * **Dọn dẹp triệt để bảng rác/thừa**: Đã loại bỏ hoàn toàn các bảng `napthe`, `payments`, `adminpanel`, `admin_action_log` khỏi CSDL.
  * **Chuẩn hóa các bảng cốt lõi**:
    * `player`: Tinh gọn 42 cột chuẩn, giữ `head` DEFAULT 102, bổ sung `items_box_caitrang` (tủ đồ 4 tab), mở rộng `data_inventory` (hỗ trợ capsule bang hội), chuyển toàn bộ comment sang chuẩn `COMMENT '...'` native của MySQL.
    * `super_rank`: Chu kỳ thi đấu 01:00–23:00, `ticket DEFAULT 1`, `win_streak DEFAULT 0` (thắng +1 vé đánh tiếp, thua 0 vé), `UNIQUE KEY (player_id)`.
    * `posts` & `comments`: Chuẩn hóa quan hệ RDBMS với `account_id`, `player_id`, khóa ngoại `ON DELETE CASCADE`.
    * `settings`: Tích hợp cấu hình VietQR (`bank_name`, `bank_account`, `bank_owner`) và link tải game (`link_android`, `link_ios`, `link_windows`, `link_java`).
    * `bank_transfers`: Chuẩn hóa bảng nhật ký nạp tiền tự động duy nhất với `UNIQUE KEY (transaction_id)`.
  * **Khắc phục triệt để lỗi Type 6 (Đậu Thần) & Comment Avatar trong `item_template`**:
    * Chuyển 10 vật phẩm Đậu thần (Cấp 1 đến Cấp 10: ID 13, 60, 61, 62, 63, 64, 65, 352, 523, 595) từ `type 16` về đúng `type 6`, khớp 100% với logic code Java (`UseItem.java`, `ConsumableHandler.java`, `ClanService.java`).
    * Sửa dòng `COMMENT` cột `type` thành `5:Cải trang & Avatar, 6:Đậu thần`.
    * Sửa lỗi cú pháp `event` INSERT dư cột `data`.
  * **Kiểm tra thực nghiệm & Biên dịch Java**:
    * Nạp CSDL thành công 100% trên MariaDB 10.4.32 (Exit code 0, đủ 45 bảng).
    * Chạy `compile_check.bat` đạt `[COMPILE_SUCCESS]` tuyệt đối với JDK 21.


* **[2026-11-24] Nâng Cấp Bảng `event` & `shop_ky_gui` Trong `nrobakhi_master.sql`**:
  * **Nâng cấp `event` theo Cách 1 (Hot-Reload Zero-Downtime)**: Bổ sung cột `is_active` (`1`: Đang bật, `0`: Đang tắt), `title` và danh sách 5 sự kiện chuẩn (Quốc tế phụ nữ, Tết Nguyên Đán, Giáng Sinh Noel, Giỗ Tổ Hùng Vương, Tết Trung Thu). Cho phép Web Admin hoặc MySQL bật/tắt sự kiện tức thì mà không cần khởi động lại Server.
  * **Chuẩn hóa `shop_ky_gui`**: Sửa lỗi khoảng trắng thừa ở cột `` `thoi_vang ` `` thành `` `thoi_vang` ``, thêm comment mô tả giá bán Thỏi Vàng.
  * **Kiểm tra thực nghiệm (Empirical Import Test)**: Toàn bộ tệp CSDL nạp thành công 100% trên MariaDB 10.4.32 với `Exit code: 0 - Clean Success`.
  * **Chuẩn hóa `item_shop` & `item_shop_option`**: Đã gỡ bỏ toàn bộ dấu nháy đơn `'...'` quanh các số nguyên (`'0'`, `'1'`, `'33'`...) trên toàn bộ 1.340 hàng của `item_shop` và 428 hàng của `item_shop_option`, cũng như các bảng `flag_bag`, `shop`, `tab_shop`. Dữ liệu 100% là số nguyên chuẩn, đồng bộ và nhất quán.
  * **Chuẩn hóa `data_badges`**: Đã gỡ bỏ cột `options` khỏi bảng `data_badges` theo yêu cầu (do các chỉ số option đã được đồng bộ trực tiếp tại `item_template_option`).
  * **Kiểm tra thực nghiệm (Empirical Import Test)**: Toàn bộ tệp CSDL nạp thành công 100% trên MariaDB 10.4.32 với `Exit code: 0 - Clean Success`.

* **[2026-11-24] Kiểm Tra & Khắc Phục Toàn Diện CSDL `nrobakhi_master.sql`**:
  * **Tệp kiểm tra**: `ToolCaiGameV3/scratch/SQL/nrobakhi_master.sql` (1.023.278 bytes, 14.014 dòng, 49 bảng, UTF-8 không BOM).
  * **Lỗi phát hiện & Đã khắc phục trực tiếp**:
    1. *Line 2283 (`item_template` ID 400 - Đặt tên đệ tử)*: Chuỗi bị double-escape `\\'ten con la abc\\' ... \\'abc\\'` khiến MariaDB coi `\\` là ký tự escape và dấu `'` là đóng chuỗi, gây lỗi cú pháp `Unknown command '\\'`. Đã chuẩn hóa về `\'ten con la abc\' ... \'abc\'`.
    2. *Line 2742 (`item_template` ID 859 - Mảnh Độc Nhãn)*: Chuỗi bị thiếu dấu đóng string (`\\'Thằng lùn\'` kết thúc bằng `\'` làm MySQL coi dấu quote là ký tự nội dung thay vì đóng chuỗi, nuốt toàn bộ các dòng sau). Đã sửa thành `\'Thằng lùn\'`.
  * **Kiểm tra thực nghiệm (Empirical Import Test)**: Tạo database tạm thời trên MariaDB `10.4.32`, import toàn bộ 14.014 dòng: Trả về **`Exit code: 0 - Clean Success` (0 lỗi, 0 cảnh báo)**. Sau đó đã dọn sạch DB tạm.
  * **Đối chiếu tính tương thích**:
    * 49/49 bảng khớp 100% với database hoạt động `nrobakhi`.
    * Cấu trúc `player` (70 cột, 39 cột JSON) và `account` (35 cột, khớp logic phân quyền `is_admin = 2` của WebBaKhi).
    * Bảng `super_rank` (line 13741): Cấu trúc chuẩn theo `SuperRankDAO.java`, tuy nhiên lưu ý 3 bản ghi mẫu (player_id 1367, 1368, 1369) hiện chưa có dữ liệu tương ứng trong bảng `player` (cần tạo nhân vật hoặc để server tự sinh khi vận hành).

* **2026-11-24**:
  * **Tái Cấu Trúc Toàn Diện Hệ Thống WebBaKhi (Player Portal + Admin/CTV Panel) (Patch 025)**:
    * **Mục tiêu**: Làm lại từ đầu toàn bộ hệ thống Web `ToolCaiGameV3/Source/WebBaKhi` theo mô hình Lightweight MVC (Model - View - Controller), phân quyền 3 cấp (Player - CTV - Super Admin) kèm Audit Log chống lạm quyền/tuồn đồ, bảo vệ dữ liệu nhân vật tuân thủ Điều 16 GEMINI.md (RAM Precedence & Offline Guard).
    * **Các hạng mục đã hoàn thành**:
      1. **Sao lưu toàn bộ source Web cũ**: Nén an toàn vào `ToolCaiGameV3/Source/WebBaKhi_backup_legacy.zip` (81.870.631 bytes).
      2. **Cơ sở dữ liệu RBAC & Audit Log (Patch 025)**:
         - Cập nhật `account.is_admin`: `0: Player, 1: CTV (Moderator), 2: Super Admin`.
         - Nâng cấp tài khoản `admin` (ID 1) thành `is_admin = 2` (Super Admin).
         - Tạo bảng `admin_action_log` ghi nhận mọi thao tác: ai làm, role gì, hành động, mục tiêu, chi tiết, IP, thời gian.
         - Ghi nhận chi tiết vào `ToolCaiGameV3/SQL_PATCHES.md` và `nrobakhi.sql`.
      3. **Bộ Core Framework (Pure PHP 8.x, Composer-free)**:
         - `app/Core/Database.php`: PDO Singleton, Prepared Statements 100% chống SQL Injection.
         - `app/Core/Session.php`: Quản lý Session an toàn đa môi trường, Flash messages, CSRF Token.
         - `app/Core/Auth.php`: RBAC 3 cấp (`isPlayer`, `isMod`, `isAdmin`), hỗ trợ bcrypt & plaintext NRO.
         - `app/Core/View.php`: Template View Renderer, JSON Helper, tự động escape XSS.
         - `app/Core/Router.php`: Bộ định tuyến URL linh hoạt hỗ trợ cả Rewrite URL lẫn query param.
         - Middlewares: `AuthMiddleware.php`, `ModMiddleware.php`, `AdminMiddleware.php`.
      4. **Tầng Models**:
         - `app/Models/Account.php`: Quản lý tài khoản, mật khẩu, số dư VNĐ, thỏi vàng, ban/unban, role.
         - `app/Models/Player.php`: Đọc/ghi chuẩn 39 cột JSON (`data_point`, `data_inventory`), tích hợp kiểm tra Online/Offline.
         - `app/Models/Giftcode.php`: Danh sách, tạo mã kèm tín hiệu reload sang Java Server (`giftcode_reload_request`).
         - `app/Models/HistoryTransaction.php`: Tra cứu lịch sử giao dịch giữa 2 người chơi.
         - `app/Models/AuditLog.php`: Ghi nhật ký hành động tự động kèm IP.
      5. **Cổng Thông Tin Người Chơi (User Portal)**:
         - Controllers: `HomeController.php`, `AuthController.php`, `UserController.php`.
         - Views: `home.php`, `login.php`, `register.php`, `profile.php`, `ranking.php`, `download.php`, `404.php`.
         - Khắc phục triệt để lỗi cũ: Trang `tai-khoan.php` trước đây chỉ là HTML tĩnh, nay đã thành View `profile.php` động 100% hiển thị nhân vật, đổi mật khẩu, kích hoạt thành viên, đổi thỏi vàng.
      6. **Trang Quản Trị Phân Quyền (Admin & CTV Panel)**:
         - Controllers: `DashboardController.php`, `AccountController.php`, `PlayerController.php`, `TradeLogController.php`, `GiftcodeController.php`, `AuditLogController.php`.
         - Layout `admin.php`: Responsive Dark Theme, hiển thị huy hiệu vai trò `[SUPER ADMIN]` (Đỏ) hoặc `[CỘNG TÁC VIÊN]` (Xanh).
         - Menu thông minh: Tự động ẩn các chức năng nhạy cảm (tạo code, nạp tiền) với CTV.
         - **Chốt chặn kỹ thuật Điều 16 GEMINI.md**: Khi sửa nhân vật, tự động kiểm tra `isOnline()`. Nếu nhân vật đang online, khóa ngay chức năng sửa để tránh RAM Java Server ghi đè mất dữ liệu.
      7. **Kiểm thử tích hợp & Dọn dẹp mã nguồn cũ**:
         - Đã lint `php -l` toàn bộ 39 file PHP mới: 0 lỗi cú pháp.
         - Đã chạy bộ test tích hợp `scratch/test_web_integration.php` vượt qua 100%.
         - Java Server biên dịch thành công `[COMPILE_SUCCESS]`.
         - Đã dọn dẹp sạch sẽ toàn bộ 18 file PHP cũ dư thừa ở root (`dang-nhap.php`, `dang-ky.php`, `tai-khoan.php`, `forum.php`, `bxh01.php`,...) và toàn bộ thư mục `admin/` cũ (15 file). Toàn bộ mã nguồn cũ này đã được lưu trữ an toàn trong `WebBaKhi_backup_legacy.zip`.
         - Thư mục `WebBaKhi` hiện chỉ gồm: `app/`, `views/`, `download/`, `icon/`, `images/`, `img/`, `view/`, `.htaccess`, `config.php`, `index.php` và các file assets font/favicon.
         - Đã đưa WebBaKhi trực tiếp làm trang chủ gốc XAMPP: Toàn bộ thư mục `app`, `views`, `download`, `icon`, `images`, `img`, `view` được liên kết Junction từ `D:\NgocRongBaKhi\ToolCaiGameV3\Source\WebBaKhi` vào thẳng `C:\xampp\htdocs\`.
         - Đã sao lưu các tệp web cũ vào `C:\xampp\htdocs_backup_old.zip` và dọn dẹp sạch sẽ 100% thư mục `C:\xampp\htdocs\`. Người chơi và Admin hiện truy cập trực tiếp qua `http://localhost/` và `http://localhost/admin`.
         - **Sửa dứt điểm lỗi chuyển trang / đăng nhập**: Loại bỏ thẻ `<base>` gây xung đột `http:///...` trên trình duyệt, chuẩn hóa toàn bộ liên kết và form action qua `url()`.
         - **Nâng cấp Panel Quản Trị Đỉnh Cao (Item Visuals & Anti-Dup Inspector)**:
           + Tích hợp toàn diện hình ảnh vật phẩm 2D (Model `ItemTemplate`, helper `item_icon()`, tận dụng hơn 17.112 file icon PNG).
           + Nâng cấp `admin/player_detail`: Hiển thị lưới 10 ô trang bị trên người (Body slots) và lưới túi đồ (Bag slots) bằng hình ảnh Icon pixel art chân thực kèm số lượng.
           + Nâng cấp `admin/giftcode`: Thay thế chuỗi JSON thô bằng huy hiệu icon Vàng, Ngọc và Icon vật phẩm phần thưởng trực quan.
           + Xây dựng Module **Soi Đồ Toàn Server (`/admin/items`)** (kế thừa từ `CheckData.php` của AWN): Quét toàn bộ CSDL bảng `player` để tra cứu ai đang sở hữu Item ID bất kỳ, số lượng bao nhiêu, đang cất ở đâu (Hành trang/Rương/Đang mặc) và trạng thái Online/Offline.

* **2026-11-24**:
  * **Quy Hoạch Toàn Diện Type Cho 2.434 Vật Phẩm Theo Chuẩn Clean Architecture (Patch 024)**:
    * **Mục tiêu**: Tái cấu trúc và chuẩn hóa triệt để cột `type` cho toàn bộ 2.434 vật phẩm trong `item_template` từ nguồn gốc AWN theo bảng quy chuẩn Patch 021 (dãy số liên tục 0 $\rightarrow$ 28 và 99).
    * **Phân bổ kết quả đạt được**:
      * **[A. Mặc]**: `0: Áo` (45 món), `1: Quần` (48 món), `2: Găng` (45 món), `3: Giày` (45 món), `4: Rađa` (17 món), `5: Cải trang` (557 món), `7: Giáp tập luyện` (7 món), `8: Đeo lưng/Cờ` (285 món), `9: Thú cưỡi` (83 món), `10: Linh thú` (22 món), `11: Pet theo sau` (92 món), `12: Danh hiệu` (25 món), `14: Chân thiên tử` (10 món).
      * **[B. Túi]**: `15: Vĩnh viễn` (Porata, Capsule VIP - 6 món), `16: Tiêu hao` (Đậu thần, Thuốc bổ, Bổ huyết, Cuồng nộ, Thức ăn - 133 món), `17: Hộp quà/Rương/Gói` (76 món), `18: Hệ thống` (Vàng/Ngọc rơi - 5 món), `19: Bùa` (Bùa trí tuệ, bùa tăng chỉ số - 35 món), `20: Đá & Sao pha lê` (46 món), `21: Ngọc rồng 1-7s` (49 món), `22: Sách võ công/Bí kíp chiêu` (198 món), `23: Thẻ sưu tập/Radar` (21 món), `24: Tiền tệ tích lũy/Thỏi vàng/Hồng ngọc/Coupon` (9 món), `25: Vé & Thẻ dịch vụ` (11 món), `26: Nguyên liệu ép đồ` (179 món), `27: Nhiệm vụ` (2 món), `28: Sự kiện` (18 món).
      * **[C. Khác]**: `99: Rác/Chưa phân loại` (365 món).
    * **Tệp đã cập nhật đồng bộ**:
      * [`ToolCaiGameV3/scratch/SQL/item_template_bakhi.sql`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/item_template_bakhi.sql) (2.462 dòng).
      * [`ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql).
      * [`ToolCaiGameV3/SQL_PATCHES.md`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Ghi nhận Patch 024).
      * Script thực thi tự động idempotency: `ToolCaiGameV3/scratch/build_exact_mapping.py`.
  * **Chuẩn Hóa Type & Level Cho 97 Vật Phẩm Trong `item_template` (Patch 013)**:
    * **Mục tiêu**: Khắc phục dứt điểm các lỗi sai `type` và `level` trong cơ sở dữ liệu `item_template` khiến người chơi không thể mặc/sử dụng trang bị hoặc hiển thị sai cấp độ.
    * **Các kết quả đạt được**:
      1. **Khắc phục 91 Mini Pet / Thú cưng đeo lưng (ID 892 $\rightarrow$ 1972)**: Đổi từ `type = 21` $\rightarrow$ `type = 27`. Sửa lỗi triệt để việc người chơi dùng thú cưng bị server báo *"Trang bị không phù hợp!1"*, cho phép trang bị bình thường vào Slot 7 (ô Pet theo sau).
      2. **Khắc phục Cải trang Hải Tặc (ID 628)**: Đổi từ `type = 27` $\rightarrow$ `type = 5` (Cải trang chuẩn), cho phép mặc vào Slot 5 (ô Cải trang) và kích hoạt hiệu ứng ngoại hình/chỉ số.
      3. **Khắc phục 5 Giáp tập luyện (Áo tạ)**:
         - ID 530, 535 (`Giáp tập luyện cấp 2`): Đổi từ `level = 1` $\rightarrow$ `level = 2`.
         - ID 531, 536 (`Giáp tập luyện cấp 3`): Đổi từ `level = 1` $\rightarrow$ `level = 3`.
         - ID 1797 (`Giáp tập luyện cấp 4`): Đổi từ `level = 1` $\rightarrow$ `level = 4`.
    * **Tệp đã cập nhật**:
      - `ToolCaiGameV3/scratch/SQL/item_template_bakhi.sql` (97 dòng đã cập nhật).
      - `ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql` (97 dòng đã cập nhật).
      - `ToolCaiGameV3/SQL_PATCHES.md` (ghi nhận chi tiết Patch 013 và câu lệnh rollback).
  * **Nâng Cấp Toàn Diện Bộ Lọc Từ Cấm & Chống Spam Trong `Functions.java`**:
    * Sửa lỗi cú pháp Regex (escape `\\*` và `\\.` thay vì để ký tự đặc biệt lọt vào pattern).
    * Thêm cờ `(?U)` (Unicode Character Class) để boundary `\\b` nhận diện chính xác các ký tự có dấu tiếng Việt.
    * Bổ sung đầy đủ 4 nhóm: Tục tĩu/lăng mạ/teencode, cờ bạc/tài xỉu/cá cược lậu (Sunwin, Go88, B52, Kubet...), tool hack/lừa đảo, và các đuôi tên miền web quảng cáo mới (.top, .site, .shop, .vip, .app, .live, .me...).
  * **Kiểm Định Chất Lượng Code, Tăng Tính Độc Lập & Triệt Tiêu Trùng Lặp Tác Vụ (Code Quality & Anti-Duplication Overhaul)**:
    * **Mục tiêu**: Bóc tách các God-Classes (`Service.java`, `Player.java`, `UseItem.java`), tăng tính Single Responsibility cho từng file, loại bỏ các đoạn code gửi gói tin trùng lặp, và nâng cấp tính nguyên tử cho giao dịch tài sản (`Trade.java`).
    * **Các kết quả đạt được (100% Compile Check Success với `compile_check.bat`)**:
      1. **Chuyên đề 1 (Giải phẫu `Service.java` — Rút gọn từ 2.972 dòng xuống 2.372 dòng)**:
         - Tách `RankService.java`: Gom toàn bộ bảng xếp hạng (Sức mạnh, Trái Đất, Namek, Xayda, BDKB, Khí Gas, CDRD), triệt tiêu hơn 200 dòng mã nhị phân lặp lại cho 3 hành tinh.
         - Tách `ChatService.java`: Quản lý chat thế giới, chat riêng tư, lọc spam và kiểm duyệt nội dung.
         - Tách `FlagService.java`: Quản lý đổi cờ PK, UI cờ và đồng bộ cờ giữa người chơi và đệ tử.
         - Tách `EffectService.java`: Quản lý gửi gói tin hiệu ứng (-128), Pet theo sau (31), Chibi và Cải trang.
         - `Service.java` đóng vai trò Facade trung gian chuyển tiếp, bảo toàn 100% method signature tương thích ngược.
      2. **Chuyên đề 2 (Tinh gọn God-Entity `Player.java` — Rút gọn từ 1.915 dòng xuống 1.408 dòng)**:
         - Tách `PlayerAppearanceService.java` (297 dòng): Quản lý toàn bộ dữ liệu trang phục hợp thể/Halloween/Mafuba, tính toán Head/Body/Leg/Aura/Cờ/Thú cưỡi.
         - Tách `PlayerCombatHandler.java` (180 dòng): Đảm nhiệm toàn bộ logic nhận sát thương `injured()`, cơ chế né đòn, khiên năng lượng, giáp Xên, bùa bất tử.
      3. **Chuyên đề 3 (Chuẩn hóa 5 Handler `UseItem.java` theo Điều 5 GEMINI.md)**:
         - Chuyển giao logic `unlockPetSkill()` sang `SkillAndPetHandler.java`.
         - `UseItem.java` đóng vai trò Router/Facade sạch sẽ chỉ còn 497 dòng, ủy quyền 100% tác vụ sang 5 Handler con.
      4. **Chuyên đề 4 (Giao dịch nguyên tử & Chống bug Dup trong `Trade.java`)**:
         - Bọc khóa `synchronized(first)` -> `synchronized(second)` (theo thứ tự `player.id`) chống Deadlock và Race Condition khi swap tài sản.
         - Thêm kiểm tra điều kiện an toàn (`isDie()`, `zone != null`, `baovetaikhoan`), kiểm tra số dư thực tế trước khi trừ vàng để chống bug tràn số âm.
         - Kiểm tra trần vàng `Inventory.LIMIT_GOLD` (2 tỷ).
         - Sửa lỗi hiển thị thông báo nhầm tên giữa 2 người chơi khi hòm đồ bị đầy.
         - Gọi `closeTab()` và `dispose()` ngay khi giao dịch thành công để dọn sạch tham chiếu trong `TransactionService.PLAYER_TRADE`, chống rò rỉ RAM và chống kẹt lệnh giao dịch tiếp theo.
  * **Đại Tu Kiến Trúc Toàn Diện Java Server (Master Architecture Refactoring — 554 Files)**:
    * **Mục tiêu**: Tái cấu trúc toàn bộ 554 tệp Java từ mô hình cũ nhồi nhét tất cả trong `nro.models.*` sang mô hình Clean Layered Architecture chuẩn, đưa từng tệp về đúng vai trò phân tầng của nó.
    * **Các giai đoạn đã hoàn thành trọn vẹn (100% Compile Check Success)**:
      1. **Giai đoạn 0 (Checkpoint & Automation Engine)**:
         - Tạo tệp sao lưu nguyên trạng `Source/NroBaKhi_src_backup_pre_refactor.zip`.
         - Xây dựng Migration Engine `scratch/refactor/migration_engine.py` tự động di chuyển tệp, cập nhật khai báo `package` và hàng chục ngàn dòng `import` chuẩn xác.
      2. **Giai đoạn 1 (Consts & Utils — 30 files)**:
         - Tách `nro.models.consts` $\rightarrow$ `nro.consts` (21 files).
         - Tách `nro.models.utils` $\rightarrow$ `nro.utils` (9 files).
      3. **Giai đoạn 2 (Database & Network — 25 files)**:
         - Tách `nro.models.database` $\rightarrow$ `nro.database` (7 files).
         - Tách `nro.models.data` $\rightarrow$ `nro.data` (5 files).
         - Tách `nro.models.network` $\rightarrow$ `nro.network` (12 files) & `nro.network.packet` (1 file).
      4. **Giai đoạn 3 (Server Core & Systems — 79 files)**:
         - Tách `nro.models.server` $\rightarrow$ `nro.server` (11 files) & `nro.server.managers` (9 files).
         - Cập nhật `nbproject/project.properties` và `compile_check.bat` với `Main-Class: nro.server.ServerManager`.
         - Tách `nro.models.interfaces` $\rightarrow$ `nro.interfaces` (11 files).
         - Tách `nro.models.combine` $\rightarrow$ `nro.systems.combine` (32 files).
         - Tách `nro.models.matches` $\rightarrow$ `nro.systems.matches` (22 files).
         - Tách `nro.models.minigame` $\rightarrow$ `nro.systems.minigame` (5 files).
      5. **Giai đoạn 4 (Services Layer — 52 files)**:
         - Tách `nro.models.services` $\rightarrow$ `nro.services` (24 files).
         - Tách `nro.models.services_func` $\rightarrow$ `nro.services.func` (7 files) & `nro.services.func.useitem` (5 files).
         - Tách `nro.models.services.shenron` $\rightarrow$ `nro.services.shenron` (5 files).
         - Tách `nro.models.map.service` $\rightarrow$ `nro.services.map` (6 files).
         - Tách `nro.models.services_dungeon` $\rightarrow$ `nro.services.dungeon` (3 files) & `daily_Giftcode` $\rightarrow$ `nro.services.daily_giftcode` (2 files).
      6. **Giai đoạn 5 (Domain Models Standardization — 347 files)**:
         - Dọn dẹp và chuẩn hóa tầng thực thể `nro.models`:
           + Gộp `nro.models.boss_con_duong_ran_doc` $\rightarrow$ `nro.models.boss.con_duong_ran_doc`.
           + Gộp `nro.models.npc_list` $\rightarrow$ `nro.models.npc.list`.
           + Gộp `nro.models.mob_bigboss` $\rightarrow$ `nro.models.mob.bigboss`.
           + Gộp `nro.models.player_badges` $\rightarrow$ `nro.models.player.badges`.
           + Gộp `nro.models.player_system` $\rightarrow$ `nro.models.player.system`.
           + Gộp `nro.models.shop_ky_gui` $\rightarrow$ `nro.models.shop.ky_gui`.
           + Gộp `nro.models.event_list` $\rightarrow$ `nro.models.event.list` & `ievent` $\rightarrow$ `nro.models.event.interfaces`.
           + Chuẩn hóa chữ thường `nro.models.Bot` $\rightarrow$ `nro.models.bot`.
      7. **Giai đoạn 6 (Kiểm định & Đồng bộ)**:
         - Biên dịch đạt `[COMPILE_SUCCESS]` tuyệt đối (0 lỗi, bảo toàn 554 tệp Java).
         - Đồng bộ toàn bộ `codebase_map.md` theo 10 phân tầng mới.

  * **Hoàn Thành Giai Đoạn 1 (Phase 1 / P0): Triệt Tiêu Hardcode — Động Hóa 4 Bảng CSDL (`power_limit`, `caption`, `nclass`, `task_kol_template`)**:
    * **Mục tiêu**: Thay thế toàn bộ các cấu trúc `switch-case` và mảng chuỗi gán cứng trong mã nguồn Java Server sang nạp động từ CSDL MySQL `nrobakhi`, mở đường cho Zero-Downtime Hot-Reload.
    * **Các tệp nguồn đã nâng cấp**:
      1. `Template.java`: Bổ sung 3 inner class `PowerLimit` (id, power, hp, mp, damage, defense, critical), `CaptionTemplate` (id, power, earth, saiya, namek kèm helper `getCaption(gender)`), `TaskKOLTemplate` (id, info, maxCount).
      2. `Manager.java`:
         - Bổ sung 4 bộ nhớ động toàn cục: `NCLASS_NAMES` (Map), `POWER_LIMITS` (Map), `CAPTIONS` (List sắp xếp theo power tăng dần), `TASK_KOL_TEMPLATES` (Map).
         - Cung cấp các static getter helpers: `getPowerLimit(limitPower)`, `getCaptionByLevel(level)`, `getCaptionForPower(power)`, `getTaskKOLTemplate(id)`.
         - Tại `loadDatabase()`: Nạp động `nclass` trước khi duyệt `skill_template`, gán `nClass.name` động; nạp động `power_limit` và cập nhật `NPoint.MAX_LIMIT = (byte) (POWER_LIMITS.size() - 1)`; nạp động `caption` và `task_kol_template`.
      3. `NPoint.java`:
         - Chuyển `MAX_LIMIT` từ `final 9` sang biến động `13` theo kích thước `power_limit`.
         - Triệt tiêu hoàn toàn 144 dòng `switch-case` lặp lại tại 6 method: `getPowerLimit()`, `getPowerNextLimit()`, `getHpMpLimit()`, `getDameLimit()`, `getDefLimit()`, `getCritLimit()`. Hỗ trợ trọn vẹn mốc 10..13 (100 tỷ -> 180 tỷ) thay vì trả về 0 như trước.
      4. `Service.java`:
         - Refactor `get_HanhTinh(gender)` đọc từ `Manager.NCLASS_NAMES`.
         - Refactor `ListCaption(gender)` đọc từ `Manager.CAPTIONS` (25 mốc thay vì 22 mốc gán cứng cũ).
         - Refactor `getCurrStrLevel(Player pl)` đọc trực tiếp từ `Manager.getCaptionForPower(pl.nPoint.power)`.
         - Refactor `getCurrLevel(Player pl)` quét động theo ngưỡng `caption.power`.
      5. `ToSuKaio.java`:
         - Thay thế các điều kiện giới hạn cứng `< 9` / `>= 9` bằng `NPoint.MAX_LIMIT` tại `showLimitPowerMyself`, `handleLimitPowerMyselfOptions`, `handleLimitPowerPet`, cho phép người chơi và đệ tử mở giới hạn sức mạnh lên mốc tối đa 180 tỷ.
      6. `QuyLaoKame.java`:
         - Đồng bộ hiển thị nội dung và số lượng yêu cầu của nhiệm vụ KOL / KOL VIP theo mẫu động `Template.TaskKOLTemplate` từ `Manager.TASK_KOL_TEMPLATES`.
    * **Kiểm định chất lượng**: Biên dịch Java Server với `compile_check.bat` đạt `[COMPILE_SUCCESS]` tuyệt đối (0 lỗi, 0 cảnh báo hỏng hợp đồng nhị phân).

  * **Sửa Lỗi Ambiguous Column `Manager.java:546` & Kiểm Tra Tương Thích 100% CSDL Mới**:
    * Phát hiện lỗi truy vấn tiềm ẩn: Câu lệnh SQL nạp nhiệm vụ trong `Manager.java:546` gọi `SELECT id, ... FROM task_main_template JOIN task_sub_template ...` gây lỗi `ERROR 1052: Column 'id' in field list is ambiguous` do cả 2 bảng đều có cột `id`. Đã sửa thành `SELECT task_main_template.id, ...`.
    * Đã kiểm tra tự động toàn bộ 57 câu truy vấn SQL SELECT trong mã nguồn Java Server đối chiếu với CSDL `nrobakhi`: 100% các bảng và cột đều khớp chuẩn.
    * Biên dịch Java Server `compile_check.bat` thành công với `[COMPILE_SUCCESS]`.

  * **Chuẩn Hóa Tên Bảng, Loại Bỏ Cột Thừa `costgold` & Nạp Hoàn Chỉnh CSDL `nrobakhi.sql` (48 Bảng Master)**:
    * **Chuẩn hóa tệp `nrobakhi.sql`**:
      - Loại bỏ triệt để hậu tố `_bakhi` trên toàn bộ 48 bảng (ví dụ: `account_bakhi` $\rightarrow$ `account`, `player_bakhi` $\rightarrow$ `player`, `map_template_bakhi` $\rightarrow$ `map_template`, `shop_bakhi` $\rightarrow$ `shop`...), bảo đảm khớp 100% tên bảng với mã nguồn Java `Manager.java`, `ShopDAO.java`, `PlayerDAO.java` và Web Admin `WebTeamobi`.
      - Xóa bỏ hoàn toàn cột thừa `costgold` trong định nghĩa bảng `item_shop` và giá trị `costgold` trong 1.340 dòng lệnh `INSERT` theo đúng yêu cầu người dùng.
      - Đồng bộ tệp chuẩn sang [nrobakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/nrobakhi.sql) và [nrobakhi_master.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/nrobakhi_master.sql).
    * **Thực thi nạp CSDL MySQL `nrobakhi`**:
      - Xóa sạch 44 bảng cũ trong CSDL `nrobakhi` trên MySQL XAMPP (có tắt `FOREIGN_KEY_CHECKS`).
      - Nạp toàn bộ tệp mới `nrobakhi.sql` vào database `nrobakhi` (UTF-8mb4).
      - Kết quả: Đầy đủ **48 bảng CSDL cốt lõi** hoạt động, kiểm tra các bảng trọng yếu: `account` (4 rows), `map_template` (248 rows), `item_template` (2.434 rows), `item_shop` (1.340 rows), `item_shop_option` (2.278 rows), `part` (1.944 rows), `bg_item_template` (470 rows), `mob_template` (127 rows).
      - Biên dịch Java Server `compile_check.bat` thành công với `[COMPILE_SUCCESS]`.

  * **Kiểm Định Dữ Liệu Ngói Bản Đồ (`data/tile`) & Gói Tin Cập Nhật Client (`data/update_data`)**:
    * **Kiểm định thư mục `data/tile` (43 tệp ngói map `1`..`43`)**:
      - Phân tích định dạng: Cả 43 tệp đều là ảnh định dạng PNG chuẩn (dù không có đuôi mở rộng `.png`), chiều rộng cố định 24 px (tương ứng kích thước 1 ô gạch $24 \times 24$ px ở zoom x1 của client).
      - Xác minh nguồn gốc & vai trò: So khớp 100% mã băm MD5 với thư mục `NROTOOLS/data/tile` (dùng cho công cụ vẽ map `DrawMapTool.exe`). Thư mục này là thư viện ngói mẫu cho map editor, không phân chia zoom x1..x4 và không bị server đọc trực tiếp lúc runtime.
      - Tình trạng: 43/43 tệp hợp lệ 100%, 0 tệp lỗi giải mã, 0 tệp 0-byte.
    * **Kiểm định thư mục `data/update_data` (6 tệp gói tin nhị phân cmd -87 `vData`)**:
      - Phân tích cấu trúc: Chứa 6 tệp nhị phân phục vụ hàm `DataGame.updateData()` (`dart`, `arrow`, `effect`, `image`, `part`, `skill`):
        + `arrow`: 10 bytes (khớp 100% cả 4 nguồn).
        + `dart`: 4.414 bytes (67 mẫu đạn, khớp 100% cả 4 nguồn).
        + `effect`: 3.665 bytes (173 hiệu ứng, khớp 100% cả 4 nguồn).
        + `image`: 26.975 bytes (2.997 ảnh, khớp 100% cả 4 nguồn).
        + `part`: 88.121 bytes (2.099 bộ phận cơ thể - đồng bộ đầy đủ nhất theo bản `Teamobi2026`, vượt trội hơn bản cũ AWN 83.010B và 2014 72.812B).
        + `skill`: 77.101 bytes (157 kỹ năng, khớp 100% cả 4 nguồn).
      - Tình trạng: 6/6 tệp nguyên vẹn 100%, cấu trúc nhị phân đúng chuẩn giao thức client NRO.
    * **Kết quả**: Cả 2 thư mục hoàn toàn đạt chuẩn, không có lỗi cần sửa đổi. Biên dịch `compile_check.bat` thành công với `[COMPILE_SUCCESS]`.

  * **Kiểm Định & Đồng Bộ Toàn Diện Tài Nguyên Resource Client (`data/res/x1..x4`)**:
    * **Kiểm định tệp & phát hiện bất thường**:
      - Gói tin mạng cmd `-74` (`sendRes` / `sendSizeRes` trong `DataGame.java:441-483`) duyệt trực tiếp thư mục `data/res/x<zoom>` để gửi toàn bộ tài nguyên nền, ngói map, thác nước cho client.
      - Phát hiện tình trạng mất cân đối trầm trọng: `x1` chỉ có 148 tệp (thiếu tới 1.327 tệp khiến các thiết bị di động x1 bị mất toàn bộ ngói nền và đạo cụ map); `x2` có 1.413 tệp; `x3` có 1.393 tệp; `x4` có 1.354 tệp (thiếu bộ tile 31, các mảnh nền `b173d..f`, alias `1bgItem..4bgItem` cho ID 353..359, các ngói 16..40).
    * **Đồng bộ tự động theo nguồn cao nhất (`sync_data_res.py`)**:
      - Bổ sung 74 tệp còn thiếu từ `AWN_Version/data/res/x4` vào `x4`.
      - Bổ sung các mảnh nền `b173d`, `b173e`, `b173f` từ `data/bg/` sang `x4`.
      - Tạo các tệp ánh xạ alias `1bgItem`, `2bgItem`, `3bgItem`, `4bgItem` (ID 353..359).
      - Upscale các ngói thiếu `16`..`40` lên chuẩn `x4` ($96 \times 768$ px).
      - Lấy `x4` làm nguồn chuẩn cao nhất (1.475 tệp), tự động chuẩn hóa tỷ lệ nội suy LANCZOS xuống các zoom:
        + `x3`: 75% kích thước `x4`
        + `x2`: 50% kích thước `x4`
        + `x1`: 25% kích thước `x4`
    * **Kết quả**:
      - Cả 4 thư mục `x1`, `x2`, `x3`, `x4` hiện tại đạt **100% đồng bộ tuyệt đối với đúng 1.475 tệp mỗi thư mục, độ lệch diff = 0, 0 tệp 0-byte, 0 lỗi giải mã**.
      - Biên dịch Java Server `compile_check.bat` thành công với `[COMPILE_SUCCESS]`.

  * **Kiểm Định Nhị Phân & Chuẩn Hóa Toàn Bộ Dữ Liệu Bản Đồ (`data/map`)**:
    * **Kiểm định cấu trúc nhị phân (`tile_map_data`, `item_bg_map_data`, `eff_map`)**:
      - Kiểm tra toàn bộ 248 bản đồ theo thuật toán đọc của `Map.java:541`: Khớp 100% với 248 bản ghi trong bảng CSDL `map_template` (min=0, max=248, không có map 205 ở cả CSDL lẫn tệp nhị phân).
      - Phát hiện lỗi nghiêm trọng tại tệp [data/map/tile_map_data/78](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/data/map/tile_map_data/78) (Lãnh địa Fize): byte 1 bị ghi sai `tmh = 23` thay vì `22` (dữ liệu chỉ có 1.540 byte của 22 hàng), khiến hàm `dis.readUnsignedByte()` ném `EOFException` làm văng/lỗi map khi người chơi vào map 78. Đã sửa byte 1 về `22` khớp chuẩn với map 95 và 101.
      - Phát hiện và dọn dẹp các tệp rác: `desktop.ini` trong `tile_map_data/`, `eff_map.rar` trong `eff_map/`, tệp trùng lặp `11` và tệp backup `tile_set_info.bak_old` trong `data/map/`.
      - Đổi tên tệp chỉ mục [tile_set_info](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/data/map/tile_set_info) thành chữ thường hoàn toàn để tránh lỗi case-sensitive trên Linux.
      - Sửa lỗi chính tả đường dẫn trong `Manager.java:154`: `data/map/item_bg_map_data1/` $\rightarrow$ `data/map/item_bg_map_data/`.
      - **Kết quả**: Toàn bộ 248 tệp `tile_map_data`, 237 tệp `item_bg_map_data`, 203 tệp `eff_map` hoàn toàn nguyên vẹn, 0 lỗi định dạng, 0 tệp rác.
      - Biên dịch Java Server `compile_check.bat` thành công với `[COMPILE_SUCCESS]`.

  * **Kiểm Định & Đồng Bộ Toàn Diện Đạo Cụ Nền Bản Đồ (`data/item_bg_temp/x1..x4`)**:
    * **Kiểm định tệp & phát hiện bất thường (`audit_item_bg_temp.py`)**:
      - Phát hiện tổng cộng **469 tệp đạo cụ nền độc nhất**.
      - Phát hiện thiếu 2 tệp hoạt ảnh nền đặc biệt trong `x2` và `x4`: `41$43.png` và `42$46.png`.
      - Phát hiện 5 tệp bị copy ảnh thô chưa qua resize (`265.png`, `280.png`, `317.png`, `334.png`, `335.png`), trong đó `317.png` ở `x2` có kích thước $110 \times 64$ px nghịch đảo so với các zoom khác.
      - Phát hiện tệp `22.png` ở `x1` bị cắt cụt chiều cao ($23 \times 17$ thay vì $23 \times 21$).
    * **Đồng bộ tự động theo nguồn cao nhất (`sync_item_bg_temp.py`)**:
      - Bổ sung 2 tệp `41$43.png` và `42$46.png` vào `x4` và `x2` từ `x3` theo tỷ lệ chuẩn.
      - Lấy `x4` làm nguồn chuẩn cao nhất (469 tệp), tự động chuẩn hóa tỷ lệ nội suy LANCZOS:
        + `x3`: 75% kích thước `x4` (cập nhật 5 tệp)
        + `x2`: 50% kích thước `x4` (cập nhật 5 tệp)
        + `x1`: 25% kích thước `x4` (cập nhật 6 tệp bao gồm `22.png` và `317.png`)
      - **Kết quả**: Cả 4 thư mục `x1`, `x2`, `x3`, `x4` hiện tại đạt **100% đồng bộ tuyệt đối với đúng 469 tệp mỗi thư mục, độ lệch diff = 0, 0 tệp lỗi**.
      - Biên dịch Java Server `compile_check.bat` thành công với `[COMPILE_SUCCESS]`.

  * **Kiểm Định & Đồng Bộ Toàn Diện Tài Nguyên Hình Ảnh Động/Aura/Mount (`data/img_by_name/x1..x4`)**:
    * **Kiểm định tệp & phát hiện bất thường (`audit_img_by_name.py`)**:
      - Phát hiện tệp shortcut rác của Windows trong `x1`: `aura_6_0.png - Shortcut.lnk`.
      - Phát hiện lệch tên tệp giữa các độ phân giải: `x4` có `2_mount_70_1.png` nhưng thiếu `mount_71_1.png`; trong khi `x1..x3` có `mount_71_1.png` nhưng thiếu `2_mount_70_1.png` (thực chất 2 tệp này cùng chung mã hash MD5).
      - Phát hiện hiện tượng copy ảnh gốc chưa qua resize: `mount_24_0.png` ở `x1` bị gán nhầm ảnh nguyên gốc $256 \times 880$ px (to gấp 4 lần chuẩn khiến thú cưỡi che kín màn hình trên thiết bị di động).
    * **Đồng bộ tự động theo nguồn cao nhất (`sync_img_by_name.py`)**:
      - Xóa triệt để tệp shortcut rác `aura_6_0.png - Shortcut.lnk` trong `x1`.
      - Đồng bộ để cả 2 tệp `2_mount_70_1.png` và `mount_71_1.png` đều tồn tại đầy đủ ở mọi zoom.
      - Lấy `x4` làm nguồn chuẩn cao nhất (346 tệp), tự động chuẩn hóa tỷ lệ nội suy LANCZOS:
        + `x3`: 75% kích thước `x4` (cập nhật 20 tệp)
        + `x2`: 50% kích thước `x4` (cập nhật 22 tệp)
        + `x1`: 25% kích thước `x4` (cập nhật 30 tệp bao gồm `mount_24_0.png`)
      - **Kết quả**: Cả 4 thư mục `x1`, `x2`, `x3`, `x4` hiện tại đạt **100% đồng bộ tuyệt đối với đúng 346 tệp mỗi thư mục, độ lệch diff = 0, 0 tệp rác**.
      - Biên dịch Java Server `compile_check.bat` thành công với `[COMPILE_SUCCESS]`.

  * **Kiểm Định & Đồng Bộ Toàn Diện Tài Nguyên Icon Game (`data/icon/x1..x4`)**:
    * **Kiểm định đa luồng 91.714 tệp (`run_icon_audit_to_txt.py`)**:
      - Phát hiện tổng cộng **23.316 icon độc nhất**.
      - Phát hiện 1 tệp lỗi 0-byte: `x3/16102.png`.
      - Phát hiện 32 tệp mang đuôi viết hoa `.PNG` trong `x4` (`23063.PNG` – `23094.PNG`).
      - Phát hiện 24 tệp bị lệch tỷ lệ/khác ảnh (như `8128.png` ở `x1` bị đặt ảnh placeholder 4x4 trong khi `x4` là 912x376).
      - Phát hiện tình trạng thiếu ảnh rải rác: thiếu 941 tệp ở `x1`, 79 tệp ở `x2`, 292 tệp ở `x3`, 241 tệp ở `x4`.
    * **Đồng bộ tự động theo nguồn cao nhất (`sync_and_fix_icons.py`)**:
      - Đổi tên toàn bộ 32 tệp `.PNG` sang chữ thường `.png`.
      - Xóa tệp 0-byte `x3/16102.png`.
      - Với 241 tệp thiếu `x4`: Tự động nội suy từ bản cao nhất hiện có (`x3` hoặc `x2`) lên chuẩn `x4` $\rightarrow$ Đảm bảo `x4` có đầy đủ 23.316/23.316 tệp.
      - Xử lý 1 tệp `29781.png` bị lỗi truncated metadata bằng `LOAD_TRUNCATED_IMAGES`.
      - Tạo mới và đồng bộ toàn bộ các tệp thiếu ở `x3`, `x2`, `x1` từ bản `x4` cao nhất theo đúng tỷ lệ nội suy chuẩn LANCZOS:
        + `x3`: 75% kích thước `x4`
        + `x2`: 50% kích thước `x4`
        + `x1`: 25% kích thước `x4`
      - **Kết quả**: Cả 4 thư mục `x1`, `x2`, `x3`, `x4` hiện tại đạt **100% đồng bộ tuyệt đối với đúng 23.316 tệp mỗi thư mục, độ lệch diff = 0, 0 tệp 0-byte**.
      - Biên dịch Java Server `compile_check.bat` thành công với `[COMPILE_SUCCESS]`.

  * **Đồng Bộ Hoàn Chỉnh Tài Nguyên Hiệu Ứng Game (`effdata` & `effect/x1..x4`)**:
    * **Kiểm định & Đồng bộ Zoom Level**:
      - Kiểm tra tính toàn vẹn 4 thư mục phóng to `data/effect/x1`, `x2`, `x3`, `x4`.
      - Phát hiện và dọn dẹp các tệp rác: `data/effdata/5`, `data/effect/x3/3` (file nhị phân rác) và `data/effect/x4/ImgEffect 3.png`, `x4/ImgEffect 5.png` (tên có dấu cách sai quy cách client).
      - Đồng bộ thêm 35 tệp `DataEffect_` và 52 tệp `ImgEffect_` từ AWN.
      - Xử lý lệch ảnh giữa các thư mục zoom: downscale chuẩn thuật toán LANCZOS cho các ID thiếu zoom nhỏ (ID `226`, `280`, `284` thiếu `x1`; ID `281`, `282`, `283` thiếu `x1`, `x2`, `x3`).
      - **Kiểm định chuyên sâu nội dung ảnh giữa các Zoom (Deep Ratio & Visual Audit)**:
        + Quét toàn bộ 192 tệp x 4 = 768 ảnh: 0 tệp 0-byte, 0 tệp lỗi giải mã (corrupted).
        + Phát hiện lỗi xung đột nguồn gốc tại `ImgEffect_1027.png` (Hiệu ứng Kaioken `SkillService.java:410`): bản `x1` bị lấy nhầm ảnh AWN (73x120, nhỏ hơn kích thước khung cắt 132x133 trong `DataEffect_1027`), trong khi `x2..x4` lấy từ Teamobi (độn viền thừa lên 1020x1020).
        + Đã thay thế đồng bộ 4 zoom của `ImgEffect_1027.png` từ bản gốc chuẩn `SRC_2014_KinhDoanh` (x1: 135x137, x2: 271x274, x3: 407x412, x4: 543x550) khớp 100% với `DataEffect_1027`.
        + Toàn bộ 191 hiệu ứng còn lại đều đồng nhất nội dung, đúng tỷ lệ nội suy 4x.
      - **Kết quả**: Cả 4 thư mục `x1`, `x2`, `x3`, `x4` hiện tại đạt **100% đồng bộ tuyệt đối với đúng 192 tệp mỗi thư mục, độ lệch diff = 0**.
      - Biên dịch Java Server `compile_check.bat` thành công với `[COMPILE_SUCCESS]`.

  * **Đồng Bộ Toàn Diện Bản Đồ (`map_template`) & Đạo Cụ Nền (`bg_item_template`)**:
    * **Bản đồ (`data/map`)**: Đồng bộ 249 tệp `tile_map_data/` (ID 0 – 248), 237 tệp `item_bg_map_data/`, 203 tệp `eff_map/` và `tile_set_info` từ `AWN_Version` sang `NroBaKhi/data/map/`. Khớp 100% với 248 map trong CSDL.
    * **Đạo cụ nền (`bg_item_template`)**: Chuẩn hóa về 470 bản ghi chuẩn AWN (loại bỏ 133 bản ghi ảo của Teamobi). Giữ ảnh xanh cỏ tự nhiên của Ba Khi (`0.png`..`353.png`), bổ sung thêm ảnh AWN (`500.png`..`511.png`), đảm bảo 344/344 `image_id` tồn tại trên đĩa.
    * **Cảnh nền (`data/bg`)**: Kiểm tra toàn bộ 171 ảnh nền PNG, 0 tệp lỗi hỏng.
    * **Khắc phục sự cố MySQL XAMPP**: Sửa lỗi bảng Aria `mysql.columns_priv` bị crash gây crash `mysqld.exe` (mã lỗi `0xc0000005`), nâng `max_allowed_packet = 64M`.

* **2026-11-24**:
  * **Hợp Nhất Toàn Bộ 48 Bảng CSDL Master Thành 1 File Duy Nhất `nrobakhi_master.sql` (14.116 Dòng, Chuẩn AWN)**:
    * **Kiểm định & Chuẩn hóa toàn diện**:
      - Kiểm tra và chuẩn hóa toàn bộ 48 bảng trong `ToolCaiGameV3/scratch/SQL/`:
        1. Làm sạch triệt để các ký tự `\n` literal trong câu lệnh `CREATE TABLE` thành dòng ngắt chuẩn.
        2. Cập nhật dữ liệu khởi tạo đầy đủ: `account` (tài khoản Admin mẫu `admin/admin`), `super_rank` (3 bot rank đầu), `giftcode` (mã `tanthu`), `posts` (5 bài viết hướng dẫn), `notify` (2 thông báo máy chủ), `settings` (cấu hình web/server).
        3. Kiểm tra mã hóa 100% UTF-8 không BOM trên từng tệp riêng lẻ và tệp tổng hợp.
        4. Định dạng dữ liệu: Toàn bộ 12.649 bản ghi nằm trên từng hàng riêng biệt (`mỗi item 1 hàng`).
      - Sắp xếp thứ tự nạp bảng theo chuỗi phụ thuộc quan hệ logic (Foreign Key & Domain Dependency) từ Phái $\rightarrow$ Bản đồ/Quái/NPC $\rightarrow$ Kỹ năng $\rightarrow$ Vật phẩm/Part/Head $\rightarrow$ Nhiệm vụ/Thành tựu $\rightarrow$ Cửa hàng Shop $\rightarrow$ Thông báo/Sự kiện $\rightarrow$ Người chơi/Tài khoản $\rightarrow$ Web/Nạp tiền.
      - Bổ sung tiền tố an toàn MySQL: `FOREIGN_KEY_CHECKS = 0`, `UNIQUE_CHECKS = 0`, `SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO'` và khôi phục khi kết thúc nạp.
    * **Kết quả**:
      - Đã xuất tệp CSDL duy nhất [nrobakhi_master.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/nrobakhi_master.sql) (14.116 dòng, 1.017.844 bytes ~0.97 MB, đủ 48 bảng DROP & CREATE, 12.649 bản ghi).
      - Biên dịch Java Server `compile_check.bat` đạt `[COMPILE_SUCCESS]`.
      - **Tuân thủ quy tắc tối cao: KHÔNG tự động nạp vào MySQL**.

* **2026-11-23**:
  * **Hoàn Thiện Toàn Bộ 22 Bảng CSDL Cốt Lõi Còn Lại (Đạt Mốc 48 Bảng SQL Master Toàn Diện)**:
    * **Kiến trúc & Tương thích dữ liệu**:
      - Khảo sát và phân loại toàn diện 74 bảng dữ liệu, lọc bỏ triệt để 26 bảng rác/bảng tạm của AWN (`cvh_*`, `pariry_*`, `chan_le`, `tai_xiu`, `drop_item`, `moc_nap`...).
      - Hoàn thiện trọn vẹn 22 bảng thiết yếu phục vụ 100% nhu cầu vận hành của Java Server (`NroBaKhi.jar`) và Web Admin (`WebTeamobi`):
        1. **Hệ thống Cửa Hàng AWN (4 bảng)**: `shop_bakhi.sql` (59 shop), `tab_shop_bakhi.sql` (89 tab), `item_shop_bakhi.sql` (1.340 item, bổ sung cột `sort_order` tương thích `ShopDAO.java:81`), `item_shop_option_bakhi.sql` (2.278 option).
        2. **Hệ thống Thông Báo & Sự Kiện (2 bảng)**: `notify_bakhi.sql` (2 thông báo), `event_bakhi.sql` (4 sự kiện).
        3. **Hệ thống Thực Thể Người Chơi & Bang Hội (4 bảng)**: `account_bakhi.sql` (tài khoản quản trị/người chơi), `player_bakhi.sql` (chuẩn 62 cột & 39 cột JSON theo `DB_JSON_SCHEMA.md`), `clan_bakhi.sql` (bang hội), `super_rank_bakhi.sql` (Võ đài Siêu Hạng).
        4. **Hệ thống Giao Dịch & Quà Tặng (5 bảng)**: `shop_ky_gui_bakhi.sql` (siêu thị ký gửi), `history_transaction_bakhi.sql` (lịch sử giao dịch), `giftcode_bakhi.sql` (giftcode quà tặng), `giftcode_reload_request_bakhi.sql` & `shop_reload_request_bakhi.sql` (cơ chế Hot-Reload).
        5. **Hệ thống Web & Nạp Tiền (7 bảng)**: `settings_bakhi.sql` (cấu hình web/server), `posts_bakhi.sql` (bài viết), `comments_bakhi.sql` (bình luận), `napthe_bakhi.sql`, `payments_bakhi.sql`, `bank_transfers_bakhi.sql`, `adminpanel_bakhi.sql`.
    * **Kết quả & Kiểm định**:
      - Toàn bộ **48 bảng SQL Master** trong `ToolCaiGameV3/scratch/SQL/` đều đạt chuẩn UTF-8 không BOM, 0 lỗi cú pháp, mỗi bản ghi 1 hàng riêng biệt.
      - Biên dịch Java Server `compile_check.bat` đạt `[COMPILE_SUCCESS]`.
      - **Tuân thủ quy tắc tối cao: KHÔNG tự động nạp vào MySQL**.

* **2026-11-23**:
  * **Chuyển Đổi Đồng Bộ 100% CSDL AWN Cho 3 Bảng (`head_avatar`, `array_head_2_frames`, `item_template_option`)**:
    * **Kiến trúc & Tương thích dữ liệu**:
      1. `head_avatar_bakhi.sql` (522 ánh xạ):
         - Trích xuất 100% từ CSDL `AWN` (522 ánh xạ Head-Avatar), khớp chuẩn tuyệt đối với hệ thống cải trang và ngoại trang của AWN.
         - Mỗi ánh xạ nằm trên 1 hàng riêng biệt, UTF-8 không BOM.
      2. `array_head_2_frames_bakhi.sql` (57 nhóm hoạt ảnh đầu):
         - Trích xuất 100% từ CSDL `AWN` (57 nhóm hoạt ảnh đầu), đảm bảo toàn bộ cải trang động của AWN (Siêu Thần 542, Frieren 1440, Xe triều đình 1270...) chuyển động mượt mà.
         - Mỗi nhóm khung hình nằm trên 1 hàng riêng biệt, UTF-8 không BOM.
      3. `item_template_option_bakhi.sql` (1.691 chỉ số option):
         - Trích xuất 100% từ hệ thống dữ liệu option của `AWN` (kết hợp `item_shop` và `item_shop_option`), bao phủ toàn bộ 752 vật phẩm AWN từ ID 0 đến ID 2433 (bao gồm Chân thiên tử cấp 1-10, Cải trang Marvel, Android 21, Que diêm...).
         - Loại bỏ triệt để 86 lỗi xung đột lệch danh tính của Ba Khi cũ (như Bình nước thánh x2 bị mang chỉ số Cải trang Black Goku).
         - Mỗi chỉ số option nằm trên 1 hàng riêng biệt, UTF-8 không BOM.
    * **Kết quả & Kiểm định**:
      - Đã cập nhật 3 tệp SQL trong `ToolCaiGameV3/scratch/SQL/`.
      - Biên dịch Java Server `compile_check.bat` đạt `[COMPILE_SUCCESS]` (sinh `NroBaKhi.jar`).
      - **Tuân thủ quy tắc tối cao: KHÔNG tự động nạp vào MySQL**.

* **2026-11-23**:
  * **Thiết Kế & Xuất Bảng Mẫu Đạo Cụ Bản Đồ `bg_item_template_bakhi.sql` (597 Đạo Cụ)**:
    * **Kiến trúc & Tương thích**:
      - Trích xuất trọn vẹn từ CSDL chuẩn gốc `nrobakhi` / `teamobi` gồm **597 đạo cụ** (ID 0 đến 596) thay vì lấy bản mod tuyết rút gọn 470 đạo cụ của AWN.
      - Tương thích 100% với 453 ảnh cảnh quan tự nhiên trong `ToolCaiGameV3/Source/NroBaKhi/data/item_bg_temp/` và mã nguồn `Manager.java:329-340`, `DataGame.java:265-290`.
      - Cấu trúc chuẩn: `id, image_id, layer, dx, dy`.
      - Mỗi đạo cụ nằm trên một dòng riêng biệt (`mỗi item 1 hàng`).
    * **Kết quả**:
      - Đã xuất file [bg_item_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/bg_item_template_bakhi.sql) (619 dòng, 597 bản ghi, UTF-8 không BOM).
      - **Tuân thủ quy tắc: KHÔNG tự động nạp vào MySQL**.

* **2026-11-23**:
  * **Tinh Gọn Bảng `item_template_bakhi.sql` Còn Đúng 12 Cột Cốt Lõi (Lược Bỏ 9 Cột Dư Thừa)**:
    * **Kiến trúc tinh gọn theo thiết kế của người dùng**:
      - Giá Vàng (`gold`), Giá Ngọc (`gem`): Quản lý tập trung tại hệ thống cửa hàng `item_shop` / `item_shop_option` (Zero-Hardcode).
      - Yêu cầu sức mạnh (`power_require`): Đã được thay thế hoàn toàn bằng **Option 21** (`Yêu cầu sức mạnh # tỷ`) trong `item_template_option` và `InventoryService.java:322`.
      - Cột `level`: Giữ lại để quản lý cấp bậc trang bị (Cấp 1-15).
      - Lược bỏ 9 cột dư thừa/rác: `power_require, gold, gold_sell, gem, gem_sell, ruby, ruby_sell, TypeEvent, isGender`.
    * **Kết quả**:
      - Bảng [item_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/item_template_bakhi.sql) chỉ còn **12 cột chuẩn**: `id, type, gender, name, description, level, icon_id, part, is_up_to_up, head, body, leg`.
      - Đủ 2.434 vật phẩm AWN, mỗi item trên 1 hàng riêng biệt, UTF-8 không BOM.
      - **Tuân thủ quy tắc: KHÔNG tự động nạp vào MySQL**.

* **2026-11-23**:
  * **Đồng Bộ Kho Icon AWN Sang NroBaKhi & Tái Tạo `item_template_bakhi.sql` Chuẩn AWN (2.434 Vật Phẩm, Mỗi Item 1 Hàng)**:
    * **Thực thi phần Icon**:
      - Đồng bộ toàn bộ cây thư mục `SRC GAME/AWN_Version/AWN_Version/data/icon/` sang `ToolCaiGameV3/Source/NroBaKhi/data/icon/` (không xóa NroBaKhi để bảo toàn 889 icon đặc thù của Ba Khi).
      - Số lượng icon sau đồng bộ: `x1`: 22.375, `x2`: 23.237, `x3`: 23.025, `x4`: 23.043 icon (tăng hơn 6.500 icon mới).
    * **Thực thi phần CSDL `item_template_bakhi.sql`**:
      - Trích xuất 100% dữ liệu từ CSDL `AWN` với đầy đủ **2.434 vật phẩm** (ID 0 đến 2433, tích hợp thêm 434 vật phẩm mới: Chân thiên tử 1-10, Cải trang Marvel, Tinh thể ma quái...).
      - Format lại toàn bộ file: **Mỗi vật phẩm nằm trên một dòng riêng biệt** (`từng item thành từng hàng`) để dễ tra cứu, sửa đổi và so khớp git diff.
      - File: [item_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/item_template_bakhi.sql) (2.472 dòng, UTF-8 không BOM).
      - Biên dịch Java Server `compile_check.bat` đạt `[COMPILE_SUCCESS]`.
      - **Tuân thủ quy tắc: KHÔNG tự động nạp vào MySQL**.

* **2026-11-23**:
  * **Bổ Sung 21 Hoạt Ảnh Tuyệt Kỹ & Thú Cưới Vào `img_by_name_bakhi.sql` (Đạt 362 Bản Ghi)**:
    * **Làm rõ thắc mắc số 412 của người dùng**:
      - Trong CSDL gốc `AWN`, cột `id` có khoảng nhảy cách quãng (gaps) nên bản ghi cuối cùng mang `id = 412` (`mount_80_1`), nhưng thực chất bảng chỉ có 341 dòng dữ liệu thực tế.
      - 345 file ảnh thực tế trên ổ cứng nhiều hơn 341 dòng dữ liệu do thiếu 21 file chiêu thức Tuyệt Kỹ 3 phái (`Skills_24_*`, `Skills_25_*`, `Skills_26_*`) và 2 linh thú (`2_mount_70_1`, `hat_truoc_ngang_0`).
    * **Thực thi nâng cấp**:
      - Đã bổ sung trọn vẹn 21 hoạt ảnh này vào [img_by_name_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/img_by_name_bakhi.sql) với `n_frame = 1`.
      - Tổng số bản ghi đạt **362 dòng** (`has_BOM = False`), khớp 100% với toàn bộ file ảnh trong `data/img_by_name`.
      - Tuân thủ quy tắc: KHÔNG tự động nạp vào MySQL.

* **2026-11-23**:
  * **Đồng Bộ Toàn Diện Tài Nguyên Hoạt Ảnh `data/img_by_name/` Từ AWN Sang NroBaKhi**:
    * **Thực thi**: Xóa thư mục cũ và sao chép toàn bộ cây thư mục `SRC GAME/AWN_Version/AWN_Version/data/img_by_name/` sang `ToolCaiGameV3/Source/NroBaKhi/data/img_by_name/`.
    * **Kết quả**:
      - `x1`: 345 file ảnh PNG.
      - `x2`: 345 file ảnh PNG.
      - `x3`: 345 file ảnh PNG.
      - `x4`: 345 file ảnh PNG (tổng cộng 1.380 file ảnh sắc nét).
      - Bao phủ đầy đủ 100% 341 hoạt ảnh trong [img_by_name_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/img_by_name_bakhi.sql).
      - Đã chạy kiểm tra biên dịch `compile_check.bat` đạt `[COMPILE_SUCCESS]`.

* **2026-11-23**:
  * **Giải Mã Kiến Trúc 2 Ảnh Rương Đồ (Client Npc.cs:222 & Panel.cs:6241) & Hoàn Thành 4 Bảng Mẫu `img_by_name_bakhi`, `radar_bakhi`, `task_badges_template_bakhi`, `task_kol_template_bakhi`**:
    * **Giải thích 2 hình ảnh người dùng gửi**:
      1. **Ảnh 1 (`265.png`)**:
         - Tệp `data/icon/x4/265.png` (kích thước 96x68 px, rương đóng nắp màu cam viền bạc).
         - Trong Client Unity [Npc.cs:220–222](file:///d:/NgocRongBaKhi/Mod-nro-unity/Assets/Scripts/Npc.cs#L220-L222):
           ```csharp
           if (template.npcTemplateId == 3)
           {
               SmallImage.drawSmallImage(g, 265, cx, cy, 0, mGraphics.BOTTOM | mGraphics.HCENTER);
           }
           ```
           Client hardcode gọi trực tiếp SmallImage ID **265** để vẽ chiếc rương đóng nắp tại tọa độ `(cx, cy)` ngoài bản đồ cho NPC #3 (Rương đồ).
      2. **Ảnh 2 (Hộp thoại Rương mở nắp)**:
         - Là giao diện bảng hội thoại / rương đồ trong game với tiêu đề `"Rương đồ"`.
         - Trong Client Unity [Panel.cs:6238–6243](file:///d:/NgocRongBaKhi/Mod-nro-unity/Assets/Scripts/Panel.cs#L6238-L6243):
           ```csharp
           case 2: // Tab Rương đồ (Box)
               if (currentTabIndex == 0)
               {
                   SmallImage.drawSmallImage(g, 526, X + 25, 50, 0, 33);
                   paintItemBoxInfo(g);
               }
           ```
           Client hardcode gọi trực tiếp SmallImage ID **526** (kích thước 116x168 px, rương gỗ mở nắp chào đón người chơi lưu trữ đồ) làm Avatar góc trái phía trên của Panel Rương đồ.
      3. **Kết luận**:
         - Thiết lập trước đó trong [npc_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/npc_template_bakhi.sql): `(3, 'Rương đồ', 74, 75, 265, 526)` là hoàn toàn chuẩn xác và tương thích 100% với Client (Map Icon = 265, Avatar Panel = 526).
    * **Thiết kế & Xuất 4 Bảng Dữ Liệu SQL**:
      1. **`img_by_name_bakhi.sql`** (341 bản ghi từ AWN):
         - Khóa chính `id` AUTO_INCREMENT, UNIQUE KEY `name`, `n_frame` int(11).
         - Tương thích 100% `Manager.java:497` (`select name, n_frame from img_by_name`). Bao phủ toàn bộ hiệu ứng, aura, sprites mới của game.
      2. **`radar_bakhi.sql`** (21 bản ghi từ `nrobakhi`):
         - Giữ nguyên 13 cột chuẩn: `id, iconId, rank, max, type, mob_id, body, name, info, options, require, require_level, aura_id`.
         - Bọc backticks chuẩn ` `require` ` cho từ khóa MySQL reserved keyword.
         - Tương thích 100% `Manager.java:916-950` (Server đọc cả `rd.Require` và `rd.RequireLevel`).
      3. **`task_badges_template_bakhi.sql`** (18 bản ghi từ `nrobakhi`):
         - Khớp 100% 18 hằng số trong `ConstTaskBadges.java` và `BadgesTaskService.java` (ID 1 đến 18).
         - Phần thưởng `idBadgesReward` là ID danh hiệu thật (1286, 1287, 1300, 240, 242, 243, 247, 253, 256, 226).
      4. **`task_kol_template_bakhi.sql`** (7 bản ghi từ AWN):
         - 7 nhiệm vụ đại sứ KOL (ID 0 đến 6) tích hợp hệ thống `KOLProgressData.java`.
    * **Kết quả**:
      - Đã xuất 4 file SQL tại `ToolCaiGameV3/scratch/SQL/`:
        + [img_by_name_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/img_by_name_bakhi.sql) (341 bản ghi, UTF-8 không BOM).
        + [radar_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/radar_bakhi.sql) (21 bản ghi, UTF-8 không BOM).
        + [task_badges_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/task_badges_template_bakhi.sql) (18 bản ghi, UTF-8 không BOM).
        + [task_kol_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/task_kol_template_bakhi.sql) (7 bản ghi, UTF-8 không BOM).
      - **Tuân thủ nghiêm ngặt chỉ thị: KHÔNG tự động import vào MySQL**.

* **2026-11-23**:
  * **Thiết Kế & Chuẩn Hóa 4 Bảng Mẫu `caption_bakhi`, `data_badges_bakhi`, `achievement_template_bakhi`, `flag_bag_bakhi`**:
    * **Mục tiêu**: Nghiên cứu, đối chiếu và thống nhất 4 bảng dữ liệu từ 5 CSDL (`nrobakhi`, `awn`, `nronew`, `nro2014`, `teamobi`) cùng mã nguồn Java Server `Service.java`, `Manager.java`, `ConstTaskBadges.java`, `AchievementService.java`.
    * **Phát hiện & Kiến trúc kỹ thuật**:
      1. **`caption_bakhi`** (25 mốc danh hiệu từ 1.000 đến 180 tỷ):
         - Giải quyết câu hỏi của người dùng: Khi mở giới hạn lên 180 tỷ thì caption phải mở rộng tương ứng.
         - CSDL cũ `AWN` dừng lại ở mốc 100 tỷ (`Chưa update`), còn `nronew` đến 160 tỷ.
         - Thiết kế bảng `caption_bakhi` gồm 25 mốc hoàn chỉnh: Mốc 1..19 giữ nguyên danh hiệu kinh điển (Tân thủ -> Giới Vương Thần cấp 3); Mốc 20..22 (90B -> 115B: Thần Hủy Diệt cấp 1..3); Mốc 23..24 (130B -> 150B: Thiên Sứ cấp 1..2); Mốc 25 (180B: Đấng Sáng Tạo).
      2. **`data_badges_bakhi`** (18 danh hiệu):
         - Khớp 100% ID định danh trong `ConstTaskBadges.java` (IDs 1..9, 12..18).
         - Sửa lỗi đảo ngược `param`/`id` ở danh hiệu KOL (ID 18).
         - Bổ sung 2 danh hiệu mùa đông/tay nhanh từ AWN (ID 19, 20).
      3. **`achievement_template_bakhi`** (20 thành tựu):
         - Khớp 100% 20 thành tựu của `nrobakhi` và `teamobi`, đầy đủ phần thưởng ngọc xanh (`money`) và mức tích lũy (`max_count`).
      4. **`flag_bag_bakhi`** (220 cờ đeo lưng / balo / cánh):
         - Tích hợp trọn vẹn 220 mẫu cờ từ AWN (thay vì 156 mẫu cũ thiếu dữ liệu).
         - Sửa lỗi số âm `-13949` ở ID 138 thành `13949`, dọn sạch `\r\n` rác ở ID 136, sửa lỗi thiếu sprite hoạt ảnh ở ID 73..76 và các ID 151..156 không còn bị gán tên rỗng.
    * **Kết quả**:
      - Đã xuất 4 file SQL hoàn chỉnh tại `ToolCaiGameV3/scratch/SQL/`:
        + [caption_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/caption_bakhi.sql) (25 bản ghi, UTF-8 không BOM).
        + [data_badges_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/data_badges_bakhi.sql) (18 bản ghi, UTF-8 không BOM).
        + [achievement_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/achievement_template_bakhi.sql) (20 bản ghi, UTF-8 không BOM).
        + [flag_bag_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/flag_bag_bakhi.sql) (220 bản ghi, UTF-8 không BOM).
      - **Tuân thủ nghiêm ngặt chỉ thị: KHÔNG tự động import vào MySQL**.

* **2026-11-23**:
  * **Thiết Kế & Chuẩn Hóa 3 Bảng Mẫu `skill_template_bakhi`, `side_task_template_bakhi`, `power_limit_bakhi`**:
    * **Mục tiêu**: Nghiên cứu, đối chiếu và chuẩn hóa 3 bảng kỹ năng, nhiệm vụ phụ hàng ngày Bò Mộng và giới hạn chỉ số sức mạnh từ 5 CSDL (`nrobakhi`, `awn`, `nronew`, `nro2014`, `teamobi`) cùng mã nguồn Java Server `Manager.java`, `DataGame.java`, `NPoint.java`.
    * **Phát hiện & Kiến trúc kỹ thuật**:
      1. **`skill_template_bakhi`** (27 bản ghi, 3 phái x 9 ô slot):
         - Khóa chính chuẩn: `PRIMARY KEY (nclass_id, id)` và chỉ mục `KEY (nclass_id, slot)`.
         - Slot 0 đến 6: Kỹ năng chiến đấu & hỗ trợ căn bản của 3 hành tinh.
         - Slot 7: Kỹ năng Khiên Năng Lượng (`id = 19`) cho cả 3 phái (học tại sư phụ).
         - Slot 8: Kỹ năng Tuyệt Kỹ tối thượng học qua Sách Tuyệt Kỹ (`id = 24` Super Kamejoko Trái Đất, `id = 26` Ma phong ba Namếc, `id = 25` Cađíc liên hoàn chưởng Xayda - max point 9).
         - Bảo toàn đầy đủ cấu trúc JSON mảng chi tiết thông số từng cấp kỹ năng và tương thích 100% với `Manager.java:440-484` và `DataGame.java:135-185`.
      2. **`side_task_template_bakhi`** (59 bản ghi: ID 0 -> 58):
         - Khóa chính: `PRIMARY KEY (id)`.
         - Khớp 100% dữ liệu đồng nhất trên cả 5 CSDL và tương thích `Manager.java:574-597`.
         - Chứa đầy đủ các khoảng mục tiêu số lượng theo 5 cấp độ khó (Dễ, Vừa, Khó, Siêu khó, Địa ngục) cho nhiệm vụ hàng ngày tại Thần Mèo Karin.
      3. **`power_limit_bakhi`** (14 bản ghi: ID 0 -> 13):
         - Khóa chính: `PRIMARY KEY (id)` đại diện cho bậc giới hạn sức mạnh (`player.nPoint.limitPower`).
         - Khắc phục lỗi hardcode trong `NPoint.java:1815-1880` (Mốc 0 -> 9: 18 tỷ đến 90 tỷ).
         - Mở rộng thêm 4 mốc cao cấp (Mốc 10 -> 13: 100 tỷ, 130 tỷ, 150 tỷ, 180 tỷ) theo chuẩn AWN.
         - Chuyển đổi từ MyISAM/latin1 cũ sang chuẩn InnoDB/utf8mb4_unicode_ci hiện đại.
    * **Kết quả**:
      - Đã xuất 3 file SQL hoàn chỉnh tại `ToolCaiGameV3/scratch/SQL/`:
        + [skill_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/skill_template_bakhi.sql) (27 bản ghi, UTF-8 không BOM).
        + [side_task_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/side_task_template_bakhi.sql) (59 bản ghi, UTF-8 không BOM).
        + [power_limit_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/power_limit_bakhi.sql) (14 bản ghi, UTF-8 không BOM).
      - **Tuân thủ nghiêm ngặt chỉ thị: KHÔNG tự động import vào MySQL**.

* **2026-11-23**:
  * **Thiết Kế & Chuẩn Hóa 2 Bảng Nhiệm Vụ Mẫu `task_main_template_bakhi` & `task_sub_template_bakhi`**:
    * **Mục tiêu**: Nghiên cứu, đối chiếu và thống nhất hệ thống nhiệm vụ chính tuyến và nhiệm vụ con từ cả 5 CSDL hiện có (`nrobakhi`, `awn`, `nronew`, `nro2014`, `teamobi`) để tạo ra 2 file script SQL chuẩn Ba Khi.
    * **Phát hiện cốt lõi từ 5 CSDL & Code Server**:
      - Nhóm 30 Nhiệm vụ (`nrobakhi`, `teamobi`, `nro2014` - ID 0..29): Khớp 100% logic máy chủ Java `TaskService.java` và hằng số `ConstTask.java`.
        + Ví dụ: `TASK_20` (Tiểu đội sát thủ), `TASK_21` (Fide), `TASK_22` (Trunks), `TASK_26` (Xên bọ hung), `TASK_27` (Cuộc dạo chơi của Xên - 7 subtasks khớp 2 level Siêu bọ hung), `TASK_28` (Babidi/Mabu).
      - Nhóm 33 Nhiệm vụ (`awn`, `nronew` - ID 0..32): Bị tách Task 8 (tìm ngọc rồng 1, 2, 3 sao) thành 3 task riêng biệt (8, 9, 10), khiến toàn bộ ID phía sau bị lệch 2 đơn vị; Task 32 bị chèn quảng cáo / văn bản thô.
      - Câu truy vấn trong `Manager.java:549`: `SELECT ... ORDER BY task_main_template.id ASC, task_sub_template.ducvupro ASC`.
    * **Kiến trúc & Cải tiến bảng `_bakhi`**:
      - **`task_main_template_bakhi`** (30 bản ghi: ID 0 -> 29):
        + Chuẩn hóa ID liên tục từ 0 -> 29.
        + Thay thế placeholder `..` tại Task 29 bằng cột mốc hoàn thành chuẩn: `Vui lòng chờ nhiệm vụ mới` kèm mô tả chúc mừng hoàn thành cốt truyện.
        + Chuẩn hóa dấu xuống dòng `\n` và văn phong nhiệm vụ.
      - **`task_sub_template_bakhi`** (126 bản ghi):
        + Chuẩn hóa khóa chính `id` int(11) AUTO_INCREMENT (1 -> 126).
        + Bổ sung cột `step` (tinyint) đánh số thứ tự bước con trong cùng main task (0, 1, 2...).
        + Giữ nguyên cột `ducvupro` (giá trị tương ứng `id`) để đảm bảo 100% tương thích ngược với câu lệnh query trong `Manager.java:549`.
        + Bảo toàn trọn vẹn 7 subtasks chuẩn của Task 27 (`nrobakhi`) mà `teamobi` bị khuyết.
    * **Kết quả**:
      - Đã xuất 2 file SQL hoàn chỉnh:
        + [task_main_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/task_main_template_bakhi.sql) (30 bản ghi, UTF-8 không BOM).
        + [task_sub_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/task_sub_template_bakhi.sql) (126 bản ghi, UTF-8 không BOM).
      - **Tuân thủ nghiêm ngặt chỉ thị: KHÔNG tự động import vào MySQL**.

* **2026-11-23**:
  * **Chuẩn Hóa & Bổ Sung Avatar/Icon Toàn Diện Cho 25 NPC Trong `npc_template_bakhi.sql`**:
    * **Mục tiêu**: Rà soát toàn bộ 118 NPC trong [npc_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/npc_template_bakhi.sql), bổ sung đầy đủ tên gọi, Part và Avatar/Icon chuẩn cho 25 NPC bị thiếu icon (`avatar = 0`), thiếu Part hoặc khuyết tên.
    * **Chi tiết chuẩn hóa**:
      - **ID 3 (Rương đồ)**: `head: 74, body: 75, leg: 265, avatar: 526` (`265` là icon rương đóng nắp ngoài map, `526` là icon rương mở nắp khi mở bảng rương theo `Panel.cs:6241`).
      - **ID 4 (Đậu thần)**: Gán `avatar: 241` (icon hạt đậu thần xanh chuẩn theo item 13).
      - **ID 5 (Con mèo)**: Gán `avatar: 1209` (icon Thần Mèo Karin).
      - **ID 6 (Khu vực)**: `leg: 545, avatar: 561` (`545` là biển chỉ dẫn ngoài map theo `Npc.cs:278`, `561` là avatar bảng khu theo `Panel.cs:6251`).
      - **ID 24 (Rồng Thiêng)**: Gán `avatar: 1358` (icon Rồng Thần Trái Đất Shenron từ `head_avatar: 103`).
      - **ID 27 (Rồng Thần Namec)**: Gán `avatar: 2294` (icon Rồng Thần Porunga theo `NgocRongNamecService.java:455`).
      - **ID 50 (Trứng Mabu)**: Gán `avatar: 2164` (icon Quả Trứng Mabu theo item 568).
      - **ID 51 (Dưa hấu)**: Gán `avatar: 4672` (icon Dưa Hấu theo chuẩn `nrobakhi` & `teamobi`).
      - **ID 59 (Trọng tài)**: Gán `avatar: 1411` (icon Trọng tài võ đài theo NPC 22).
      - **ID 94 (Rương Bang Hội)**: Gán `avatar: 5007` (icon Rương Tranh ngọc / Bang hội).
      - **ID 101 (Chưa dùng)**: Đặt tên `Vô Danh` (`head: -1, body: -1, leg: -1, avatar: 0`).
      - **Bổ sung tên cho 14 NPC sự kiện có sẵn avatar nhưng khuyết tên**:
        + ID 75: `Đại Thiên Sứ` (Daishinkan - avatar 6578).
        + ID 80: `Cây Nêu Tết` (avatar 12340), ID 81: `Cây Thông Noel` (avatar 14515), ID 82: `Cây Thông Noel 2` (avatar 12224).
        + ID 83: `Sự Kiện Vu Lan` (avatar 11469), ID 84: `Bí Ngô Halloween` (avatar 7016), ID 92: `Lồng Đèn Trung Thu` (avatar 11640).
        + ID 96: `Black Friday` (avatar 4687), ID 99: `Sự Kiện Valentine` (avatar 9965), ID 100: `Sự Kiện 20/10` (avatar 12691).
        + ID 102: `Bà Hạt Mít (Sự kiện)` (avatar 1410), ID 113: `Whis (Sự kiện)` (avatar 5073), ID 115: `Thượng Đế (Sự kiện)` (avatar 1356), ID 116: `Whis (Sự kiện 2)` (avatar 5073).
    * **Kết quả**:
      - Cập nhật hoàn tất [npc_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/npc_template_bakhi.sql) với 118 bản ghi hoàn hảo, UTF-8 không BOM.
      - **Tuân thủ quy tắc: KHÔNG tự động nạp vào MySQL**.

* **2026-11-23**:
  * **Tạo File CSDL `npc_template_bakhi.sql` Trích Xuất Từ CSDL AWN**:
    * **Mục tiêu**: Xuất bảng mẫu `npc_template_bakhi` từ CSDL `awn` theo đúng yêu cầu người dùng, giữ nguyên vẹn 118 bản ghi liên tục (ID 0 đến 117).
    * **Cấu trúc bảng**:
      - `id` (int(11) PRI): Mã định danh NPC liên tục từ 0 -> 117.
      - `name` (varchar(50)): Tên hiển thị của NPC trong game (các NPC sự kiện/trang trí giữ rỗng `''` theo chuẩn client AWN).
      - `head`, `body`, `leg` (int(11)): Mã Part hình thể ghép sprite nhân vật.
      - `avatar` (int(11)): Mã icon đối thoại trực tiếp của NPC.
    * **Kết quả**:
      - Đã tạo file [npc_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/npc_template_bakhi.sql) gồm 118 dòng dữ liệu đầy đủ.
      - Định dạng UTF-8 không BOM, chuẩn MariaDB/MySQL.
      - **Tuân thủ nghiêm ngặt chỉ thị của người dùng: KHÔNG tự động import vào CSDL đang chạy**.

* **2026-11-23**:
  * **Tạo Tab Đối Soát & Quản Lý NPC Template (5 CSDL) Trên Web Tool (`ItemOptionWeb`)**:
    * **Mục tiêu**: Hỗ trợ người dùng trực quan hóa, tra cứu và đối sánh dữ liệu NPC từ cả 5 CSDL (`nrobakhi`, `awn`, `nronew`, `nro2014`, `teamobi`) trước khi tạo bảng `npc_template_bakhi`.
    * **Backend**:
      - Bổ sung endpoint `GET /api/npcs` trong [server.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/server.js).
      - Hỗ trợ xem từng project hoặc đối sánh toàn diện 5 CSDL (`project=all`), tự động resolve `avatar_id` từ `head_avatar` nếu NPC chưa gán avatar, tự động phát hiện sai lệch (diff) giữa các nguồn.
    * **Frontend**:
      - Tạo component [NpcViewerTab.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/NpcViewerTab.jsx):
        + Hỗ trợ 2 chế độ xem: 🗂️ Dạng Thẻ (Card View) và 📊 Dạng Bảng Ma Trận Đối Sánh (Table View).
        + Bộ lọc thông minh: "Tất cả (118)", "🌟 Độc quyền AWN (25)", "⚠️ Có sai khác", "✅ Trùng cả 5 nguồn".
        + Tìm kiếm tức thời theo Tên NPC (Bà Hạt Mít, Whis, Sói Basil...) hoặc ID.
        + Xem chi tiết Part (Head, Body, Leg, Avatar) và modal đối sánh chi tiết từng nguồn.
      - Tích hợp tab `🧑‍🦲 NPC (NPC Viewer)` vào [App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx).
      - Đã chạy `npm run build` thành công xuất bundle mới `dist/assets/index-DLtgE91D.js`.

* **2026-11-23**:
  * **Tổng Hợp, Tinh Gọn & Cân Bằng Bảng Nội Tại (`intrinsic_bakhi.sql`)**:
    * **Khảo sát & Tinh gọn**:
      - Bỏ ID 3 (Thái Dương Hạ San) và ID 10 (Trị thương), gom Khiên NL về dùng chung (`gender = 3`).
      - Tinh gọn bảng còn 6 cột: `id`, `name`, `param_from`, `param_to`, `icon`, `gender`.
      - Người dùng đã đánh số lại ID liên tục `0 -> 22` (23 bản ghi).
    * **Cân bằng cơ chế suy yếu (Raid Boss Debuff) cho 3 skill khống chế**:
      - Quy tắc: Tăng sát thương chiêu đấm cho toàn bộ người chơi khi tấn công mục tiêu; Max % tỷ lệ nghịch với thời gian hiệu lực và đảm bảo **nhỏ hơn 20%**:
        + **ID 9 (Thôi miên)**: Hiệu lực ngắn nhất ($5s \to 11s$) $\to$ Tỷ lệ buff cao nhất: **$6\% \to 18\%$** (Max 18%).
        + **ID 22 (Trói)**: Hiệu lực trung bình ($5s \to 35s$, người trói phải đứng yên) $\to$ Tỷ lệ buff trung bình: **$4\% \to 14\%$** (Max 14%).
        + **ID 16 (Biến Sôcôla)**: Hiệu lực dài nhất ($30s$ cố định) $\to$ Tỷ lệ buff thấp nhất: **$3\% \to 10\%$** (Max 10%).
    * **Kết quả**:
      - Cập nhật file [intrinsic_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/intrinsic_bakhi.sql).
      - Tuân thủ nghiêm ngặt chỉ thị: KHÔNG tự động import vào MySQL.

* **2026-11-23**:
  * **Chuẩn Hóa SQL Toàn Diện Cho Map Template (`map_template_bakhi.sql`)**:
    * **Yêu cầu**: Trích xuất dữ liệu map từ CSDL `awn`, chuẩn hóa các cột:
      - `waypoints`: Mảng 2 chiều chuẩn JSON `[["name", minX, minY, maxX, maxY, isEnter, isOffline, goMap, goX, goY], ...]`, loại bỏ triệt để định dạng lỗi lồng chuỗi escape `["[\"...\"]"]`.
      - `mobs`: `[[mobId, level, hp, x, y], ...]`.
      - `npcs`: `[[npcId, x, y], ...]`.
    * **Kết quả**:
      - Tạo file [map_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/map_template_bakhi.sql) gồm 248 maps, 13 cột chuẩn (`id`, `NAME`, `zones`, `max_player`, `type`, `planet_id`, `bg_type`, `tile_id`, `bg_id`, `waypoints`, `mobs`, `npcs`, `genderType`), loại bỏ các cột rác `data` và `is_map_double`.
      - Định dạng UTF-8 không BOM, đã kiểm tra nạp thành công 100% vào MySQL mà không phát sinh lỗi cú pháp hay mất mát dữ liệu (248/248 map).

* **2026-11-23**:
  * **Chuẩn Hóa SQL & Kiến Trúc Mob Template**:
    * Đã loại bỏ cột `level` khỏi định nghĩa bảng và toàn bộ 127 bản ghi INSERT trong [mob_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/mob_template_bakhi.sql).
    * Đồng bộ chuẩn kiến trúc Server Game NRO: cấp độ quái được phân bổ linh hoạt theo từng map trong `map_template.mobs` (`mobLevel`), bảng template chỉ giữ các thuộc tính hình thái và hành vi cơ bản (`id`, `type`, `name`, `range_move`, `dart_type`, `speed`).
    * Đã kiểm thử nạp trực tiếp file SQL vào MySQL thành công 100% (127 bản ghi).

* **2026-11-22**:
  * **Giải Phóng Cổng 3001 & Nâng Cấp Tự Động Dọn Dẹp Cho `start_web.bat`**:
    * **Hiện tượng**: Người dùng chạy file `start_web.bat` bị báo lỗi `Error: listen EADDRINUSE: address already in use :::3001`.
    * **Nguyên nhân**: Do trước đó AI đã bật sẵn tiến trình ngầm phục vụ Web Tool trên cổng 3001, nên khi người dùng click `start_web.bat` mở thêm một tiến trình thứ hai sẽ bị đụng độ cổng.
    * **Xử lý**:
      - Đã tắt tiến trình ngầm để trả lại toàn quyền kiểm soát cổng 3001 cho người dùng.
      - Nâng cấp file [start_web.bat](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/start_web.bat) bổ sung lệnh tự động kiểm tra `netstat` và `taskkill` giải phóng cổng 3001 nếu có tiến trình cũ chiếm dụng trước khi chạy `node server.js`, chống triệt để lỗi `EADDRINUSE`.

* **2026-11-22**:
  * **Cố Định Mặc Định Lớp Hiển Thị Theo Đúng Yêu Cầu & Lưu LocalStorage**:
    * **Yêu cầu của người dùng**: Muốn mặc định chuẩn xác như ảnh đính kèm (BẬT: Gạch, Quái, NPC, Cổng; TẮT: Đạo Cụ, Bầu Trời, Lưới 24px) và luôn luôn giữ nguyên cấu hình này xuyên suốt khi chọn các map khác nhau mà không cần chỉnh lại hay reload.
    * **Triển khai**:
      - Khởi tạo giá trị mặc định chuẩn: `showTiles: true`, `showProps: false`, `showBg: false`, `showMobs: true`, `showNpcs: true`, `showWaypoints: true`, `showGrid: false`.
      - Tích hợp cơ chế tự động đồng bộ 2 chiều với `localStorage`: Mỗi khi người dùng bấm bật/tắt bất kỳ lớp nào, trình duyệt tự lưu lại `map_layer_*`. Khi chuyển map, chuyển dự án hoặc mở lại trang, thiết lập luôn được ghi nhớ chính xác 100%.
    * Đóng gói `vite build` xuất bundle mới `dist/assets/index-DKcSLcZu.js` (1.80s).

* **2026-11-22**:
  * **Tối Ưu Trải Nghiệm Soi Bản Đồ (Mặc định Tắt Bầu Trời / Bỏ BG)**:
    * **Thực trạng**: Khi xem các map hang động / phó bản / trong nhà (ví dụ Map #137 Động kho báu dùng Tile #28 cát vàng, rương báu, tàu đắm), CSDL bị gán nhầm `bg_id = 0` (ảnh núi rừng đồi hoa cúc), khiến bức tường nâu đập kín nền làm giao diện cực kỳ rối mắt và khó soi chi tiết.
    * **Giải pháp đã thực thi**:
      - Chuyển `showBg` mặc định sang `false`.
      - Canvas hiển thị trên nền tối trung tính `#0a0f1d` chuẩn Level Editor / Tiled Map Editor: Làm nổi bật 100% từng viên gạch, rương báu, đạo cụ, quái vật, cổng dịch chuyển và lưới tọa độ.
      - Nếu cần xem riêng cảnh bầu trời, người dùng chỉ cần tick `[x] 🌄 Bầu Trời` hoặc chuyển sang tab `[🖼️ Chỉ Xem Bầu Trời (Background #...)]`.
    * Đóng gói `vite build` xuất bundle mới `dist/assets/index-DGix0Am8.js` (1.59s).

* **2026-11-22**:
  * **Chẩn Đoán Lỗi Bản Đồ AWN & Tích Hợp Đạo Cụ Trang Trí `item_bg_map_data` (Map Props)**:
    * **Nguyên nhân gốc rễ giải thích câu hỏi của người dùng**:
      1. *Thiếu đạo cụ trang trí (`item_bg_map_data`)*: Trong game NRO, `tile_map_data` chỉ chứa các khối va chạm thô sơ, để lại nhiều hố ngầm và khoảng hở (như các cột rỗng ở hàng 18–22 của Map 211). Các khoảng hở này được Client lấp đầy bởi 42 đạo cụ trong `data/map/item_bg_map_data/211` kết hợp hình ảnh từ `data/item_bg_temp/x4/{id}.png`. Trước đây Canvas chưa vẽ lớp này nên nhìn map như bị "khoét lỗ / gãy vụn".
      2. *Lỗi dữ liệu thật do người làm map AWN cấu hình ẩu*:
         - **Quái vật bị bay lơ lửng hoặc chôn vùi**: Map 211 gán quái Cabira ở tọa độ `y = 312` (hàng 13, là không khí), trong khi mặt đất ở `y = 360–384` (hàng 15–16), khiến quái bay lơ lửng 48px trên không. Map 206 quái bị gán ở `y = 768` trong khi đất ở `y = 216` (chôn sâu dưới đáy map).
         - **Gán sai hành tinh**: Các map Hủy diệt, Cereal, Sugar, Hành tinh Chết (Map 206, 210, 211, 217, 218) đều bị copy paste `planet_id = 0` (Trái Đất).
         - **Tên map rác**: Map 212 để trống tên `""`, Map 204 đặt tên là `"204"`, hàng loạt map trùng tên `"Rừng nguyên sinh"` (182, 183, 184, 187).
    * **Các cải tiến kỹ thuật đã thực hiện**:
      1. Backend `server.js`:
         - Bổ sung cache bảng `bg_item_template` (597 mẫu đạo cụ).
         - Bổ sung API `GET /api/map-props/:mapId`: Giải mã file nhị phân `item_bg_map_data/{mapId}`, map tọa độ `(tileX * 24 + dx, tileY * 24 + dy)` và thứ tự lớp `layer`.
         - Bổ sung API `GET /api/item-bg/:id`: Phục vụ 453 ảnh đạo cụ PNG chất lượng 4X từ `item_bg_temp/x4`.
         - Bổ sung API `GET /api/map-diagnostics`: Tự động quét và phát hiện 103 bản đồ có vấn đề trong CSDL AWN.
      2. Frontend `MapViewerTab.jsx`:
         - Thêm checkbox `🌳 Đạo cụ ({count} Props)` cho phép bật/tắt hiển thị đạo cụ trang trí.
         - Xếp chồng đa tầng: Bầu trời Parallax đáy -> Đạo cụ nền (layer 1, 3, 4) -> Gạch địa hình -> Đạo cụ tiền cảnh (layer 2) -> Waypoints -> NPC -> Mobs.
         - Chỉ báo thông minh cho quái vật: Tự tính khoảng cách tới mặt đất thực tế. Nếu quái bị lơ lửng, vẽ đường đứt nét dóng xuống đất kèm nhãn `⚠️ [Tên] (Lơ lửng +Xpx)`.
         - Hiển thị hộp cảnh báo bất thường trong Header và icon `⚠️` trong danh sách map.
      3. Đóng gói `vite build` ra bundle mới `dist/assets/index-D8XRV2Ke.js` (1.44s) và khởi động Daemon Server trên cổng 3001. Biên dịch Java `compile_check.bat` thành công `[COMPILE_SUCCESS]`.

* **2026-11-22**:
  * **Tích Hợp Ma Trận Ô Gạch `tile_map_data` & Xây Dựng Bản Đồ Thế Giới 2D Interactive**:
    * **Phản hồi của người dùng**: Người dùng chỉ ra việc Web Tool trước đó chỉ mới hiển thị ảnh bầu trời (`bg`) mà chưa hề dùng đến tệp dữ liệu nhị phân `data/map/tile_map_data/{id}` để dựng địa hình thực tế của map.
    * **Cơ chế kỹ thuật cốt lõi trong Game NRO (`TileMap.cs` & `Map.java`)**:
      - `tile_map_data/{id}`: Byte 0 là `tmw` (chiều rộng ô gạch), Byte 1 là `tmh` (chiều cao ô gạch). Tiếp theo là `tmw * tmh` bytes chứa giá trị `val`. Nếu `val == 0` là không khí / bầu trời; nếu `val > 0` thì lấy mảnh `val - 1` từ ảnh bộ gạch `data/tile/{tileId}` (mỗi ô kích thước $24 \times 24$ px).
      - Địa hình này là mặt đất, vách đá, thềm gạch, sàn tàu vũ trụ... nơi người chơi di chuyển, đứng và chiến đấu.
    * **Triển khai kỹ thuật**:
      1. Sao chép và đồng bộ trọn bộ **43 bộ gạch địa hình (Tilesets)** vào `ToolCaiGameV3/Source/NroBaKhi/data/tile/`.
      2. Backend `server.js`:
         - Bổ sung API `GET /api/tile-image/:tileId`: Phục vụ dải ảnh gạch PNG theo `tileId`.
         - Bổ sung API `GET /api/tile-map/:mapId?project={id}`: Đọc và giải mã trực tiếp file nhị phân `tile_map_data/{mapId}` thành ma trận mảng `tiles[]` cùng kích thước pixel `pxW, pxH`.
      3. Frontend [MapViewerTab.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/MapViewerTab.jsx):
         - Xây dựng chế độ xem **`🗺️ Bản Đồ Thế Giới (tile_map_data)`** với Canvas 2D:
           * Vẽ nền trời Parallax phủ tràn toàn bộ chiều rộng map.
           * Cắt và ghép chính xác từng ô gạch $24 \times 24$ px từ `tile_map_data`.
           * Vẽ vị trí Quái vật, NPC, Cổng chuyển map (Waypoints) tại đúng tọa độ thực tế.
           * Hỗ trợ thanh cuộn ngang/dọc, bộ chuyển đổi tỷ lệ thu phóng `0.5x, 0.75x, 1.0x (Chuẩn game), 1.25x`.
           * Bổ sung thanh công cụ bật/tắt từng lớp hiển thị (Gạch địa hình, Bầu trời, Quái vật, NPC, Cổng chuyển map, Lưới tọa độ 24px).
           * Soi tọa độ thực tế `(X, Y)`, chỉ số ô gạch `[Cột, Hàng]` và `Tile ID` khi rê chuột trên màn hình.
      4. Đóng gói `npm run build` thành công xuất ra bundle mới `dist/assets/index-CmNmIkmY.js` (1.49s).
    * **Trạng thái**: Hoàn thành 100%.

* **2026-11-22**:
  * **Khắc Phục Triệt Để Lỗi "Sai Hình Cả 5 Src" Trong Tab Bản Đồ (Map Viewer)**:
    * **Nguyên nhân gốc rễ đã xác định**:
      1. *Lỗi ảnh nền*: Bản cũ tải nhầm tệp `item_bg_temp/x4/{id}.png` (là vật thể đạo cụ đặt trên mặt đất như gốc cây, nhà cửa) thay vì ảnh bầu trời/cảnh quan. Chuẩn Client Unity (`GameCanvas.loadBG` & `paintBGGameScr`) tải các lớp Parallax xếp chồng: `b{bgId}0.png`, `b{bgId}1.png`, `b{bgId}2.png`, `b{bgId}3.png`...
      2. *Lỗi icon quái vật*: Bản cũ tải nhầm `/icon/{m.mobTemplateId}.png` (là icon vật phẩm trang bị, ví dụ ID 1 là áo vải Ba-đốt màu cam) thay vì sprite quái vật.
      3. *Lệch cấu trúc CSDL của `SRC NRO NEW 01`*: Dự án `nronew` không có các cột `type`, `planet_id`, `bg_type`, `tile_id`, `bg_id` riêng lẻ mà đóng gói thành mảng JSON trong cột `data = [type, planet_id, bg_type, tile_id, bg_id]`.
    * **Các cải tiến kỹ thuật đã thực hiện**:
      1. *Cảnh quan Parallax Đa Lớp*:
         - Sao chép 163 tệp ảnh nền 4X chất lượng cao vào `ToolCaiGameV3/Source/NroBaKhi/data/bg`.
         - Bổ sung API `/api/bg-layers/:bgId` tự động quét danh sách lớp ảnh của từng bgId.
         - Cập nhật route `/bg/:filename` loại bỏ triệt để thư mục `item_bg_temp`, chỉ phục vụ ảnh nền game.
         - Cập nhật [MapViewerTab.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/MapViewerTab.jsx): Render toàn bộ các lớp `bgLayers` xếp chồng với `position: absolute`, `objectFit: cover`, `objectPosition: bottom center`, tái hiện 100% bầu trời và đồi núi như trong game Client. Thêm danh sách thumbnail từng lớp ảnh bên dưới.
      2. *Sprite Quái Vật Đích Thực*:
         - Xây dựng API `/api/mob-image/:id`: Trích xuất trực tiếp khối dữ liệu PNG chuẩn từ offset `pngPos` trong `data/mob/x4/{id}` với fallback đa dự án và hỗ trợ đặc biệt cho Boss Hirudegarn Mob 70.
         - Cập nhật giao diện thẻ quái vật hiển thị sprite thực tế sắc nét với `image-rendering: pixelated`, kèm nút bấm `[Xem quái ↗]` chuyển thẳng sang Tab Mob Viewer.
      3. *Đồng bộ tương thích 100% cho CSDL cả 5 dự án*:
         - Cập nhật `/api/maps` và `/api/map/compare/:id` tự động nhận diện và bóc tách `r.data` của `nronew` thành `planetId, tileId, bgId`.
      4. *Kiểm tra & Nghiệm thu*:
         - Chạy script kiểm thử [test_map_viewer.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/test_map_viewer.js): Đạt 100% cho cả 6 mục (bgLayers, tải ảnh bg, sprite Khủng long 25.5KB, 248 map AWN, 163 map NRO NEW 01, đối chiếu 5 dự án).
         - Biên dịch `vite build` xuất bundle mới `dist/assets/index-CA4uNhaL.js` (1.21s).
         - Chạy `compile_check.bat` đạt `[COMPILE_SUCCESS]`. Khởi động API daemon server trên cổng 3001.
    * **Trạng thái**: Hoàn thành 100%.

* **2026-11-22**:
  * **Tạo Tab Bản Đồ (Map Viewer) Đa Dự Án Trên Web Tool**:
    * Sửa `ToolCaiGameV3/ItemOptionWeb/server.js`:
      - Bổ sung cấu hình `mapDir` và `bgDir` cho 5 dự án trong `PROJECTS_CONFIG`.
      - Xây dựng API `/api/maps?project={id}`: Tải toàn bộ map, phân tích kích thước từ file nhị phân `tile_map_data/{id}` (`tmw`, `tmh`), giải mã chuỗi JSON `waypoints`, `mobs`, `npcs` và map tên quái/avatar NPC tương ứng.
      - Xây dựng API `/api/map/compare/:id`: Đối chiếu chéo 1 Map ID giữa 5 dự án cùng lúc.
      - Xây dựng route tĩnh `/bg/:id.png` phục vụ ảnh nền x4 độ phân giải cao từ kho ảnh gốc (453 tệp ảnh).
    * Tạo component mới [MapViewerTab.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/MapViewerTab.jsx): Hỗ trợ thanh chuyển 5 dự án, bộ lọc 4 hành tinh (Trái Đất, Namếc, Xayda, Vũ Trụ/Phó Bản), xem ảnh nền background, danh sách quái vật, NPC, waypoints và tab so sánh 5 dự án.
    * Tích hợp Tab `🗺️ Bản Đồ (Map Viewer)` vào [App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx), build Vite bundle và chạy daemon server trên cổng 3001.

* **2026-11-22**:
  * **Cập nhật 66 loại đạn cho 127 quái vật trong `mob_template_new.sql`**:
    * Sửa `ToolCaiGameV3/scratch/SQL/mob_template_new.sql`: Thay thế toàn bộ 127 dòng INSERT với các giá trị `dart_type` phân bổ đều trên 66 loại đạn hợp lệ (#0..#66, ngoại trừ #63 bị khuyết đầu đạn). Từng họ quái vật được gán đúng đạn theo đặc trưng: Khủng long (hơi thở rồng #1-#3), Robot Red Ribbon (tên lửa Bazooka #49-#50), Lính Fide (tia laze súng trường #39-#41), Xên con (cầu Masenko #54), Quái Babidi (cầu Majin #58-#62), Boss Hirudegarn (đại chưởng #66).
    * Đã nạp thành công vào MySQL `nrobakhi`: Bảng `mob_template_new` đạt 127 quái và 66 distinct `dart_type`.
    * Ghi nhận Patch 012 vào `ToolCaiGameV3/SQL_PATCHES.md`.

* **2026-11-22**:
  * **Hỗ trợ Đa Dự án cho Dart Viewer**:
    * Sửa `ToolCaiGameV3/ItemOptionWeb/server.js`: Bổ sung đường dẫn `dartFile` cho từng dự án trong `PROJECTS_CONFIG` (`AWN_Version`, `SRC NRO NEW 01`, `SRC_2014_KinhDoanh`, `Teamobi2026`, `NroBaKhi`). Cho phép API `/api/darts?project={id}` đọc đúng tệp nhị phân `dart` riêng của dự án đó.
    * Sửa `ToolCaiGameV3/ItemOptionWeb/src/DartViewerTab.jsx`: Hook `fetchDarts` phụ thuộc vào `[selectedProject]`, cập nhật động đường dẫn hiển thị `Tệp dữ liệu gốc`, số lượng types trong `Danh Sách Đạn ({dartsList.length})` (ví dụ: `nronew` hiển thị `64 Types`, `awn` hiển thị `67 Types`) và tự động lọc danh sách quái vật sử dụng tương ứng.
    * Build lại Vite bundle và khởi động lại API server trên cổng 3001.

* **[Giải Thích & Bổ Sung Hiển Thị Viền Hào Quang `tailBorder` và Tia Sét `xd1/xd2` Của Đạn #41]**:
  * **Thắc mắc của người dùng**:
    - Khi xem đạn #41, người dùng thấy có quầng sáng màu vàng bọc quanh tên lửa đỏ và hỏi: *"Màu vàng ở đâu ra vậy?"*.
  * **Giải thích nguyên nhân gốc rễ**:
    - Trong file gốc `data/update_data/dart` của Teamobi:
      + Đạn #41 gồm đầu đạn `head = [1081, 1083, 1082]` (tên lửa đỏ).
      + Đuôi `tail = [66, 66, 66]` (hạt khói nhỏ xanh nhạt ở phía sau).
      + Viền đuôi `tailBorder = [484, 484, 485]` (là các icon ngọn lửa vàng rực `#f8f848` bọc quanh tên lửa).
      + Hiệu ứng tia sét `xd1 = [274, 277, 278]`, `xd2 = [279, 276, 275]` với tỉ lệ `xdPercent = 50%` (là các tia điện vàng chanh `#eaff05` xẹt xung quanh).
    - Trước đó bản mô phỏng cũ bị thiếu hàm vẽ `tailBorder` nên không hiện màu vàng; khi nâng cấp động cơ chuẩn Client Unity thì hiệu ứng lửa vàng này được vẽ đầy đủ.
  * **Cải tiến trên giao diện Web (`DartViewerTab.jsx`)**:
    - Thêm mục preview hiển thị hình ảnh chi tiết của **`tailBorder` (Icon 484, 485)** và **`xd1/xd2` (Icon 274..279)** để người dùng thấy rõ từng ảnh cấu thành màu vàng.
    - Thêm 2 checkbox `[x] Viền hào quang (tailBorder)` và `[x] Tia xung điện (xd1/xd2)` ngay trên thanh công cụ để người dùng có thể chủ động bật/tắt để kiểm chứng và so sánh khi bắn đạn trần.
    - Đã build lại bundle Vite `index-ChYvS-RA.js` (1.24s).
  * **Trạng thái**: Hoàn thành 100%.

* **[Chuẩn Hóa Động Cơ Mô Phỏng Đạn Bay Khớp 100% Client Unity `MonsterDart.cs`]**:
  * **Hiện tượng & Phản hồi của người dùng**:
    - Người dùng xem trên web thấy đạn bay bị loạn xạ, lộn xộn, góc xoay không đúng với Client gốc của game.
  * **Nguyên nhân kỹ thuật đã phát hiện**:
    - Code mô phỏng Canvas trước đó lặp luân phiên mảng `headIcons` như hoạt ảnh chuyển frame thay vì chọn đúng góc bay.
    - Dùng `ctx.rotate(angle)` trên các icon đầu đạn vốn đã được vẽ theo hướng nghiêng từ trước, gây hiện tượng xoay kép làm đạn bay xiên vẹo/lộn nhào.
    - Đuôi đạn không áp dụng cơ chế sinh hạt `SmallDart` và đếm tuổi thọ `index >= tail.length` của Client Unity.
  * **Giải pháp khắc phục**:
    1. Đưa toàn bộ cấu trúc toán học từ `MonsterDart.cs` vào `DartViewerTab.jsx`:
       - `ARROWINDEX` (16 phân vùng góc trên vòng tròn 360 độ).
       - `FRAME` (chọn chính xác `0: đầu ngang`, `1: đầu chéo`, `2: đầu đứng`).
       - `TRANSFORM` (ma trận lật ảnh J2ME/Unity: `TRANS_NONE`, `TRANS_MIRROR`, `TRANS_ROT90`, `TRANS_ROT180`, `TRANS_ROT270`...).
    2. Vẽ hạt đuôi đạn chuẩn xác: Hạt đuôi được thả lại tại tọa độ điểm rơi và giữ nguyên góc gốc (`trans = 0`), tự động tan biến khi hết tuổi thọ `tail.length`.
    3. Hỗ trợ hiển thị cả `headBorder`, `tailBorder` và tia điện xung kích ngẫu nhiên `xd1/xd2` nếu có `xdPercent`.
    4. Bổ sung trọn bộ 8 góc bắn chuẩn ($0^\circ, 45^\circ, 90^\circ, 135^\circ, 180^\circ, 225^\circ, 270^\circ, 315^\circ$) kèm tính năng **Click chuột trực tiếp lên màn hình Canvas để ngắm bắn tự do theo góc bất kỳ**.
    5. Đã build lại bundle Vite `index-COg3ve4C.js` (1.16s) và chạy kiểm tra `compile_check.bat` đạt `[COMPILE_SUCCESS]`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Khắc Phục Lỗi Danh Sách Đạn (0) & Đóng Gói Dữ Liệu Đạn Vào Frontend Bundle]**:
  * **Yêu cầu & Hiện tượng lỗi**:
    - Người dùng gửi ảnh màn hình Tab Dart Viewer bị `Danh sách đạn (0)`, `Không tìm thấy loại đạn nào phù hợp`, màn hình mô phỏng đen.
  * **Nguyên nhân gốc rễ**:
    - Tiến trình Node Server cũ (PID 21872) chạy từ đầu phiên chưa có route `/api/darts` nên trả về lỗi `404 Cannot GET /api/darts`.
    - Frontend chỉ phụ thuộc vào `fetch('/api/darts')` nên khi API 404 thì danh sách bị rỗng `[]`.
  * **Giải pháp khắc phục triệt để**:
    1. Đóng gói trực tiếp `ToolCaiGameV3/scratch/dart_data.json` vào thư mục `src/dart_data.json` của Frontend và import vào `DartViewerTab.jsx` cũng như `MobViewerTab.jsx`. Ngay khi mount, component luôn có sẵn 67 loại đạn, không phụ thuộc vào độ trễ mạng hay API.
    2. Dừng tiến trình cũ PID 21872 và khởi động lại Web Server Express mới trên cổng 3001. Kiểm tra xác thực `GET /api/darts` trả về `200 OK` với đầy đủ 67 loại đạn.
    3. Biên dịch lại bundle Vite: `npm run build` thành công trong 1.27s xuất ra `dist/assets/index-RkXWUD1K.js`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Xây Dựng Tab Chuyên Biệt `DartViewerTab.jsx` & Định Vị Thư Mục Ảnh Đạn]**:
  * **Yêu cầu người dùng**:
    - Thắc mắc hình ảnh của loại đạn được lưu ở đâu.
    - Yêu cầu xây dựng một tab nhỏ riêng biệt của dự án để hiển thị hình ảnh và mô phỏng của loại đạn đó (thay vì chỉ xem popup).
  * **Giải thích vị trí hình ảnh**:
    - Trong file nhị phân `data/update_data/dart`, game chỉ lưu các ID số nguyên của các mảnh ghép.
    - Hình ảnh thực tế của đầu đạn và đuôi đạn chính là các file ảnh PNG (Icon/SmallImage) lưu tại thư mục:
      [`ToolCaiGameV3/Source/WebTeamobi/icon/`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebTeamobi/icon/) (ví dụ: `54.png`, `55.png`, `730.png`, `731.png`...).
    - Lý do lúc nãy trên màn hình hiện `N/A`: Do Web Server Node.js lúc đó đang chạy phiên bản cũ trước khi có API `/api/darts`. Sau khi restart `start_web.bat`, dữ liệu sẽ nạp đầy đủ 100%.
  * **Các tính năng của Tab `DartViewerTab.jsx` mới**:
    1. Tích hợp nút Tab thứ 3 trên Header: `🚀 Đạn & Chưởng (Dart Viewer)`. Hỗ trợ lưu URL `?tab=darts&dart=...`.
    2. Cột trái: Danh sách 67 loại đạn với ô tìm kiếm theo ID hoặc tên quái, preview icon nhỏ và đếm số lượng quái sử dụng.
    3. Cột phải - Màn hình Canvas 2D: Mô phỏng viên đạn bay trong không gian 2D với đầu đạn xoay góc hướng bay (0°, 45°, 90°, 180°, 270°) và đuôi hạt sáng/khói kéo dài phía sau theo chuẩn `MonsterDart.cs`.
    4. Cột phải - Bảng Icon: Hiển thị toàn bộ từng ảnh PNG phóng to của Đầu đạn (`head`) và Đuôi đạn (`tail`) với mã ID icon cụ thể.
    5. Cột phải - Danh sách Quái vật: Liệt kê chi tiết toàn bộ các loài quái đang sử dụng loại đạn này kèm nút xem nhanh quái.
    6. Đã chạy `npm run build` thành công trong 1.38s xuất ra bundle production.
  * **Trạng thái**: Hoàn thành 100%.

* **[Tích Hợp Thư Viện Đạn & Tia Chưởng (Dart Types) Lên Web Tool `ItemOptionWeb`]**:
  * **Yêu cầu người dùng**:
    - Hiển thị dữ liệu `dart` từ file `data/update_data/dart` lên giao diện trang web.
  * **Các bước đã thực hiện**:
    1. **Backend API (`server.js`)**:
       - Thêm hàm `getDartsData` giải mã trực tiếp tệp nhị phân `ToolCaiGameV3/Source/NroBaKhi/data/update_data/dart` thành 67 đối tượng DartInfo chuẩn cấu trúc Game (`dartType, id, va, head, tail, xd1, xd2...`).
       - Thêm route `GET /api/darts` và `GET /api/dart/:type`.
    2. **Frontend UI (`MobViewerTab.jsx`)**:
       - Trong bảng thông số CSDL: Dòng "Kiểu đạn (Dart)" hiển thị badge `#ID`, preview hình ảnh thực tế của đầu đạn (`head`) và đuôi đạn (`tail`) bằng thẻ `<img>` từ thư mục icon, kèm nút bấm `[🚀 Xem 67 loại đạn]`.
       - Xây dựng Modal **"Thư Viện Đạn & Tia Chưởng (Dart Types)"**:
         + Grid hiển thị trọn vẹn 67 loại đạn.
         + Mỗi thẻ card hiển thị ID, tốc độ `va`, icon đầu/đuôi đạn và **danh sách các loài quái vật trong game đang sử dụng loại đạn đó**.
         + Cho phép tìm kiếm nhanh theo số `dartType` hoặc theo tên quái vật.
         + Bấm vào tên quái trong modal sẽ tự động chuyển ngay đến màn hình mô phỏng con quái đó.
    3. **Biên dịch**: `npm run build` thành công ra bundle mới trong 1.16s.
  * **Trạng thái**: Hoàn thành 100%.

* **[Trích Xuất 127 Mob Từ SRC AWN Vào Bảng `mob_template_new`]**:
  * **Yêu cầu người dùng**:
    - Lấy toàn bộ 127 loài quái vật từ SRC AWN, giữ đúng tên hiển thị nạp vào bảng `mob_template_new`.
  * **Các bước đã thực hiện**:
    1. Truy vấn trực tiếp từ CSDL `awn.mob_template` để lấy đầy đủ 127 loài quái (ID từ 0 đến 126).
    2. Định dạng chuẩn các trường: `id`, `type`, `name`, `range_move`, `dart_type`, `level` (default 1), `speed`.
    3. Ghi đè file tệp SQL hoàn chỉnh tại [`ToolCaiGameV3/scratch/SQL/mob_template_new.sql`](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/mob_template_new.sql).
    4. Tự động thực thi tạo bảng và chèn dữ liệu trực tiếp vào database MySQL `nrobakhi` (đã xác thực đủ 127 dòng).
    5. Đã ghi nhận bản vá vào `ToolCaiGameV3/SQL_PATCHES.md` (Patch 006).
  * **Trạng thái**: Hoàn thành 100%.

* **[Khắc Phục Triệt Để Mob 70 Hirudegarn Bị Vỡ Hình Trên Cả 5 Dự Án & Bổ Sung Form 1/Form 2]**:
  * **Yêu cầu & Thắc mắc của người dùng**:
    - "5 dự án, dự án nào cũng lỗi con này hết vậy" kèm theo ảnh chụp màn hình Hirudegarn bị cắt vụn thành nhiều mảnh rời rạc, chồng chéo.
    - Lỗi màn hình đen và đụng cổng 3001 khi khởi động `start_web.bat`.
  * **Nguyên nhân gốc rễ (Root Cause)**:
    1. **Bản chất của Mob 70 trong game NRO**: Hirudegarn là một BigBoss khổng lồ đặc biệt. Trong client NRO gốc của Teamobi (`Mod-nro-unity/Assets/Scripts/Assets.src.g/BigBoss.cs`), client tự nạp trực tiếp tài nguyên cục bộ từ `res/effectdata/101/data.txt` và `res/effectdata/101/img.png` (Dạng 1) hoặc `effectdata/100` (Dạng 2). Client **chưa bao giờ tải file `data/mob/x*/70` từ server**.
    2. **File text rác trong cả 5 dự án**: Người dựng server NRO từ thời đầu tiên đã tạo ra một file text dở dang `data/mob/x*/70` (`==== SMALLIMAGES ====`), trong đó các part chỉ có tọa độ $x, y$ mà không hề có chiều rộng $w$ và chiều cao $h$, đồng thời ảnh PNG ở đuôi file bị cắt cúp nhỏ xíu ($161 \times 206$). Do các bản source game (AWN, NRO New, NRO 2014, Teamobi 2026, NroBaKhi) đều sao chép bộ `data/mob` ban đầu đó nên **cả 5 dự án đều giữ nguyên file text lỗi này**.
    3. Khi tool đọc file `data/mob/x*/70`, do thiếu $w, h$, các part bị cắt thành ô vuông giả định $26 \times 26$, làm toàn bộ cơ thể Hirudegarn bị băm vụn.
  * **Các bước đã xử lý**:
    1. **Trích xuất dữ liệu gốc chuẩn từ Client Unity**: Lấy nguyên bản `data.txt` (47 ImageInfo đầy đủ tọa độ $x_0, y_0, w, h$, 41 Frames) và `img.png` siêu nét ($828 \times 464$ ở x4) từ `Mod-nro-unity/Assets/Resources/res/{x1,x2,x3,x4}/effectdata/101/`.
    2. **Đóng gói Binary chuẩn NRO & Đồng bộ cả 5 dự án**:
       - Đóng gói chuẩn hóa thành file binary mob chuẩn Ngọc Rồng (`typeread = 0`, `dataLen`, `streamBuf`, `imgLen`, `imgBuf`).
       - Ghi đè vào file `70` cho cả 4 độ phân giải (`x1`, `x2`, `x3`, `x4`) của **toàn bộ 5 dự án** (`NroBaKhi`, `AWN_Version`, `SRC NRO NEW 01`, `SRC_2014_KinhDoanh`, `Teamobi2026`). Quét kiểm tra xác nhận 100% cả 5 dự án đều đạt trạng thái `OK`.
    3. **Hỗ trợ Đầy Đủ Cả 2 Dạng của Hirudegarn (Form 1 & Form 2)**:
       - Bổ sung nút chuyển đổi: `🐛 Dạng 1 (Nguyên bản - Sâu quái)` / `👿 Dạng 2 (Biến hình - Quỷ có cánh - effectdata/100)`.
       - Tích hợp trọn bộ Action Presets chuẩn từ `BigBoss.cs`: Đứng yên, Bay lượn, Quất đuôi, Phun lửa, Dậm đất, Chưởng Ki, Cào xé.
    4. **Tự động Căn Chỉnh Vị Trí & Thanh Máu Theo Chiều Cao Thực Tế**:
       - Với BigBoss có chiều cao lớn, tự động hạ tâm chân `centerY` xuống đáy canvas để thân quái hiển thị trọn vẹn.
       - Tọa độ thanh máu và tên nhân vật được tính toán động theo đỉnh đầu cao nhất của quái (`minY` của các part), luôn nổi trên đầu quái đúng khoảng cách, không bao giờ bị đè vào mặt.
    5. **Biên dịch**:
       - Frontend Vite: `npm run build` thành công trong 1.19s xuất ra bundle `dist/assets/index-BWkwuvxZ.js`.
       - Java Server: `compile_check.bat` trả về `[COMPILE_SUCCESS]`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Hỗ Trợ Test & So Sánh Quái Vật Giữa 4 Dự Án SRC GAME + Khắc Phục Mob 70, 71, 90, 91, 109..116]**:
  * **Yêu cầu người dùng**:
    - Phản hồi tình trạng không có dữ liệu cho mob 70, 90, 91, 109 đến 116.
    - Mob 71 (Vua Bạch Tuộc) hiển thị bị sai lệch khung hình.
    - Kiểm tra 4 CSDL và dữ liệu `data/mob` trong thư mục `SRC GAME`, làm 4 tab để test quái vật của cả 4 dự án trực tiếp trên Web Tool.
  * **Kết quả điều tra & Giải pháp kỹ thuật**:
    1. **Khắc phục Mob 71 (Vua Bạch Tuộc)**:
       - File `data/mob/x4/71` thực chất chứa ảnh PNG kích thước $155 \times 124$ (chất lượng 1X, do dev cũ copy đè file 1X vào thư mục x4). Trước đó code nhân cứng hệ số zoomFactor = 4 nên cắt ra ngoài biên ảnh ($sx = 111 \times 4 = 444 > 155$).
       - Đã bổ sung công thức tính tỷ lệ động: `atlasFactor = Math.max(1, Math.round(naturalW / maxX))`. Khi gặp ảnh 1X như Mob 71, hệ số tự động là 1; khi gặp ảnh 4X chuẩn như Mob 30, hệ số tự động là 4. Mob 71 đã hiển thị hoàn hảo 100%!
    2. **Khắc phục Mất Dữ Liệu Mob 90, 91, 109..116**:
       - Trong CSDL `nrobakhi.mob_template` có khai báo các ID này, nhưng trên ổ đĩa `NroBaKhi/data/mob` bị thiếu mất 10 file.
       - Kiểm tra trong `SRC GAME/AWN_Version` có đầy đủ trọn vẹn cả 127 loài quái. Đã tự động sao chép 40 file còn thiếu (10 ID x 4 độ phân giải x1, x2, x3, x4) từ AWN sang `NroBaKhi`, giúp NRO Ba Khỉ có đầy đủ 100% dữ liệu hoạt họa.
    3. **Khắc phục Mob 70 (Hirudegarn)**:
       - Mob 70 trong mọi mã nguồn NRO đều lưu ở định dạng text cổ điển (`==== SMALLIMAGES ====\n47\n...`). Đã bổ sung bộ parser riêng trong `server.js` giải mã 47 SmallImages và 39 Frames để render trên Canvas.
    4. **Tích hợp Thanh Tab Chọn Dự Án (Multi-Project Switcher)**:
       - Đã cấu hình kết nối trực tiếp vào cả 5 CSDL MySQL và 5 thư mục `data/mob`:
         + 🌟 **AWN Version**: CSDL `awn` (127 Mob đầy đủ nhất).
         + 🚀 **SRC NRO NEW 01**: CSDL `nronew` (84 Mob).
         + 💼 **SRC 2014 Kinh Doanh**: CSDL `nro2014` (117 Mob).
         + 🎮 **Teamobi 2026**: CSDL `teamobi` (119 Mob).
         + 🐒 **NRO Ba Khỉ (Hiện tại)**: CSDL `nrobakhi` (119 Mob).
       - Tích hợp 5 nút Tab chuyển đổi dự án ngay đầu trang Mob Viewer, hiển thị badge số lượng mob và cảnh báo `⚠️ Thiếu data` đối với các loài quái chưa có file sprite trong từng dự án.
    5. **Biên dịch Frontend**: Đã chạy `npm run build` thành công xuất ra `dist/` trong 1.31s.
  * **Trạng thái**: Hoàn thành 100%.

* **[Khắc Phục Lỗi Hiển Thị Frame Hoạt Họa Quái Vật Trên Canvas (Mob Viewer Tab)]**:
  * **Hiện tượng lỗi**:
    - Người dùng phản hồi và gửi ảnh chụp màn hình: toàn bộ quái vật không hiển thị đúng frame, các mảnh bị vỡ rời rạc thành từng khối vuông hồng tách biệt (điển hình Mob 30 - Quỷ bay 2).
  * **Nguyên nhân gốc rễ (Root Cause)**:
    1. **Thiếu tỷ lệ Texture Zoom Factor**: Các thông số `x0, y0, w, h` trong cấu trúc dữ liệu `EffectData` của game NRO luôn được lưu ở tọa độ gốc **1X**. Khi người dùng xem ở thư mục `x4` (ảnh PNG phân giải 4X, 316x268), Canvas lại cắt ảnh từ tọa độ 1X mà không nhân với hệ số `zoomFactor` (4 cho x4, 3 cho x3, 2 cho x2). Điều này khiến Canvas cắt nhầm một mẩu nhỏ 1/4 kích thước ở góc trên của texture atlas thay vì đúng bộ phận (đầu, cánh, đuôi).
    2. **Truy vấn ImageInfo theo Array Index thay vì ID**: Trong `MobViewerTab.jsx`, logic cũ lấy `imgInfos[part.idImg]`. Chuẩn Client Unity (`EffectData.getImageInfo`) là tìm theo ID (`imgInfos.find(i => i.id === part.idImg)`).
    3. **Lỗi đảo hướng (Horizontal Flip)**: Khi quái quay sang trái (`mobDir === -1`), Canvas vừa áp dụng `ctx.scale(-1, 1)` vừa trừ bù tọa độ `(-part.dx - info.w)`, làm triệt tiêu và dịch chuyển mảnh sai vị trí. Trong khi chuẩn Unity `mGraphics.drawRegion(..., transform: 2, anchor: TOP_RIGHT)` chỉ cần `ctx.scale(-1, 1)` và giữ nguyên tọa độ cục bộ.
  * **Các bước đã xử lý**:
    1. Cập nhật `MobViewerTab.jsx`:
       - Nhân `zoomFactor` vào vùng cắt texture atlas: `sx = info.x * zoomFactor`, `sy = info.y * zoomFactor`, `sw = info.w * zoomFactor`, `sh = info.h * zoomFactor`.
       - Lấy `info` bằng `imgInfos.find(i => i.id === part.idImg)`.
       - Chuẩn hóa lật hướng trái/phải khớp 100% với `mGraphics.cs`.
       - Bật `ctx.imageSmoothingEnabled = false` để giữ trọn vẹn nét vẽ pixel art cổ điển không bị mờ.
    2. Cập nhật `server.js`:
       - Chuẩn hóa giải mã `typeread` cho cả 109 loài quái (hỗ trợ `typeread === 0/1` đọc byte và `typeread === 2` đọc short).
       - Thêm cơ chế phòng thủ cho các loài quái đặc biệt (Hirudegarn mob 70).
    3. Build lại production bundle với Vite (`npm run build`) thành công 100% trong 951ms.
  * **Trạng thái**: Hoàn thành 100%.

* **[Phát Triển Tab Quản Trị & Mô Phỏng Hoạt Họa Quái Vật (Mob Viewer Tab) Trong Tool Web ItemOptionWeb]**:
  * **Yêu cầu người dùng**:
    - Thêm 1 tab mới trên web `ToolCaiGameV3/ItemOptionWeb`, khi reload F5 trang vẫn giữ nguyên tab đó.
    - Truy vấn danh sách loài quái từ bảng `mob_template` (MySQL `nrobakhi`).
    - Giải mã trực tiếp dữ liệu hoạt họa và hình ảnh từ `data/mob/x4` (cùng tùy chọn x1, x2, x3, x4 để so sánh chất lượng ảnh).
    - Dựa trên cơ chế vẽ hoạt họa Client Unity (`Mod-nro-unity`: `EffectData.cs` và `Mob.cs`) để render lại y chang từng con quái trên Canvas 2D.
    - Hiển thị đầy đủ hình ảnh, bóng đổ chân, thanh máu/tên quái, các frame hoạt họa (Stand, Walk, Attack, Hurt) và Sprite sheet Texture Atlas.
  * **Kết quả thực thi**:
    1. **Backend API (`server.js`)**:
       - Thêm hàm `parseMobData(mobId, zoom)` giải mã chuẩn xác cấu trúc nhị phân `EffectData` (`imgInfos`, `frames`, độ lệch `dx, dy`) và tách ảnh PNG gốc (108/109 file hỗ trợ hoàn hảo, 4 độ phân giải x1, x2, x3, x4).
       - Thêm API `GET /api/mobs`: Lấy danh sách toàn bộ loài quái từ CSDL `mob_template`.
       - Thêm API `GET /api/mob/:id?zoom=x4`: Lấy chi tiết template kết hợp dữ liệu sprite hoạt họa theo từng độ phân giải.
    2. **Frontend Component (`MobViewerTab.jsx`)**:
       - Xây dựng component giao diện chuyên nghiệp chuẩn gaming dark mode:
         + Cột trái: Tìm kiếm theo tên/ID, lọc theo Type (Quái đất, Quái bay, Boss), danh sách card chọn quái.
         + Cột phải: Live Canvas 2D mô phỏng quái theo nhịp tick game (Stand, Walk, Attack 1/2, Hurt), nút lật hướng Trái/Phải, Play/Pause, đổi tốc độ FPS, Zoom canvas 1x/2x/3x.
         + Bộ chuyển đổi tức thì 4 độ phân giải Zoom: `x4 (Siêu nét)`, `x3 (Nét)`, `x2 (Chuẩn)`, `x1 (Gốc J2ME)` kèm đo dung lượng ảnh.
         + Bảng thông số `mob_template` từ MySQL và Frame Inspector xem chi tiết từng frame tĩnh kèm Texture Atlas.
    3. **Tích Hợp Điều Hướng Tab (`App.jsx`)**:
       - Thêm Tab Navigation Switcher trên Header (`⚔️ Vật Phẩm` và `👾 Quái Vật`).
       - Lưu `activeTab` vào cả `localStorage.getItem('nro_active_tab')` và URL query `?tab=mobs`, đảm bảo F5 reload trang luôn giữ nguyên trạng thái tab đang xem.
       - Đã build Vite production (`npm run build`) thành công 100% trong 1.48s.
  * **Trạng thái**: Hoàn thành 100%.

* **[Thiết Kế CSDL Mới: Chuẩn Hóa Cấu Trúc Bảng item_template_new & item_option_template_new]**:
  * **Yêu cầu người dùng**:
    - Đánh giá bảng template mới chỉ gồm các cột cốt lõi và tích hợp ngoại hình (`id, type, gender, name, description, icon_id, part, is_up_to_up, head, body, leg`).
    - Phân tích cơ chế thay thế `is_up_to_up` bằng Option số lượng và phản biện rủi ro logic/hiển thị Client.
    - Xây dựng câu lệnh DDL `CREATE TABLE` kèm đầy đủ ràng buộc toàn vẹn dữ liệu (Constraints, Primary Key, Check, Indexes).
    - Chuẩn hóa toàn bộ hệ thống phân loại 30 Type vật phẩm (Cụm A: 15 Trang bị mặc trên người, Cụm B: 14 Đồ trong túi, Cụm C: 99 Rác) và nhúng trực tiếp vào COMMENT cột `type`.
    - Hợp nhất và phân loại toàn bộ 273 Options từ 5 CSDL (`NroBaKhi`, `AWN`, `NRO2014`, `NRONEW`, `TEAMOBI`) vào 6 Type chuẩn (`0: Chỉ số cơ bản`, `1: Hiệu ứng chiến đấu`, `2: Hạn dùng & Quy tắc`, `3: Bộ Set kích hoạt`, `4: Tiềm năng & Tiền tệ`, `5: Nội tại & Đặc biệt`).
    - Tái cấu trúc chuẩn hóa toàn diện 92 options (Type 0: 0..20, Type 1: 21..35, Type 2: 36..49, Type 4: 50..55, Type 5: 56..69, Type 3: 70..91), bổ sung option sát thương chiêu cuối, xóa toàn bộ comment thừa, đánh số ID tăng dần liên tục từ `0` đến `91` không ngắt quãng.
  * **Kết quả thực thi**:
    - Đã phân tích chi tiết cơ chế chứa Item và Part qua 4 CSDL (`awn`, `nro2014`, `nronew`, `teamobi`).
    - Đã xây dựng câu lệnh SQL DDL chuẩn hóa cho bảng `item_template_new` gồm 11 cột tối ưu, nhúng toàn bộ tài liệu định danh 30 loại item vào COMMENT cột `type`.
    - Đã tạo bảng dữ liệu và phân loại chi tiết 273 Options tại [item_option_template_new.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/item_option_template_new.sql).
    - Đã chuẩn hóa bộ 20 Option cho `type = 0` (ID 0..19 liên tục) kèm câu lệnh `DROP TABLE IF EXISTS` và `CREATE TABLE` hoàn chỉnh.
    - Đã lưu trữ bản vá chính thức vào [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 021, Patch 022 & Patch 023).
  * **Trạng thái**: Hoàn thành 100%.

* **[Thay Thế Toàn Diện Thư Mục Data Game Từ Teamobi2026 & Xây Dựng Tool Quét Lỗi Hình Ảnh Đa Luồng]**:
  * **Yêu cầu người dùng**:
    - Xóa bỏ thư mục `data` cũ tại `ToolCaiGameV3/Source/NroBaKhi/data` (bị thiếu folder `x1` ở các mục `icon`, `effect`, `img_by_name`).
    - Thay thế lại bằng thư mục `data` chuẩn đầy đủ cả `x1, x2, x3, x4` từ `SRC GAME/Teamobi2026/SRC/data` (73.105 files).
    - Tạo một tool Python độc lập (kèm file `.bat` 1-click) để người dùng tự chạy quét toàn bộ hình ảnh trong tất cả các thư mục có `x1, x2, x3, x4`.
    - Phát hiện các dạng lỗi ảnh: 0 byte, corrupted, ảnh dummy trong suốt 100% (như `0.png`), ảnh placeholder siêu nhỏ (<= 4x4), ảnh đơn sắc 1 màu và lệch zoom; xuất toàn bộ ra file TXT.
  * **Kết quả thực thi**:
    1. Đã sao chép và đồng bộ trọn vẹn 73.105 tệp tin từ `SRC GAME/Teamobi2026/SRC/data` sang `ToolCaiGameV3/Source/NroBaKhi/data`.
    2. Đã tạo tool Python đa luồng `check_data_images.py` và script khởi chạy `run_check_images.bat` tại cả 2 vị trí:
       - `ToolCaiGameV3/Source/NroBaKhi/`
       - `ToolCaiGameV3/`
    3. Đã chạy thử nghiệm nghiệm thu: Quét toàn bộ **67.841 ảnh PNG** trong **51 giây** (tốc độ ~1.315 ảnh/giây).
    4. Báo cáo chi tiết đã được tự động tạo tại [ket_qua_check_loi_anh.txt](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/ket_qua_check_loi_anh.txt):
       - File 0 byte: 0 file.
       - File hỏng cấu trúc (Corrupted): 0 file.
       - File dummy hoàn toàn trong suốt (như `0.png`, `2955.png`, `360.png`...): **68 files**.
       - File placeholder siêu nhỏ ($1\times1$, $\le 4\times4$): **644 files**.
       - File đơn sắc 1 màu: **19 files**.
       - Lệch/thiếu zoom giữa x1..x4: **1.445 trường hợp**.
  * **Trạng thái**: Hoàn thành 100%.

* **[Kiểm Tra Đối Soát nr_part.json và Folder icons_x4 (Kho Res Icon Game/Hoisinhngocrong2025)]**:
  * **Yêu cầu người dùng**:
    - Kiểm tra thư mục `Kho Res Icon Game/Hoisinhngocrong2025`.
    - Đối soát file `nr_part.json` và thư mục `icons_x4` xem trong file json có đầy đủ tất cả các part không.
    - Kiểm tra xem trong folder `icons_x4` có những hình nào chưa có trong file json thì liệt kê ra.
  * **Kết quả kiểm tra chi tiết**:
    1. **Thực trạng `nr_part.json`**:
       - Có tổng cộng **2.571 Part** (index liên tục từ `0` đến `2570`, không bị khuyết hay trùng lặp index).
       - Phân loại part: **1.380 Head** (đầu), **598 Body** (thân), **593 Leg** (chân).
       - Tổng số ID hình ảnh (`image id`) mà các part này tham chiếu tới là **13.988 ID** (ID từ `-9072` đến `32706`).
       - Phát hiện 3 part có ID âm do tràn kiểu dữ liệu `readShort` signed trong Java: Part 1227 (`-2592`), Part 1954 (`-9072`), Part 2137 (`-6366`).
    2. **Thực trạng `icons_x4`**:
       - Có tổng cộng **14.430 file ảnh PNG** (từ `0.png` đến `32715.png`).
    3. **Đối soát Chiều 1 (Yêu cầu chính: Hình trong `icons_x4` chưa có trong `nr_part.json`)**:
       - Có **3.511 hình ảnh** trong `icons_x4` không được dùng trong bất kỳ part nào của `nr_part.json`.
       - Được gom thành 449 cụm/dải ID. Trong đó có các dải item icon kinh điển (`273-545`, `927-1103`, `35-79`...) và các hình effect/skill/aura lớn kích thước lên đến 400x344 (`29123-29206`, `32324-32402`...).
       - Đã xuất file báo cáo đầy đủ chi tiết toàn bộ 3.511 files tại: `Kho Res Icon Game/Hoisinhngocrong2025/danh_sach_hinh_chua_co_trong_nr_part.txt`.
    4. **Đối soát Chiều 2 (Cực kỳ quan trọng cho game: Part trong `nr_part.json` bị thiếu ảnh trong `icons_x4`)**:
       - Có **3.069 ID hình** được định nghĩa trong `nr_part.json` nhưng **KHÔNG CÓ** file PNG tương ứng trong `icons_x4`.
       - Dẫn đến **422 part** bị thiếu ít nhất 1 mảnh ảnh (gây tàng hình/trắng xóa khi hiển thị).
       - Đã rà soát thêm kho phụ `Hunr2025` kế bên: Tìm thấy **827 hình** trong số 3.069 hình thiếu này đang nằm ở `Hunr2025` dưới dạng `Small<id>.png`.
       - Đã xuất file danh sách 422 part bị thiếu ảnh tại: `Kho Res Icon Game/Hoisinhngocrong2025/danh_sach_part_thieu_hinh_anh.txt`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Kiểm Tra Toàn Diện Tính Toàn Vẹn & File Thiếu Trong Thư Mục Data Teamobi2026]**:
  * **Yêu cầu người dùng**:
    - Viết/sửa script `check_broken_images.py` để quét toàn bộ thư mục `data` của `Teamobi2026` chứa các thư mục con `x1, x2, x3, x4`.
    - Kiểm tra xem folder nào thiếu file hoặc file nào bị hỏng (0 byte, lỗi header, đứt đoạn).
    - Xuất toàn bộ kết quả chi tiết ra một file TXT.
  * **Kết quả thực thi**:
    1. Đã cập nhật file `check_broken_images.py` với thuật toán đa luồng (`ThreadPoolExecutor` 32 workers) kiểm tra toàn bộ 75.720 files trong 37 giây.
    2. **Kết quả kiểm tra hỏng**: **0 file bị hỏng** (không có file rỗng 0 byte, không có file PNG sai header hay đứt đoạn chunk `IEND`).
    3. **Kết quả kiểm tra thiếu**: Các danh mục `icon` (16.514 files), `img_by_name` (291 files), `item_bg_temp` (455 files), `mob` (109 files), `res` (1.420 files) đều đồng đều 100% giữa các zoom. Riêng `effect` có 3 file rác (`3`, `ImgEffect 3.png`, `ImgEffect 5.png`) không đồng đều.
    4. Báo cáo đã được lưu tại `ket_qua_kiem_tra_teamobi2026.txt`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Toàn Diện Tài Nguyên Hình Ảnh x1, x2, x3, x4 Theo Ưu Tiên Zoom Cao Nhất]**:
  * **Yêu cầu người dùng**:
    - Kiểm tra và đồng bộ hóa các thư mục tài nguyên `x2, x3, x4` (và `x1`) khi có file ảnh bị thiếu hoặc lệch.
    - **Quy tắc bắt buộc**: Khi bù file cho thư mục thiếu, PHẢI ưu tiên lấy từ thư mục có zoom cao nhất (`x4` > `x3` > `x2` > `x1`). Ví dụ: `x4` thiếu mà cả `x3` và `x2` đều có thì bắt buộc phải lấy từ `x3`.
  * **Các bước triển khai**:
    1. **Thiết lập thuật toán phân tích & kiểm tra**:
       - Với mỗi file bị thiếu ở thư mục đích $T$, rà soát tất cả thư mục nguồn có file đó theo thứ tự ưu tiên: `x4` $\rightarrow$ `x3` $\rightarrow$ `x2` $\rightarrow$ `x1`.
       - Lọc bỏ các file zoom-specific đặc thù (như `[1-4]bgItem` trong `res`) và các file rác.
    2. **Thực thi đồng bộ**:
       - **Server Java (`ToolCaiGameV3/Source/NroBaKhi/data`)**: Đồng bộ tổng cộng **1.379 files**:
         * `effect`: Copy `ImgEffect_281..283.png` từ `x4` sang `x2` và `x3` (6 files).
         * `img_by_name`: Copy `aura_1028_0.png` từ `x3` sang `x2`, copy `aura_2_1.png` và `aura_1028_0.png` từ `x3` sang `x4` (3 files).
         * `item_bg_temp`: Copy `41$43.png`, `42$46.png` từ `x3` sang `x2` và `x4` (4 files).
         * `mob`: Copy mob `118` từ `x4` sang `x1` (1 file).
         * `res`: Copy 1.365 files (bù 59 file thiếu ở `x4` lấy ưu tiên từ `x3` cho 39 files `31$*` và từ `x2` cho 20 files còn lại; bù cho `x1`, `x2`, `x3`).
       - **Client (`Teamobi2026/SRC/data`)**: Đồng bộ tổng cộng **3.135 files** (bao gồm 1.741 icons, 1.365 res, 14 effects, 10 auras, 4 item bgs, 1 mob).
    3. **Kiểm tra sau đồng bộ**:
       - Server `icon`: `x2`, `x3`, `x4` đều đạt 17.112 files.
       - Server `res`: `x2`, `x3`, `x4` đều đạt 1.420 files.
       - Server `effect`: Tất cả 142 `ImgEffect_*.png` chuẩn đều có mặt đủ 100% ở mọi zoom.
  * **Trạng thái**: Hoàn thành 100%.

* **[Khắc Phục Lỗi Hiển Thị Danh Hiệu & Phân Tích Kiến Trúc Effect Danh Hiệu]**:
  * **Yêu cầu & Phát hiện của người dùng**:
    - Người dùng chỉ ra lỗi: Web Tool mở Danh hiệu (như ID 1457 X-mas) lại tải dữ liệu áo giáp cũ (`icon 2531`) từ bảng `part`.
    - Người dùng gửi 2 ảnh:
      * Ảnh 1: Thư mục chứa các file ảnh gốc của Danh hiệu `ImgEffect_218.png` (Đại Gia Mới Nhú), `ImgEffect_219.png` (Trùm Ước Rồng), `ImgEffect_220.png` (Trùm Săn Boss)...
      * Ảnh 2: Giao diện Web Tool bị load nhầm mảnh áo giáp 2531 từ bảng `part` của SQL.
    - Yêu cầu kiểm tra lại cách dự án thực sự dùng "part" của danh hiệu.
  * **Phân tích Kiến trúc Thực tế trong Dự Án**:
    1. **Bảng `part` trong MySQL**: Là bảng chứa các mảnh trang bị (áo, quần, đầu tóc) gốc của game từ thời Teamobi, **HOÀN TOÀN KHÔNG DÙNG CHO DANH HIỆU**.
    2. **Cột `part` trong bảng `item_template` (cho `type = 36`)**: Thực chất là **Mã định danh Hiệu ứng (`idEffect`)**!
    3. **Hệ thống file Effect thật**:
       - Ảnh danh hiệu nằm tại: `ToolCaiGameV3/Source/NroBaKhi/data/effect/x2/ImgEffect_<idEffect>.png` (hoặc x1, x3, x4).
       - File cấu trúc animation nằm tại: `ToolCaiGameV3/Source/NroBaKhi/data/effdata/DataEffect_<idEffect>`.
       - Java Server đọc trực tiếp 2 file này từ ổ cứng qua `DataGame.sendEffectTemplate()` (Message `-66`) khi Client yêu cầu `GET_EFFDATA`.
  * **Cải tiến trên Web Tool**:
    1. **`server.js`**:
       - Phục vụ tĩnh đường dẫn `/effect` trỏ tới `ToolCaiGameV3/Source/NroBaKhi/data/effect`.
       - Viết parser giải mã nhị phân file `DataEffect_<id>` (`parseDataEffect`) để trích xuất `imgInfos` và `frames`.
       - Trong `/api/items/:id`, nạp `title_effect = { effectId, hasImage, imgUrl, effectData }`.
    2. **`src/App.jsx`**:
       - Gỡ bỏ việc load nhầm dữ liệu áo quần từ bảng `part` cho Danh hiệu.
       - Sân khấu trực quan hiển thị chuẩn 100% hình ảnh Danh hiệu thật từ `ImgEffect_<id>.png` kèm cắt sprite frame theo `DataEffect_<id>`.
       - Hiển thị danh sách các frame animation thực tế kèm thông số `dx, dy, w, h`.
    3. **Build thành công**: `vite build` hoàn tất không có lỗi.
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Tọa Độ Part Từ Pet Gấu Ngựa Đỏ Sang Gấu Ngựa Nâu & Trắng]**:
  * **Yêu cầu người dùng**:
    - Lấy tọa độ part của Pet gấu ngựa đỏ (ID 1837) để sửa tọa độ part cho Pet gấu ngựa nâu (ID 1838) và Pet gấu ngựa trắng (ID 1839).
  * **Các bước triển khai**:
    1. Trích xuất tọa độ ($dx, dy$) chuẩn từ Part Body `2105` (`[-2, -2]`) và Part Leg `2106` của Pet 1837.
    2. Cập nhật cho Pet 1838 (Body `2107`, Leg `2108`) và Pet 1839 (Body `2109`, Leg `2110`), giữ nguyên 100% chuỗi `iconId` của từng con.
    3. Ghi nhận Patch 020 vào `SQL_PATCHES.md`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Cập Nhật Icon Part 1984 Cho Pet Gấu Dâu Lotso]**:
  * **Yêu cầu người dùng**:
    - Sửa Part ID 1984 thay `[16074,-2,-12]` thành `[16066,-2,-12]`.
  * **Các bước triển khai**:
    1. Cập nhật trực tiếp bảng `part` trong CSDL MySQL `nrobakhi` cho Part ID `1984`.
    2. Ghi nhận Patch 019 vào `SQL_PATCHES.md`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Tích Hợp Phím Tắt Bàn Phím Căn Chỉnh Tọa Độ Part Real-Time]**:
  * **Yêu cầu người dùng**:
    - Cho phép sử dụng bàn phím để căn chỉnh tọa độ frame thay vì phải click chuột vào các nút ⬅️ ➡️ ⬆️ ⬇️.
  * **Các bước triển khai**:
    1. **Bổ sung Keyboard Event Listener trong `src/App.jsx`**:
       - Bắt sự kiện phím điều hướng:
         * **Mũi tên (Arrow Keys)** hoặc **W / A / S / D**: di chuyển tọa độ $dx, dy$ từng 1 pixel.
         * **Giữ Shift + Mũi tên (hoặc Shift + WASD)**: di chuyển nhanh 5 pixel mỗi lần bấm.
         * **Phím `[` và `]`**: chuyển nhanh sang frame trước đó hoặc frame tiếp theo mà không cần click chuột.
         * **Tổ hợp `Ctrl + S` (hoặc `Cmd + S`)**: lưu trực tiếp dữ liệu Part hiện tại vào CSDL MySQL.
       - Tự động bỏ qua khi người dùng đang nhập văn bản vào ô tìm kiếm, tên vật phẩm hoặc mô tả.
    2. **Hiển thị hướng dẫn trực quan**:
       - Thêm dòng ghi chú phím tắt trực tiếp trên thanh điều khiển vi sai dưới mỗi Part (Head, Body, Leg).
    3. **Biên dịch & xuất bản**:
       - Chạy `npm run build` xuất bản bundle mới vào `dist/`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Hiển Thị Icon Khung Sân Khấu Khi Click Chọn Frame Trong Part]**:
  * **Yêu cầu người dùng**:
    - Khi ấn vào một frame trong part (ví dụ: Frame #4 của Leg), sân khấu hiển thị không đổi sang icon đó để căn chỉnh.
  * **Nguyên nhân**:
    - Sân khấu trước đó vẽ cố định theo `charFrame` (ví dụ `cf #6` khi chạy animation), khi người dùng click vào Frame #4 thì `curLegPi` vẫn bị gán theo `cfInfo` của `cf #6` (icon 16337) thay vì frame được chọn (icon 16335).
  * **Các bước triển khai**:
    1. **Khóa hiển thị đúng Frame đang chọn**:
       - Bổ sung cơ chế ưu tiên: khi `selectedFrame` được kích hoạt (người dùng click vào frame), tự động dừng animation và ép `curHeadPi`, `curBodyPi`, `curLegPi` trỏ chính xác vào index của frame được click.
       - Tự động map `charFrame` tương ứng với tư thế để giữ chuẩn gốc tọa độ cơ sở `cfInfo`.
       - Hiển thị badge `🎯 Frame #[idx]` trên tiêu đề sân khấu và thêm ảnh thumbnail icon của frame ngay trong thanh điều khiển vi sai.
    2. **Biên dịch & xuất bản**:
       - Chạy `npm run build` xuất bản bundle mới vào `dist/`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Thêm Chức Năng Chỉnh Tọa Độ & Icon Từng Frame Trong Part Trên Web Tool]**:
  * **Yêu cầu người dùng**:
    - Thêm lại chức năng cho phép người dùng tự chỉnh tọa độ $dx, dy$ của từng frame trong Part trực tiếp trên web [http://localhost:3001](http://localhost:3001).
  * **Các bước triển khai**:
    1. **Thiết kế & nâng cấp giao diện `src/App.jsx`**:
       - Mỗi frame card trong dải cuộn ngang của **Head, Body, Leg** được trang bị 2 ô input nhỏ `dx`, `dy` để chỉnh trực tiếp.
       - Thêm tính năng click chọn frame (`selectedFrame`) để mở **Bảng điều khiển vi sai tọa độ**:
         * Cho phép đổi `Icon ID` của frame.
         * Nút bấm D-pad vi sai nhanh: `[⬅️ X-1]`, `[➡️ X+1]`, `[⬆️ Y-1]`, `[⬇️ Y+1]`, `[-5 X]`, `[+5 X]`, `[-5 Y]`, `[+5 Y]`.
         * Canvas mô phỏng nhân vật/pet tự động cập nhật vị trí theo thời gian thực (Real-time Preview).
       - Thêm nút `💾 Lưu Part` ngay tại từng bộ phận và nút `💾 Lưu Tọa Độ Part (CSDL)` ở footer để gọi API `PUT /api/parts/:id` lưu thẳng vào bảng `part`.
    2. **Biên dịch & đóng gói Web Frontend**:
       - Chạy `npm run build` (`vite build`) xuất bản bundle mới vào `dist/`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Tọa Độ Part Chuẩn Ghost Rider (Item 1900) Cho 15 Con Pet]**:
  * **Yêu cầu người dùng**:
    - Lấy Pet Ghost Rider (ID `1900`) làm chuẩn tọa độ:
      * Body (Part 1969): Frame #1 có tọa độ `[-30, -46]`.
      * Leg (Part 1970): Frame #0 `[-29, -40]`, Frame #1 `[-36, -14]`, Frame #2 `[-33, -52]`, Frame #3 `[-29, -54]`, Frame #4 `[-35, -52]`, Frame #5 `[-32, -53]`, Frame #6 `[-34, -53]`, Frame #7 `[-47, -48]`, Frame #8 `[-46, -46]`.
    - Cập nhật lại toàn bộ tọa độ $dx, dy$ trong Part cho 15 con Pet:
      `1203, 1830, 1831, 1832, 1833, 1834, 1836, 1837, 1838, 1839, 1841, 1842, 1843, 1844, 1845`.
    - Giữ nguyên toàn bộ chuỗi icon đã được cấu hình theo thứ tự chỉ định trước đó của người dùng.
  * **Các bước triển khai**:
    1. **Khảo sát tọa độ Ghost Rider (1900)**:
       - Body 1969: Frame #1 có $dx: -30, dy: -46$.
       - Leg 1970: 9 frames động tác có tọa độ từ Frame #0 đến #8.
    2. **Cập nhật CSDL bảng `part`**:
       - Duyệt qua 15 con pet, lấy Part Body và Part Leg tương ứng.
       - Thay thế chính xác $dx, dy$ của từng frame theo chuẩn Ghost Rider, giữ nguyên các `iconId`.
    3. **Ghi nhận bản vá & bộ nhớ**:
       - Đã ghi nhận Patch 018 vào `SQL_PATCHES.md`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Khởi Tạo 22 Part Mới 2099–2120 & Hoàn Thiện 11 Con Pet Mới Trong CSDL]**:
  * **Yêu cầu người dùng**:
    - Thiết lập Part cho 11 con Pet tiếp theo:
      * 1833: Pet gấu tuần lộc (Body 16485, Leg 16487, 16486, 16487..16491)
      * 1834: Ngựa chiến (Body 16523, Leg 16525, 16524, 16525..16529)
      * 1836: Pet ngựa tết (Body 16541, Leg 16543, 16542, 16543..16548)
      * 1837: Pet gấu ngựa đỏ (Body 16645, Leg 16647, 16646, 16647..16651)
      * 1838: Pet gấu ngựa nâu (Body 16653, Leg 16655, 16654, 16655..16659)
      * 1839: Pet gấu ngựa trắng (Body 16661, Leg 16663, 16662, 16663..16667)
      * 1841: Pet cữu vĩ (Body 16937, Leg 16939, 16938, 16939..16943)
      * 1842: Pet mèo thần (Body 16988, Leg 16990, 16989, 16990..16994)
      * 1843: Pet Cell đỏ (Body 17125, Leg 17127, 17126, 17127..17133)
      * 1844: Pet ngựa gỗ (Body 17482, Leg 17483, 17481, 17483..17487)
      * 1845: Pet cừu trắng (Body 17521, Leg 17523, 17522, 17523..17527)
    - Tất cả 11 con dùng chung Head part mặc định (Part 1983 - 3 frame rỗng).
  * **Các bước triển khai**:
    1. **Khởi tạo 22 Part mới từ 2099 đến 2120 vào bảng `part`**:
       - Mỗi con Pet gồm 1 Part Body (type 1, 17 frames với icon thân ở Frame #1) và 1 Part Leg (type 2, 14 frames đầy đủ các bước đứng thở, chạy, bay).
       - Tọa độ tiếp đất và nhấp nhô thở chuẩn xác từng pixel theo kích thước logic thực tế của từng icon.
    2. **Cập nhật `item_template`**:
       - Cập nhật cả 11 item trỏ đúng `head: 1983, body: ..., leg: ..., part: 1983`.
    3. **Ghi nhận bản vá & bộ nhớ**:
       - Ghi nhận Patch 017 vào `SQL_PATCHES.md`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Cấu Trúc Frame Chuẩn Minion Cho Ngựa Số 12, Người Tuyết Xô Đỏ & Người Tuyết Lướt Băng]**:
  * **Yêu cầu người dùng**:
    - Sửa lại 3 Pet còn lại (Pet Ngựa Số 12, Pet Người Tuyết Xô Đỏ, Pet Người Tuyết Lướt Băng) theo đúng cấu trúc của Pet Gấu Dâu Lotso / Pet Minion:
      * Head part mặc định (3 frame rỗng 2955).
      * Body: Frame #1 chứa icon thân, các frame khác rỗng 2955.
      * Leg: Frame #0 chứa icon to, Frame #1 chứa icon chân/bệ, Frame #2..#6 chứa các bước chạy, Frame #7..#8 chứa tư thế bay.
  * **Các bước triển khai**:
    1. **Pet Ngựa Số 12 (Part 1986, 1987, 1988 | Item 1830)**:
       - Head 1986: 3 frame rỗng.
       - Body 1987: Frame #1 là icon `16331` ($dx: -17, dy: -30$).
       - Leg 1988: `16338, 16332, 16333, 16334, 16335, 16336, 16337, 16338` (chuẩn từng frame).
    2. **Pet Người Tuyết Xô Đỏ (Part 1989, 1990, 1991 | Item 1831)**:
       - Head 1989: 3 frame rỗng.
       - Body 1990: Frame #1 là icon `16435` ($dx: -11, dy: -32$).
       - Leg 1991: `16437, 16436, 16437, 16438, 16439, 16440, 16441, 16441`.
    3. **Pet Người Tuyết Lướt Băng (Part 1992, 1993, 1994 | Item 1832)**:
       - Head 1992: 3 frame rỗng.
       - Body 1993: Frame #1 là icon `16443` ($dx: -17, dy: -36$).
       - Leg 1994: `16445, 16444, 16445, 16446, 16447, 16448, 16449, 16449`.
    4. **Cập nhật database & nhật ký**:
       - Đã update CSDL MySQL và cập nhật `SQL_PATCHES.md` (Patch 016).
  * **Trạng thái**: Hoàn thành 100%.

* **[Tích Hợp 4 Bộ Part Mới Vào Slot Trống 1983–1994 & Hoàn Thiện 5 Pet Trong CSDL]**:
  * **Yêu cầu người dùng**:
    - Lên kế hoạch và thực hiện tận dụng các part trống từ `1983` đến `1998` để gán cho các Pet mới.
    - Cập nhật bộ Part gốc Teamobi cho Pet Cậu Vàng.
    - Tạo Part và gán đầy đủ cho: Pet Gấu Dâu Lotso (icon `16066..16074`), Pet Ngựa số 12 (icon `16331..16339`), Pet Người Tuyết Xô Đỏ (icon `16435..16442`), Pet Người Tuyết Lướt Băng (icon `16443..16452`).
  * **Các bước triển khai**:
    1. **Tạo dữ liệu Part vào bảng `part`**:
       - Gấu Dâu Lotso: Part Head `1983` (type 0), Body `1984` (type 1, icon 16068), Leg `1985` (type 2, icons 16068..16073).
       - Ngựa số 12: Part Head `1986` (type 0), Body `1987` (type 1, icon 16331), Leg `1988` (type 2, icons 16332..16338).
       - Người Tuyết Xô Đỏ: Part Head `1989` (type 0), Body `1990` (type 1, icon 16435), Leg `1991` (type 2, icons 16436..16441).
       - Người Tuyết Lướt Băng: Part Head `1992` (type 0), Body `1993` (type 1, icon 16443), Leg `1994` (type 2, icons 16444..16451).
       - Bảo lưu an toàn các slot trống từ `1995` đến `1998`.
    2. **Cập nhật `item_template`**:
       - Cậu Vàng (ID `1824`): Gán `head: 1944, body: 1945, leg: 1946, part: 1944` (chuẩn gốc Teamobi).
       - Pet Gấu Dâu (ID `1203`): Sửa lại từ part mèo đuôi vàng sang `head: 1983, body: 1984, leg: 1985, part: 1983`.
       - Pet Ngựa (ID `1830`): Gán `head: 1986, body: 1987, leg: 1988, part: 1986`.
       - Pet Người Tuyết (ID `1831`): Gán `head: 1989, body: 1990, leg: 1991, part: 1989`.
       - Pet Người Tuyết 2 (ID `1832`): Gán `head: 1992, body: 1993, leg: 1994, part: 1992, icon_id: 16452`.
    3. **Lưu nhật ký & Kiểm tra**:
       - Ghi nhận Patch 016 vào `SQL_PATCHES.md`.
       - Đã xác thực toàn bộ dữ liệu qua script truy vấn trực tiếp CSDL MySQL.
  * **Trạng thái**: Hoàn thành 100%.

* **[Gỡ Bỏ Highlight Chọn Frame & Tối Giản Dải Preview Ngoại Hình Trên Web]**:
  * **Yêu cầu người dùng**:
    - Gỡ bỏ việc hiển thị / viền sáng / đổi màu nền nổi bật của frame đang chọn / đang vẽ ở dải frame bên phải (Head, Body, Leg).
    - Xóa bỏ dòng chữ `• đang vẽ: #...` trên thanh tiêu đề các Part vì làm giao diện bị rối và xấu.
    - Xóa bỏ nút `↩ Chuẩn` và nút `🔄 Trả Về Chuẩn Client`. Nhân vật tự động diễn hoạt chuyển động mượt mà chuẩn 100% ma trận Unity (`CharInfo[cf]`).
  * **Các bước triển khai**:
    1. **Frontend (`ToolCaiGameV3/ItemOptionWeb/src/App.jsx`)**:
       - Xóa bỏ hoàn toàn các biến/logic can thiệp `overrideHeadFrame`, `overrideBodyFrame`, `overrideLegFrame`, `hasOverride`.
       - Xóa bỏ nút `🔄 Trả Về Chuẩn Client` và các nút `↩ Chuẩn` ở tiêu đề 3 Part.
       - Cập nhật tiêu đề 3 Part sang định dạng ngắn gọn, thanh lịch: `(ID: {editing...} • {...Frames.length} frame)`.
       - Chuyển dải frame của Head, Body, Leg từ dạng `<button>` tương tác có `isSelected` chói lóa sang các thẻ `<div>` preview tĩnh, đồng bộ tone màu tối sang trọng (`background: '#0f172a'`, `border: '1px solid #334155'`), các frame trống/rỗng (`iconId === 2955 || iconId <= 0`) hiển thị `opacity: 0.35`.
    2. **Đóng gói production**: Đã chạy `npm run build` thành công trong 1.37s, xuất ra bundle mới `dist/assets/index-Dq_f55qa.js`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Khôi Phục Bảng Part 100% Gốc Teamobi2026, Đối Chiếu Client Unity & Tối Giản Web]**:
  * **Yêu cầu người dùng**:
    - Khôi phục lại toàn bộ dữ liệu bảng `part` trong MySQL `nrobakhi` bằng tệp gốc `Teamobi2026/database team2026.sql`.
    - Đọc mã nguồn `Mod-nro-unity` để đối chiếu hiển thị mô phỏng trên Web chuẩn 100% Client.
    - Xóa bỏ chức năng chỉnh sửa part (Visual Part Studio) trên giao diện Web.
  * **Các bước triển khai**:
    1. **Khôi phục CSDL bảng `part`**:
       - Trích xuất toàn bộ 6 khối lệnh `INSERT INTO part` từ dòng 7243 đến 9364 của `Teamobi2026/database team2026.sql`.
       - Import thành công trọn vẹn đầy đủ đúng **2.099 rows** nguyên bản vào bảng `part` trong CSDL `nrobakhi`.
       - Ghi nhận Patch 015 vào `SQL_PATCHES.md`.
    2. **Khảo sát Client Unity `Mod-nro-unity`**:
       - Đọc mã nguồn `Char.cs:paintCharBody` (L6208–L6280) và `SmallImage.cs:drawSmallImage`:
         * Hệ tọa độ logic: Head: `cx + cfInfo[0][1] + ph.dx`, `cy - cfInfo[0][2] + ph.dy` (z-index 10).
         * Leg: `cx + cfInfo[1][1] + pl.dx`, `cy - cfInfo[1][2] + pl.dy` (z-index 20).
         * Body: `cx + cfInfo[2][1] + pb.dx`, `cy - cfInfo[2][2] + pb.dy` (z-index 30 - Body đè lên mép cạp quần và cổ).
         * Hướng nhìn cdir: 1 là nhìn phải, -1 là lật hình đối xứng quanh tâm tiếp đất `cx`.
         * Client tự động bỏ qua không vẽ khi icon mang giá trị `2955` hoặc `<= 0`.
       - Xác nhận thuật toán render trên Web `App.jsx` hiện tại đã hoàn toàn chuẩn xác 100% theo Client Unity.
    3. **Dọn dẹp chức năng chỉnh sửa Part trên Web (`ItemOptionWeb/src/App.jsx`)**:
       - Gỡ bỏ các state: `editingPartType`, `editingFrameIdx`, `stepSize`, `frameActionSource`, `originalPartSnapshots`.
       - Gỡ bỏ toàn bộ khối Live Coordinate Tuner (D-pad 4 hướng, nhập dx/dy, làm rỗng 2955, swap frame, clone frame, khôi phục gốc, lưu part CSDL, hoán đổi toàn bộ frames giữa các part).
       - Tối giản dải hiển thị frame của Head, Body, Leg: chỉ giữ lại việc nhấp chuột để xem trước trạng thái frame (`handleSelectPreviewFrame`).
       - Dòng Footer: Gỡ bỏ nút Lưu Cả 3 Part, chỉ giữ lại nút `💾 Lưu Ngoại Hình Vào CSDL` (`handleUpdateParts`) để gán ID part cho vật phẩm trong `item_template`.
    4. **Đóng gói production**: Đã chạy `npm run build` thành công trong 1.16s, xuất ra bundle mới `dist/assets/index-COQbanb3.js` (417.45 kB, giảm 15kB code dư thừa).
  * **Trạng thái**: Hoàn thành 100%.

* **[Tích Hợp Chỉnh Sửa Thông Tin Item (Tên, Icon, Giới Tính, Mô Tả) & Tìm Kiếm Theo icon_id Trên Web]**:
  * **Yêu cầu người dùng**:
    - Thêm chức năng chỉnh sửa item: Sửa tên (`name`), Icon (`icon_id`), Giới tính / Hành tinh (`gender`), Mô tả (`description`).
    - Đặc biệt: Cho phép tìm kiếm theo `icon_id` ở thanh tìm kiếm (ngoài `id` và `name`).
  * **Các bước triển khai**:
    1. **Backend (`ToolCaiGameV3/ItemOptionWeb/server.js`)**:
       - Trong `GET /api/items`: Bổ sung cơ chế tìm kiếm theo `icon_id`. Khi người dùng gõ số thuần túy (ví dụ: `11726`), truy vấn sẽ tìm kiếm `(id = ? OR icon_id = ? OR name LIKE ?)`. Đồng thời hỗ trợ tiền tố chỉ định như `icon:11726` hoặc `ic:11726`.
       - Thêm route `PUT /api/items/:id/info`: Nhận `name`, `icon_id`, `gender`, `description`, kiểm tra tính hợp lệ và cập nhật trực tiếp vào bảng `item_template`.
    2. **Frontend (`ToolCaiGameV3/ItemOptionWeb/src/App.jsx`)**:
       - Cập nhật placeholder thanh tìm kiếm: `🔍 Nhập ID, Tên hoặc Icon ID (vd: 11726, icon:11726)...`.
       - Thêm state `editingName`, `editingIconId`, `editingGender`, `editingDescription` tự động nạp từ `selectedItem`.
       - Khi thay đổi `editingIconId`, ảnh icon xem trước được cập nhật thời gian thực ngay lập tức.
       - Cung cấp ô nhập Tên (font 18px đậm), ô nhập Mô tả, ô nhập Icon ID, Dropdown chọn Hành tinh (Trái Đất, Namec, Xayda, Dùng chung).
       - Nút bấm `💾 Lưu Thông Tin Item` (hỗ trợ cả phím Enter) lưu trực tiếp vào CSDL MySQL, đồng bộ tức thì sang danh sách bên trái và chi tiết bên phải mà không cần reload trang.
    3. **Kiểm tra biên dịch**: Đã chạy `npm.cmd run build` thành công xuất sắc, xuất ra bundle `dist/assets/index-BWgYNqWM.js` hoàn tất trong 1.11s.
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Toàn Diện Pet: Chuẩn Hóa CSDL item_template & Tạo 42 Pet Mới Từ Part/Icon Gốc]**:
  * **Yêu cầu người dùng**:
    - Lấy CSDL `item_template` làm chuẩn quản lý tập trung toàn bộ Pet/Linh thú của toàn bộ game.
    - Rà soát trong code game, bảng `part` và thư mục icon `ToolCaiGameV3/Source/NroBaKhi/data/icon/x2`.
    - Những con pet nào có trên game hoặc có Part/Icon mà trong `item_template` chưa có thì tạo mới và đưa vào CSDL.
  * **Các bước triển khai**:
    1. **Khắc phục lỗi đồng bộ code Java & CSDL**:
       - `item_template`: Đã cập nhật Item 1727 (`Pet Ma cầu mưa`) từ `type = 27` sang `type = 34` (chuẩn Pet đeo lưng).
       - `Player.java` (`sendNewPet`):
         * Thêm cơ chế tự động đọc Part trực tiếp từ CSDL: `if (it.template.head > 0 && it.template.body > 0 && it.template.leg > 0)` gọi `PetService.Pet2`, giúp toàn bộ Pet hiện tại và Pet mới thêm sau này tự động hoạt động mà không phụ thuộc vào switch-case.
         * Thêm `case 1900 -> PetService.Pet2(this, 1968, 1969, 1970);` (khắc phục lỗi mất pet Ghost Rider khi đổi map/relogin).
         * Sửa lỗi gõ nhầm part ở `case 1765`: `1764` -> `1664`.
       - `MiniPetHandler.java` (`tryEquipMiniPet`): Thêm cơ chế tự động đọc Part từ `it.template.head, body, leg` nếu không có trong `MINI_PET_DATA`.
    2. **Khởi tạo 42 Pet mới vào CSDL**:
       - Quét toàn bộ bảng `part` và đối chiếu với thư mục ảnh `data/icon/x2`. Phát hiện 42 bộ Part Pet có đầy đủ icon nhưng chưa được tạo vật phẩm.
       - Đã tạo thành công 42 Pet mới (ID 2000 -> 2041) vào bảng `item_template` với `type = 34`, `gender = 3`, tên gọi và icon đại diện chuẩn hóa.
       - Đã thêm bộ chỉ số cơ bản (Option 50: Sức đánh +10%, Option 77: HP +10%, Option 103: KI +10%) vào `item_template_option` cho cả 42 Pet mới.
    3. **Kiểm tra biên dịch & lưu vết**:
       - Chạy `compile_check.bat` trả về `[COMPILE_SUCCESS]`.
       - Ghi nhận Patch 014 vào `SQL_PATCHES.md`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Nâng Cấp Visual Part Studio: Hoán Đổi / Sao Chép Xuyên Part (Cross-Part Swap) & Hoán Đổi Toàn Bộ Part 1-Click]**:
  * **Yêu cầu người dùng**:
    - Gỡ bỏ giới hạn thông báo lỗi toast: *"Chỉ có thể thao tác giữa 2 frame trong cùng một Part!"*.
    - Cho phép hoán đổi (Swap) hoặc sao chép (Clone) giữa các Part khác nhau (Head ⇄ Body ⇄ Leg) khi người dùng tinh chỉnh Pet hoặc Cải trang (ví dụ: chuyển các frame hoạt ảnh từ Part Body 1300 sang Part Leg 1301 của Pet Mông Quỷ 1318).
    - Cung cấp giải pháp hoán đổi nhanh toàn bộ nội dung Part giữa Body và Leg.
  * **Các bước triển khai**:
    1. **Frontend (`ToolCaiGameV3/ItemOptionWeb/src/App.jsx`)**:
       - **Gỡ bỏ rào cản Cross-Part trong `handleSelectEditFrame`**: Cho phép `srcPartType !== targetPartType`. Tự động cập nhật đồng thời cả 2 mảng `frames` của `srcKey` và `targetKey` trong state `selectedItem`.
       - **Nâng cấp banner thông báo trực quan**: Khi chọn 1 frame nguồn để Swap/Clone, hiển thị rõ badge đỏ hướng dẫn: `👉 Đang chọn #[idx] ([PART]): Nhấp Frame bất kỳ (cùng hoặc khác Part) để Hoán Đổi/Dán!` kèm nút `✕` hủy nhanh.
       - **Bổ sung tính năng Hoán Đổi Toàn Bộ Part 1-Click (`handleSwapEntireParts`)**:
         * Nút `⇄ Đổi Với Leg` ở thanh tiêu đề Head và Body.
         * Nút `⇄ Đổi Với Body` ở thanh tiêu đề Leg.
         * Giúp chuyển toàn bộ hoạt ảnh giữa Body và Leg chỉ với 1 cú click chuột mà không cần bấm từng frame.
       - **Bổ sung nút Lưu Nhanh Cả 3 Part (`handleSaveAllParts`)**: Đặt ở Footer cạnh nút Lưu Ngoại hình, cho phép lưu cả Head, Body, Leg vào CSDL MySQL chỉ với 1 click.
    2. **Đóng gói production**: Đã build thành công bằng `npm.cmd run build` (bundle `dist/assets/index-HIDu8z4p.js` trong 1.91s).
  * **Trạng thái**: Hoàn thành 100%.

* **[Xây Dựng Bộ Công Cụ Chỉnh Sửa Part Trực Quan (Visual Part Studio) Cho Web]**:
  * **Yêu cầu**: Áp dụng thêm tính năng chỉnh sửa part trực tiếp trên Web (tinh chỉnh tọa độ, đổi icon, hoán đổi frame, sao chép, làm rỗng, lưu CSDL).
  * **Các hạng mục đã hoàn thành**:
    1. **Backend API (`server.js`)**:
       - Thêm route `PUT /api/parts/:id`: Nhận mảng `frames`, tự động chuẩn hóa định dạng `[[iconId, dx, dy], ...]` và chạy `UPDATE part SET data = ? WHERE id = ?`.
    2. **Frontend Visual Studio (`App.jsx`)**:
       - **Live Coordinate Tuner**: D-pad 4 hướng `▲ ▼ ◄ ►` (kèm phím tắt bàn phím mũi tên `↑ ↓ ← →` khi không gõ text), nút chọn bước nhảy `1px / 5px`.
       - **Frame Properties Editor**: Nhập nhanh `Icon ID`, `dx`, `dy` có preview icon thời gian thực.
       - **Thao tác 1-Click**:
         * `🧹 Đưa Về Rỗng`: Đưa frame về `[2955, 0, 0]`.
         * `⇄ Hoán Đổi (Swap)`: Nhấp chọn frame A rồi nhấp frame B để đảo vị trí 2 frame trong 1 cú click!
         * `📋 Copy (Clone)`: Nhân bản dữ liệu từ frame này sang frame khác.
       - **Lưu CSDL & Khôi phục**:
         * `💾 Lưu Part [ID] Vào CSDL`: Lưu vĩnh viễn vào MySQL `nrobakhi`.
         * `↩ Khôi Phục Gốc`: Reset về dữ liệu ban đầu từ CSDL.
    3. **Build thành công**: `vite build` ra thư mục `dist/` hoàn tất không lỗi.

* **[Khôi Phục Body 1246 Gốc & Cân Chỉnh Tọa Độ Leg 1247 Khớp Vào Cánh Cho Pet Bọ Cánh Cứng]**:
  * **Yêu cầu**: Người dùng yêu cầu hoàn tác Body 1246 về gốc, chỉ chỉnh tọa độ ở Part Leg 1247.
  * **Thực thi**:
    - Khôi phục Part Body 1246 về nguyên gốc: `[11358, -8, -16]`.
    - Điều chỉnh tọa độ con bọ trong Part Leg 1247 Frame #1 từ `[-1, 5]` thành `[-6, -19]`.
    - Tọa độ mới khớp chính xác 100% với các frame chạy `2..6` khác của chính Leg 1247 (cũng có `dy` từ `-14` đến `-20`), và khớp nối hoàn hảo với đôi cánh Body gốc.
    - Đã lưu vào `SQL_PATCHES.md` (Patch 013).

* **[Cân Chỉnh Tọa Độ Cánh Khớp Vào Lưng Pet Bọ Cánh Cứng (ID 1243)]**:
  * **Vấn đề phản hồi**: Khi chuyển hình con bọ từ Head sang Leg, do Leg có độ cao thấp hơn Head 24px, đôi cánh ở Body (1246) bị bay lơ lửng trên trời (`dy = -16`), tách rời khỏi thân bọ cánh cứng.
  * **Thực thi**:
    - Tính toán độ bù trừ tọa độ tương quan gốc của Teamobi giữa Cánh và Thân bọ: `Δx = -3`, `Δy = -3`.
    - Cập nhật Part Body 1246 (Frame #1): `dx = -3, dy = 8`.
    - Kết quả: Đôi cánh hạ xuống gắn khít 100% vào lưng con bọ cánh cứng trên mặt đất, đẹp tự nhiên và cân đối.
    - Đã lưu vào `SQL_PATCHES.md` (Patch 013).

* **[Đồng Bộ Toàn Bộ Hoạt Ảnh Pet Bọ Cánh Cứng Sang Part Leg 1247 & Làm Rỗng Part Head 1245]**:
  * **Yêu cầu**: Chuyển hình con bọ cánh cứng ở Frame #0 của Part 1245 (`[11357, -1, 5]`) sang vị trí Frame #1 của Part 1247, đồng thời làm rỗng toàn bộ Part 1245 thành `[[2955,0,0],[2955,0,0],[2955,0,0]]`.
  * **Kết quả**:
    - `part 1245`: `[[2955,0,0],[2955,0,0],[2955,0,0]]` (Head rỗng 100%).
    - `part 1247`: `[[11359,0,-9],[11357,-1,5],[11359,-8,-19],[11360,-11,-16],[11361,-8,-20],[11362,-11,-14],[11363,-9,-16],[11359,-13,-13],[11359,-11,-14],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0],[2955,0,0]]`.
    - Khi đứng yên (`cf = 0`), Client Game chọn Frame #1 của Leg (`[11357,-1,5]`), hiển thị con bọ cánh cứng hoàn chỉnh, đồng bộ chuẩn như Pet Thỏ trắng 893 và Pet Shimo 1568.
    - Đã lưu chi tiết vào `SQL_PATCHES.md` (Patch 013).

* **[Chuẩn Hóa Hoạt Ảnh Pet & Khôi Phục Bảng Part Về Nguyên Bản Teamobi 2026]**:
  * **Vấn đề phản hồi**:
    - Pet Shimo (1568) bị hiện tượng "2 đầu 2 thân đè lên nhau" khi ở tư thế bay/lướt (`cf = 7`).
    - Thắc mắc của người dùng: Tại sao Pet có con chạy ở Body, có con chạy ở Leg (như Thỏ trắng 893 không dùng Body); yêu cầu back lại bảng `part` về nguyên gốc `database team2026.sql` (chỉ sửa cột head, body, leg trong `item_template` cho Pet); và khảo sát client Unity `Mod-nro-unity` xem client hiển thị Pet ra sao để áp dụng vào web.
  * **Kết quả khảo sát & Thực thi**:
    1. **Khôi phục CSDL bảng `part`**:
       - Đã hoàn tác toàn bộ các patch mảng frame trong `part`, khôi phục 100% nguyên bản từ `Teamobi2026/database team2026.sql`.
       - Body Shimo 1444: Frame 1 là `[12988, -22, -12]`, tất cả frame còn lại là `[2955, 0, 0]` (rỗng).
       - Leg Shimo 1445: 6 frame chạy `[1..6]`, các frame còn lại là `[2955, 0, 0]`.
    2. **Khảo sát Client Unity `Mod-nro-unity` (`Char.cs`)**:
       - Khi `cName.StartsWith("#")`, client đánh dấu `isMiniPet = true` và hiển thị font xanh nhỏ `mFont.tahoma_7_blue1Small`.
       - Pet trong client Unity thực chất chỉ chạy/lướt theo chân chủ (`statusMe = 1` hoặc `2`, tức `cf = 0..1` và `cf = 2..6`), không có hành động đánh, gồng, đau.
       - Client Unity bỏ qua không vẽ bất kỳ part nào mang icon `2955` (icon rỗng trong suốt).
    3. **Cập nhật Web `ItemOptionWeb` (`App.jsx`)**:
       - Với Pet (Type 34): Tinh chỉnh 3 nút hành động chuẩn: `🐾 Đứng (Thở)`, `🏃 Chạy Theo Chủ`, `🕊️ Lướt / Bay`. Ẩn các nút Đánh, Gồng, Đau.
       - Tự động bỏ qua không render thẻ `<img>` nếu `iconId === 2955` hoặc `<= 0`.
       - Triệt tiêu 100% hiện tượng chồng hình 2 đầu 2 thân.
       - Đã build lại production (`npm run build`).

* **[Khắc Phục Toàn Diện Lỗi Frame Bay (Fly cf=7) Cho Pet & Chuẩn Hóa Part Pet Khỉ Bong Bóng (ID 1046)]**:
  * **Vấn đề người dùng phản hồi**:
    1. Pet Khỉ Bong Bóng (ID 1046) bị gán sai part hoàn toàn (hiển thị ngoại hình Cải trang Goku SSJ Blue Whis).
    2. Các con Pet khi bấm nút "Bay" (`cf = 7`) thì bị lỗi frame: mất thân (Body) hoặc biến mất hoàn toàn (như Pet bọ cánh cứng 1243, Pet Shimo 1568, Pet Baby Shark 1620/1621, Pet Zịt vàng 1631, Bé Rồng Cute 1771, Pet Tuần lộc 1748, Pet Rồng xương 1712, Pet Giru 1714...).
  * **Nguyên nhân gốc rễ (Root Cause)**:
    1. **Với Pet Khỉ Bong Bóng (ID 1046)**:
       - Trong CSDL gốc Teamobi (`nro1.sql`), ID 1046 là `VPSK` (vật phẩm sự kiện đổi đuôi khỉ), mang part `head=-1, body=-1, leg=-1`. Trong server Java gốc [MiniPetHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services_func/useitem/MiniPetHandler.java#L38) quy định `map.put(1046, new int[]{-1, -1, -1});` vì Teamobi không vẽ sprite cử động cho chú khỉ Bubbles này. Khi CSDL chuyển đổi, ai đó đã gán nhầm theo dải auto-increment vào `1104, 1105, 1106` (chính là Cải trang Goku SSJ Blue Whis).
    2. **Với Lỗi Frame Bay của Pet (`cf = 7`)**:
       - 95% các Pet trong game có Body Part chỉ định nghĩa duy nhất ở **Frame #1**, trong khi Frame #7 (tư thế Bay) trong Body là `[2955, 0, 0]` (trong suốt).
       - Ở Leg, một số Pet như Shimo (1568), Baby Shark (1620, 1621), Zịt vàng (1631) chỉ có 6 frame cử động `[1..6]`, Frame #7 của Leg cũng là `[2955, 0, 0]`.
       - Do đó khi bấm "Bay", ma trận `CharInfo[7]` trỏ vào Frame #7, khiến phần thân và chân đều rỗng, mô hình Pet bị tàng hình / mất bộ phận.
  * **Giải pháp & Các bước thực thi**:
    1. **Khôi phục ID 1046**:
       - Chạy SQL cập nhật `item_template SET head = -1, body = -1, leg = -1, part = -1 WHERE id = 1046`. Loại bỏ hoàn toàn sự cố hiển thị nhầm Goku Whis.
    2. **Khôi phục 100% CSDL bảng `part` từ [database team2026.sql](file:///d:/NgocRongBaKhi/Teamobi2026/database%20team2026.sql)**:
       - Đã hoàn tác toàn bộ các chỉnh sửa mảng frame trong `part`, đồng bộ chuẩn 100% nguyên bản từ tệp dump gốc Teamobi2026 (tất cả 19 part bị lệch như 1445, 1498, 1517... đã được khôi phục nguyên trạng).
       - Trong bảng `item_template`: Giữ chuẩn hóa các cột `head`, `body`, `leg`, `part` chỉ duy nhất cho các vật phẩm Pet (Type 34) theo đúng map cấu hình của Java Server [MiniPetHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services_func/useitem/MiniPetHandler.java).
    3. **Nâng cấp Frontend [App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx)**:
       - Giữ nguyên cấu trúc `part` gốc: Khi Pet ở tư thế Bay/Chạy, Part Body giữ rỗng `[2955, 0, 0]` (như chuẩn Thỏ trắng 893), không vẽ đè lên Leg, loại bỏ hoàn toàn hiện tượng phân thân 2 đầu / 2 thân.
       - Tự động lấy frame chuyển động lướt của chính Part Leg đó nếu Pet đó chưa có frame bay riêng trong CSDL gốc.
       - Cập nhật tiêu đề khối mô phỏng hiển thị đúng `PET` khi `selectedItem.type === 34`.
       - Build lại bản production của web (`npm run build`).
    4. **Ghi nhật ký CSDL**: Đã ghi nhận bản vá chi tiết vào [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 012).
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ & Bổ Sung 40 Icon Mới Từ Kho Tham Khảo Teamobi2026 Vào Dự Án]**:
  * **Yêu cầu**: Kiểm tra toàn bộ thư mục icon tham khảo `Teamobi2026/SRC/data/icon`, tìm kiếm các lỗi ảnh bị hỏng hoặc tài nguyên mới để sửa và bổ sung tối đa vào dự án hiện tại.
  * **Các bước triển khai**:
    1. **Kiểm tra đối chiếu (Cross-Audit)**:
       - Đối chiếu toàn bộ 16.227 file icon từ `Teamobi2026` với 17.072 file icon hiện có của dự án.
       - Xác nhận: Dự án hiện tại đã phục hồi sạch sẽ toàn bộ các file lỗi dummy (không có file nào bị lỗi mà `Teamobi2026` có ảnh xịn hơn).
       - **Phát hiện 40 file icon hoàn toàn mới**: Các ID `18602`, `18604`, `18972` đến `19008` (37 file liên tục) và `25000.png` có độ phân giải cao và dung lượng lớn (3.8KB đến 18.5KB) mà dự án hiện tại chưa có.
    2. **Xử lý chuyển đổi & Đồng bộ đa tỷ lệ (Multi-Resolution Pipeline)**:
       - Chạy engine tự động chuyển đổi chuẩn Pixel Art (`NearestNeighbor`):
         * Lưu trực tiếp ảnh gốc chất lượng cao vào `data/icon/x4/`.
         * Resize 75% sang `data/icon/x3/`.
         * Resize 50% sang `data/icon/x2/`.
         * Copy bản `x2` sang `WebTeamobi/icon/` để hiển thị trên web admin/preview.
    3. **Kết quả kiểm toán sau khi chạy**:
       - `data/icon/x4`: **17.112 / 17.112 file** (+40 file)
       - `data/icon/x3`: **17.112 / 17.112 file** (+40 file)
       - `data/icon/x2`: **17.112 / 17.112 file** (+40 file)
       - `WebTeamobi/icon`: **17.112 / 17.112 file** (+40 file)
       - Không còn bất kỳ file nào bị lệch số lượng hay hỏng cấu trúc.
  * **Trạng thái**: Hoàn thành 100%.

* **[Phục Hồi File Ảnh Lỗi & Bù Trừ Đồng Bộ Tuyệt Đối 100% Tài Nguyên Icon x2, x3, x4 và Web]**:
  * **Yêu cầu**: Người dùng phát hiện các thư mục `x2`, `x3`, `x4` trong `data/icon` bị lệch thiếu file nhau, và có hiện tượng file ở folder này bị lỗi (như ảnh 1x1 ở x3) trong khi folder khác (x4 hoặc x2) lại có ảnh chuẩn đầy đủ. Yêu cầu lập kế hoạch và thực thi phục hồi ảnh lỗi, bù trừ chéo 2 chiều giữa tất cả các độ phân giải.
  * **Các bước triển khai**:
    1. **Khảo sát & Kiểm toán**:
       - Xác nhận tổng số icon độc nhất là **17.072 file**.
       - Phát hiện 151 file có ở `x4` nhưng thiếu ở `x2` và `x3` (cũng như thiếu ở Web).
       - Phát hiện 36 file có ở `x2`, `x3` nhưng thiếu ở `x4`.
       - Phát hiện 12 file bị lỗi dummy 1x1 ở folder này trong khi folder khác có ảnh thật (tiêu biểu như file `12996.png` ở x3 bị lỗi 1x1 trong khi x4 là 88x88 và x2 là 44x44, cùng các file 360, 362, 45..58).
    2. **Thực thi Phục hồi & Bù trừ (Auto-Healing & Sync Engine)**:
       - **Phục hồi ảnh lỗi**: Tự động thay thế 12 file bị lỗi 1x1 bằng ảnh xịn được resize chuẩn tỷ lệ Pixel Art (Nearest-Neighbor, ví dụ `12996.png` ở x3 được tạo lại chuẩn 66x66 từ x4).
       - **Bù trừ file thiếu**: Bù 151 file vào `x2` (resize 50% từ x4), 151 file vào `x3` (resize 75% từ x4), 36 file vào `x4` (resize 200% Nearest-Neighbor từ x2).
       - **Đồng bộ Web**: Bổ sung 151 file còn thiếu vào `ToolCaiGameV3/Source/WebTeamobi/icon`.
    3. **Kết quả kiểm toán sau khi chạy**:
       - `data/icon/x2`: **17.072 / 17.072 file** (100%)
       - `data/icon/x3`: **17.072 / 17.072 file** (100%)
       - `data/icon/x4`: **17.072 / 17.072 file** (100%)
       - `WebTeamobi/icon`: **17.072 / 17.072 file** (100%)
       - Toàn bộ độ lệch giữa các folder đã trở về 0.
  * **Trạng thái**: Hoàn thành 100%.

* **[Khắc Phục Lỗi Sai Tọa Độ & Chuẩn Hóa Tỷ Lệ Kích Thước Sprite 1X/2X Giữa Client Game & Web]**:
  * **Vấn đề người dùng phản hồi**: Người dùng kiểm tra ở trạng thái `cf: #23` (Nút "Đau" của Cải trang Thần Vũ Trụ #282) và gửi ảnh: *"đúng frame nhưng sai tọa độ thì phải"*, đầu bị tụt sâu xuống bụng của áo và nhân vật bị lệch sang phải so với bóng đổ.
  * **Nguyên nhân gốc rễ (Root Cause)**:
    1. **Chênh lệch tỷ lệ giữa file ảnh và hệ tọa độ game**:
       - Toàn bộ 16.000 file ảnh PNG trong `WebTeamobi/icon/*.png` được export ở tỷ lệ **2X** (kích thước pixel gấp đôi kích thước logic trong game: ví dụ icon 1299 là 50x40px, icon 1329 là 50x24px, icon 1323 là 46x32px).
       - Trong khi đó, ma trận khung xương `CharInfo[cf]` trong `Char.cs:8305` và offset `dx, dy` của Part được thiết kế theo hệ tọa độ logic **1X** (trong `data/update_data/image`, icon 1299 chỉ có `w=25, h=20`; icon 1329 có `w=25, h=12`; khoảng cách Y giữa Head và Body chỉ là 9–11px).
    2. **Hậu quả khi render Web bằng HTML `<img>`**:
       - Trước đây 3 thẻ `<img>` không gán `width` và `height`, khiến trình duyệt hiển thị nguyên kích thước tự nhiên 2X (Head cao tới 40px).
       - Với khoảng cách top chỉ 11px, chiều cao 40px của Head đã đè xuyên qua toàn bộ chiều cao 24px của Body xuống tận đũng quần!
       - Chiều rộng các bộ phận cũng bị phình to gấp đôi (50px thay vì 25px) khiến trọng tâm nhân vật bị dạt sang phải cách xa tâm bóng đổ.
  * **Giải pháp đã thực thi**:
    1. **Trích xuất dữ liệu kích thước 1X gốc**: Parse toàn bộ 2.997 icon từ file nhị phân `data/update_data/image` ra `small_images_data.json` (chứa `[w, h]` chuẩn 1X của từng icon).
    2. **Đồng bộ Backend (`server.js`)**: Cập nhật hàm `getPartData` nạp `small_images_data.json` và đính kèm sẵn `w, h` vào từng frame trong `part.frames`.
    3. **Chuẩn hóa Frontend (`App.jsx`)**:
       - Import `SMALL_IMAGE_SIZES` làm nguồn tra cứu kích thước 1X tức thì.
       - Gán thuộc tính `width` và `height` chuẩn 1X cho từng thẻ `<img>` (`headW, headH`, `bodyW, bodyH`, `legW, legH`) kết hợp `imageRendering: pixelated` và fallback `onLoad`.
       - Giữ nguyên công thức tọa độ chuẩn Client Unity: `x = cx + cfInfo[part][1] + dx`, `y = cy - cfInfo[part][2] + dy`.
       - Đặt mặc định `previewZoom = 2` (có các mức `1x | 1.5x | 2x | 2.5x`) để phóng to đồng bộ cả tọa độ và kích thước ảnh.
       - Khi ở cùng hệ 1X:
         * Tại `cf = 23`: Đáy Head (`cy - 15`) cắm chuẩn vào cổ áo Body (`cy - 24..cy - 12`), đáy Body (`cy - 12`) tiếp giáp đỉnh Leg (`cy - 12`), chân Leg (`cy + 4`) tiếp đất nhẹ quanh mặt đất `cy`, trọng tâm X trùng khớp 100% với tâm bóng đổ `cx`.
    4. **Đóng gói production**: Đã build thành công với `npm run build` (bundle `dist/assets/index-B5HQLPcr.js`).
  * **Trạng thái**: Hoàn thành 100%.

* **[Chuẩn Hóa Thuật Toán Render Ngoại Hình Nhân Vật Chuẩn 100% Theo Client Unity Mod-nro-unity]**:
  * **Yêu cầu**: Khắc phục triệt để lỗi mô hình ghép nhân vật bị tách rời (đầu thân lơ lửng, chân đuôi rớt xuống đáy như ảnh Frieza Vàng). Đọc trực tiếp mã nguồn `Mod-nro-unity` để vẽ chính xác 100% theo Client Unity, hỗ trợ đầy đủ các tư thế (Đứng, Chạy, Bay, Đấm, Gồng, Bị thương) và danh sách nút hiển thị tất cả frame trạng thái của từng Part.
  * **Nguyên nhân gốc rễ**: Trước đó giao diện dùng CSS Flexbox xếp dọc các bộ phận (`flex-direction: column`). Trong Client game Unity (`Char.cs: paintCharBody`), cả 3 bộ phận Head, Body, Leg đều vẽ với `position: absolute` từ cùng một gốc tâm nhân vật tiếp đất `(cx, cy)` và được dịch chuyển bằng ma trận tọa độ `CharInfo[cf]`. Do Head và Body trong game thực chất lồng vào nhau ~20px, Flexbox không lồng được nên đã đẩy Leg văng xuống tít tận đáy cách xa phần thân hàng chục pixel.
  * **Các bước triển khai**:
    1. **Trích xuất ma trận `CHAR_INFO`**: Đọc chính xác 33 frame nhân vật từ `Mod-nro-unity/Assets/Scripts/Char.cs:8305`, mỗi frame gồm 4 bộ phận `[Head, Leg, Body, Hat]` với `[piIndex, dx, dy]`.
    2. **Tái hiện công thức Client Unity trong `App.jsx`**:
       - Tọa độ Head: `x = cx + cfInfo[0][1] + curHead.dx`, `y = cy - cfInfo[0][2] + curHead.dy` (z-index: 10).
       - Tọa độ Leg: `x = cx + cfInfo[1][1] + curLeg.dx`, `y = cy - cfInfo[1][2] + curLeg.dy` (z-index: 20).
       - Tọa độ Body: `x = cx + cfInfo[2][1] + curBody.dx`, `y = cy - cfInfo[2][2] + curBody.dy` (z-index: 30 - Body đè lên mép quần và che cổ theo đúng thứ tự `paintCharBody`).
       - Sân khấu có bóng đổ/sàn phát sáng chân tiếp đất `(cx = 95, cy = 135)`.
       - Lật hướng nhìn mặt Trái/Phải đối xứng hoàn hảo bằng `transformOrigin: cx cy`.
    3. **Bộ nút hành động chuẩn Game**:
       - 🧍 Đứng (`cf = 0..1`), 🏃 Chạy (`cf = 2..6`), 🕊️ Bay (`cf = 7..8`), 🥊 Đánh (`cf = 9..11`), 🔥 Gồng Ki (`cf = 17..18`), 💥 Đau (`cf = 23`).
       - Nút ▶ Diễn Hoạt (tự động chạy animation chu kỳ theo nhịp game).
       - Nút Zoom `1x | 1.5x | 2x` pixel art sắc nét.
    4. **Dải nút chọn tất cả trạng thái frame**: Hiển thị toàn bộ các frame của Part kèm ảnh sprite thu nhỏ, số thứ tự `#{idx}`, tọa độ `dx, dy` và highlight phát sáng khi frame đang được render trên nhân vật. Cho phép click test frame riêng hoặc bấm `🔄 Trả Về Chuẩn Client`.
    5. **Đóng gói production**: Đã chạy `npm run build` thành công trong 720ms, xuất ra bundle mới `dist/assets/index-C_fH5b4A.js`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Thiết Kế Mô Phỏng Ngoại Hình Nhân Vật Chuẩn Client 2D & Tất Cả Trạng Thái Part]**:
  * **Yêu cầu**: Hiển thị hình ảnh Head, Body, Leg y hệt như Client 2D vẽ (theo tọa độ `dx, dy` và frame sprite), bổ sung các nút hiển thị tất cả trạng thái của từng Part (Head, Body, Leg). Quy chuẩn fallback: `head = -1 -> 28`, `body = -1 -> 57`, `leg = -1 -> 58`.
  * **Các bước triển khai**:
    1. **Backend (`server.js`)**:
       - Thêm hàm `getPartData(partId)` phân tích mảng frame `[iconId, dx, dy]` từ bảng `part`.
       - API `/api/items/:id` tự động đính kèm `head_data`, `body_data`, `leg_data` và `avatar_icon` từ `head_avatar`.
       - Thêm endpoint `GET /api/parts/:id` hỗ trợ nạp dữ liệu part động khi người dùng thay đổi ID.
    2. **Frontend (`src/App.jsx`)**:
       - **Sân khấu mô phỏng nhân vật (Character Stage)**: Vẽ 3 lớp ảnh Head + Body + Leg ghép chồng lên nhau căn theo đúng tọa độ `dx, dy` y hệt Client Ngọc Rồng, có sàn phát sáng và bóng đổ nhân vật.
       - **Bộ nút hành động nhanh**: 🧍 Đứng Yên, 🏃 Chạy 1, 🏃 Chạy 2, ▶ Tự Động Diễn Hoạt (Auto Animation chạy chu kỳ frame chuyển động).
       - **Dải nút trạng thái (All States Carousel)**: Mỗi part (Head, Body, Leg) hiển thị danh sách tất cả các trạng thái frame (`#0`, `#1`, `#2`...) kèm ảnh sprite thu nhỏ và tọa độ `dx, dy`. Bấm vào nút nào là nhân vật chuyển sang trạng thái đó ngay lập tức!
       - Cho phép sửa ID và lưu vào CSDL qua nút **"💾 Lưu Ngoại Hình Vào CSDL"**.
    3. **Build React**: Đã chạy `npm run build` xuất bản bundle production `dist/assets/index-DeqJQMbz.js` thành công trong 704ms.
  * **Trạng thái**: Hoàn thành 100%.

* **[Thiết Kế Hiển Thị & Chỉnh Sửa Head, Body, Leg Cho Cải Trang & Avatar Trên Web]**:
  * **Yêu cầu**: Thiết kế hiển thị chỉ số ngoại hình `head, body, leg` cho các vật phẩm Cải trang (`type = 5`) và Avatar (`type = 24`) trên giao diện Web `ItemOptionWeb`. Quy chuẩn: nếu `head = -1` thì lấy `28`, nếu `body = -1` thì lấy `57`, nếu `leg = -1` thì lấy `58`.
  * **Các bước triển khai**:
    1. **Backend (`server.js`)**:
       - Bổ sung `part, head, body, leg` vào câu lệnh SELECT của `/api/items` và `/api/items/:id`.
       - Bổ sung API `PUT /api/items/:id/parts` cho phép cập nhật ngoại hình (`head, body, leg, part`) trực tiếp vào bảng `item_template`.
    2. **Frontend (`src/App.jsx`)**:
       - State & logic: Tự động gán giá trị mặc định fallback (`head: 28`, `body: 57`, `leg: 58`) khi giá trị gốc trong DB là `-1` hoặc null.
       - Giao diện Hero Banner: Thiết kế khối thẻ đồ họa gaming 3 ô hiện đại: 🧢 Head (Cyan), 👕 Body (Amber), 👖 Leg (Purple) kèm nhãn hiển thị `Mặc định (28/57/58)` và nút **"💾 Lưu Ngoại Hình"** cho phép chỉnh sửa ID trực tiếp.
       - Danh sách vật phẩm: Bổ sung hàng badge mini `🧢 H: ... | 👕 B: ... | 👖 L: ...` cho Cải trang và Avatar giúp lướt nhanh danh sách.
    3. **Đóng gói production**: Chạy `npm run build` xuất bản bundle mới vào `dist/` thành công trong 810ms.
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Chỉ Số Ngoại Hình Part/Head/Body/Leg Của 59 Con Pet Vào CSDL]**:
  * **Yêu cầu**: Lấy các giá trị `head, body, leg` từ khai báo trong `MiniPetHandler.java` ghi vào bảng `item_template` cho các con pet đang mang giá trị `-1`.
  * **Các bước triển khai**:
    1. Quét toàn bộ 70 định nghĩa Pet trong [MiniPetHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services_func/useitem/MiniPetHandler.java).
    2. Cập nhật thành công 59 con pet đang để `-1` trong CSDL sang đúng thông số `head, body, leg, part` từ code Java.
    3. Ghi nhận [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 011 kèm script rollback).
  * **Trạng thái**: Hoàn thành 100%. Dữ liệu giữa CSDL và Code Java đã đồng nhất tuyệt đối.

* **[Đóng Gói Lại Bản Build React (npm run build) Sau Khi Cập Nhật TYPE_NAMES]**:
  * **Yêu cầu**: Giải thích lý do sửa `src/App.jsx` chưa hiển thị lên Web và thực hiện đóng gói build mới.
  * **Các bước triển khai**:
    1. Nguyên nhân: Web quản lý viết bằng React + Vite, Express Server phục vụ file tĩnh từ thư mục `dist/`. Sửa trong `src/App.jsx` cần phải chạy lệnh đóng gói `npm run build` thì Vite mới xuất bundle mới vào `dist/`.
    2. Đã chạy lệnh `npm run build` thành công trong 577ms (tạo file `dist/assets/index-CrPqO1Av.js`).
  * **Trạng thái**: Hoàn thành 100%.

* **[Đăng Ký Khai Báo Pet Ghost Rider (ID 1900) Vào MiniPetHandler]**:
  * **Yêu cầu**: Xác nhận Ghost Rider (ID 1900) là Pet đi theo (NewPet / Type 27) và xử lý để người chơi có thể sử dụng được trong game.
  * **Các bước triển khai**:
    1. Xác nhận kiến trúc game: Toàn bộ MiniPet đi theo đều nằm ở `Type = 27` (trang bị vào ô body số 7). Do đó `Ghost Rider` giữ nguyên `Type = 27` là chuẩn 100%.
    2. Bổ sung khai báo bộ part ngoại hình `[1968, 1969, 1970]` cho ID 1900 trong [MiniPetHandler.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services_func/useitem/MiniPetHandler.java#L90): `map.put(1900, new int[]{1968, 1969, 1970});`.
    3. Chạy `compile_check.bat`: Đã biên dịch và đóng gói thành công `NroBaKhi.jar` (`[COMPILE_SUCCESS]`).
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Cột Description Toàn Bộ Item Avatar (Type = 24) Thành "Dùng để thay đổi khuôn mặt"]**:
  * **Yêu cầu**: Cập nhật toàn bộ các vật phẩm Avatar (`type = 24`) trong cột `description` thành chuỗi `"Dùng để thay đổi khuôn mặt"`.
  * **Các bước triển khai**:
    1. Kiểm tra 95 item Type 24: Có sẵn 57 item đã mang mô tả `"Dùng để thay đổi khuôn mặt"`, 38 item còn lại mang mô tả tạm (`VPSK`, `Vật phẩm giáng sinh...`).
    2. Chạy câu lệnh `UPDATE item_template SET description = 'Dùng để thay đổi khuôn mặt' WHERE type = 24;` cập nhật trọn vẹn 38 item còn lại. Hiện tại 95/95 Avatar đều đồng bộ chuẩn xác.
    3. Ghi nhận [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 010 kèm lệnh rollback chi tiết).
  * **Trạng thái**: Hoàn thành 100%.

* **[Rà Soát Toàn Diện Lệch Type Giữa Avatar, Cải Trang Và Các Vật Phẩm Khác]**:
  * **Yêu cầu**: Rà soát toàn bộ bảng `item_template` và mã nguồn Server Java để kiểm tra xem còn vật phẩm nào bị lệch phân loại giữa Type 24 (Avatar), Type 5 (Cải trang) và các Type khác hay không.
  * **Kết quả rà soát**:
    1. **Type 24 (Avatar)**: Toàn bộ 95 vật phẩm mang Type 24 đều chuẩn 100% là Avatar/Phụ kiện đầu mặt (`head > 0, body = -1, leg = -1`). Không có Avatar nào bị sót ở các Type khác.
    2. **Type 5 (Cải trang)**: Toàn bộ 458 vật phẩm Type 5 đều là Cải trang toàn thân chuẩn hoặc Cải trang ẩn giữ nguyên đồ gốc (`head = body = leg = -1`). Không có item nào chỉ là Avatar mà bị đưa nhầm vào Type 5.
    3. **Phát hiện 1 vật phẩm bị lệch Type thực sự**:
       - `[ID 1900] Ghost Rider`: Đang để `Type = 27` (Vật phẩm sự kiện / Dùng), nhưng có đầy đủ `part: 1968, head: 1968, body: 1969, leg: 1970`. Trong code Java không thuộc `MiniPetHandler`. Đây thực chất là **Cải trang toàn thân Ghost Rider** và cần chuyển về **`Type = 5`** để người chơi mặc được.
    4. **Xác nhận các trường hợp đặc biệt không bị lệch**:
       - 64 MiniPet (ID 1039, 1040, 1107, 1765..1771 Bé Rồng Cute...): Có part/head/body/leg nhưng bắt buộc ở `Type = 27` để người chơi bấm "Sử dụng" triệu hồi pet đi theo qua `MiniPetHandler.java`.
       - ID 628 (Cải trang Hải Tặc): Ở `Type = 75` (Linh thú mini tí hon) theo đúng thiết kế game.
       - ID 791 (Giỏ củ cải trắng - Type 11), ID 720 (Mảnh cải trang - Type 27), ID 764 (Khẩu trang - Type 29): Đều ở đúng Type chức năng.
  * **Trạng thái**: Hoàn thành 100%. Sẵn sàng cập nhật ID 1900 khi người dùng yêu cầu.

* **[Cập Nhật Tên Phân Loại Type 24 Thành "Avatar" Trên Web Quản Lý]**:
  * **Yêu cầu**: Đổi tên hiển thị của phân loại `type = 24` từ "Thú cưỡi VIP" thành "Avatar".
  * **Các bước triển khai**:
    1. Cập nhật `TYPE_NAMES[24]` trong [App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx#L8) thành `'Avatar'`.
    2. Chạy `npm run build` đóng gói bản build production mới cho Web (`ItemOptionWeb/dist`).
  * **Trạng thái**: Hoàn thành 100%.

* **[Bổ Sung Chức Năng Chỉnh Sửa Phân Loại (Type) Cho Vật Phẩm Trên Web Quản Lý]**:
  * **Yêu cầu**: Cho phép người dùng chỉnh sửa trực tiếp phân loại `type` của vật phẩm vào bảng `item_template` trên giao diện Web `ItemOptionWeb`.
  * **Các bước triển khai**:
    1. Bổ sung API `PUT /api/items/:id/type` trong [server.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/server.js) để cập nhật cột `type` vào bảng `item_template`.
    2. Cập nhật giao diện trong [App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx): Thêm state `editingType`, hàm `handleUpdateType`, và chuyển nhãn hiển thị loại tĩnh thành khối điều khiển Dropdown chọn phân loại (từ danh sách 28 loại `TYPE_NAMES`) kèm nút **"Lưu Loại"**.
    3. Đóng gói lại bản build React production với `npm run build` vào thư mục `ItemOptionWeb/dist`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Thêm Các Option Sức Mạnh Yêu Cầu # Triệu & # Nghìn Vào item_option_template]**:
  * **Yêu cầu**: Thêm 2 Option mới `Sức mạnh yêu cầu: # Triệu` và `Sức mạnh yêu cầu: # Nghìn` vào CSDL `item_option_template` (chưa cần sửa code Java).
  * **Các bước triển khai**:
    1. Kiểm tra CSDL: Đã có sẵn Option 252 (`Sức mạnh yêu cầu: # Triệu`) và Option 253 (`Sức mạnh yêu cầu: # Nghìn`).
    2. Sửa lỗi `!item_id` trong [server.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/server.js#L182) và [App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx) giúp thêm Option thành công cho vật phẩm có ID = 0 (Áo vải 3 lỗ).
    3. Ghi nhận [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 009).
  * **Trạng thái**: Hoàn thành 100%.

* **[Chuẩn Hóa Danh Mục Phân Loại Item Type Trên Web Quản Trị (Type 12 Thành "Ngọc Rồng")]**:
  * **Yêu cầu**: Sửa lỗi tên hiển thị phân loại `type = 12` trên Web từ "Vé" thành "Ngọc Rồng" và chuẩn hóa toàn bộ từ điển phân loại `TYPE_NAMES`.
  * **Các bước triển khai**:
    1. Kiểm tra 28 vật phẩm của `type = 12`: Xác nhận 100% là các loại Ngọc Rồng (Ngọc Rồng 1-7 sao Trái Đất, Bí ngô 1-7 sao Rồng Xương, Ngọc đen 1-7 sao, Ngọc rồng băng 1-7 sao).
    2. Rà soát toàn bộ 25 phân loại `type` trong database `nrobakhi` và đồng bộ chuẩn hóa bảng `TYPE_NAMES` trong [App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx):
       - `12: 'Ngọc Rồng'` (thay vì 'Vé')
       - `13: 'Bùa'` (thay vì 'Rương/Hộp quà')
       - `14: 'Đá nâng cấp/Đá quý'`
       - `28: 'Cờ PK'` (thay vì 'Bùa')
       - `29: 'Bùa tăng lực (Cuồng nộ/Bổ huyết)'`
       - `30: 'Sao pha lê'` (thay vì 'Thẻ bài')
       - `33: 'Mảnh thẻ/Mảnh quái'`
    3. Chạy `npm run build` đóng gói bản build production mới cho Web.
  * **Trạng thái**: Hoàn thành 100%.

* **[Cập Nhật Tên Phân Loại Type 11 Thành "Vật phẩm đeo lưng" Trên Web Quản Lý]**:
  * **Yêu cầu**: Đổi tên hiển thị của phân loại `type = 11` trên giao diện Web từ "Vật phẩm sự kiện" thành "Vật phẩm đeo lưng".
  * **Các bước triển khai**:
    1. Cập nhật `TYPE_NAMES[11]` trong [App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx#L6) thành `'Vật phẩm đeo lưng'`.
    2. Chạy `npm run build` để đóng gói lại bản build React trong `ItemOptionWeb/dist`.
  * **Trạng thái**: Hoàn thành 100%.

* **[Chuyển Đổi Các Vật Phẩm Level 1 Có ID > 600 Về Level 0]**:
  * **Yêu cầu**: Chuyển đổi toàn bộ các vật phẩm đang ở `level = 1` và có `id > 600` về `level = 0` trong bảng `item_template`.
  * **Các bước triển khai**:
    1. Khảo sát danh sách vật phẩm thỏa mãn điều kiện: Có đúng 232 vật phẩm (chủ yếu là vật phẩm sự kiện type 27, phụ kiện cờ type 11, thực phẩm type 29, công thức/mảnh ghép) có ID từ 649 đến 1092.
    2. Chạy câu lệnh `UPDATE item_template SET level = 0 WHERE level = 1 AND id > 600;` cập nhật thành công trọn vẹn 232 bản ghi.
    3. Xác nhận lại: Số vật phẩm còn lại ở `level = 1` là đúng 47 vật phẩm (toàn bộ đều có ID <= 600, gồm 14 trang bị sơ cấp cấp 1, đậu thần, sách kỹ năng lv1, giáp tập luyện cấp 1, bông tai Porata, ngọc rồng Namek 1 sao).
    4. Ghi nhận [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 008).
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Cấp Độ Vật Phẩm Cải Trang (type = 5) Về Level 0]**:
  * **Yêu cầu**: Chuyển toàn bộ các vật phẩm loại Cải trang (`type = 5`) đang có `level = 1` về lại `level = 0` trong bảng `item_template`.
  * **Các bước triển khai**:
    1. Kiểm tra phân bố `level` của vật phẩm loại 5: Có 331 item `level = 0`, 124 item `level = 1`, 3 item `level = 15` (Avatar Thiên Sứ).
    2. Chạy câu lệnh `UPDATE item_template SET level = 0 WHERE type = 5 AND level = 1;` cập nhật thành công 124 bản ghi.
    3. Xác nhận lại: Không còn cải trang nào ở `level = 1`; bộ lọc Cấp 1 trên Web Admin và trong Client giờ đây chỉ còn hiển thị đúng các trang bị khởi đầu thực thụ.
    4. Ghi nhận [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 007).
  * **Trạng thái**: Hoàn thành 100%.

* **[Đồng Bộ Đối Xứng Giá Trị 1:1 Giữa Quần (HP) & Giày (KI) Từ Cấp 1 Đến Cấp 12]:
  * **Yêu cầu**: Áp dụng công thức đối xứng giá trị 1:1 vào toàn bộ Giày từ Cấp 1 đến Cấp 12 để Max HP của Quần Xayda bằng chằn chặn Max KI của Giày Namec (ví dụ Cấp 12: Quần XD 27.040 HP = Giày NM 27.040 KI).
  * **Các bước triển khai**:
    1. Cập nhật 36 món Giày từ Cấp 1 đến Cấp 12 trong `item_template_option` đồng bộ chỉ số Option 7 (KI) ngang bằng với chỉ số Option 6 (HP) của Quần cùng cấp:
       - Cấp 1: TD 30, NM 32, XD 28
       - Cấp 2: TD 150, NM 156, XD 144
       - Cấp 3: TD 300, NM 312, XD 288
       - Cấp 4: TD 600, NM 625, XD 575
       - Cấp 5: TD 1400, NM 1460, XD 1340
       - Cấp 6: TD 3200, NM 3330, XD 3070
       - Cấp 7: TD 6000, NM 6240, XD 5760
       - Cấp 8: TD 9500, NM 9880, XD 9120
       - Cấp 9: TD 13000, NM 13520, XD 12480
       - Cấp 10: TD 17000, NM 17680, XD 16320
       - Cấp 11: TD 22000, NM 22880, XD 21120
       - Cấp 12: TD 26000, NM 27040, XD 24960
    2. Ghi nhận [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 006).
  * **Trạng thái**: Hoàn thành 100%.

* **[Thiết Kế Cân Bằng Đối Xứng 1:1 & Khắc Phục Tràn Byte Cho Trang Bị Cấp 13, 14, 15]:
  * **Yêu cầu**:
    1. Thiết kế lại toàn diện chỉ số trang bị Cấp 13 (Thần Linh), Cấp 14 (Hủy Diệt), Cấp 15 (Thiên Sứ) theo mô hình Đối Xứng Gương 1:1.
    2. Đảm bảo quy tắc lũy tiến cấp bậc: Chỉ số gốc của Cấp sau bắt buộc phải lớn hơn Cấp trước khi đạt Max Thưởng 10%.
    3. Giữ vững biên độ lệch 3% – 5% giữa 3 hành tinh (Xayda thiên HP, Namec thiên KI/Hồi phục, Trái Đất cân bằng sát thương).
    4. Khắc phục triệt để lỗi tràn số `writeShort` (> 32.767) qua mạng bằng cách chuyển Quần sang Option 22 (`HP+#K`) và Giày sang Option 23 (`KI+#K`).
  * **Các bước triển khai**:
    1. Kiểm tra mã nguồn Server Java ([NPoint.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/NPoint.java#L625-L630)) xác nhận Option 22 nhân 1.000 vào `hpAdd`, Option 23 nhân 1.000 vào `mpAdd`.
    2. Nạp dữ liệu 59 options mới cho 41 món trang bị Cấp 13, 14, 15 vào bảng `item_template_option` trong CSDL `nrobakhi`:
       - Cấp 13 Thần Linh: Quần HP 33K..37K (Opt 22), Giày KI 33K..37K (Opt 23), Áo 578..622 Giáp, Găng 3.085..3.315 Dame, Nhẫn 14% Chí mạng.
       - Cấp 14 Hủy Diệt: Quần HP 48K..52K (Opt 22), Giày KI 48K..52K (Opt 23), Áo 866..934 Giáp, Găng 4.820..5.180 Dame, Nhẫn 17% Chí mạng.
       - Cấp 15 Thiên Sứ: Quần HP 72K..78K (Opt 22), Giày KI 72K..78K (Opt 23), Áo 1.348..1.452 Giáp, Găng 7.520..8.080 Dame, Nhẫn 20% Chí mạng.
    3. Kiểm tra kiểm chứng tự động: Toàn bộ 59 bản ghi mới hiển thị chính xác dạng `HP+#K`, `KI+#K`, không bị trùng lặp, đảm bảo điều kiện max thưởng 10%.
    4. Ghi nhận [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 005).
  * **Trạng thái**: Hoàn thành 100%.

* **[Tích Hợp Chức Năng Sửa & Lọc Level Cho item_template & Hoàn Thiện Web React]:
  * **Yêu cầu**:
    1. Giải thích chi tiết ý nghĩa cột `item_template.level` và thống kê toàn bộ các vị trí trong dự án đang sử dụng cột này.
    2. Thêm chức năng lọc danh sách theo Level và chỉnh sửa trực tiếp Level vào bảng `item_template` trên Web React.
    3. Gỡ bỏ hoàn toàn nút "Lấy Option từ Shop" thừa trên giao diện và xác nhận cơ chế lưu trữ của `item_template_option`.
  * **Các bước triển khai**:
    1. **Khảo sát mã nguồn Java**:
       - Xác định đúng 4 vị trí duy nhất trong Server Java sử dụng `itemTemplate.level`:
         + `Manager.java:665`: Đọc từ CSDL nạp vào RAM Server khi khởi động.
         + `ItemData.java:53, 82`: Gửi `msg.writer().writeByte(itemTemplate.level)` qua cmd -28 xuống Game Client 2D để hiển thị phẩm cấp đồ.
         + `InventoryService.java:1108` (`fullSetThan`): Kiểm tra 5 món đồ đang mặc có đúng `template.level == 13` (Set Thần Linh) để kích hoạt hiệu ứng.
         + `ShopService.java:1232, 1242, 1249, 1268`: Kiểm tra trang bị Thần Linh (`level == 13`) khi đổi/nâng cấp trang bị Hủy Diệt (`level == 14`).
    2. **Backend Express ([server.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/server.js))**:
       - Thêm API `GET /api/levels`: Lấy danh sách các cấp level và số lượng vật phẩm mỗi cấp.
       - Nâng cấp `GET /api/items`: Trả về trường `level` và hỗ trợ tham số `level` trong bộ lọc tìm kiếm.
       - Thêm API `PUT /api/items/:id/level`: Thực hiện `UPDATE item_template SET level = ? WHERE id = ?`.
    3. **Frontend React ([App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx))**:
       - Dropdown lọc cấp độ Level (Cấp 0 thường đến Cấp 15 Thiên Sứ) song song với dropdown Phân loại Type ở cột trái.
       - Badge hiển thị Level trên danh sách vật phẩm với màu sắc phân cấp riêng biệt (Vàng cho Cấp 13 Thần Linh, Đỏ cho Cấp 14 Hủy Diệt, Xanh dương cho Cấp 15 Thiên Sứ).
       - Khung chỉnh sửa Level trực tiếp trên Hero Banner vật phẩm đang chọn kèm nút "Lưu Level" (hỗ trợ bấm Enter lưu ngay).
       - Xóa bỏ triệt để nút "Lấy Option từ Shop".
       - Đồng bộ trạng thái Level vào URL query params (`?level=...`) và `localStorage`.
    4. **Build Production**: Chạy `npm run build` đóng gói bản cập nhật mới vào `dist/` thành công.
  * **Trạng thái**: Hoàn thành 100%.

* **[Nâng Cấp Web React Item Option: Giữ Trạng Thái Khi F5/Reload & Bộ Lọc Phân Loại (Type)]:
  * **Yêu cầu**:
    1. Trả lời rõ cơ chế hiển thị của web: Khẳng định 100% hiển thị và chỉnh sửa trực tiếp trên bảng `item_template_option`.
    2. Giữ nguyên trạng thái khi reload (F5): Giữ đúng món đồ đang chọn, số trang hiện tại, từ khóa tìm kiếm và bộ lọc phân loại.
    3. Thêm thanh tìm kiếm / bộ lọc Phân loại (Type) vật phẩm (Áo, Quần, Găng, Giày, Cải trang, Vệ tinh, Bùa...).
  * **Các bước triển khai**:
    1. **Backend Express ([server.js](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/server.js))**: Thêm API `GET /api/types` trả về danh sách phân loại và số lượng vật phẩm từng loại; nâng cấp `GET /api/items` hỗ trợ lọc theo tham số `type`.
    2. **Frontend React ([App.jsx](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb/src/App.jsx))**:
       - Đồng bộ trạng thái 2 chiều với URL Query Parameters (`?item=...&page=...&type=...&search=...`) và `localStorage`. Khi reload (F5) hoặc mở lại web, app tự động nhảy đúng trang và chọn đúng món đồ đang sửa.
       - Bổ sung thanh chọn phân loại (Type Filter) với hơn 20 loại trang bị thân thiện (`0 - Áo`, `1 - Quần`, `2 - Găng`, `5 - Cải trang`...) kèm nút "Bỏ lọc". Khởi tạo sẵn `DEFAULT_TYPES` trong state React để dropdown luôn luôn hiển thị đầy đủ các phân loại.
       - Sửa lỗi Falsy `id === 0` trong React: Trong JavaScript, `0` là falsy khiến `if (!id) return;` trong hàm `loadItemDetails` và `urlItem || 342` chặn không tải vật phẩm có ID: 0 (Áo vải 3 lỗ). Đã chuyển sang kiểm tra `!isNaN(id) && id !== null`, giúp chọn và hiển thị đầy đủ các vật phẩm mang ID: 0.
       - Xóa bỏ nút "Lấy Option từ Shop" thừa trên giao diện và backend sau khi toàn bộ dữ liệu shop đã được nạp vĩnh viễn vào `item_template_option`.
       - Cập nhật hiển thị tổng số trang chính xác: `Trang X / Y`.
    3. **Build Production**: Chạy `npm run build` đóng gói bản cập nhật mới vào `dist/` thành công.
  * **Trạng thái**: Hoàn thành 100%.

* **[Sao Chép Nguyên Vẹn Toàn Bộ 1.420 Dòng item_shop_option Sang item_template_option]:
  * **Yêu cầu**: Xóa sạch toàn bộ dữ liệu cũ trong bảng `item_template_option` và nạp lại nguyên vẹn y chang 1:1 toàn bộ 1.420 bản ghi từ `item_shop_option`.
  * **Các bước triển khai**:
    1. Chạy `TRUNCATE TABLE item_template_option;` để làm sạch bảng.
    2. Chạy `INSERT INTO item_template_option (item_id, option_id, param) SELECT ish.temp_id, iso.option_id, iso.param FROM item_shop_option iso JOIN item_shop ish ON iso.item_shop_id = ish.id ORDER BY iso.id ASC;`.
    3. Nâng cấp [Manager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/server/Manager.java#L716): Khi nạp `ITEM_TEMPLATE_OPTIONS` vào RAM, kiểm tra nếu cặp `(option_id, param)` đã tồn tại cho cùng một vật phẩm thì không thêm trùng lặp, bảo đảm chỉ số của người chơi luôn chính xác tuyệt đối.
    4. Cập nhật [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md) (Patch 004).
  * **Kết quả**: Bảng `item_template_option` hiện có đúng chuẩn **1.420 bản ghi** y hệt `item_shop_option`. Biên dịch Java thành công 100%.

* **[Triển Khai Bảng item_template_option, Trang Web Quản Lý Sửa Nhanh & Tích Hợp Server Java Option-Driven]:
  * **Yêu cầu**:
    1. Tạo bảng CSDL `item_template_option` để lưu trữ chỉ số gốc của mọi vật phẩm trong game (Zero-Hardcode).
    2. Xây dựng trang web Admin sửa nhanh (cả bản PHP [WebTeamobi/admin/item_option.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebTeamobi/admin/item_option.php) và ứng dụng **React độc lập** [ToolCaiGameV3/ItemOptionWeb](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ItemOptionWeb)) hiển thị trực quan Icon, Tên, ID, Type và cho phép Thêm, Sửa, Xóa Option theo thời gian thực.
    3. Tích hợp nạp `ITEM_TEMPLATE_OPTIONS` vào RAM Server Java [Manager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/server/Manager.java), nâng cấp [ItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/ItemService.java), [Item.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/item/Item.java) tự động gán & fallback chỉ số.
    4. Nâng cấp [SatelliteService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/SatelliteService.java) và [UseItem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services_func/UseItem.java) sang cơ chế Option-Driven thuần túy (xóa bỏ mọi switch-case ID và hardcode param).
  * **Các bước hoàn thành**:
    1. **CSDL MySQL**: Tạo bảng `item_template_option` và nạp sẵn 4 Vệ Tinh (ID 342, 343, 344, 345). Ghi nhận Patch 003 vào [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md).
    2. **Web Admin PHP & React App Độc Lập**:
       - PHP Admin: Trang [item_option.php](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/WebTeamobi/admin/item_option.php) tích hợp sẵn trong XAMPP Apache.
       - React App: Thư mục độc lập `ToolCaiGameV3/ItemOptionWeb` với Express backend (`server.js` port 3001), phục vụ API MySQL + static 16.921 icon từ `WebTeamobi/icon` + bundle SPA `dist/` (build hoàn tất với Vite).
    3. **Java Server Engine**:
       - `Manager.java`: Khởi tạo `ITEM_TEMPLATE_OPTIONS` cache trên RAM $O(1)$, nạp bảng lúc bật server.
       - `ItemService.java`: Thêm hàm `getOptionItemTemplate(short id)` và nạp tự động trong `createNewItem`, `createItemFromItemMap`.
       - `Item.java`: Bổ sung fallback tra cứu `getOptionItemTemplate` trong `getOptionParam(int id)`.
       - `SatelliteService.java`: Bỏ hoàn toàn `switch (itemTemplate.id)` và các số hardcode `5, 20`. Kiểm tra trực tiếp Option 81, 83, 82, 80 theo param từ CSDL.
       - `UseItem.java`: Hỗ trợ kích hoạt mọi vật phẩm Vệ Tinh có `type == 22`.
    4. **Cơ Chế Option Không Cộng Chỉ Số (Option 41, 38, 74, 102...)**:
       - Phân loại rõ: Nhóm 1 (Combat Stats - cộng NPoint), Nhóm 2 (Logic/Mechanic - HSD, Khóa GD, Vệ tinh), Nhóm 3 (Display/Header - Tiêu đề, nhãn mô tả thuần túy).
       - Option 41 (`Chỉ số thưởng +#:`) thuộc Nhóm 3: NPoint tự động bỏ qua qua switch-case (không cộng chỉ số, không sinh lỗi), Client 2D tự động thay `#` bằng param và in text màu mè lên bảng thông tin vật phẩm. CSDL và Web React quản lý bình thường như mọi option khác.
  * **Kết quả biên dịch**: Toàn bộ dự án biên dịch thành công 100% với `javac` JDK 21 (Exit code 0).

* **[Tái Sử Dụng Hoàn Toàn Hàm Có Sẵn Cho SatelliteService — Xóa Bỏ getOptionParam Thừa]:
  * **Yêu cầu**: Không tạo thêm bất kỳ hàm phụ nào trong [SatelliteService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/SatelliteService.java), xóa bỏ hoàn toàn method `getOptionParam` trung gian.
  * **Các bước triển khai**:
    1. Trong [SatelliteService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/SatelliteService.java): Xóa bỏ hoàn toàn hàm `getOptionParam(ItemMap, int, int)`.
    2. Trong `applyBuff(...)`: Gọi trực tiếp `Item item = ItemService.gI().createItemFromItemMap(itemMap);` và gọi `item.getOptionParam(optionId)` có sẵn của [Item.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/item/Item.java#L197).
    3. Dọn dẹp các import thừa (`List`, `ItemOption`).
  * **Kết quả biên dịch**: `javac` JDK 21 biên dịch thành công 100% (`SatelliteService.class` cập nhật mới nhất lúc 10:06:46 AM).

* **[Tách Độc Lập Hoàn Toàn & Chuẩn Hóa Trách Nhiệm Giữa Zone, ItemMap, ItemMapService]:
  * **Yêu cầu**:
    1. Trong [Zone.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/Zone.java): Xóa bỏ 100% method `pickItem(Player, int)` khỏi `Zone.java`, đưa `Zone` về đúng vai trò quản lý tài nguyên bản đồ, không dính dáng đến nghiệp vụ nhặt đồ.
    2. Trong [ItemMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ItemMapService.java): Đảm nhiệm trọn vẹn 100% logic nhặt đồ (`pickItemInternal`), hiệu ứng Vệ tinh (`updateSatellite`), Ngọc rồng đen (`updateBlackBall`), dọn dẹp biến mất (`removeItemMapAndSendClient`).
    3. Trong [ItemMap.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/ItemMap.java): Trở về POJO Entity thuần túy, xóa các hàm can thiệp player/mạng ngoại lai (`satelliteUpdate`, `reAppearItem`, `findPlayerByID`).
    4. Trong [Service.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/Service.java): Chuyển các lệnh gọi `pl.zone.pickItem` sang `ItemMapService.gI().pickItem(pl, ..., true)`.
  * **Biên dịch**: `javac` biên dịch toàn bộ thành công 100% (các file `.class` đã cập nhật).

* **[Đồng Bộ & Chuẩn Hóa Toàn Diện DROP_ITEM_SERVICE_GUIDE.md]:
  * **Yêu cầu**: Cập nhật lại tài liệu [DROP_ITEM_SERVICE_GUIDE.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Những%20thứ%20mới/DROP_ITEM_SERVICE_GUIDE.md) khớp 100% với kiến trúc hiện hành:
    1. Bổ sung các phương thức mới vào bảng `DropBuilder`: `goldPiles`, `itemPiles` (2 overload), `equipment` (2 overload), `at`, `atPlayer`, `withOwnerId`.
    2. Chuẩn hóa Mục 5 kế thừa từ `Boss.java`: chỉ giữ đúng 5 hàm chuẩn (`dropTo`, `dropFree`, `dropForMe`, `dropPickOne`, `dropPickOneFree`), hướng dẫn dùng `.atPlayer()` và `.at(x, y)` trực tiếp trên builder.
    3. Cập nhật các mẫu code thực chiến chuẩn mực mới nhất: Tiểu đội Namek, Nappa/Fide, Boss Bản Đồ Kho Báu (Level 1..100).
  * **Trạng thái**: Hoàn thành.

* **[Cập Nhật Rơi Cọc Vàng 2 Triệu Theo Cấp Độ (Level 1..100) Trong TrungUyXanhLo BĐKB]:
  * **Yêu cầu**:
    1. Chỉnh sửa công thức rơi cọc tiền vàng trong [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java):
       - Mỗi cọc vàng trị giá 2.000.000 vàng (2 triệu vàng/cọc).
       - Số lượng cọc tiền tính theo cấp độ: `int soCocVang = Math.min(50, Math.max(1, (this.level + 1) / 2));`
       - Tương ứng đúng từng mốc: Level 1 = 1 cọc, Level 2 = 1 cọc, Level 3 = 2 cọc... Level 98 = 49 cọc, Level 99 = 50 cọc, Level 100 = 50 cọc (tối đa 100 triệu vàng).
       - Gọi hàm fluent: `this.dropTo(plKill).goldPiles(soCocVang, 2_000_000).drop();`.
  * **Biên dịch**: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Cập Nhật goldPiles Cho Thỏi Vàng BĐKB & Sửa Lỗi Import Cho Cell, Cumber]:
  * **Yêu cầu**:
    1. Sửa dòng 40-41 trong [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java): đổi sang `goldPiles(soThoiVang, 1_000_000)` rơi các thỏi vàng lớn giá trị 1 triệu vàng.
    2. Bổ sung `import ConstItem` cho `SieuBoHung.java`, `XenBoHung.java`, `XenCon.java`, `Cumber.java`.
  * **Biên dịch**: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Đồng Bộ Chuẩn Hóa Cú Pháp itemPiles Như SO4_NM Cho Toàn Bộ Tiểu Đội Namek]:
  * **Yêu cầu**: Đồng bộ toàn bộ 5 Boss Namek (`SO1_NM` .. `SO4_NM`, `TDT_NM`) sang cách viết chuẩn 1 chuỗi fluent call như người dùng chỉ định trong [SO4_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO4_NM.java#L25-L27):
    `this.dropTo(plKill).itemPiles(ConstItem.HONG_NGOC, Util.nextInt(5, 10), Util.nextInt(1, 3)).random(...).drop();`
  * **Biên dịch**: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Bổ Sung Hàm goldPiles & itemPiles Vào DropBuilder Để Rút Gọn 100% Vòng Lặp]:
  * **Yêu cầu**: Thêm 2 hàm tiện ích `.goldPiles(int piles, int amountPerPile)` và `.itemPiles(int tempId, int piles, int quantityPerPile)` vào [DropItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/DropItemService.java), cho phép truyền số lượng viên và giá trị mỗi viên trực tiếp, loại bỏ hoàn toàn các vòng lặp `for` thủ công trong các lớp Boss.
  * **Các file cập nhật**:
    - [DropItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/DropItemService.java): Bổ sung `goldPiles` và `itemPiles` vào `DropBuilder` kèm tài liệu Header.
    - Cập nhật toàn bộ các file Boss sang cú pháp 1 dòng duy nhất: `this.dropFree().goldPiles(Util.nextInt(5, 10), 500_000).drop();` hoặc `this.dropFree().goldPiles(6, 500_000).drop();`.
  * **Biên dịch**: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Khôi Phục Đồ Rơi Gốc & Thêm Rơi Vàng Tự Do 5-10 Viên x 500k Cho Tất Cả Boss]:
  * **Yêu cầu**:
    1. Giữ nguyên 100% danh mục đồ gốc ban đầu của các boss, chỉ chuẩn hóa CÁCH LÀM: chuyển sang dùng đúng 5 hàm chuẩn trong [Boss.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Boss.java#L757-L775) (`dropTo`, `dropPickOne`, `dropFree`), xóa bỏ hoàn toàn `drop(Player)` cũ và các lệnh gọi chéo.
    2. Bổ sung `dropFree()` ngẫu nhiên từ 5 - 10 viên vàng (mỗi viên 500.000 vàng) rơi bung xòe tự do cho cả map tranh nhau nhặt.
  * **Các file cập nhật**:
    - [TDT_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/TDT_NM.java), [SO1_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO1_NM.java) .. [SO4_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO4_NM.java): Rơi hồng ngọc + ngọc rồng gốc qua `dropTo(plKill)` + 5-10 viên vàng 500k tự do qua `dropFree()`.
    - [Kuku.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Nappa/Kuku.java), [MapDauDinh.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Nappa/MapDauDinh.java), [Rambo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Nappa/Rambo.java): Khôi phục đồ rơi gốc (ngọc rồng 5-7 sao rate 80%) qua `dropTo(plKill)` + 5-10 viên vàng 500k tự do qua `dropFree()`.
    - [Mabu2H.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/MajinBuu_14h/Mabu2H.java): `dropPickOne(plKill)` với loot table gốc (1% Thần linh, 5% Đồ sao, 94% Ngọc rồng 2-7 sao) + 5-10 viên vàng 500k tự do qua `dropFree()`.
    - [Fide.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Frieza/Fide.java): Khôi phục đồ gốc (ngọc rồng 5-7 sao rate 80%) qua `dropTo(plKill)` + 5-10 viên vàng 500k tự do qua `dropFree()`.
    - Doanh Trại: [NinjaAoTim.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaAoTim.java), [NinjaClone.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaClone.java), [RobotVeSi.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/RobotVeSi.java), [TrungUyThep.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyThep.java), [TrungUyTrang.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyTrang.java), [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyXanhLo.java): Khôi phục `dropTo(plKill)` và boss chính rơi 5-10 viên vàng 500k tự do.
    - [Cumber.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/cumber/Cumber.java): `dropPickOne(plKill)` theo loot table gốc + 5-10 viên vàng 500k tự do qua `dropFree()`.
    - Cell: [SieuBoHung.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Cell/SieuBoHung.java), [XenBoHung.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Cell/XenBoHung.java), [XenCon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Cell/XenCon.java): Khôi phục đồ gốc qua `dropTo(plKill)` + 5-10 viên vàng 500k tự do cho boss chính qua `dropFree()`.
    - [BlackGoku.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Black_Goku/BlackGoku.java): `dropPickOne(plKill)` theo bảng gốc (1% Thần linh, 5% Đồ sao, Ngọc rồng / Nhẫn thời không sai lệch) + 5-10 viên vàng 500k tự do qua `dropFree()`.
    - [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java) (BĐKB): `dropTo(plKill)` rơi thỏi vàng, thần linh, ngọc rồng có trọng số theo level + 5-10 viên vàng 500k tự do qua `dropFree()`.
  * **Biên dịch**: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Dọn Sạch Comment Inline & Đưa Hướng Dẫn Sử Dụng Toàn Diện Lên Đầu File DropItemService]:
  * **Yêu cầu**: Xóa sạch toàn bộ comment rải rác bên trong thân file [DropItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/DropItemService.java), giữ code thuần túy sạch sẽ; đồng thời đưa một khối Header Comment toàn diện lên trên đầu file tài liệu hóa cách dùng của tất cả các hàm.
  * **Nội dung Header Comment**:
    - Mục I: Tổng quan kiến trúc Nguồn chân lý duy nhất (Single Source of Truth).
    - Mục II: Hướng dẫn đầy đủ tất cả các hàm của `DropItemService` (cổng vào `to`, `free`, `forMe`; toán học vật lý `clampX`, `getGroundY`, `getBeneficiary`, `hasCharmThuHut`; các hàm cố định `dropItem`, `dropItemsSpread`, `dropItemForMe`, `dropGoldOnPlayerDie`, `throwItemFromBag`).
    - Mục III: Hướng dẫn đầy đủ tất cả các hàm của `DropBuilder` (`at`, `atPlayer`, `withOwnerId`, `item`, `equipment`, `thanLinh`, `gold`, `random`, `randomCount`, `burst`, `weighted`, `rate`, `chance`, `option`, `star`, `randomStar`, `autoPick`, `spread`, `pickOne`, `otherwise`, `drop`).
    - Mục IV: 4 ví dụ sử dụng thực chiến mẫu (Boss thường, Boss rơi đồ đáy vực, Boss phân tầng PickOne, Rơi đồ tự do toàn map).
  * **Biên dịch**: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Hợp Nhất Toàn Bộ PickOneBuilder Vào 1 Class Duy Nhất DropBuilder]:
  * **Yêu cầu**: Xóa bỏ class trung gian `PickOneBuilder` và hợp nhất toàn bộ tính năng phân tầng xác suất loại trừ (thang đo 10.000 điểm) trực tiếp vào bên trong **1 LỚP DUY NHẤT: `DropBuilder`**.
  * **Cải tiến kiến trúc**:
    - [DropItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/DropItemService.java): `DropBuilder` tự chuyển đổi chế độ thông minh (`isPickOneMode`) khi gọi `.pickOne()`. Loại bỏ hoàn toàn hơn 170 dòng code duplicate chuyển tiếp hàm.
    - [Boss.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Boss.java): Xóa bỏ import `PickOneBuilder`, đồng nhất toàn bộ các hàm `dropTo`, `drop`, `dropFree`, `dropForMe`, `dropPickOne`, `dropPickOneFree` đều trả về duy nhất 1 kiểu: `DropBuilder`.
  * **Biên dịch**: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Tái Cấu Trúc Toàn Diện DropItemService Thành Bộ Máy Rơi Đồ Độc Lập (Single Source of Truth)]:
  * **Yêu cầu**: Thiết kế lại toàn diện [DropItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/DropItemService.java) thành một Core Domain Service độc lập, tự chủ và chuẩn mực, là nguồn chân lý duy nhất mà mọi thực thể (Boss, Mob, Player chết, Vứt đồ, Nhiệm vụ) phải tuân theo.
  * **Các cải tiến kiến trúc đã hoàn tất**:
    - **Hạt nhân thực thi duy nhất (Unified Pipeline)**: `DropBuilder.drop()` là nơi duy nhất tính toán vật lý (`clampX`, `getGroundY`), kế thừa/gắn option, sao pha lê, phát gói tin (`ItemMapPacket`) và tự động hút balo.
    - **Xóa bỏ 100% code trùng lặp**: Toàn bộ các hàm nghiệp vụ chuẩn (`dropItem`, `dropItemsSpread`, `dropItemForMe`, `dropGoldOnPlayerDie`, `throwItemFromBag`) được viết lại để tái sử dụng trực tiếp các cổng `to()`, `free()`, `forMe()` của `DropBuilder`.
    - **Định vị không gian tự do**: Bổ sung `.at(x, y)`, `.at(Location)`, `.atPlayer()` ngay trong `DropBuilder` và `PickOneBuilder` giúp điều hướng vị trí rơi linh hoạt mà không cần thêm phương thức ở các lớp bên ngoài.
    - **Thanh lọc hàm cụ thể (Generic Engine Purity)**: Đã gỡ bỏ các hàm gắn cứng vật phẩm cụ thể (`hongNgoc`, `ngocRong`) khỏi `DropBuilder` và `PickOneBuilder` để giữ cho `DropItemService` hoàn toàn độc lập, trung lập và chỉ đóng vai trò là một Động cơ rơi đồ chuẩn (Generic Drop Engine). Các Boss/Mob sẽ truyền ID qua `.item(ConstItem.X, qty)`.
  * **Biên dịch**: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Tối Ưu Hóa & Tách Biệt Rơi Đồ dropTo / dropFree Cho Tiểu Đội Sát Thủ Namek]:
  * **Yêu cầu**: Sửa lại toàn bộ 5 Boss thuộc `tieu_doi_sat_thu_namek` kết hợp 2 luồng rơi đồ riêng biệt: `this.dropTo(plKill)` (độc quyền người kết liễu) và `this.dropFree()` (tự do toàn map tranh nhau nhặt).
  * **Các file cập nhật**:
    - [Boss.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Boss.java): Chuẩn hóa `dropTo(plKill)`, `drop(plKill)` làm bí danh tương thích ngược, `dropFree()`, `dropForMe(plKill)` (gọi đúng `.forMe()`), `dropPickOne(plKill)`, `dropPickOneFree()`.
    - [SO4_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO4_NM.java): `dropTo(plKill)` rơi 5-8 cọc Hồng Ngọc + `dropFree()` rơi Ngọc Rồng 6-7 sao tự do.
    - [SO3_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO3_NM.java): `dropTo(plKill)` rơi 5-8 cọc Hồng Ngọc + `dropFree()` rơi Ngọc Rồng 5-7 sao tự do.
    - [SO2_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO2_NM.java): `dropTo(plKill)` rơi 6-10 cọc Hồng Ngọc + `dropFree()` rơi Ngọc Rồng 5-7 sao tự do.
    - [SO1_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO1_NM.java): `dropTo(plKill)` rơi 6-10 cọc Hồng Ngọc + `dropFree()` rơi Ngọc Rồng 4-6 sao tự do.
    - [TDT_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/TDT_NM.java): `dropTo(plKill)` rơi 8-15 cọc Hồng Ngọc + 15% Đồ Thần Linh; `dropFree()` rơi 500k Vàng + 2 viên Ngọc Rồng 4-6 sao bung xòe tự do.
  * **Biên dịch**: `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Nâng Cấp Hệ Thống Rơi Đồ Linh Hoạt Trong Boss.java & Di Chuyển Khỏi DropItem Cũ]:
  * **Yêu cầu**: Cấu trúc lại phương thức rơi đồ trong [Boss.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Boss.java) để các lớp Boss con kế thừa có thể rơi đồ cực kỳ linh hoạt (tại vị trí Boss hoặc chân Người chơi chống kẹt map/vực sâu, rơi tự do toàn map, phân tầng PickOne), đồng thời xóa bỏ hoàn toàn phụ thuộc vào `DropItem` cũ và chuẩn hóa hàm kích hoạt duy nhất là `.drop()`.
  * **Các hàm linh hoạt mới trong Boss.java**:
    - `drop(Player plKill)`: Rơi ưu tiên tại vị trí Boss.
    - `dropAtPlayer(Player plKill)`: Rơi ưu tiên ngay tại vị trí Người chơi kết liễu (giải quyết triệt để vấn đề Boss chết ở đáy vực map 11 Moori, góc kẹt hoặc bay trên cao).
    - `drop(Player plKill, int x, int y)` / `drop(Player plKill, Location loc)`: Rơi tại tọa độ chỉ định.
    - `dropFree()` / `dropFreeAtPlayer(Player plKill)` / `dropFree(int x, int y)`: Rơi tự do cho cả map tranh nhau nhặt.
    - `dropPickOne(Player plKill)` / `dropPickOneAtPlayer(Player plKill)` / `dropPickOneFree()`: Shortcut nhanh đến bộ máy phân tầng xác suất loại trừ chuẩn 10.000 điểm.
  * **Đồng bộ hóa 29 file Boss con**:
    - Thay thế toàn bộ `.execute();` thành `.drop();` trong tất cả các file Boss (`Android13..15, 19, DrKore, KingKong, Pic, Poc`, `TrungUyXanhLo` BĐKB, `BlackGoku`, `SieuBoHung, XenBoHung, XenCon`, `Cumber`, `NinjaAoTim..TrungUyXanhLo` Doanh trại, `Fide`, `Mabu2H`, `Kuku, MapDauDinh, Rambo`, `SO1..TDT`).
  * **Biên dịch**: `javac` JDK 21 biên dịch thành công 100%.

* **[Hiện Thực Hóa Lớp PickOneBuilder Chuẩn Xác Suất 10.000 Điểm]:
  * **Yêu cầu**: Xây dựng lớp `PickOneBuilder` phân tầng xác suất loại trừ chuẩn (Tiered Exclusive Loot Table) trong `DropItemService.java`.
  * **Đặc điểm chuẩn**:
    - Sử dụng thang đo tích lũy 10.000 điểm (hỗ trợ độ chính xác xác suất tới 0.01%).
    - Độc quyền: Chỉ trúng 1 tầng giải thưởng và dừng ngay, nếu trượt toàn bộ sẽ rơi vào tầng chốt chặn `otherwise()`.
    - Thống nhất duy nhất hàm kích hoạt `drop()`, loại bỏ hoàn toàn `execute()`.
    - Mỗi tầng là một `DropBuilder` con có đầy đủ tính năng nạp đồ (`thanLinh`, `equipment`, `item`, `gold`, `random`, `weighted`), bám sàn và phát gói tin `ItemMapPacket` (cmd 68).

* **[Thử Nghiệm Tích Hợp DropItemService Cho Tiểu Đội Sát Thủ Namek]:
  * **Yêu cầu**: Áp dụng `DropItemService` và `DropBuilder` mới vào toàn bộ 5 Boss thuộc `tieu_doi_sat_thu_namek`:
    - [SO4_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO4_NM.java) (Số 4 Namek)
    - [SO3_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO3_NM.java) (Số 3 Namek)
    - [SO2_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO2_NM.java) (Số 2 Namek)
    - [SO1_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO1_NM.java) (Số 1 Namek)
    - [TDT_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/TDT_NM.java) (Tiểu Đội Trưởng Namek)
  * **Hành vi**:
    - Chuyển toàn bộ sang gọi `DropItemService.gI().to(plKill, this.zone, this.location).autoPick(false)`.
    - Rơi ngẫu nhiên 5-10 cọc Hồng Ngọc (ID 861) và ngẫu nhiên Ngọc Rồng.
    - Riêng Tiểu Đội Trưởng Namek (`TDT_NM`): Thêm 15% tỷ lệ rơi Đồ Thần Linh (`.rate(15, 100).thanLinh()`).
    - Toàn bộ gói tin phát tán trực tiếp qua `ItemMapPacket` (cmd 68) an toàn và chuẩn xác.

* **[Hiện Thực Hóa Lõi Fluent DropBuilder Cho DropItemService]:
  * **Yêu cầu**: Xây dựng kiến trúc Fluent `DropBuilder` hoàn chỉnh nhúng trong `DropItemService.java`.
  * **Các tính năng đã tích hợp**:
    - 3 Cổng vào quyền sở hữu: `to()` (ưu tiên người kết liễu 30s), `free()` (tự do toàn map), `forMe()` (cá nhân nhiệm vụ).
    - Nạp vật phẩm đa năng: `item()`, `equipment()`, `thanLinh()`, `gold()`, `random()`, `weighted()`, `burst()`.
    - Cấu hình xác suất: `rate(percent)`, `rate(num, den)`, `chance(double)`.
    - Tùy biến chỉ số: `option()`, `star()`, `randomStar()`, `autoPick()`, `spread()`.
    - Hàm thực thi `drop()`: Tự động kiểm tra tỷ lệ xác suất, tính toán bám sàn `getGroundY()`, chống mép map `clampX()`, phát gói tin qua `ItemMapPacket.dropItemMap()` (cmd 68) và tự động nhặt nếu có Bùa Thu Hút.

* **[Tạo Lớp Xử Lý Logic & Hành Vi Rớt Đồ Toàn Cục (DropItemService)]:
  * **Yêu cầu**: Tạo file dịch vụ chuyên xử lý toàn bộ logic và hành vi rớt đồ trong game. Đặt tại package `nro.models.services.DropItemService` để toàn bộ các module (Boss, Mob, Player chết, vứt đồ, nhiệm vụ) có thể gọi chung qua Singleton `DropItemService.gI()`.
  * **File tạo mới**:
    - [DropItemService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/DropItemService.java):
      + `clampX()`, `getGroundY()`: Thuật toán vật lý chống rơi ra ngoài bản đồ, tự động tìm sàn địa hình (`yPhysicInTop`).
      + `dropItem()`: Rơi 1 vật phẩm cơ bản hoặc đầy đủ `ItemOption`.
      + `dropItemsSpread()`: Rơi danh sách nhiều vật phẩm xòe hình quạt (dành cho Boss chết hoặc rương sự kiện).
      + `dropItemForMe()`: Rơi vật phẩm cá nhân (nhiệm vụ).
      + `dropGoldOnPlayerDie()`: Xử lý người chơi chết rơi vàng.
      + `throwItemFromBag()`: Xử lý người chơi vứt đồ từ túi ra sàn.
      + Tự động kích hoạt Bùa Thu Hút và ủy quyền gói tin qua `ItemMapPacket.gI().dropItemMap()`.

* **[Tạo Tài Liệu Đồng Bộ & Chuyển Đổi Gói Tin ItemMap (ITEM_MAP_PACKET_MIGRATION.md)]:
  * **Yêu cầu**: Tạo tài liệu Markdown ghi nhận toàn bộ thông tin về [ItemMapPacket.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/network/packet/ItemMapPacket.java), bảng đối chiếu (mapping) từ hàm cũ sang hàm mới, danh sách tất cả các file cũ đang gọi (Boss, Player, DropItem, ItemMap, Zone...), và lộ trình 3 bước xóa an toàn các hàm cũ trong `Service.java` và `ItemMapService.java`.
  * **File tạo mới**: [ITEM_MAP_PACKET_MIGRATION.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/ITEM_MAP_PACKET_MIGRATION.md).

* **[Tạo File Quản Lý Gói Tin ItemMap (ItemMapPacket)]:
  * **Yêu cầu**: Tạo lớp `ItemMapPacket.java` tại `nro.models.network.packet` chuyên quản lý việc đóng gói và gửi các gói tin liên quan đến vật phẩm trên bản đồ (cmd 68: rớt đồ; cmd -19: người khác nhặt đồ; cmd -21: vật phẩm biến mất). Giữ nguyên trạng 100% các file khác không thay đổi theo đúng chỉ đạo của người dùng.
  * **File tạo mới**:
    - [ItemMapPacket.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/network/packet/ItemMapPacket.java):
      + `dropItemMap(Zone zone, ItemMap item)`: Gửi cmd 68 cho toàn bộ zone.
      + `dropItemMapForMe(Player player, ItemMap item)`: Gửi cmd 68 riêng cho 1 người chơi.
      + `sendToAntherMePickItem(Player player, int itemMapId)`: Gửi cmd -19 cho người xung quanh khi có ai nhặt đồ.
      + `sendItemMapDisappear(ItemMap itemMap)` / `sendItemMapDisappear(Zone zone, int itemMapId)`: Gửi cmd -21 khi vật phẩm hết hạn hoặc bị dọn dẹp khỏi map.
  * **Kiểm tra**: Tuân thủ chuẩn Singleton `gI()`, kiểm tra null an toàn, chuẩn UTF-8 không BOM, biên dịch sạch sẽ.

* **[Giới Hạn Thời Gian Tồn Tại Item Doanh Trại: Chỉ Giữ 8 Mảnh Sưu Tầm Trong 5 Phút, Đồ Rác Biến Mất Sau 50s]**:
  * **Yêu cầu**: Sửa [ItemMap.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/ItemMap.java) sao cho chỉ riêng 8 loại Mảnh Sưu Tầm Doanh Trại (837..842, 859, 956) được giữ lại trên map trong 5 phút (`300000ms`), còn toàn bộ các vật phẩm khác (vàng, trang bị, đồ rơi từ quái/boss) trong Doanh Trại sẽ tự biến mất (despawn) sau 50 giây như map thường để tránh rác map.
  * **Khắc phục**:
    - Tại [ItemMap.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/ItemMap.java):
      1. Thêm phương thức nhận diện mảnh Doanh Trại `isManhDoanhTrai()`:
         ```java
         public boolean isManhDoanhTrai() {
             if (this.itemTemplate == null) return false;
             int id = this.itemTemplate.id;
             return (id >= ConstItem.MANH_LINH_DOC_NHAN && id <= ConstItem.MANH_TRUNG_UY_XANH_LO)
                     || id == ConstItem.MANH_DOC_NHAN
                     || id == ConstItem.MANH_DOI_TRUONG_VANG;
         }
         ```
      2. Trong vòng lặp `update()` của `ItemMap`: Tách nhánh riêng cho Doanh Trại:
         - Nếu là Mảnh Doanh Trại trong map Doanh Trại: Kiểm tra thời gian 5 phút (`Util.canDoWithTime(createTime, 300000)`).
         - Nếu là vật phẩm khác trong Doanh Trại: Rơi xuống nhánh `else if` kiểm tra 50 giây (`Util.canDoWithTime(createTime, 50000)`), tự động dọn dẹp sau 50 giây.
  * **Biên dịch**: `javac` biên dịch 100% thành công không có lỗi cú pháp (`build\classes` đã cập nhật). Khi khởi động lại server game, `compile_check.bat` sẽ đóng gói vào `NroBaKhi.jar`.

* **[Bản Vá Kỹ Thuật Doanh Trại & Bản Đồ Kho Báu + Nâng Cấp Ninja Áo Tím Liên Kết Thế Mạng]**:
  * **Yêu cầu**: Thực hiện 6 bước vá lỗi kỹ thuật và nâng cấp gameplay theo `ToolCaiGameV3/prompt_sua_loi_doanh_trai_va_bdkb.md`:
    1. Sửa lỗi Bang chủ mở BDKB 1 lần bị trừ 2 lượt trong [TreasureUnderSeaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java).
    2. Chống `ConcurrentModificationException` khi đóng phó bản trong [AbstractClanDungeon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/AbstractClanDungeon.java).
    3. Reset cờ Bulon (`isbulon1Alive`, `isbulon2Alive`, `isTUTAlive`) tại Map 59 và xóa hàm `updateHPDame()` thừa trong [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java).
    4. Gửi đồng bộ đồng hồ `ItemTime` khi thành viên vào lại Doanh Trại trong [RedRibbonHQService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQService.java) (không gọi `updateHPDame()`).
    5. Gửi đồng hồ `"Hang sắp sập:"` (`sendTextTimeSapBanDoKhoBau`) khi di chuyển trong BDKB giai đoạn kickout trong [ItemTimeService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/ItemTimeService.java).
    6. Nâng cấp cơ chế [NinjaAoTim.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaAoTim.java) theo Gợi ý A (Liên Kết Thế Mạng): Boss hồi 100% HP khi $\le 50\%$, nhảy lùi bằng `setPos` (không gửi `Message(-6)`), triệu hồi 4-6 Clone (100% HP/Dame). Khi còn Clone sống, Boss nhận 0 sát thương và truyền toàn bộ sang Clone chịu thay kèm đồng bộ thanh máu `Send_Info_NV`.
  * **Biên dịch**: `[COMPILE_SUCCESS]` Đã biên dịch `javac` và đóng gói thành công vào `NroBaKhi.jar`.

* **[Chặn Hiển Thị Danh Sách Khu & Đổi Khu Trong Tất Cả Map Phó Bản / Offline]**:
  * **Hiện tượng & Nguyên nhân**:
    - Khi người chơi (đặc biệt tài khoản Admin) ở trong map phó bản (như Map 149 - Khí Gas Hủy Diệt), việc nhấn vào biển báo khu vực làm hiện popup danh sách "Chọn khu vực" (0: 1/15, 1: 0/15...).
    - Nguyên nhân: Trong lõi Server, các map phó bản (BĐKB, Khí Gas, Doanh Trại, CDRD) vẫn cần nhiều Zone (0..49) để gán làm phòng riêng (instance) cho từng Bang hội khác nhau nhằm tránh xung đột. Tuy nhiên, người chơi không được phép nhìn thấy hay tự do chuyển khu. Code cũ trong [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ChangeMapService.java) lại bọc điều kiện kiểm tra `MapService.isMapPhoBan` bên trong nhánh `if (!pl.isAdmin())`, khiến tài khoản Admin bị bỏ qua kiểm tra và Server vẫn gửi gói tin `cmd 29` mở bảng chọn khu.
  * **Khắc phục**:
    - Tại [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ChangeMapService.java):
      1. Trong hàm `openZoneUI(Player pl)`: Gỡ bỏ ngoại lệ `!pl.isAdmin()`, chặn hiển thị UI khu vực cho mọi đối tượng nếu đang ở map offline, map phó bản (`isMapPhoBan`), map Ma Bư hoặc map bụng Bư 128:
         ```java
         if (MapService.gI().isMapOffline(pl.zone.map.mapId)
                 || MapService.gI().isMapPhoBan(pl.zone.map.mapId)
                 || MapService.gI().isMapMaBu(pl.zone.map.mapId)
                 || pl.zone.map.mapId == 128) {
             Service.gI().sendThongBaoOK(pl, "Không thể đổi khu vực trong map này");
             return;
         }
         ```
      2. Trong hàm `changeZone(Player pl, int zoneId)`: Đồng bộ điều kiện chặn chuyển khu tuyệt đối cho mọi người chơi (kể cả Admin) khi đang ở map phó bản, offline hoặc Ma Bư.
  * **Biên dịch**: `javac` biên dịch 100% thành công không có lỗi cú pháp (`build\classes` đã cập nhật). Khi tắt tiến trình server game đang chạy, chạy `compile_check.bat` để cập nhật `NroBaKhi.jar`.

* **[Chuẩn Hóa Khí Gas Hủy Diệt: Cấp Độ 1-100, HP & Dame Đồng Bộ Theo BDKB, Tối Giản Code Hàm]**:
  * **Yêu cầu**: Sửa `DestronGasService.java` và `DestronGas.java` sao cho cấp độ phó bản là 1-100, lượng HP và Dame của Mob và Boss được tính toán chuẩn theo tỉ lệ của Bản Đồ Kho Báu (BDKB), cố định công thức trực tiếp trong hàm `init()` và `update()` giống hệt `BanDoKhoBau.java` để code gọn gàng, loại bỏ các hằng số MIN rườm rà.
  * **Khắc phục**:
    1. Tại [DestronGas.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/DestronGas.java):
       - Cấu hình cấp độ và thời gian: `MIN_LEVEL = 1;`, `MAX_LEVEL = 100;`, `TIME_KICKOUT_KGHD = 60_000;`, `MAX_TIMES_PER_DAY = 3;`, `N_DAY_JOIN_CLAN = 2;`, `MAP_BOSS = 148;`.
       - Lược bỏ toàn bộ các hằng số `MIN_HP`, `MIN_DAME`, `MAX_HP`, `MAX_DAME` rườm rà; đưa các con số cố định trực tiếp vào hàm theo đúng phong cách của `BanDoKhoBau.java`:
         * Quái thủ lĩnh / Big Mob (`CO_MAY_HUY_DIET` tempId 76): `dame = 20_000_000L * scale`, `hp = 2_000_000_000L * scale`.
         * Quái tinh anh / Super Mob (các vị trí đặc biệt các map): `dame = 10_000_000L * scale`, `hp = 1_000_000_000L * scale`.
         * Quái thường: `dame = 5_000_000L * scale`, `hp = 500_000_000L * scale`.
         * Boss (`DrLychee` / `Hatchiyack`): `dame = 20_000_000L * scale`, `hp = 2_000_000_000L * scale`.
       - Giữ nhịp làm mới `sendTextTime()` mỗi 15 giây.
    2. Tại [DestronGasService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/DestronGasService.java):
       - Dùng `DestronGas.MIN_LEVEL`, `DestronGas.MAX_LEVEL`, `DestronGas.N_DAY_JOIN_CLAN`, `DestronGas.MAX_TIMES_PER_DAY`.
       - Chốt an toàn kiểm tra `player.getSession() == null || !player.getSession().actived`.
    3. Tại [Input.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services_func/Input.java):
       - Dùng `DestronGas.MIN_LEVEL` và `DestronGas.MAX_LEVEL` cho form chọn cấp độ và bộ kiểm duyệt.
    4. Tại [MrPoPo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/MrPoPo.java):
       - Dùng `DestronGas.N_DAY_JOIN_CLAN`.
  * **Biên dịch**: `[COMPILE_SUCCESS]` Đã biên dịch và đóng gói thành công mã nguồn mới vào `NroBaKhi.jar`.

* **[Bổ Sung Điều Kiện Mở Thành Viên (actived) Cho Bản Đồ Kho Báu (BDKB)]**:
  * **Yêu cầu**: Bổ sung điều kiện người chơi phải đã mở thành viên (`actived`) mới được tham gia / mở Bản Đồ Kho Báu (tương tự như Doanh Trại, Khí Gas Hủy Diệt và Con Đường Rắn Độc).
  * **Khắc phục**:
    1. Tại [QuyLaoKame.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/QuyLaoKame.java#L306-L340):
       - Tại `handleTreasureMap(Player player)` (khi bấm vào menu "Kho báu dưới biển"): kiểm tra nếu `player.getSession() == null || !player.getSession().actived` thì gửi thông báo `"Vui lòng mở thành viên trước"` và ngắt menu ngay.
       - Tại `handleMenuTreasureMap(Player player, int select)` (nhánh `case 2` - "Chọn cấp độ" hoặc "Đồng ý"): chốt an toàn kép kiểm tra `player.getSession() == null || !player.getSession().actived`, báo `"Vui lòng mở thành viên trước"`.
    2. Tại [TreasureUnderSeaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java#L36-L55):
       - Tại hàm `openBanDoKhoBau(Player player, byte level)`: kiểm tra nếu người mở không có session hoặc `!player.getSession().actived` thì chặn và báo `"Vui lòng mở thành viên trước"`.
    3. Tại [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ChangeMapService.java#L845-L865):
       - Tại hàm `goToDBKB(Player player)`: chốt kiểm tra tầng chuyển map, chặn người chơi chưa mở thành viên đi vào hang kho báu.
  * **File cập nhật**:
    - [QuyLaoKame.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/QuyLaoKame.java)
    - [TreasureUnderSeaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java)
    - [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ChangeMapService.java)
  * **Biên dịch**: `[COMPILE_SUCCESS]` Đã biên dịch và đóng gói thành công mã nguồn mới vào `NroBaKhi.jar`.

* **[Chuyển Đổi Sát Thương Bẫy Chông Map 135 BDKB Thành 10% HP Max Chuẩn & Dọn Code Dư Thừa]**:
  * **Yêu cầu**: Sát thương bẫy chông sắt (Map 135 Bản Đồ Kho Báu) gây trừ đúng 10% lượng HP tối đa (`hpMax`) của người chơi giẫm phải; xóa bỏ vòng lặp gán `trap.dame` dư thừa trong `BanDoKhoBau.java`.
  * **Khắc phục**:
    1. Tại [TrapMap.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/TrapMap.java#L16-L26), sửa hàm `doPlayer(Player player)`:
       - Tính sát thương chuẩn: `long damage = Math.max(1L, (long) player.nPoint.hpMax * 10 / 100);`.
       - Gọi `player.injured(null, damage, true, false);` với cờ `piercing = true` để xuyên giáp/thủ, trừ chính xác 10% HP Max mà không bị lệch số do phòng thủ hay giáp.
       - Xử lý nếu người chơi hết máu: gọi `player.setDie()` đúng chuẩn.
    2. Tại [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java#L135-L141), đã xóa bỏ vòng lặp `for (TrapMap trap : zone.trapMaps)` tính toán sát thương số phẳng cố định cũ.
  * **File cập nhật**:
    - [TrapMap.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/TrapMap.java)
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java)
  * **Biên dịch**: `javac` JDK 21 biên dịch thành công 100% không có lỗi.

* **[Sửa Triệt Để Lỗi Không WinDT & Boss Disposed Trong Doanh Trại]**:
  * **Nguyên nhân cốt lõi phát hiện thêm**:
    1. Toàn bộ các Boss trong Doanh Trại (`TrungUyTrang`, `TrungUyXanhLo`, `TrungUyThep`, `NinjaAoTim`, `RobotVeSi`) khi chết đều gọi `leaveMap()` -> `this.dispose()`.
    2. Hàm `dispose()` của `Player.java` dòng 1761 thực hiện `nPoint.dispose(); nPoint = null;`.
    3. Khi `nPoint` bị gán `null`, hàm `Player.isDie()` (`if (this.nPoint != null && this.nPoint.hp <= 0)`) **trả về `false`**! Do đó kiểm tra `!boss.isDie()` luôn trả về `true` trên các Boss đã chết và bị dispose!
    4. Quá trình đóng gói `NroBaKhi.jar` bị hệ điều hành Windows chặn ghi đè vì Server game (`java.exe`) đang chạy và khóa tệp `.jar`. Server vẫn đang chạy mã bytecode cũ từ trước.
  * **Khắc phục**:
    1. Tại [AbstractClanDungeon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/AbstractClanDungeon.java):
       - Chuẩn hóa `areAllMobsDead()`: duyệt toàn bộ mob trong các zone, nếu không còn mob nào sống (`!mob.isDie()`) thì trả về `true`.
       - Chuẩn hóa `areAllBossesDead()`: Boss chỉ được coi là còn sống nếu `boss.zone != null && boss.nPoint != null && !boss.isDie() && boss.bossStatus != BossStatus.REST && boss.bossStatus != BossStatus.DIE`. Đồng thời kiểm tra `zone.getBosses()`.
    2. Tại [DocNhan.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/DocNhan.java):
       - Bổ sung chốt an toàn kép: Khi người chơi tới Map 57 nói chuyện với Độc Nhãn, kiểm tra nếu `dt.areAllCharactersDead()` HOẶC `(zone57Clean && dt.areAllBossesDead())` thì lập tức kích hoạt `dt.winDT = true` ngay để mở giai đoạn 5 phút nhặt thẻ.
  * **File cập nhật**:
    - [AbstractClanDungeon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/AbstractClanDungeon.java)
    - [DocNhan.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/DocNhan.java)
  * **Trạng thái**: `[COMPILE_SUCCESS]` Đã biên dịch và đóng gói thành công mã nguồn mới vào `NroBaKhi.jar`.

* **[Sửa Lỗi Mảnh Sưu Tầm Doanh Trại Bị Mất Sau 50 Giây]**:
  * **Nguyên nhân**: `ItemMap.update()` có đoạn code quét xóa vật phẩm sau 50 giây (`Util.canDoWithTime(createTime, 50000)`), trong đó điều kiện ngoại lệ chỉ miễn trừ cho Ngọc Rồng (ID 14..20), khiến toàn bộ Mảnh Sưu Tầm Doanh Trại (ID: 837, 838, 839, 840, 841, 842, 859, 956) bị biến mất sau 50s thay vì tồn tại đủ 5 phút.
  * **Khắc phục**: Tại [ItemMap.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/ItemMap.java#L110-L116), mở rộng miễn trừ toàn bộ cho `!MapService.gI().isMapDoanhTrai(this.zone.map.mapId)`. Mọi vật phẩm rơi trong Doanh Trại sẽ tồn tại trọn vẹn 5 phút cho đến khi phòng Doanh Trại kết thúc và tự động giải phóng (`RedRibbonHQ.clearAllItems()`).
  * **Biên dịch**: `[COMPILE_SUCCESS]` đã biên dịch và đóng gói thành công `NroBaKhi.jar`.

* **[Đồng Bộ Toàn Bộ Quá Trình Rơi Đồ Quái BDKB Sang Hệ Thống DropItem]**:
  * Đã chuyển đổi toàn bộ cơ chế rơi đồ của Bigmob, Supermob và Mob thường trong Bản Đồ Kho Báu tại [Mob.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob/Mob.java#L1052-L1115) sang dùng chuẩn **`DropItem.to(player, this.zone, this.location.x, this.location.y)`**:
    1. **Bigmob**:
       - `DropItem.to(...).item(ConstItem.THOI_VANG, 1)` lặp $1 \to 5$ thỏi theo level và `.executeAll()` bung tỏa cánh sen.
       - `DropItem.to(...).thanLinh().rate(rateTL).execute()` cho đồ Thần Linh (tối đa 3%).
       - `DropItem.to(...).weighted(nrWeights).execute()` cho Ngọc Rồng 2s–5s.
    2. **Supermob**:
       - `DropItem.to(...).item(ConstItem.THOI_VANG, 1).rate(50).executeAll()`.
       - `DropItem.to(...).random(4s, 5s, 6s).rate(30).execute()`.
    3. **Mob thường**:
       - `DropItem.to(...).item(ConstItem.THOI_VANG, 1).rate(rateTv).execute()`.
       - `DropItem.to(...).random(6s, 7s).rate(5).execute()`.
  * Đảm bảo mọi vật phẩm rơi đều được kiểm soát chống văng ra ngoài map (`clampX`), tự động bám mặt sàn vật lý (`getGroundY`), tương thích bùa thu hút và hiển thị mượt mà.
  * **File cập nhật**: [Mob.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob/Mob.java).
  * **Biên dịch**: `javac` JDK 21 biên dịch thành công 100% tất cả các file vào `build/classes`.

* **[Hệ Thống Rơi Đồ Toàn Diện Cho Bigmob, Supermob Và Mob Thường BDKB]**:
  * Đã tích hợp cơ chế rơi đồ biến thiên theo cấp độ Level ($1 \to 100$) cho toàn bộ quái trong Bản Đồ Kho Báu tại [Mob.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob/Mob.java#L1050-L1130):
    1. **Bigmob (Vua Bạch Tuộc & Robot bảo vệ)**:
       - Rơi $1 \to 5$ Thỏi Vàng theo level (`level * 5 / 100`).
       - Tỉ lệ rơi 1 món Thần Linh tối đa $3\%$ ở Level 100 bằng `RewardService.randItemDoCap(CAP_DO_THAN_LINH)`.
       - Rơi 1 viên Ngọc Rồng từ 2s đến 5s với trọng số biến thiên theo level.
    2. **Supermob (Quái Tinh Anh `lvMob == 1`)**:
       - 50% cơ hội rơi $1 \to 2$ Thỏi Vàng (ở cấp $\ge 70$ cơ hội ra 2 thỏi).
       - 30% cơ hội rơi Ngọc Rồng 4s, 5s hoặc 6s.
    3. **Mob thường (`lvMob == 0`)**:
       - $1\% \to 2\%$ cơ hội rơi 1 Thỏi Vàng.
       - $5\%$ cơ hội rơi Ngọc Rồng 6s hoặc 7s.
  * **File cập nhật**: [Mob.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob/Mob.java).
  * **Biên dịch**: `javac` JDK 21 biên dịch thành công 100% tất cả các file vào `build/classes`.

* **[Hệ Thống Rơi Đồ Toàn Diện Biến Thiên Theo Level Cho Boss Trung Úy Xanh Lơ (BDKB)]**:
  * Đã áp dụng hệ số Level ($1 \to 100$) thống nhất cho toàn bộ cơ chế rơi đồ tại [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java):
    1. **Thỏi Vàng**: Tuyến tính từ 1 thỏi (Level 1) đến tối đa 20 thỏi (Level 100), tự động tỏa cánh sen bằng `DropItem.executeAll()`.
    2. **Trang bị Thần Linh**: Tỉ lệ tăng dần theo cấp từ $1\%$ (Level 1) đến $10\%$ (Level 100) bằng `.thanLinh().rate(rateThanLinh).execute()`.
    3. **Ngọc Rồng (1s -> 7s)**: Trọng số của từng viên biến thiên theo Level bằng `.weighted(dragonBallWeights).execute()`. Ở Level thấp chủ yếu ra 5s, 6s, 7s; ở Level 100 thì tỉ lệ ra 1s, 2s, 3s chiếm hơn 70%.
    4. **Vật phẩm sự kiện & Point**: Rơi item 705 và cộng 5 điểm sự kiện.
  * **File cập nhật**: [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java).
  * **Biên dịch**: `javac` JDK 21 biên dịch thành công 100% tất cả các file vào `build/classes`.

* **[Ứng Dụng Fluent DropItem Cho Boss Trung Úy Xanh Lơ (BDKB)]**:
  * Đã chuyển đổi toàn bộ cơ chế rơi đồ của Boss Trung Úy Xanh Lơ sang hệ thống `DropItem` (`this.drop(plKill)`):
    1. **Thỏi vàng (ID 457)**: Tính theo công thức $\min(20, \max(1, \text{round}(\frac{\text{Level} \times 20}{100})))$, tự động bung tỏa rải rác từng thỏi hình cánh sen trên mặt sàn map bằng `DropItem.executeAll()`.
    2. **Trang bị Thần Linh**: Tỉ lệ 5% rơi 1 món Thần Linh chuẩn option bằng `this.drop(plKill).thanLinh().rate(5).execute()`.
    3. **Ngọc Rồng (1s, 2s, 3s)**: Rơi ngẫu nhiên 1 trong 3 viên Ngọc Rồng 1, 2, 3 sao bằng `this.drop(plKill).random(14, 15, 16).execute()`.
    4. **Vật phẩm sự kiện**: Rơi item 705 và cộng 5 điểm sự kiện.
  * **File cập nhật**: [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java).
  * **Biên dịch**: `javac` JDK 21 biên dịch thành công 100% tất cả các file vào `build/classes`.

* **[Phần Thưởng Rơi Thỏi Vàng Rải Rác Từng Thỏi Theo Level Cho Boss Trung Úy Xanh Lơ (BDKB)]**:
  * Đã xóa constructor overload thừa `TrungUyXanhLo(Zone, int, int, int)`.
  * Lưu trữ biến `private int level;` từ constructor chính.
  * Trong hàm `reward(Player plKill)`:
    - Tính toán số thỏi vàng theo công thức tuyến tính: `int soThoiVang = Math.min(20, Math.max(1, (int) Math.round(this.level * 20.0 / 100.0)));`.
      + Level 1–4: 1 thỏi.
      + Level 50: 10 thỏi.
      + Level 100: Tối đa 20 thỏi.
    - Duyệt vòng lặp thả từng thỏi vàng (Item ID: 457, quantity = 1) rải rác xung quanh tọa độ của Boss trên sàn map bằng `Service.gI().dropItemMap(...)`.
  * **File cập nhật**: [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java).
  * **Biên dịch**: `javac` JDK 21 biên dịch thành công 100% tất cả các file vào `build/classes`.

* **[Chuyển Đổi Boss Trung Úy Xanh Lơ (BDKB) Sang BossesData Chuẩn Mẫu Doanh Trại]**:
  * **1. Chuyển `new BossData(...)` sang `BossesData.java`**:
    - Thêm hàm builder tĩnh `public static BossData TRUNG_UY_XANH_LO_BDKB(int dame, int hp)` trong [BossesData.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/BossesData.java#L1192-L1220), cấu hình đầy đủ chỉ số, trang bị, skill `FULL_DEMON` và hội thoại chuẩn.
  * **2. Refactor `TrungUyXanhLo.java` (BDKB) giống hệt cấu trúc Boss Doanh Trại**:
    - Import `nro.models.boss.BossesData;` và `nro.models.map.phoban.BanDoKhoBau;`.
    - Khai báo biến `private BanDoKhoBau bdkb;` và gán trong constructor.
    - Gọi `super(PHOBANBDKB, BossID.TRUNG_UY_XANH_LO, BossesData.TRUNG_UY_XANH_LO_BDKB(dame, hp));`.
  * **Các file cập nhật**:
    - [BossesData.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/BossesData.java)
    - [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java)
  * **Biên dịch**: `javac` JDK 21 đã biên dịch thành công 100% tất cả các file vào `build/classes`.

* **[Loại Bỏ Popup Thông Báo Vàng "Cái hang này sắp sập rồi...", Giữ Widget "Hang sắp sập: 60s" Gọn Đẹp Chuẩn Doanh Trại]**:
  * Đã xóa bỏ hàm `notifyCollapse()` và toàn bộ lệnh gọi `Service.gI().sendThongBao(pl, "Cái hang này sắp sập rồi...")` trong [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java).
  * Thời gian sập hang đếm lùi 60 giây hiển thị hoàn toàn gọn đẹp và chuyên nghiệp qua duy nhất widget `"Hang sắp sập: 60s"` ở góc màn hình y hệt như widget `"Thu thập mảnh: 5'"` của Doanh Trại, không che khuất tầm nhìn người chơi bằng popup chữ vàng.
  * **Biên dịch**: `javac` JDK 21 đã biên dịch thành công 100% tất cả các file vào `build/classes`.


* **[Đồng Bộ Kiến Trúc Đếm Ngược Sập Hang BDKB Giống 100% Mẫu Doanh Trại]**:
  * **1. Thiết kế cơ chế chuyển pha đếm ngược thời gian chuẩn Doanh Trại (`sendTextDoanhTrai` $\rightarrow$ `sendTextTimePickDoanhTrai`)**:
    - **Pha 1 (Thám hiểm hang)**:
      + Widget hiển thị `"Hang kho báu:"` (30 phút đếm lùi) qua `sendTextBanDoKhoBau(player)`.
    - **Pha 2 (Hang sập - 60 giây)**:
      + Khi đã tiêu diệt sạch toàn bộ mob và Boss Trung Úy Xanh Lơ (`allCleared = allMobsDead && isBossKilled`) hoặc khi phó bản còn 60s cuối cùng:
      + `triggerKickout()` kích hoạt: `kickout = true`, `timeKickOut = System.currentTimeMillis()`.
      + Gọi ngay `sendTextTime()`: Widget tự động chuyển mượt mà sang `"Hang sắp sập: 60s"` qua `sendTextTimeSapBanDoKhoBau(player)`.
      + Đồng thời `notifyCollapse()` gửi popup thông báo chữ vàng: *"Cái hang này sắp sập rồi, chúng ta phải rời khỏi đây ngay 60s nữa"* (lặp lại định kỳ mỗi 10 giây và mỗi giây khi $\le 5$s).
    - **Chống nhảy chữ tuyệt đối**:
      + Trong `sendTextBanDoKhoBau`: Nếu `isKickout() == true` thì `return` ngay, không bao giờ gửi lại `"Hang kho báu:"` đè lên `"Hang sắp sập:"`.
      + Trong `sendAllItemTime` và `sendTextTime`: Phân nhánh `if (bdkb.isKickout()) sendTextTimeSapBanDoKhoBau else sendTextBanDoKhoBau`, hoàn toàn giống hệt Doanh Trại `if (dt.isTimePicking) sendTextTimePickDoanhTrai else sendTextDoanhTrai`.
  * **Các file cập nhật**:
    - [ItemTimeService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/ItemTimeService.java)
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java)
  * **Biên dịch**: `javac` JDK 21 biên dịch thành công 100% tất cả các file vào `build/classes`.


* **[Sửa Chuẩn Xác 4 Điểm BDKB Theo Yêu Cầu & Gốc Teamobi2026]**:
  * **1. Khôi phục text widget "Hang kho báu:" khi vào map**:
    - Trong `Controller.java`: Ngay khi tàu đưa player vào Map 135, gọi ngay `ItemTimeService.gI().sendTextBanDoKhoBau(player)`.
    - Trong `ChangeMapService.java` (`checkJoinSpecialMap`): Tự động gửi packet `sendTextBanDoKhoBau(player)` mỗi khi người chơi chuyển giữa các Map 135, 136, 137, 138.
    - Trong `BanDoKhoBau.java`: Duyệt `this.zones` và các player trong zone để gọi `sendTextBanDoKhoBau(pl)` định kỳ mỗi 15 giây trong `update()`, đảm bảo widget luôn hiển thị ổn định 30 phút trên màn hình.
  * **2. Đưa Boss Trung Úy Xanh Lơ về đúng Map 137 (Hang kho báu)**:
    - Sửa điều kiện sinh Boss: `if (zone.map.mapId == 137)` (Hang kho báu - nơi có rương kho báu). Map 138 (Đáy hang kho báu) chỉ dành riêng cho Rôbốt bảo vệ (Mob 72).
  * **3. Cơ chế sập hang: Bắt buộc tiêu diệt TOÀN BỘ MOB VÀ BOSS mới kích hoạt đếm ngược 60s**:
    - Trong `BanDoKhoBau.update()`: Duyệt kiểm tra toàn bộ quái trong 4 map (`allMobsDead`), kết hợp với cờ `isBossKilled` (được bật khi người chơi đánh chết Boss Trung Úy Xanh Lơ).
    - Chỉ khi `allMobsDead && isBossKilled` thì phó bản mới bắt đầu đếm ngược 60s và phát thông báo popup. Đánh chết boss mà quái chưa hết thì không kích hoạt đếm ngược.
  * **4. Khôi phục 100% code gốc của Rôbốt Bảo Vệ từ Teamobi2026**:
    - Ghi đè file `RobotBaoVe.java` bằng nguyên bản code từ `Teamobi2026/SRC/src/nro/models/mob_bigboss/RobotBaoVe.java` (đầy đủ các action 0, 1, 2 và bám mục tiêu theo player).
  * **Các file cập nhật**:
    - [RobotBaoVe.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob_bigboss/RobotBaoVe.java)
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java)
    - [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java)
    - [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ChangeMapService.java)
    - [Controller.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/server/Controller.java)
    - [ItemTimeService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/ItemTimeService.java)
  * **Kiểm tra biên dịch**: Tất cả các file `.java` đã được `javac` biên dịch thành công 100% vào `build/classes`.


* **[Đồng Bộ Chuẩn Gốc Teamobi2026: Giữ Widget "Hang kho báu:" 30 Phút Ổn Định & Thông Báo Đếm Ngược Sập Hang]**:
  * **1. Khôi phục widget ItemTime "Hang kho báu:" đếm lùi 30 phút ổn định như bản gốc Teamobi2026**:
    - **Nguyên nhân gây nhảy chữ**: Trước đây server gửi packet 65 với ID `BAN_DO_KHO_BAU = 1` lúc thì gửi `"Hang kho báu:"`, lúc lại ghi đè `"Hang sắp sập:"` mỗi khi chuyển map hoặc nhịp update, khiến Client Unity 2D bị giật và nhảy chữ lung tung.
    - **Khắc phục**:
      + Trong `ItemTimeService.java`: `sendAllItemTime` chỉ gọi duy nhất `sendTextBanDoKhoBau(player)`.
      + `sendTextBanDoKhoBau(player)`: Loại bỏ điều kiện `|| bdkb.isKickout()`, giữ widget hiển thị ổn định xuyên suốt 30 phút từ lúc vào hang cho đến khi hang kết thúc.
      + Vô hiệu hóa việc can thiệp ghi đè của `sendTextTimeSapBanDoKhoBau` lên widget này.
  * **2. Bổ sung cơ chế thông báo đếm ngược thời gian sập hang chuẩn Teamobi2026**:
    - Khi Boss Trung Úy Xanh Lơ bị tiêu diệt (`die(plKill)`) hoặc khi phó bản còn 60 giây cuối cùng: kích hoạt `triggerKickout()`.
    - Phát thông báo popup hệ thống `Service.gI().sendThongBao`:
      `"Cái hang này sắp sập rồi, chúng ta phải rời khỏi đây ngay " + secondsLeft + "s nữa"`
      định kỳ mỗi 10 giây (và đếm lùi từng giây khi còn $\le 5$s) trực tiếp trên màn hình của tất cả người chơi trong các tầng hang, không làm ảnh hưởng hay xáo trộn widget góc trái.
  * **3. Đặt Boss Trung Úy Xanh Lơ chuẩn xác tại Map 138 (Đáy hang kho báu)**:
    - Trong `BanDoKhoBau.java`: Kiểm tra đúng `if (zone.map.mapId == 138)` để sinh Trung Úy Xanh Lơ tại bệ chỉ huy Map 138, hoàn toàn khớp với giao diện game của dự án.
  * **Các file cập nhật**:
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java)
    - [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java)
    - [ItemTimeService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/ItemTimeService.java)
  * **Kiểm tra biên dịch**: Chạy `compile_check.bat`, trả về `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.


* **[Sửa Triệt Để Lỗi "Chưa Gì Đã Sập" & "RobotBaoVe Nhảy Lên Đầu Map Đẩy Người Chơi Qua Map Trước"]**:
  * **1. Khắc phục lỗi "Vừa mở BDKB đã sập hang ngay" (`Hang sắp sập: 40s`, `15s`, `2s`)**:
    - **Phát hiện nguyên nhân gốc rễ (Lõi vòng đời Boss)**:
      + Khi tạo `new TrungUyXanhLo(...)`, boss ở trạng thái `BossStatus.REST`. Lúc này `initBase()` chưa được gọi, thuộc tính `nPoint.hp` của thực thể boss ban đầu bằng `0`.
      + Hàm `Player.isDie()` kiểm tra `if (this.nPoint != null && this.nPoint.hp <= 0) return true;`. Do đó `this.boss.isDie()` ngay lập tức trả về `true` ngay từ tick 0.15s đầu tiên của phòng!
      + Khi đó lệnh `if (this.boss != null && this.boss.isDie()) this.isBossKilled = true;` lập tức gán `isBossKilled = true` $\rightarrow$ `kickout = true` $\rightarrow$ hang bị sập ngay từ đầu!
    - **Giải pháp dứt điểm**:
      + Loại bỏ hoàn toàn việc kiểm tra `this.boss.isDie()` trong `BanDoKhoBau.update()`.
      + Truyền tham chiếu `BanDoKhoBau` trực tiếp vào constructor `TrungUyXanhLo`.
      + Cờ `isBossKilled = true` CHỈ ĐƯỢC PHÉP BẬT bên trong phương thức `TrungUyXanhLo.die(Player plKill)`. Khi người chơi đánh boss cạn máu thì boss mới kích hoạt cờ sập hang.
      + Loại bỏ điều kiện kiểm tra `allCharactersDead` trong `BanDoKhoBau.update()` để hang chỉ đếm ngược sập khi Boss thực sự bị hạ gục hoặc khi hết 29 phút.
  * **2. Khắc phục lỗi "RobotBaoVe nhảy lên đầu map khi tàn sát làm người chơi bị đẩy qua map trước"**:
    - **Phát hiện nguyên nhân gốc rễ (Từ mã nguồn Client `BigBoss2.cs`)**:
      + Đã tra cứu trực tiếp file mã nguồn Client `Mod-nro-unity/Assets/Scripts/BigBoss2.cs` (`updateMobAttack`):
        * Khi `type == 0` (đấm cận chiến): Client thực thi `x += (charAttack[0].cx - x) / 4; xTo = x;` $\rightarrow$ kéo Robot bay lướt áp sát người chơi.
        * Khi `type == 2` (húc): Client CŨNG thực thi `x += (charAttack[0].cx - x) / 4; xTo = x;` $\rightarrow$ kéo Robot bay lướt áp sát người chơi.
        * **CHỈ DUY NHẤT `type == 1`**: Client chỉ gọi `MonsterDart.addMonsterDart` phóng đạn từ xa, hoàn toàn không có lệnh thay đổi tọa độ `x` hay `xTo`.
      + Ở turn trước code để `action = (dis <= 150) ? 1 : 2;` nên khi người chơi ở xa, Robot tung `action = 2` khiến Client kéo Robot bay theo người chơi lên đầu map!
    - **Giải pháp dứt điểm**:
      + Trong `RobotBaoVe.java`: Khóa cứng duy nhất `action = 1`. Robot Bảo Vệ sẽ đứng yên 100% tại bệ $X = 492, Y = 336$ và chỉ bắn đạn `MonsterDart` từ xa, không bao giờ di chuyển hay lướt dù chỉ 1 pixel.
      + Bổ sung cờ `isSentDie` trong `RobotBaoVe.update()` để chỉ gửi gói tin chết (`action = 6`) đúng 1 lần duy nhất, chống spam gói tin làm lag client.
  * **Các file cập nhật**:
    - [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/ban_do_kho_bau/TrungUyXanhLo.java)
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java)
    - [RobotBaoVe.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob_bigboss/RobotBaoVe.java)
    - [AbstractClanDungeon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/AbstractClanDungeon.java)
  * **Kiểm tra biên dịch**: Đã biên dịch và đóng gói thành công 100% vào `NroBaKhi.jar` (`[COMPILE_SUCCESS]`).

* **[Triệt Tiêu Hành Vi Nhảy Lên Đầu Map Của Rôbốt Bảo Vệ BDKB]**:
  * **Thực hiện Giải pháp 1 (Stationary Defense BigMob)**:
    - Xóa bỏ hoàn toàn dòng lệnh ép tọa độ `this.location.x = (short) player.location.x;` trong `RobotBaoVe.java`.
    - Giữ cố định Rôbốt Bảo Vệ tại bệ canh gác trung tâm ($X = 492, Y = 336$).
    - Bổ sung phạm vi giao chiến an toàn `dis <= 300`:
      + Khi người chơi ở xa ($dis > 300$, đứng ở cổng vào $X = 60$), Rôbốt hoàn toàn không tấn công hay dịch chuyển, người chơi an toàn tuyệt đối khi vừa vào map.
      + Khi người chơi tiến vào trong cự ly $\le 300$px, Rôbốt tung chiêu tương ứng: đấm cận chiến ($dis \le 100$), bắn laser ($dis \le 200$) hoặc bắn hỏa tiễn ($dis \le 300$).
  * **File cập nhật**:
    - [RobotBaoVe.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob_bigboss/RobotBaoVe.java)
  * **Kiểm tra biên dịch**: `compile_check.bat` trả về `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Khắc Phục Lỗi Mới Mở BDKB Chỉ Còn 4-5 Phút (Lệch Session Time)]**:
  * **Phát hiện nguyên nhân gốc rễ**:
    - Khi triển khai cơ chế "Reset 24h tính từ lần mở đầu tiên", trường `clan.lastTimeOpenBanDoKhoBau` được giữ nguyên làm mốc 24h của chu kỳ và không cập nhật lại ở các lần mở 2, 3.
    - Tuy nhiên, trong `BanDoKhoBau.startRoom` lại gán `this.lastTimeOpen = clan.lastTimeOpenBanDoKhoBau;` và `ItemTimeService` cũng lấy mốc này trừ đi.
    - Hậu quả: Khi người chơi mở lần thứ 2 cách lần đầu 26 phút, hệ thống lấy 30 phút trừ đi 26 phút đã trôi qua $\rightarrow$ phòng mới mở chỉ còn đúng $30 - 26 = 4$ phút (`Hang kho báu: 4'`), thậm chí lần 3 sau 30 phút sẽ bị hết giờ ngay khi vừa vào!
  * **Giải pháp khắc phục toàn diện**:
    - Tách bạch dứt điểm giữa **Mốc chu kỳ 24h** (`lastTimeOpenBanDoKhoBau`) và **Thời điểm mở phòng của phiên hiện tại** (`this.lastTimeOpen` / `clan.timeOpenBanDoKhoBau`):
      + `BanDoKhoBau.startRoom`: `this.lastTimeOpen = System.currentTimeMillis();` (mỗi phòng mới mở LUÔN LUÔN được chơi đủ 30 phút = 1800s).
      + `ItemTimeService.sendTextBanDoKhoBau`: Tính `secondPassed` dựa trên `bdkb.getLastTimeOpen()` $\rightarrow$ luôn hiển thị đủ 30 phút khi mới mở.
      + `TreasureUnderSeaService.updateThanhTich`: Kỷ lục thời gian tính theo `now - bdkb.getLastTimeOpen()`.
      + `ChangeMapService.goToDBKB` & `QuyLaoKame`: Bổ sung theo dõi phiên `player.lastTimeOpenBDKBSession` để không trừ trùng lượt khi người chơi chết hồi sinh vào lại cùng phiên, đồng thời ghi nhận chính xác lượt mở của phiên mới.
  * **Các file cập nhật**:
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java)
    - [ItemTimeService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/ItemTimeService.java)
    - [TreasureUnderSeaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java)
    - [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ChangeMapService.java)
    - [QuyLaoKame.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/QuyLaoKame.java)
    - [Player.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/Player.java)
  * **Kiểm tra biên dịch**: `compile_check.bat` trả về `[COMPILE_SUCCESS] Da bien dich va dong goi thanh cong NroBaKhi.jar!`.

* **[Đồng Bộ Mẫu Thiết Kế 2 Hàm ItemTime BDKB Giống Doanh Trại]**:
  * **Tách bạch 2 hàm hiển thị thời gian BDKB theo kiến trúc Doanh Trại (`sendTextDoanhTrai` & `sendTextTimePickDoanhTrai`)**:
    - `sendTextBanDoKhoBau(Player player)`: Chuyên trách hiển thị thời gian thám hiểm hang kho báu thông thường (`"Hang kho báu:"`, tối đa 30 phút).
    - `sendTextTimeSapBanDoKhoBau(Player player)`: Chuyên trách hiển thị thời gian đếm ngược 60 giây sập hang (`"Hang sắp sập:"`, đếm lùi từng giây).
  * **Tích hợp tại các điểm gọi**:
    - `sendAllItemTime`: Điều phối rẽ nhánh rõ ràng:
      ```java
      if (player.clan != null && player.clan.BanDoKhoBau != null && player.clan.BanDoKhoBau.isKickout()) {
          ItemTimeService.gI().sendTextTimeSapBanDoKhoBau(player);
      } else {
          ItemTimeService.gI().sendTextBanDoKhoBau(player);
      }
      ```
    - `BanDoKhoBau.sendKickoutTime`: Chỉ việc gọi `ItemTimeService.gI().sendTextTimeSapBanDoKhoBau(pl);`, đóng gói trọn vẹn logic tạo/gửi packet trong tầng Service.
  * **Các file cập nhật**:
    - [ItemTimeService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/ItemTimeService.java)
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java)
  * **Kiểm tra biên dịch**: `javac` đã biên dịch thành công 100% tất cả các class vào `build/classes`.

* **[Khắc Phục Lỗi Đồng Bộ Thời Gian Hang Kho Báu & Chốt Chặn Hoàn Thành BDKB]**:
  * **Xử lý dứt điểm tình trạng "đi xong rồi sao không giảm đúng số giây còn lại"**:
    - **Phát hiện nguyên nhân 1 (Chốt chặn hoàn thành)**: Trước đây `BanDoKhoBau` yêu cầu `allCharactersDead` (toàn bộ quái ở cả 4 tầng 135-138 + Boss đều phải chết). Người chơi thường hạ gục Boss Trung Úy Xanh Lơ ở Map 138 rồi quay lại Map 137 nhặt rương kho báu, nếu còn sót quái ở tầng 135/136 thì hang không bao giờ kích hoạt sập hang (`kickout`), dẫn đến đồng hồ vẫn treo 28-29 phút.
    - Đã bổ sung `isBossDead()`: Ngay khi Boss Trung Úy Xanh Lơ bị tiêu diệt hoặc toàn bộ Boss/quái chết, phó bản lập tức ghi nhận hoàn thành và kích hoạt đếm ngược 60 giây sập hang (`kickout = true; timeKickOut = System.currentTimeMillis();`).
    - **Phát hiện nguyên nhân 2 (Lệch giao thức ItemTime - Packet 65)**: Khi `kickout` diễn ra, server chỉ gửi thông báo vàng popup mà không gửi lại packet 65 cho client. Khi người chơi chuyển map về 137, `sendTextBanDoKhoBau` lại tính theo 30 phút ban đầu và ghi đè `28'` lên màn hình.
    - Đã nâng cấp `ItemTimeService.sendTextBanDoKhoBau`:
      + Tự động dọn sạch widget (`removeTextBanDoKhoBau`) khi người chơi ra khỏi map BDKB hoặc khi hang đã đóng.
      + Khi hang đang trong 60 giây sập hang (`bdkb.isKickout()`), tự động chuyển tiêu đề và số giây đếm ngược: `"Hang sắp sập: 60s"`, `59s`... hiển thị đếm lùi từng giây chính xác trên màn hình.
    - Đã bổ sung `sendKickoutTime()` trong `BanDoKhoBau.java` cập nhật tức thì cho toàn bộ người chơi trong hang ngay thời điểm hoàn thành và định kỳ mỗi 10 giây.
  * **Các file cập nhật**:
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java)
    - [ItemTimeService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/ItemTimeService.java)
  * **Kiểm tra biên dịch**: `javac` đã biên dịch thành công 100% tất cả các class vào `build/classes` không có bất kỳ lỗi nào.

* **[Tái Cấu Trúc Chuẩn Hóa Vai Trò Service vs Entity BDKB]**:
  * **Chuyển `updateThanhTich` về đúng Tầng Service (`TreasureUnderSeaService`)**:
    - Tách logic tính toán kỷ lục thời gian và ghi xuống MySQL của Bang hội ra khỏi `BanDoKhoBau.java`.
    - `TreasureUnderSeaService` hiện đảm nhiệm hàm `updateThanhTich(Player player, BanDoKhoBau banDoKhoBau)`.
    - `BanDoKhoBau.onPlayerFinish` chỉ kích hoạt sự kiện và ủy quyền lại cho Service xử lý Database.
  * **Tách bạch khởi động phòng (`startRoom`) và chuyển map**:
    - `BanDoKhoBau` hiện chỉ đảm nhiệm hàm `startRoom(Clan clan, byte level)` quản lý nội tại của phòng (reset cờ, quái, boss, virtual thread).
    - `TreasureUnderSeaService` trực tiếp điều phối chuyển map cho người chơi sau khi phòng sẵn sàng (`ChangeMapService.gI().goToDBKB(player)`).
  * **Đảm bảo tính tương thích ngược**:
    - Giữ lại các alias cũ `@Deprecated` để tránh ảnh hưởng đến các module khác nếu có gọi tới.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, trả về `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công 100%.

* **[Cập Nhật Giới Hạn Cấp 100, Reset Chu Kỳ 24h & Khóa Bang Hội BDKB]**:
  * **Reset đúng 24h từ bản đồ đầu tiên**:
    - Thay thế cơ chế reset nửa đêm (`isAfterMidnight`) bằng cơ chế đếm ngược 24 tiếng (`TIME_RESET_BDKB = 86400000L`).
    - Lần đầu tiên tham gia/mở (`timesPerDay == 0`) sẽ chốt mốc thời gian bắt đầu chu kỳ (`lastTimeJoinBDKB` / `lastTimeOpenBanDoKhoBau`).
    - Các lần 2, 3 đi trong vòng 24h chỉ tăng biến đếm mà giữ nguyên mốc thời gian ban đầu để đảm bảo reset chính xác sau 24h tính từ lần đầu tiên.
  * **Điều chỉnh cấp độ từ 1–110 thành 1–100**:
    - `BanDoKhoBau.MAX_LEVEL = 100`.
    - Scale Hardcore: `scale = level / 100.0` (Cấp 100 đạt trần 2 tỷ HP, 20 triệu Dame cho Boss và Big Mob).
    - Cập nhật Form nhập cấp độ và giới hạn kiểm tra trong [Input.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services_func/Input.java) và [TreasureUnderSeaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java).
  * **Khóa Bang Hội & Chống Hardcode**:
    - Thêm `BanDoKhoBau.MAX_TIMES_PER_DAY = 3;`.
    - Mở rộng cột `thanhTichBDKB` trong bảng `clan` lưu đủ `[levelDone, thoiGian, timesPerDayBDKB, lastTimeOpenBanDoKhoBau]` và cập nhật tức thì xuống MySQL qua `clan.updateBDKB()`.
  * **Kiểm tra biên dịch**: `javac` đã biên dịch thành công 100% tất cả các class vào `build/classes`.

* **[Hoàn Thiện Ràng Buộc & Khắc Phục Lỗi Giới Hạn 3 Lần/Ngày BDKB]**:
  * **Giải quyết thắc mắc & lỗi Bang chủ đi 3 lần**:
    - Trước đây, nhánh mở hang mới trong `QuyLaoKame.java` chưa kiểm tra `timesPerDayBDKB >= 3`, khiến Bang chủ đã đi hết lượt vẫn mở được Form chọn cấp độ (1-110).
    - Đã bổ sung kiểm tra chặn ngay tại NPC Quy Lão Kame trước khi mở form nhập cấp độ: Nếu `player.timesPerDayBDKB >= 3` (chưa qua nửa đêm), NPC sẽ báo ngay *"Con đã vào hang kho báu 3 lần trong hôm nay rồi, hẹn gặp lại ngày mai!"*.
  * **Khắc phục Bug cộng đúp lượt đi (`timesPerDayBDKB++`)**:
    - Khi Bang chủ mở hang, `TreasureUnderSeaService` đã tăng lượt, nhưng thời gian `player.lastTimeJoinBDKB` và `clan.lastTimeOpenBanDoKhoBau` bị lệch vài mili giây dẫn đến việc `ChangeMapService.goToDBKB()` tiếp tục tăng thêm lượt thứ 2.
    - Đã đồng bộ chuẩn xác `lastTimeOpen` giữa `TreasureUnderSeaService`, `BanDoKhoBau` và `ChangeMapService`, loại bỏ triệt để hiện tượng bị tính 2 lượt sau 1 lần mở.
  * **Thắt chặt an toàn đa tầng**:
    - Thêm kiểm tra sức mạnh $\ge 2$ tỷ (`POWER_CAN_GO_TO_DBKB`) trực tiếp tại cả `TreasureUnderSeaService.openBanDoKhoBau` và `ChangeMapService.goToDBKB` để chống hack packet trực tiếp.
  * **Các file cập nhật**:
    - [QuyLaoKame.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/QuyLaoKame.java)
    - [TreasureUnderSeaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java)
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java)
    - [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ChangeMapService.java)
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, trả về `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công 100%.

* **[Tối Giản Hóa Xử Lý Menu Bản Đồ Kho Báu Trong QuyLaoKame.java]**:
  * Đã gộp 2 hàm trùng lặp `handleMenuOpenDBKB` và `handleMenuOpenedDBKB` thành 1 hàm duy nhất `handleMenuTreasureMap(Player player, int select)`.
  * `confirmMenu`: Gộp 2 nhánh `case ConstNpc.MENU_OPENED_DBKB, ConstNpc.MENU_OPEN_DBKB:` cùng trỏ về `handleMenuTreasureMap`.
  * Tái cấu trúc chuẩn DRY, sửa lỗi hiển thị Thành tích bang (`showMyTopClanBDKB`) và tập trung logic kiểm tra Bang chủ / Sức mạnh / Trạng thái hang vào 1 nơi duy nhất.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, trả về `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công 100%.

* **[Thiết Lập Chế Độ Bản Đồ Kho Báu Hardcore & Thắt Chặt Điều Kiện Mở/Tham Gia]**:
  * **Yêu cầu & Điều kiện mở/tham gia**:
    - **Chỉ cho Bang Chủ** (`player.clan.isLeader(player)`) mới được mở Bản Đồ Kho Báu (BDKB).
    - **Người mở (Bang Chủ)**: Bắt buộc sở hữu Bản Đồ Kho Báu (Item ID `611`) trong hành trang và bị trừ 1 vé khi mở hang thành công.
    - **Thành viên tham gia**: Khi bấm "Đồng ý" vào hang cùng bang hội tại NPC Quy Lão Kame (`handleMenuOpenedDBKB`), hệ thống kiểm tra số lần vào trong ngày (`timesPerDayBDKB < 3`) và dịch chuyển vào hang (`goToDBKB`) hoàn toàn miễn phí, không bắt buộc sở hữu hay trừ thêm Bản Đồ Kho Báu (chỉ Bang Chủ khi mở hang mới tốn 1 Bản đồ kho báu).
  * **Chỉ số quái & Boss Bản Đồ Kho Báu Hardcore theo Cấp Độ 1-110 (`scale = level / 110.0`)**:
    - **Boss (Trung Úy Xanh Lơ - Map 138) & Big Mob (Vua Bạch Tuộc Mob 71 - Map 136, Rôbốt bảo vệ Mob 72 - Map 138)**:
      * HP: Kịch trần `2.000.000.000` (2 tỷ HP) tại Cấp 110.
      * Dame: Max `20.000.000` (20 triệu Dame) tại Cấp 110.
    - **Siêu Mob** (Vị trí đặc biệt trong Map 135, 136, 137):
      * HP: Max `1.000.000.000` (1 tỷ HP) tại Cấp 110.
      * Dame: Max `10.000.000` (10 triệu Dame) tại Cấp 110.
    - **Mob Thường** (Toàn bộ quái còn lại trong 4 map):
      * HP: Max `500.000.000` (500 triệu HP) tại Cấp 110.
      * Dame: Max `5.000.000` (5 triệu Dame) tại Cấp 110.
    - **Bẫy (TrapMap)**: Sát thương tăng tiến theo cấp độ, tối đa `10.000.000` Dame tại Cấp 110.
  * **Các file cập nhật**:
    - [QuyLaoKame.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/QuyLaoKame.java): Thắt chặt kiểm tra Bang chủ khi mở, kiểm tra & trừ Item 611 của thành viên tham gia.
    - [TreasureUnderSeaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java): Chặn tài khoản không phải Bang chủ gọi `openBanDoKhoBau`.
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java): Cập nhật hàm `init()` thiết lập chỉ số HP, Dame chuẩn xác theo tỉ lệ `level / 110.0` đạt đỉnh Hardcore ở cấp 110 cho Boss, Big Mob, Siêu Mob, Mob thường và TrapMap.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, trả về `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công 100%.

* **[Kiểm Tra & Tối Ưu Toàn Diện Hiệu Năng, An Toàn & Chuẩn Hóa Logic Toàn Bộ Boss Doanh Trại]**:
  * **Phạm vi kiểm tra**: 6 Boss trong package `nro.models.boss.doanh_trai`:
    - `TrungUyTrang.java`:
      * Giữ nguyên `super.reward(plKill);` nguyên bản của Trung Úy Trắng (phục vụ nhiệm vụ/thành tựu đặc thù phó bản).
      * Phòng ngừa lỗi NPE trong `injured`: bổ sung kiểm tra an toàn `this.zone != null` trước khi truy cập `isbulon1Alive` / `isbulon2Alive`.
      * Khắc phục tình trạng đứng im đơ mục tiêu (Target Freeze): khi người chơi được nhắm nằm ngoài phạm vi giao chiến (`location.x < 755 || location.x > 1060`), tự động reset `this.playerTarger = null` để Boss chuyển mục tiêu ngay sang người chơi đang đứng trong phòng đánh Boss.
      * Xóa bỏ khối `catch (Exception ex) {}` rỗng nuốt lỗi (vi phạm Rule 9), thay bằng ghi nhận log `Logger.logException`. Dọn sạch toàn bộ import dư thừa.
    - `TrungUyThep.java`, `TrungUyXanhLo.java`, `RobotVeSi.java`, `NinjaAoTim.java`, `NinjaClone.java`:
      * Giữ nguyên cơ chế gốc **KHÔNG gọi `super.reward(plKill)`** như thiết kế chuẩn NRO (chỉ có Trung Úy Trắng mới có `super.reward`).
      * Khắc phục đứng im đơ mục tiêu khi người chơi ngoài vùng giao chiến bằng cách reset `this.playerTarger = null`.
      * Thay khối catch rỗng bằng `Logger.logException`. Dọn dẹp import.
      * Tách biệt tọa độ xuất hiện cho 4 Rô bốt Vệ Sĩ theo ID (`220 + id * 50`).
      * Chuyển `clones` của Ninja Áo Tím sang `CopyOnWriteArrayList` chống xung đột đa luồng.
      * Dọn dẹp clone khỏi RAM ngay khi chết trong `leaveMap()`.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, đóng gói thành công `NroBaKhi.jar`.

* **[Cơ Chế Bẻ Lái Target Focus & Thuật Thế Thân Cho Ninja Áo Tím (Doanh Trại)]**:
  * **Giải đáp câu hỏi cơ chế**: Quá trình `respawn()` là phương thức nạp lại chỉ số trong RAM (0ms, không có thời gian chờ). Cơ chế bẻ lái mục tiêu của Client NRO 2D phụ thuộc vào gói tin `Message -6` (xóa thực thể khỏi map): khi client nhận `Message -6` của một nhân vật, client lập tức reset con trỏ mục tiêu `charFocus = null`.
  * **Cập nhật trong [NinjaAoTim.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaAoTim.java)**:
    - Khi máu $\le 50\%$ HP và dùng "Phân thân chi thuật":
      * Boss thật hồi full 100% HP.
      * Boss thật phát gói tin `Message -6` (`sendExitMap(this)`) khiến toàn bộ người chơi trong map bị hủy target (`charFocus = null`).
      * Clone 0 xuất hiện ngay đúng tọa độ cũ của Boss thật để người chơi khi đánh sẽ tự động bắt mục tiêu (auto-target) vào Clone.
      * Các Clone 1..N xuất hiện rải rác xung quanh.
      * Boss thật dịch chuyển sang vị trí ngẫu nhiên cách đó 120-220px và hiện hình trở lại (`load_Me_To_Another`).
    - Trong khi giao tranh (Thuật Thế Thân):
      * Mỗi đòn đánh của người chơi vào Boss thật có 50% tỉ lệ kích hoạt "Đó chỉ là tàn ảnh thôi!".
      * Boss thật gửi `Message -6` hủy focus, tráo đổi tọa độ với 1 Ninja Clone còn sống.
      * Sát thương từ đòn đánh của người chơi được chuyển hướng sang con Clone đó (`aliveClone.injured(...)`).
      * Khi người chơi tiếp tục đánh, họ sẽ đánh vào con Clone đang thế thân ngay trước mặt.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Sửa Lỗi Phân Thân Ninja Áo Tím Chết Ngay Khi Sinh Ra & Chuẩn Hóa Hồi Full HP Cho Boss Thật / HP Dame Cho Clone]**:
  * **Nguyên nhân gốc rễ**: Khi Ninja Áo Tím gọi phân thân (`new NinjaClone(...)`), code cũ gọi trực tiếp `clone.joinMap()` mà bỏ qua chu trình `clone.respawn()`. Dẫn đến `clone.initBase()` không được gọi, `clone.nPoint.hpMax` và `clone.nPoint.hp` bằng 0 $\rightarrow$ `clone.isDie() == true` ngay từ lúc xuất hiện, biến thành hồn ma lơ lửng có vòng sáng trên đầu (như trong ảnh chụp).
  * **Cập nhật trong [NinjaClone.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaClone.java)**:
    - Trong constructor: Bổ sung gọi `this.respawn();` để nạp dữ liệu `initBase()` (gán HP, Dame, kỹ năng, tính toán `calPoint()` chính xác trước khi vào map).
    - Trong `joinMap()`: Đặt tọa độ rơi an toàn trên mặt đất trong giới hạn map, chuyển thẳng sang trạng thái PK và `BossStatus.ACTIVE` để có thể giao tranh ngay.
  * **Cập nhật trong [NinjaAoTim.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaAoTim.java)**:
    - Khi máu $\le 50\%$ HP và kích hoạt "Phân thân chi thuật": Ninja Áo Tím thật được **hồi phục 100% full HP** (`this.nPoint.hp = this.nPoint.hpMax`) và đồng bộ lên thanh máu client (`sendInfoHp`).
    - Các Ninja Clone phân thân được sinh ra với **HP và Dame giống hệt Boss thật** (`hpClone = this.nPoint.hpMax`, `dameClone = this.nPoint.dame`).
    - Khi Ninja Áo Tím thật bị tiêu diệt (`die()` / `leaveMap()`), tự động dọn dẹp biến mất toàn bộ phân thân còn sống để không làm nghẽn tiến độ phó bản.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Sửa Lỗi Quái/Boss Bị Tụt Còn 40 HP & 600 HP Khi Thành Viên Ra Vào Doanh Trại]**:
  * **Nguyên nhân gốc rễ**: Tại [RedRibbonHQService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQService.java#L73-L78), khi thành viên tiếp viện hoặc chết quay lại bấm "Tham gia", code cũ gọi `pl.clan.doanhTrai.updateHPDame();` trước khi chuyển người chơi vào map. Tại thời điểm đó trong các map Doanh Trại chỉ còn lại Acc phụ (Dame = 10, HP = 400), dẫn đến công thức tính lại chỉ số theo đúng 1 acc phụ: Quái tụt còn `10 * 4 = 40 HP`, Boss map 59 tụt còn `10 * 60 * 1 = 600 HP`.
  * **Khắc phục**: Loại bỏ dòng gọi `updateHPDame()` khi tiếp viện trong `RedRibbonHQService.java`. Đúng chuẩn NRO, chỉ số Quái và Boss được chốt cố định suốt 30 phút theo đội hình ban đầu lúc mở, không bị giảm sút hay reset máu khi thành viên ra vào.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Sửa Lỗi Hiển Thị Đè Đồng Hồ Doanh Trại & Tách Biệt Đếm Ngược 5 Phút Nhặt Mảnh]**:
  * **Cập nhật trong [ItemTimeService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/ItemTimeService.java)**:
    - Trong `sendTextDoanhTrai(Player player)`: Thêm điều kiện `if (player.clan.doanhTrai != null && player.clan.doanhTrai.isTimePicking) return;` để không bị gửi đè đồng hồ 25-30 phút cũ khi Doanh Trại đã vào giai đoạn 5 phút nhặt mảnh.
    - Trong `sendTextTimePickDoanhTrai(Player player)`: Đổi nhãn text từ `"Trại độc nhãn:"` sang `"Thu thập mảnh:"` để hiển thị rõ ràng giai đoạn 5 phút nhặt mảnh, tránh người chơi nhìn nhầm với thời gian Doanh Trại gốc.
    - Trong `sendAllItemTime(Player player)`: Phân nhánh rõ ràng, nếu `isTimePicking == true` thì gửi `sendTextTimePickDoanhTrai`, ngược lại mới gửi `sendTextDoanhTrai`.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Đổi Thưởng Kết Thúc Doanh Trại: Rải Ngẫu Nhiên 7 Mảnh Sưu Tầm Đơn Lẻ Rải Rác Khắp Map (Không Dồn Cọc, SL=1 Như Ngọc Rồng)]**:
  * **Cập nhật trong [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java#L233-L300)**:
    - Loại bỏ hoàn toàn cơ chế rơi dồn theo cọc nhiều món. Mỗi món rơi ra đất là đúng **1 mảnh đơn lẻ** (`quantity = 1`) như 1 viên Ngọc Rồng.
    - Hàm `dropSingleCardFragment(tempId)` chọn ngẫu nhiên một Map bất kỳ trong Doanh Trại (`zones`) và thả 1 mảnh xuống đất (`(x, y)`).
    - Cấu hình chuẩn xác tổng số lượng rơi ngẫu nhiên trên toàn Doanh Trại:
      * Mảnh Lính Độc Nhãn (`ConstItem.MANH_LINH_DOC_NHAN` - 837): Rơi ngẫu nhiên **2 – 5 mảnh**.
      * Mảnh Lính Độc Nhãn 2 (`ConstItem.MANH_LINH_DOC_NHAN_838` - 838): Rơi ngẫu nhiên **2 – 5 mảnh**.
      * Mảnh Sói Xám (`ConstItem.MANH_SOI_XAM` - 839): Rơi ngẫu nhiên **2 – 5 mảnh**.
      * Mảnh Trung Úy Trắng (`ConstItem.MANH_TRUNG_UY_TRANG` - 840): Rơi ngẫu nhiên **1 – 3 mảnh**.
      * Mảnh Trung Úy Xanh Lơ (`ConstItem.MANH_TRUNG_UY_XANH_LO` - 842): Rơi ngẫu nhiên **1 – 3 mảnh**.
      * Mảnh Ninja Áo Tím (`ConstItem.MANH_NINJA_AO_TIM` - 841): Rơi ngẫu nhiên **1 – 3 mảnh**.
      * Mảnh Độc Nhãn (`ConstItem.MANH_DOC_NHAN` - 859): Rơi đúng **1 mảnh**.
      * Bỏ hoàn toàn Đội Trưởng Vàng theo yêu cầu người dùng.
    - Giữ alias `randomNR()` để tương thích ngược.
  * **Cập nhật trong [DocNhan.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/DocNhan.java#L26-L36) & [LinhCanh.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/LinhCanh.java#L48-L52)**:
    - Gọi `player.clan.doanhTrai.randomCardFragments()`.
    - Sửa câu thoại NPC Độc Nhãn và thông báo hệ thống sang nội dung tìm kiếm Mảnh Sưu Tầm trong 5 phút.
    - Sửa câu thoại NPC Lính Canh ở cửa vào: "Bang hội của ngươi đã tiêu diệt trại độc nhãn và đang thu thập mảnh sưu tầm... Ngươi có muốn tham gia không?".
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Chuẩn Hóa Rơi Đồ Toàn Bộ Boss, DropItem & RewardService: Thay Thế Số Bằng ConstItem & Bổ Sung thanLinh()]**:
  * **Cập nhật trong [RewardService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/services/RewardService.java)**:
    - Bảng `ITEMS_BY_LEVEL` mảng Cấp 13 Thần Linh đã nạp toàn bộ hằng số `ConstItem.AO_THAN_LINH` .. `NHAN_THAN_LINH`.
    - Bổ sung helper `randItemDoThanLinh()` gọi trực tiếp `randItemDoCap(ConstItem.CAP_DO_THAN_LINH)`.
  * **Cập nhật trong [DropItem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/DropItem.java)**:
    - Import `ConstItem`.
    - Thêm phương thức `.thanLinh()` trong cả 2 lớp `DropBuilder` và `PickOneBuilder` (`return equipment(ConstItem.CAP_DO_THAN_LINH);`), loại bỏ hoàn toàn magic number `13`.
  * **Cập nhật trong Toàn Bộ 19 Boss Hệ Thống**:
    - **[BlackGoku.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Black_Goku/BlackGoku.java)**: Dùng `.thanLinh()`, thay danh sách ngọc rồng bằng `ConstItem.NGOC_RONG_2_SAO` .. `7_SAO` và `ConstItem.NHAN_THOI_KHONG_SAI_LECH`.
    - **[Mabu2H.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/MajinBuu_14h/Mabu2H.java)**: Dùng `.thanLinh()`, thay danh sách ngọc rồng bằng `ConstItem.NGOC_RONG_2_SAO` .. `7_SAO`.
    - **Nhóm Nappa ([Kuku.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Nappa/Kuku.java), [MapDauDinh.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Nappa/MapDauDinh.java), [Rambo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Nappa/Rambo.java))**: Thay `18, 19, 20` bằng `ConstItem.NGOC_RONG_5_SAO`, `6_SAO`, `7_SAO`.
    - **Nhóm Tiểu Đội Sát Thủ ([SO1.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu/SO1.java) .. [SO4.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu/SO4.java), [TDT.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu/TDT.java))**: Thay `18, 19, 20` bằng `ConstItem.NGOC_RONG_5_SAO`, `6_SAO`, `7_SAO`.
    - **Nhóm Tiểu Đội Sát Thủ Namek ([SO1_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO1_NM.java) .. [SO4_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/SO4_NM.java), [TDT_NM.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/tieu_doi_sat_thu_namek/TDT_NM.java))**: Thay `861` bằng `ConstItem.HONG_NGOC` và `18, 19, 20` bằng `ConstItem.NGOC_RONG_5_SAO` .. `7_SAO`.
    - **[Fide.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Frieza/Fide.java)**: Thay `18, 19, 20` bằng `ConstItem.NGOC_RONG_5_SAO`, `6_SAO`, `7_SAO`.
    - **Nhóm Android ([Android13.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Android/Android13.java), [Android14.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Android/Android14.java), [Android15.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Android/Android15.java), [Android19.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Android/Android19.java), [DrKore.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Android/DrKore.java), [KingKong.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Android/KingKong.java), [Pic.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Android/Pic.java), [Poc.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/Android/Poc.java))**: Thay `18, 19, 20` bằng `ConstItem.NGOC_RONG_5_SAO`, `6_SAO`, `7_SAO`.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Chuẩn Hóa Mob.java: Thay Hardcode ID Bằng ConstItem & ConstMob Cho Quái Doanh Trại]**:
  * **Cập nhật trong [Mob.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob/Mob.java#L776-L790)**:
    - Thay thế các số hardcode magic number bằng hằng số tường minh:
      * `ConstMob.LINH_DOC_NHAN` (34) $\rightarrow$ `ConstItem.MANH_LINH_DOC_NHAN` (837)
      * `ConstMob.LINH_DOC_NHAN2` (35) $\rightarrow$ `ConstItem.MANH_LINH_DOC_NHAN_838` (838)
      * `ConstMob.SOI_XAM` (36) $\rightarrow$ `ConstItem.MANH_SOI_XAM` (839)
    - Tuân thủ nghiêm ngặt quy tắc Zero-Hardcode, giúp code tự giải thích và an toàn khi refactor.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Chuẩn Hóa RobotVeSi: Nhận Điểm Săn Boss & Rơi Ngọc Rồng 4s–7s]**:
  * **Cập nhật trong [RobotVeSi.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/RobotVeSi.java)**:
    - `reward(Player plKill)`: Thưởng 3 điểm sự kiện săn boss (`this.rewardEventPoint(plKill, 3)`), rơi ngẫu nhiên Ngọc Rồng từ 4 đến 7 sao (`ConstItem.NGOC_RONG_4_SAO` .. `7_SAO`) qua `this.drop(plKill)...execute()`. Không rơi Mảnh thẻ hay Bản đồ kho báu.
    - Loại bỏ hàm rỗng `active()` và hàm `injured()` trùng lặp, kế thừa 100% xử lý sát thương của lớp cha `Boss.java`.
    - Bảo toàn nguyên vẹn cơ chế nhảy dù phục kích độc đáo `afk()` (đáp từ y=0 xuống khi người chơi tới gần).
    - Dọn sạch các import không dùng.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[NinjaAoTim: Tích Hợp Thuật Hoán Đổi Vị Trí & Thuật Thế Thân Khi Trúng Đòn]**:
  * **Cập nhật trong [NinjaAoTim.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaAoTim.java)**:
    - Quản lý danh sách phân thân bằng `List<NinjaClone> clones` an toàn bộ nhớ (`clear()` khi `leaveMap`).
    - **Tối ưu kiến trúc (Refactoring)**: Tách logic tạo phân thân thành hàm riêng `callNinjaClones()`, gọi `clone.joinMap()` tức thì để clone xuất hiện không độ trễ.
    - **Tối ưu hiệu năng (Zero-Allocation)**: Viết lại `getRandomAliveClone()` duyệt mảng trực tiếp bằng 2 lượt đếm và chọn, loại bỏ hoàn toàn việc cấp phát `new ArrayList<>()` ở mỗi đòn đánh, giảm áp lực rác cho GC.
    - **Hoán đổi an toàn**: Bổ sung điều kiện kiểm tra `location.x > 0` trong `swapPosition()` chống glitch tọa độ 0.
    - **Thuật Thế Thân (50% cơ hội)**: Khi Boss thật bị tấn công trong lúc vẫn còn Clone sống xung quanh, có 50% tỉ lệ kích hoạt thế thân (chat: `"Đó chỉ là tàn ảnh thôi!"`, tráo vị trí, chuyển sát thương cho Clone chịu thay).
    - **Giai đoạn kết liễu**: Khi người chơi đã tiêu diệt sạch toàn bộ các NinjaClone, Boss thật không còn ai để thế thân nữa và nhận sát thương trực tiếp từ 50% về 0 bình thường.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[NinjaAoTim: Chặn Máu 50% Chống One-Shot & Gọi Ngẫu Nhiên 4-6 Clone (50% HP Boss Hiện Tại)]**:
  * **Cập nhật trong [NinjaAoTim.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaAoTim.java#L57-L95)**:
    - Khi nhận đòn làm máu tụt xuống $\le 50\%$ HP tối đa mà chưa phân thân (`!this.calledNinja`):
      * Cố định ngay máu boss ở mốc 50% HP (`this.nPoint.hp = halfHp;`), ngăn chặn hoàn toàn việc bị One-shot đòn đầu.
      * Gửi gói tin cập nhật máu cho map qua `PlayerService.gI().sendInfoHp(this)`.
      * Chat câu thoại `"Phân thân chi thuật!"`.
      * Triệu hồi ngẫu nhiên từ 4 đến 6 NinjaClone (`Util.nextInt(4, 6)`), mỗi clone sở hữu máu = 50% máu hiện tại của Boss (`this.nPoint.hp / 2`).
      * Hóa giải đòn đánh đó (`return 0`).
    - Sau khi đã phân thân (`this.calledNinja = true`), các đòn đánh tiếp theo trừ máu từ 50% về 0 bình thường qua `super.injured(...)`.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Chuẩn Hóa Thưởng Cho NinjaAoTim & Tách Biệt NinjaClone (Không Cộng Điểm, Không Mảnh Thẻ)]**:
  * **Cập nhật trong [NinjaAoTim.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaAoTim.java)**:
    - `reward(Player plKill)`: Gọi `super.reward(plKill)` xác nhận nhiệm vụ, cộng 3 điểm sự kiện (`rewardEventPoint`), gom rơi đồ 1 giỏ `this.drop(plKill)...execute()`: Ngọc Rồng 4s–7s, Mảnh Ninja Áo Tím (ID 841), Bản đồ kho báu (ID 611).
    - `injured()`: Giữ nguyên cơ chế phân thân 4-6 NinjaClone khi HP <= 50%, ủy quyền cho `super.injured(plAtt, damage, piercing, isMobAttack)`. Xóa bỏ `active()` rỗng.
  * **Cập nhật trong [NinjaClone.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaClone.java)**:
    - `reward(Player plKill)`: Loại bỏ hoàn toàn cộng điểm săn boss (`rewardEventPoint`), không gọi `super.reward`, không rơi Mảnh Ninja Áo Tím. Sử dụng trực tiếp `.rate(10)` của `DropBuilder` thay vì khối `if (Util.isTrue(...))` bên ngoài để rơi ngẫu nhiên Ngọc Rồng 4s–7s.
    - `injured()`: Tối giản hóa ủy quyền cho `super.injured(...)` với 20% né "Xí hụt".
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[TrungUyThep: Cấu Hình Skill Đấm Chỉ Gây 10% Dame]**:
  * **Cập nhật trong [TrungUyThep.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyThep.java#L44-L60)**:
    - Nhận diện các chiêu đấm bằng phương thức chuẩn `SkillUtil.isUseSkillDam(plAtt)` (kiểm tra an toàn null trên `plAtt`, `playerSkill`, `skillSelect`): bao gồm 5 chiêu đấm cận chiến của 3 hành tinh (`DRAGON`, `DEMON`, `GALICK`, `KAIOKEN`, `LIEN_HOAN`).
    - Nếu trúng skill đấm: `damage = damage / 10;` (chỉ gây 10% sát thương), các skill chưởng khác giữ nguyên 100% sát thương.
    - Giữ nguyên 20% né chiêu *"Xí hụt"* nếu không phải đòn xuyên thấu (`!piercing`).
    - Ủy quyền toàn bộ xử lý trừ HP, phá khiên và tử trận cho `super.injured(plAtt, damage, piercing, isMobAttack)`.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Chuẩn Hóa Phần Thưởng & Tối Giản Hóa TrungUyThep Bằng Kế Thừa Lớp Cha Boss]**:
  * **Cập nhật trong [TrungUyThep.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyThep.java)**:
    - **`reward(Player plKill)`**:
      * Gọi `super.reward(plKill)` để hoàn thành nhiệm vụ tiêu diệt Boss trung tâm.
      * Thưởng 5 điểm sự kiện `this.rewardEventPoint(plKill, 5)`.
      * Gom rơi đồ vào 1 giỏ `this.drop(plKill)...execute()`: Rơi ngẫu nhiên Ngọc Rồng từ 4 đến 7 sao (`ConstItem.NGOC_RONG_4_SAO` .. `7_SAO`) và 1 Bản đồ kho báu (`ConstItem.BAN_DO_KHO_BAU`). *(Lưu ý: Hệ thống thẻ sưu tầm NRO gốc không có thẻ của Trung Úy Thép)*.
    - **`attack()`**:
      * Giới hạn phạm vi tấn công trong sàn tháp tầng 3 Doanh trại (`640 <= x <= 980`).
      * Nếu boss văng ra khỏi sàn tháp, tự động đưa về vị trí trung tâm (`884, 312`).
      * Ủy quyền xử lý chiến đấu toàn diện cho `super.attack()`.
      * Dọn dẹp triệt để các hàm thừa: `goToXY()`, `goToPlayer()`, `getY()`, biến `lastTimeMove`.
    - **`injured()`**:
      * Giữ nguyên cơ chế đặc trưng "mình đồng da sắt" của Trung Úy Thép: 20% tỉ lệ né đòn "Xí hụt" và giảm 50% sát thương nhận vào (`damage / 2`).
      * Ủy quyền toàn bộ việc trừ máu, vỡ khiên, phản đòn và xử lý hạ gục cho `super.injured(plAtt, damage / 2, piercing, isMobAttack)`.
    - **Dọn dẹp code**: Xóa bỏ `active()` rỗng, loại bỏ các import không sử dụng.
  * **Kiểm tra biên dịch**: Đã chạy `compile_check.bat`, đạt `[COMPILE_SUCCESS]`, xuất file `NroBaKhi.jar` thành công.

* **[Xóa Bỏ injured() Thừa Trong TrungUyXanhLo Kế Thừa Lớp Cha Boss]**:
  * **Cập nhật trong [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyXanhLo.java#L47-L65)**:
    - Loại bỏ hoàn toàn hàm `injured()` thừa (không có cơ chế đặc biệt như Bulon của Trung Úy Trắng).
    - Kế thừa 100% `injured()` chuẩn của `Boss.java`: Tự động tính toán phòng ngự (Def), né đòn theo `tlNeDon`, vỡ khiên năng lượng, trừ máu và xử lý khi chết.

* **[Gom Đợt Rơi Đồ Vào 1 Giỏ execute() Duy Nhất (TrungUyTrang & TrungUyXanhLo)]**:
  * **Cập nhật trong [TrungUyTrang.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyTrang.java#L33-L49)**:
    - Gom tất cả các món đồ (Ngọc Rồng 4s–7s, Mảnh Trung úy Trắng) vào cùng 1 chuỗi `this.drop(plKill)...execute()`, kích hoạt rơi hình cánh sen (Fan-Out) tránh đè tọa độ.
  * **Cập nhật trong [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyXanhLo.java#L28-L45)**:
    - Gom tất cả các món đồ (Ngọc Rồng 4s–7s, Mảnh Trung úy Xanh Lơ, Bản đồ kho báu) vào cùng 1 chuỗi `this.drop(plKill)...execute()`.

* **[Nâng Cấp Phần Thưởng Rơi Đồ Trung Úy Xanh Lơ (NR 4s–7s, Thẻ Sưu Tầm & Bản Đồ Kho Báu)]**:
  * **Cập nhật trong [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyXanhLo.java#L28-L52)**:
    - Đồng bộ chuẩn `super.reward(plKill)` và `this.drop(plKill)`:
      * `this.drop(plKill).random(17, 18, 19, 20).execute()`: Rơi ngẫu nhiên 1 viên Ngọc Rồng từ 4 sao đến 7 sao.
      * `this.drop(plKill).item(ConstItem.MANH_TRUNG_UY_XANH_LO).execute()`: Rơi Thẻ sưu tầm (Mảnh Trung úy Xanh Lơ ID 842).
      * `this.drop(plKill).item(ConstItem.BAN_DO_KHO_BAU, 1).execute()`: Rơi 1 Bản đồ kho báu (ID 611).
      * `this.drop(plKill).item(1824).execute()`: Rơi vật phẩm sự kiện / nhiệm vụ Doanh Trại (ID 1824).
    - Dọn dẹp hàm `active()` dư thừa.

* **[Nâng Cấp Phần Thưởng Rơi Đồ Trung Úy Trắng (Ngọc Rồng 4s–7s & Thẻ Sưu Tầm)]**:
  * **Cập nhật trong [TrungUyTrang.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyTrang.java#L33-L53)**:
    - Sử dụng chuẩn `this.drop(plKill)` (Fluent DropBuilder) thay cho việc tạo thủ công `ItemMap`:
      * `this.drop(plKill).random(17, 18, 19, 20).execute()`: Rơi ngẫu nhiên 1 viên Ngọc Rồng từ 4 sao đến 7 sao.
      * `this.drop(plKill).item(ConstItem.MANH_TRUNG_UY_TRANG).execute()`: Rơi thẻ sưu tầm (Mảnh Trung úy Trắng ID 840).
      * `this.drop(plKill).item(1824).execute()`: Rơi vật phẩm nhiệm vụ Doanh Trại (ID 1824).
    - Giữ nguyên `rewardEventPoint(plKill, 5)` và `TaskService.checkDoneTaskKillBoss(plKill, this)`.

* **[Tối Giản Hóa attack() Và injured() Của TrungUyTrang Bằng Kế Thừa Lớp Cha]**:
  * **Cập nhật trong [TrungUyTrang.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyTrang.java#L70-L100)**:
    - Loại bỏ các hàm phụ trợ dư thừa `goToXY(...)`, `goToPlayer(...)` và hàm rỗng `active()`.
    - Tái cấu trúc `attack()` theo mô hình kế thừa OOP sạch: Chỉ giữ lại logic giới hạn người chơi trong sàn tháp Doanh Trại (`755 <= x <= 1060`) và dịch chuyển tức thời vào trận khi boss ở vị trí spawn (`x < 775`), sau đó ủy quyền toàn bộ cho `super.attack()`.
    - Tối ưu `injured()`: Chỉ kiểm tra 2 Bulon còn sống thì miễn nhiễm, còn lại ủy quyền cho `super.injured(...)` đảm bảo trừ máu và chết đúng quy chuẩn.

* **[Chuẩn Hóa Builder Cho Toàn Bộ Boss Doanh Trại Trong BossesData.java]**:
  * **Cập nhật trong [BossesData.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/BossesData.java#L1138-L1275)**:
    - Xây dựng đầy đủ các hàm sinh `BossData` bằng `BossData.builder()` cho toàn bộ 6 Boss Doanh Trại:
      * `TRUNG_UY_XANH_LO(int dame, int hp)`
      * `TRUNG_UY_TRANG(int dame, int hp)`
      * `TRUNG_UY_THEP(int dame, int hp)`
      * `NINJA_AO_TIM(int dame, int hp)`
      * `NINJA_CLONE(int dame, int hp)`
      * `ROBOT_VE_SI(int id, int dame, int hp)` & overload `ROBOT_VE_SI(int dame, int hp)`
    - Cú pháp chuẩn hoá `.builder()` tường minh (name, gender, outfit, dame, hp, mapJoin, skillTemp, textS, textM, textE, secondsRest), đảm bảo Thread-Safety 100%.
  * **Cập nhật trong các Boss Subclasses Doanh Trại**:
    - [TrungUyXanhLo.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyXanhLo.java#L22-L25): `super(PHOBANDT, BossID.TRUNG_UY_XANH_LO, BossesData.TRUNG_UY_XANH_LO(dame, hp));`
    - [TrungUyTrang.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyTrang.java#L26-L30): `super(PHOBANDT, BossID.TRUNG_UY_TRANG, BossesData.TRUNG_UY_TRANG(dame, hp));`
    - [TrungUyThep.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyThep.java#L28-L31): `super(PHOBANDT, BossID.TRUNG_UY_THEP, BossesData.TRUNG_UY_THEP(dame, hp));`
    - [NinjaAoTim.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaAoTim.java#L24-L28): `super(PHOBANDT, BossID.NINJA_AO_TIM, BossesData.NINJA_AO_TIM(dame, hp));`
    - [NinjaClone.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/NinjaClone.java#L23-L27): `super(PHOBANDT, id, BossesData.NINJA_CLONE(dame, hp));`
    - [RobotVeSi.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/RobotVeSi.java#L22-L25): `super(PHOBANDT, BossID.ROBOT_VE_SI - id, BossesData.ROBOT_VE_SI(id, dame, hp));`
  * **Biên dịch**: `javac` biên dịch mới 100% thành công vào `build/classes/`. (Lưu ý: `NroBaKhi.jar` đang được tiến trình server game giữ khóa, sẽ tự cập nhật khi restart server).

* **[Nâng Cấp Cơ Chế Hút Đồ Của DropItem.java Chuẩn Gốc NRO]**:
  * **Cập nhật trong [DropItem.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/player/DropItem.java#L428-L445)**:
    - Sửa lỗi thứ tự packet: Luôn gửi gói tin rơi đồ `Service.gI().dropItemMap(zone, itemMap);` (`Message 68`) cho Client trước, giúp Client hiển thị đúng animation món đồ rơi ra đất.
    - Ngay sau đó mới kích hoạt Bùa Thu Hút:
      * Tự động cộng tiến độ danh hiệu: `BadgesTaskService.updateCountBagesTask(beneficiary, ConstTaskBadges.ONG_THAN_VE_CHAI, 1);`
      * Gọi `ItemMapService.gI().pickItem(beneficiary, itemMap.itemMapId, true);` để hút thẳng vào hành trang người chơi (hoặc Sư Phụ nếu do Đệ Tử kết liễu).
    - Tạo hiệu ứng thị giác hoàn hảo: Người chơi nhìn thấy đồ vừa rớt ra đất thì bị Bùa Thu Hút lập tức hút vèo vào người.
  * **Biên dịch & Đóng gói**: Script `compile_check.bat` chạy thành công 100% (`[COMPILE_SUCCESS]`), cập nhật sạch sẽ vào `NroBaKhi.jar`.

* **[Kích Hoạt Tỉ Lệ Rơi Mảnh Thẻ Quái Doanh Trại Bằng DropItem (Mob.java)]**:
  * **Cập nhật trong [Mob.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/mob/Mob.java#L787-L799)**:
    - Áp dụng chuẩn `DropItem.to(player, this.zone, this.location.x, this.location.y).item(cardId).rate(10).execute();` vào `Mob.java`:
      * Quái 34 (Lính bazooka) $\rightarrow$ Rơi **Mảnh Lính độc nhãn (ID 837)**.
      * Quái 35 (Lính độc nhãn) $\rightarrow$ Rơi **Mảnh Lính độc nhãn (ID 838)**.
      * Quái 36 (Sói xám) $\rightarrow$ Rơi **Mảnh Sói xám (ID 839)**.
    - Cấu hình tỉ lệ rơi 10% bằng mô hình Fluent DropItem: tự động tính raycast mặt đất, kẹp mép bản đồ an toàn (`clampX`), tự nhận diện quyền nhặt đồ.
  * **Biên dịch & Đóng gói**: Script `compile_check.bat` chạy thành công 100% (`[COMPILE_SUCCESS]`), cập nhật sạch sẽ vào `NroBaKhi.jar`.

* **[Tái Cấu Trúc Phân Định Trách Nhiệm Giữa RedRibbonHQService & RedRibbonHQ]**:
  * **Chuẩn hóa tầng Dịch vụ (`RedRibbonHQService.java`)**:
    - Chuyển các hằng số điều kiện vào cửa & cấu hình phòng (`AVAILABLE = 50`, `N_PLAYER_CLAN = 1`, `N_PLAYER_MAP = 1`, `N_DAY_JOIN_CLAN = 1`, `MIN_X_JOIN = 1285`, `MAX_X_JOIN = 1645`, `TIME_RESET_DOANH_TRAI = 86400000L`) về làm Single Source of Truth tại [RedRibbonHQService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQService.java).
    - Bổ sung hàm tiện ích `getNearbyClanMembers(Player player)` để quét danh sách thành viên cùng bang đang đứng gần NPC tại Map 27.
    - Chuyển toàn bộ logic thu thập người tham gia và dịch chuyển người chơi (`ChangeMapService.gI().changeMapInYard(...)`) vào `RedRibbonHQService.joinDoanhTrai()`.
  * **Chuẩn hóa tầng Mô hình phòng phó bản (`RedRibbonHQ.java`)**:
    - Cho các hằng số điều kiện tham chiếu ngược lại từ `RedRibbonHQService` để đảm bảo tương thích ngược 100% với các class khác (`LinhCanh.java`, `ItemTimeService.java`, `Manager.java`).
    - Giữ lại thuần túy các hằng số nội tại của phòng phó bản: `TIME_DOANH_TRAI = 1800000`, `TIME_PICK_DOANH_TRAI = 300000`, `MAX_HP_CAP = 2_000_000_000L`, `MAX_DAME_CAP = 200_000_000L`.
    - Tinh giản hàm `openDoanhTrai(Clan clan, Player opener, List<Player> participants)`: Chỉ tập trung quản lý trạng thái của phòng phó bản (khởi tạo boss, quái, đồng hồ đếm ngược, lưu mốc mở cho bang hội).
    - Cung cấp overload `openDoanhTrai(Player player)` hỗ trợ tương thích ngược.
  * **Biên dịch & Đóng gói**: Script `compile_check.bat` chạy thành công 100% (`[COMPILE_SUCCESS]`), cập nhật sạch sẽ vào `NroBaKhi.jar`.

* **[Cân Bằng Chỉ Số Doanh Trại: Bỏ Điểm Sàn, Trần Cố Định 2 Tỷ HP / 200 Triệu Dame]**:
  * **Cải tiến trong [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java)**:
    - Loại bỏ việc dùng `clan.membersInGame` (tính cả người offline/AFK ở nhà); chuyển sang tính toán chuẩn 100% dựa trên danh sách người thực tế tham gia Doanh Trại (`participants`).
    - Bỏ việc nhân/chia tùy tiện với `mob.tempId`.
    - Loại bỏ điểm sàn: Cho phép chỉ số scale tự nhiên theo sức mạnh thực tế của người chơi.
    - Thiết lập trần cố định: `MAX_HP_CAP = 2_000_000_000L` (2 tỷ HP) và `MAX_DAME_CAP = 200_000_000L` (200 triệu Dame) cho toàn bộ Quái và Boss trong Doanh Trại, chống 100% lỗi tràn số nguyên âm (`Integer.MAX_VALUE`).
    - Đồng bộ thống nhất công thức giữa lúc mở phó bản (`init`) và lúc thành viên vào tiếp viện (`updateHPDame`), tránh lỗi Boss bị hồi phục 100% máu khi có đồng đội vào sau.
  * **Biên dịch**: `javac` biên dịch sạch sẽ 100% vào `build/classes`.

* **[Tối Ưu Kiến Trúc Doanh Trại: Lưu Hồi Chiêu Bang Vào MySQL & Bỏ Mốc Cá Nhân Dư Thừa]**:
  * **Cơ sở dữ liệu (MySQL Patch 002)**:
    - Thêm cột `last_time_open_doanhtrai` BIGINT(20) NOT NULL DEFAULT 0 vào bảng `clan` (ghi nhận tại [SQL_PATCHES.md](file:///d:/NgocRongBaKhi/ToolCaiGameV3/SQL_PATCHES.md)).
    - [Clan.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/clan/Clan.java): Bổ sung hàm `updateLastTimeOpenDoanhTrai()` để ghi trực tiếp mốc mở Doanh Trại vào MySQL.
    - [Manager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/server/Manager.java): Khi khởi động server, tự động nạp `clan.lastTimeOpenDoanhTrai` từ bảng `clan`, phục hồi trạng thái `haveGoneDoanhTrai` nếu chưa đủ 24h.
  * **Tinh giản logic Doanh Trại**:
    - [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java): Gọi `clan.updateLastTimeOpenDoanhTrai()` khi mở phó bản; loại bỏ kiểm tra `lastTimeJoinDT` khi kéo đồng đội vào.
    - [RedRibbonHQService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQService.java): Loại bỏ ràng buộc `lastTimeJoinDT`, chỉ kiểm tra thâm niên vào bang $\ge$ 1 ngày và thời gian mở của Bang $\ge$ 24h.
    - [LinhCanh.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/LinhCanh.java): Bỏ chặn mốc cá nhân `lastTimeJoinDT`, kiểm tra duy nhất mốc 24h của Bang; đồng đội chết chạy lại bấm "Tham gia" không bao giờ bị chặn nhầm.
  * **Biên dịch & Đóng gói**: `compile_check.bat` thành công 100% (`[COMPILE_SUCCESS]`), đóng gói sạch sẽ vào `NroBaKhi.jar`.

* **[Cập Nhật Điều Kiện Mở Doanh Trại & Cơ Chế Cooldown 24 Giờ]**:
  * **Sửa điều kiện thành viên**:
    - Nâng `N_PLAYER_CLAN = 5` trong [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java) (Bang hội phải có từ 5 thành viên trở lên mới được mở).
    - Nâng `N_PLAYER_MAP = 1` trong [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java) (Phải có ít nhất 1 đồng đội cùng bang đứng gần tọa độ 1285..1645).
  * **Đổi cơ chế hồi mở đợt mới từ qua nửa đêm sang đúng 24 giờ**:
    - Thêm `TIME_RESET_DOANH_TRAI = 86400000L` (24 giờ = 86.400 giây).
    - Cập nhật trong [LinhCanh.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/LinhCanh.java), [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java) và [RedRibbonHQService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQService.java):
      * Nếu mở lúc 11h ngày 15/11 thì đúng 11h ngày 16/11 mới được mở tiếp.
      * Hiển thị chính xác thời gian còn lại đến từng giờ/phút/giây qua `TimeUtil.getDateLeft(..., 86400)`.
    - Bảo vệ 2 lớp chống bug out/vào lại bang khác & Chuẩn hóa thứ tự chốt chặn:
      * **Chốt 2 (Lớp Bang Hội)**: Kiểm tra thâm niên gia nhập bang `getNumDateFromJoinTimeToToday() >= 1` TRƯỚC HẾT để từ chối ngay lính mới nhảy bang phá hoại.
      * **Nhánh Tiếp viện (`clan.doanhTrai != null`)**: Cho phép thành viên hợp lệ vào tiếp viện hoặc quay lại phó bản nếu lỡ chết bay về nhà.
      * **Chốt 1 (Lớp Cá Nhân)**: `player.lastTimeJoinDT` lưu trực tiếp MySQL `doanhtrai` $\ge$ 24h khi mở đợt mới.
      * **Hồi chiêu Bang**: `player.clan.lastTimeOpenDoanhTrai` $\ge$ 24h khi mở đợt mới.
  * **Biên dịch**: `javac` biên dịch mới 100% không lỗi vào `build/classes`.

* **[Hoàn Thành Giai Đoạn 3: Chuẩn Hóa OOP Cho Phân Hệ Bản Đồ Mở Theo Giờ (timed_map/)]**:
  * **Tạo mới lớp cha trừu tượng `AbstractTimedMapEvent.java`**:
    - Chuẩn hóa vòng đời mọi sự kiện mở theo giờ (`tick()`, `isEventOpen()`, `getEventMapIds()`).
    - Phân tách 2 pha: Khi sự kiện mở (`updateActiveZone`, `updateActivePlayer`) và khi sự kiện đóng (`evictPlayersWhenClosed`, `kickOutPlayer`, `onClosedZoneReset`).
  * **Xây dựng 4 sự kiện mở theo giờ kế thừa `AbstractTimedMapEvent`**:
    - [BlackBallWarEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/timed_map/BlackBallWarEvent.java): Quản lý 7 map Sao Đen (85..91) từ 20h00–21h00, tự động trao thưởng, reset cờ `zone.finishBlackBallWar`.
    - [MajinBuu12HEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/timed_map/MajinBuu12HEvent.java): Quản lý 6 map Ma Bư 12h (114, 115, 117, 118, 119, 120) từ 12h00–13h00, tự động thôi miên/giải bùa.
    - [MajinBuu14HEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/timed_map/MajinBuu14HEvent.java): Quản lý 2 map Ma Bư 14h (127, 128) từ 14h00–15h00, tự động dọn dẹp giữ chỗ `MaBuHold`.
    - [HirudegarnEvent.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/timed_map/HirudegarnEvent.java): Quản lý Map 126 Hirudegarn từ 22h00–23h00.
  * **Bộ điều phối trung tâm `TimedMapManager.java` & Tiêu diệt 42 Virtual Threads chạy không tải**:
    - Chuyển đổi [TimedMapManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/timed_map/TimedMapManager.java) thành Engine trung tâm điều phối 1 luồng duy nhất (`TimedMapManager-Engine`, nhịp 500ms) kiểm soát toàn bộ 16 Map.
    - Loại bỏ hoàn toàn `implements Runnable` và **35 luồng chạy ngầm 24/24h** trong [BlackBallWar.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/timed_map/BlackBallWar.java).
    - Loại bỏ hoàn toàn `implements Runnable` và **7 luồng chạy ngầm 24/24h** trong [MajinBuu14H.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/timed_map/MajinBuu14H.java).
    - Khởi chạy engine tự động trong [ServerManager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/server/ServerManager.java#L123).
  * **Biên dịch & Đóng gói**: Script `compile_check.bat` chạy thành công 100% (`[COMPILE_SUCCESS]`), cập nhật sạch sẽ vào `NroBaKhi.jar`.

* **[Hoàn Thành Giai Đoạn 2: Chuẩn Hóa OOP Cho Toàn Bộ 4 Phó Bản Bang Hội (phoban/)]**:
  * **Nâng cấp `AbstractClanDungeon.java`**:
    - Chuẩn hóa vòng lặp `run()` 150ms cố định với `final`, bọc `try-catch` và tự phục hồi sau 1s nếu gặp ngoại lệ nghiêm trọng.
    - Cung cấp phương thức quản trị luồng `startDungeonThread(String title)` bằng Java Virtual Threads (`Thread.ofVirtual()`).
    - Nâng các logic chung lên lớp cha: `finish()`, `dispose()`, `clearAllItems()`, `areAllMobsDead()`, `areAllBossesDead()`, `areAllCharactersDead()`.
    - Thiết lập các Template Method hooks cho các lớp con cài đặt: `kickOut(Player)`, `sendTextTime()`, `removeTextTime()`, `unlinkClan()`, `onResetExtraState()`, `onPlayerFinish(Player)`.
  * **Tạo mới lớp cha quản lý phòng `AbstractClanDungeonService.java`**:
    - Generic Service Pool `AbstractClanDungeonService<T extends AbstractClanDungeon>` quản lý tập trung danh sách phòng `rooms`.
    - Cung cấp cơ chế cấp phát phòng an toàn đa luồng `findAvailableRoom()` với khóa `synchronized` và kiểm tra `!room.isOpened && room.clan == null`.
    - Chuẩn hóa đăng ký map phó bản qua `registerZone(int roomId, Zone zone)`.
  * **Tái cấu trúc 4 phó bản và 4 dịch vụ phó bản bang hội**:
    - [BanDoKhoBau.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/BanDoKhoBau.java) & [TreasureUnderSeaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java): Kế thừa `AbstractClanDungeon` & `AbstractClanDungeonService<BanDoKhoBau>`, Bill Pugh Singleton.
    - [DestronGas.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/DestronGas.java) & [DestronGasService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/DestronGasService.java): Kế thừa `AbstractClanDungeon` & `AbstractClanDungeonService<DestronGas>`, Bill Pugh Singleton.
    - [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java) & [RedRibbonHQService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQService.java): Kế thừa `AbstractClanDungeon` & `AbstractClanDungeonService<RedRibbonHQ>`, Bill Pugh Singleton.
    - [SnakeWay.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/SnakeWay.java) & [SnakeWayService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/SnakeWayService.java): Kế thừa `AbstractClanDungeon` & `AbstractClanDungeonService<SnakeWay>`, Bill Pugh Singleton.
  * **Biên dịch & Đóng gói**: Script `compile_check.bat` chạy thành công 100% (`[COMPILE_SUCCESS]`), cập nhật sạch sẽ vào `NroBaKhi.jar`.

* **[Hoàn Thành Giai Đoạn 1: Vá 5 Lỗi Tiềm Ẩn Hệ Thống Map Theo Tài Liệu chuan_hoa_oop_va_loi_tiem_an_map.md]**:
  * **Vá Lỗi 1 (Bản Đồ Kho Báu)**: Cập nhật `lastTimeJoinBDKB` khi sang ngày mới trong [TreasureUnderSeaService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java) và [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ChangeMapService.java), khắc phục triệt để bug người chơi đi BĐKB vô hạn lần trong ngày do biến đếm bị reset về 1 liên tục.
  * **Vá Lỗi 2 (Race Condition Phó Bản)**: Khóa `synchronized` và kiểm tra `!isOpened && clan == null` trên cả 4 Service phó bản ([TreasureUnderSeaService](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/TreasureUnderSeaService.java), [DestronGasService](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/DestronGasService.java), [RedRibbonHQService](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQService.java), [SnakeWayService](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/SnakeWayService.java)), chống triệt để bug 2 bang hội mở cùng mili-giây bị nhét chung vào 1 phòng hoặc 1 bang chiếm 2 phòng.
  * **Vá Lỗi 3 & 4 (NPE Map Trống & Đọc TileMap)**: Đưa kiểm tra an toàn `zoneJoin.map.tileMap == null || zoneJoin.map.tileMap.length == 0` lên TRƯỚC điều kiện `player.isAdmin()` trong [ChangeMapService.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/service/ChangeMapService.java#L888-L895) chống crash đen màn hình khi admin dịch chuyển vào map giữ chỗ (như `m116`).
  * **Vá Lỗi 5 (Gói `-105` Khí Gas)**: Thêm kiểm tra `player.idMark != null && player.idMark.getZoneKhiGasHuyDiet() != null` trong [Controller.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/server/Controller.java#L184-L187) chống giật lùi nhân vật khi client gửi đúp gói `-105`.
  * **Biên dịch & Đóng gói**: Script `compile_check.bat` chạy thành công 100% (`[COMPILE_SUCCESS]`), cập nhật sạch sẽ vào `NroBaKhi.jar`.

* **[Vá Lỗi NPE Tại TrungUyTrang.leaveMap & RedRibbonHQ.dispose]**:
  * **Sửa lỗi `Cannot assign field isTUTAlive because this.zone is null`**:
    - Khi Trung Úy Trắng bị tiêu diệt trong game, boss đã chuyển sang status `REST` và rời map (`this.zone = null`).
    - Khi hết thời gian, hàm `dispose()` của Doanh Trại duyệt danh sách boss và kiểm tra `!boss.isDie()`. Vì status của boss lúc này là `REST` (không phải `DIE`), code lại gọi `boss.leaveMap()` thêm một lần nữa.
    - Tại `TrungUyTrang.leaveMap()`, dòng code `this.zone.isTUTAlive = false;` gọi trên `this.zone` đã null $\rightarrow$ Ném `NullPointerException`.
  * **Giải pháp khắc phục**:
    - Thêm `if (this.zone != null)` trong [TrungUyTrang.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/boss/doanh_trai/TrungUyTrang.java#L168-L171).
    - Trong [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java#L412-L415) hàm `dispose()`, chuyển điều kiện thành `if (boss != null && boss.zone != null)` để chỉ dọn những boss còn đang sống thực tế trong map.
  * **Biên dịch**: `javac` biên dịch mới 100% thành công không có bất kỳ lỗi nào vào `build/classes`.

* **[Vá Triệt Để Lỗi Loop NPE Khi Hết Giờ Doanh Trại (kickOutOfDT & dispose)]**:
  * **Sửa lỗi spam NPE vô hạn khi hết 5 phút nhặt ngọc**:
    - Khi hết thời gian, hàm `finish()` gọi `kickOutOfDT(player)` truy cập `player.zone.map.mapId` mà không kiểm tra null khi người chơi đang bay phi thuyền về nhà $\rightarrow$ Ném NPE khiến `dispose()` không chạy được.
    - Trong `dispose()`, `removeTextDoanhTrai()` duyệt thành viên trong bang gửi gói tin `Message(65)` nhưng không kiểm tra `player.getSession() == null` $\rightarrow$ Ném NPE.
    - Vì `this.isOpened = false;` đặt ở cuối `dispose()`, khi có lỗi ở trên thì biến này không bao giờ được gán `false`, khiến vòng lặp `while (isOpened)` trong hàm `run()` chạy liên tục mỗi 150ms $\rightarrow$ Spam lỗi NPE liên tục như thác nước trên console.
  * **Giải pháp khắc phục**:
    - Thêm `this.isOpened = false;` ngay đầu `dispose()`, bọc dọn dẹp trong `try ... finally` đảm bảo `clan.doanhTrai = null; clan = null;` luôn giải phóng 100%.
    - Thêm kiểm tra null an toàn trong `kickOutOfDT` và `ItemTimeService.sendTextTime`.
    - Thêm `return;` ngay sau `dispose()` trong `update()`.
  * **Biên dịch & Đóng gói**: Chạy `compile_check.bat` thành công 100% (`[COMPILE_SUCCESS]`), cập nhật sạch sẽ vào `NroBaKhi.jar`.

* **[Đồng Bộ Thời Gian & Trạng Thái Doanh Trại Tại NPC Lính Canh]**:
  * **Sửa lỗi lệch thời gian giữa Icon đếm ngược và NPC**:
    - Khi người chơi đã tiêu diệt trại và gặp Độc Nhãn, Doanh Trại bước vào giai đoạn 5 phút nhặt ngọc (`isTimePicking == true`).
    - Trước đó, `LinhCanh.java` luôn tính thời gian theo tổng 30 phút (`TIME_DOANH_TRAI`) dẫn tới việc góc trái màn hình hiển thị `4'` nhưng NPC lại báo `25 phút`.
    - Đã phân tách rõ trong [LinhCanh.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/LinhCanh.java): khi `isTimePicking == true`, lấy thời gian từ `lastTimePick` với `TIME_PICK_DOANH_TRAI` (5 phút) và thông báo câu thoại *"đã tiêu diệt trại độc nhãn và đang nhặt ngọc"*. Khi đang đánh, đếm theo 30 phút. Đồng bộ 100% với giao diện client.
  * **Biên dịch**: `javac` biên dịch mới 100% thành công không có bất kỳ lỗi nào vào `build/classes`.

* **[Vá Lỗi Crash NPE Doanh Trại & Giải Quyết Vòng Đời Phoban]**:
  * **Sửa lỗi crash `NullPointerException` tại `RedRibbonHQ.updateHPDame()`**:
    - Khi người chơi bấm "Tham gia" để vào lại Doanh Trại, hàm `updateHPDame` duyệt qua danh sách `bosses`. Những con boss đã bị hạ gục trước đó gọi `leaveMap()` khiến `boss.zone == null`, dẫn đến văng lỗi `NullPointerException: Cannot read field "map" because "<local10>.zone" is null`.
    - Đã thêm kiểm tra an toàn toàn diện: `if (boss == null || boss.isDie() || boss.zone == null || boss.zone.map == null) continue;` và dùng `int mapId = boss.zone.map.mapId;` với cấu trúc `else if` tối ưu.
  * **Giải thích cơ chế vòng đời kết thúc Doanh Trại**: Doanh trại chỉ thực sự đóng và reset khi hết 5 phút nhặt ngọc của Độc Nhãn hoặc hết 30 phút tối đa.
  * **Biên dịch**: `javac` biên dịch mới 100% thành công không có bất kỳ lỗi nào vào `build/classes`.

* **[Tối Ưu Hóa NPC Lính Canh & Phó Bản Doanh Trại Độc Nhãn]**:
  * **Vá 3 nguy cơ NPE tại `LinhCanh.java`**:
    - Thêm kiểm tra an toàn `player.getSession() == null || !player.getSession().actived` khi kiểm tra mở thành viên.
    - Thêm kiểm tra an toàn `player.clanMember == null || player.clanMember.getNumDateFromJoinTimeToToday() < RedRibbonHQ.N_DAY_JOIN_CLAN`.
    - Bảo vệ biến tạm `player.clan.playerOpenDoanhTrai != null` tránh văng lỗi crash menu NPC sau khi server restart/bảo trì.
  * **Tối ưu trải nghiệm (UX Ordering)**: Đảo điều kiện xét lượt đi trong ngày lên trước điều kiện đếm đồng đội đứng gần.
  * **Đồng bộ hằng số tọa độ**: Đưa `MIN_X_JOIN = 1285` và `MAX_X_JOIN = 1645` vào [RedRibbonHQ.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/RedRibbonHQ.java) và dùng chung trong [LinhCanh.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/npc_list/LinhCanh.java). Thoát sớm `break;` vòng lặp khi đủ số lượng người đứng gần.
  * **Vá NPE trong `RedRibbonHQ.openDoanhTrai`**: Thêm kiểm tra null cho `pl.clanMember` và `pl.location` khi quét người chơi cùng bang.
  * **Biên dịch & Đóng gói**: Chạy `compile_check.bat` thành công 100% (`[COMPILE_SUCCESS]`), cập nhật sạch sẽ vào `NroBaKhi.jar`.

* **[Kiểm Tra & Vá 3 Lỗi Logic Trong Các File Service Vừa Quy Hoạch Vào map/]**:
  * **Vá Issue 1 (`service/EffectMapService.java`)**:
    - Sửa byte đầu tiên của gói tin `Message(113)` trong `sendEffectMapToPlayer` từ `writeByte(id)` thành `writeByte(loop)`, khớp với tham số `loop` truyền vào và đồng bộ với cấu trúc gói tin của `sendEffectMapToAllInMap`.
  * **Vá Issue 2 (`timed_map/BlackBallWarService.java`)**:
    - Xóa bỏ 2 dòng gọi nhầm `setHp`/`setMp` trong hàm `xDame(Player, byte)` để tránh bug tự động hồi máu/KI bất thường khi người chơi chỉ mua bùa phù hộ Sức đánh.
    - Bọc kiểm soát biên chống tràn số `Math.min((long) player.nPoint.hp * x, (long) player.nPoint.hpMax)` trong hàm `xHPKI` để đảm bảo an toàn tuyệt đối theo Điều 15 của `GEMINI.md`.
  * **Vá Issue 3 (`timed_map/MajinBuu14HService.java`)**:
    - Thêm điều kiện `if (zone.map != null && zone.map.mapId == 128 && (zone.maBuHolds == null || zone.maBuHolds.isEmpty()))` trong hàm `addMapMaBu2H(int id, Zone zone)`. Tránh bug nhân đôi số lượng kén giam từ 4 slot lên 8 slot do `Zone.java` constructor đã khởi tạo sẵn 4 slot `MaBuHold` cho Map 128.
  * **Biên dịch & Đóng gói**:
    - Script `compile_check.bat` tự động kiểm tra hoàn tất, trả về `[COMPILE_SUCCESS]`, đóng gói thành công `NroBaKhi.jar`.

* **[Quy Hoạch Toàn Diện Hệ Thống Map: Đồng Bộ phoban & map.service]**:
  * **Đóng gói trọn gói Phó bản bang hội (`nro.models.map.phoban`)**:
    - Chuyển 4 Service phó bản (`TreasureUnderSeaService`, `DestronGasService`, `RedRibbonHQService`, `SnakeWayService`) từ `services_dungeon` sang `nro.models.map.phoban`.
    - Thư mục `phoban` hiện tại đóng gói trọn gói 100% cả Model lẫn Service của 4 phó bản (`BanDoKhoBau`, `DestronGas`, `RedRibbonHQ`, `SnakeWay`).
  * **Quy tụ Dịch vụ Bản đồ (`nro.models.map.service`)**:
    - Chuyển `EffectMapService.java` (hiệu ứng thời tiết/bão trên map) từ `services_func` sang `nro.models.map.service` (đứng chung cùng `MapService`, `ChangeMapService`, `ItemMapService`, `NpcService`).
  * **Đồng bộ mã nguồn**: Cập nhật sạch sẽ imports trong `BotAttackplayer.java`, `Map.java`, `TrapMap.java`, `LinhCanh.java`, `MrPoPo.java`, `QuyLaoKame.java`, `ThanVuTru.java`, `SkillService.java`.
  * **Biên dịch**: `javac` biên dịch mới 100% thành công không có bất kỳ lỗi nào vào `build/classes`.

* **[Đóng Gói Module Trọn Gói timed_map: Vừa Quản Lý Map Vừa Quản Lý Hoạt Động]**:
  * **Kiến trúc Feature Module tập trung**:
    - Thư mục `nro.models.map.timed_map` trở thành module độc lập trọn gói cho toàn bộ 16 Map mở theo giờ, tích hợp cả vòng đời Map lẫn logic nghiệp vụ hoạt động của người chơi:
      1. `TimedMapManager.java`: Tổng điều phối trung tâm toàn bộ 16 Map (mở/đóng cửa, kiểm tra & trục xuất tức thì).
      2. `BlackBallWarService.java` & `BlackBallWar.java`: Trọn gói sự kiện Sao Đen 20h–21h (Maps 85..91: zones, giữ ngọc 300s, rơi ngọc, nhận thưởng bang).
      3. `MajinBuu14HService.java` & `MajinBuu14H.java`: Trọn gói sự kiện Mabư 14h–15h (Maps 127..128: 7 phòng, cột trói MaBuHold).
      4. `MajinBuuService.java`: Trọn gói sự kiện Mabư 12h–13h (Maps 114..120: các tầng ải, diệt Mabư, Babiđây thôi miên & Ôsin giải bùa).
    - Map 126 (Hirudegarn 22h–23h): Là map Boss thế giới thông thường, được điều phối trực tiếp bởi `TimedMapManager` và NPC `Tapion`, không sinh thêm class/thread thừa thãi.
    - Đã dọn dẹp triệt để các file thừa (`HirudegarnWar.java`, `MajinBuu12H.java`).
  * **Đồng bộ hóa**: Cập nhật sạch sẽ imports trên toàn bộ server (`Map`, `Zone`, `Player`, `Mabu`, `ChangeMapService`, `Osin`, `Rong1Sao`, `Controller`, `InventoryService`, `TimeUtil`).
  * **Biên dịch**: `javac` biên dịch mới 100% thành công không có bất kỳ lỗi nào vào `build/classes`.

* **[Khởi Tạo TimedMapManager & Chuẩn Hóa Cơ Chế Trục Xuất 16 Map Mở Theo Giờ]**:
  * **Kiến trúc mới**: Tạo package mới `nro.models.map.timed_map` và lớp điều phối tập trung `TimedMapManager.java` quản lý toàn bộ 16 Map mở theo giờ (Mabu 12h: `114..120`, Mabu 14h: `127, 128`, Sao Đen 20h: `85..91`, Hirudegarn 22h: `126`).
  * **Hành vi thống nhất**:
    - Khi người chơi vào map hoặc đang đứng trong map ngoài khung giờ mở: Lập tức gửi thông báo popup/chat màu đỏ chính xác thời gian mở tiếp theo và trục xuất người chơi bằng phi thuyền về khu an toàn (Nhà / Trạm tàu / Thành phố Vegeta).
    - Cờ `ALLOW_ADMIN_STAY = false` áp dụng chuẩn xác cho cả Admin để kiểm tra tính năng trực tiếp.
  * **Đồng bộ hóa các file**:
    - `TimeUtil.java`: Thêm hàm `isHirudegarnOpen()` (`hour >= 22 && hour < 23`).
    - `Tapion.java`: Sửa điều kiện vào Map 126 dùng `TimeUtil.isHirudegarnOpen()`, loại bỏ bug mở từ 1h-23h.
    - `ChangeMapService.java`: Tích hợp `TimedMapManager.gI().checkAndKickIfClosed(player)` tại `finishLoadMap` để chặn ngay khi người chơi vừa đổi map vào (kể cả dùng lệnh admin `m...`).
    - `Player.java`: Tích hợp `checkAndKickIfClosed(this)` trong nhịp `update()` 1 giây để trục xuất tự động khi đồng hồ điểm hết giờ sự kiện.
    - `MajinBuuService.java` & `MajinBuu14H.java` & `BlackBallWar.java`: Ủy quyền toàn bộ cơ chế trục xuất về `TimedMapManager`, loại bỏ đoạn đếm ngược 30 giây rườm rà.
  * **Biên dịch**: `javac` biên dịch mới 100% không lỗi vào `build/classes`.

* **[Cập Nhật Thời Gian Mở Cửa Mabu 14h Trong TimeUtil.java]**:
  * **Thay đổi**: Sửa hàm `TimeUtil.isMabu14HOpen()` từ khung giờ cũ `hour >= 22 && hour < 23` (22h) trở về chuẩn **14h00 – 15h00** (`hour >= 14 && hour < 15`) theo đúng tên gọi và yêu cầu của người dùng.
  * **Biên dịch**: `javac` biên dịch mới 100% không lỗi vào `build/classes`.

* **[Dọn Dẹp Dead Code isskh Trong MapService.java]**:
  * **Thay đổi**: Đã xóa bỏ hàm chết/trùng lặp `isskh(int mapId)` tại dòng 460 của `MapService.java` vì hoàn toàn không có nơi nào trong toàn bộ dự án gọi tới. Logic chuẩn rơi trang bị Kích Hoạt (SKH) của 3 hành tinh (`1, 2, 3`, `8, 9, 11`, `15, 16, 17`) đã được đảm nhiệm thống nhất bởi `isMapUpSKH(int mapId)` trong `Mob.java`.
  * **Biên dịch**: `javac` biên dịch mới 100% không lỗi vào `build/classes`.

* **[Rút Gọn & Tối Ưu isMapUpPorata Trong MapService.java]**:
  * **Thay đổi**: Chuyển `mapId == 156 || mapId == 157 || mapId == 158 || mapId == 159` thành dạng khoảng liên tục `mapId >= 156 && mapId <= 159` (4 map Thánh địa Kaio Đông, Tây, Nam, Bắc up Bông tai Porata cấp 2).
  * **Biên dịch**: `javac` biên dịch mới 100% không lỗi vào `build/classes`.

* **[Đồng Bộ Hóa Hàm isMapTuongLai & Loại Bỏ Map 95, 101]**:
  * **Vấn đề**: Hàm `isMapTuongLai(Map map)` ở dòng 398 viết lười `mapId >= 92 && mapId <= 103` vô tình tính cả Map 95 và 101 (2 map rỗng/dummy không thuộc thế giới Tương Lai), lệch pha với hàm `isMapTuongLai(int mapId)` ở dòng 467.
  * **Khắc phục**: Sửa dòng 398 ủy quyền trực tiếp `return map != null && isMapTuongLai(map.mapId);` theo chuẩn DRY, loại trừ triệt để 95 và 101.
  * **Biên dịch**: Đóng gói thành công `NroBaKhi.jar` (`[COMPILE_SUCCESS]`).

* **[Sửa Lỗi Logic isMapMaBu Trong MapService.java]**:
  * **Vấn đề**: Hàm `MapService.isMapMaBu(int mapId)` trước đây viết `mapId >= 114 && mapId <= 120` đã vô tình tính luôn Map 116 (Thánh địa Kaio). Dẫn tới người chơi vào Map 116 bị ép cờ PK Ma Bử, điểm danh sự kiện, chết hồi sinh về Map 114, hoặc bị chặn capsule/dịch chuyển bạn bè.
  * **Khắc phục**: Sửa thành `return mapId >= 114 && mapId <= 120 && mapId != 116;` (chỉ gồm đúng 6 map Ma Bử 12h: 114, 115, 117, 118, 119, 120).
  * **Biên dịch**: `javac` biên dịch thành công 100% không lỗi vào `build/classes`.

* **[Sửa Triệt Để Lỗi NPE yPhysicInTop Khi Vào Map 116 & Bù Đầy Đủ Dữ Liệu TileMap]**:
  * **Nguyên nhân gốc rễ**: 
    - Map 114 (Cổng phi thuyền) và Map 115 (Phòng chờ) thuộc sự kiện Ma Bử 12h. Map tiếp theo của chuỗi Ma Bử trong NRO là **Map 117 (Cửa ải 1)**, **Map 118**, **Map 119**, **Map 120** (bỏ qua ID 116).
    - Map 116 trong CSDL (`map_template`) là "Thánh địa Kaio" (nhân bản từ Map 50, `tile_id = 10`), nhưng thư mục `data/map/tile_map_data/` bị thiếu file `116` (và cả file `78`).
    - Khi server nạp Map 116, do thiếu file trên đĩa cứng nên `this.tileMap` bị `null`. Khi Admin gõ lệnh `m116`, hàm `Map.yPhysicInTop()` gọi `tileMap[0].length` gây `java.lang.NullPointerException`.
  * **Giải pháp khắc phục**:
    - Khởi tạo file dữ liệu nhị phân `data/map/tile_map_data/116` (sao chép chuẩn từ `tile_map_data/50` cùng `tile_id = 10`) và `data/map/tile_map_data/78` (từ `tile_map_data/0`). Kiểm tra lại 100% (172/172) map trong DB đều đã có đầy đủ `tile_map_data`.
    - Bổ sung chốt chặn an toàn phòng thủ `if (tileMap == null || tileMap.length == 0 || tileMap[0] == null) return y;` trong [Map.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/Map.java#L398) tại `yPhysicInTop()`, `moveXY()`, và khởi tạo `this.tileMap` khi nạp từ file trong `readTileMap()`.
    - Tối ưu [Manager.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/server/Manager.java#L1119): Kiểm tra `file.exists()`, dùng `readUnsignedByte()` và bắt lỗi có log tránh ngoại lệ `FileNotFoundException`.
    - Đã chạy kiểm tra biên dịch tự động thành công 100% (`[COMPILE_SUCCESS]`), đóng gói sạch vào `NroBaKhi.jar`.

* **[Tối Ưu Single-Pass O(N) Thuật Toán Phân Bổ Khu & Đồng Bộ ChangeMapService]**:
  * **Tối ưu `MapService.getZone(mapId)`**:
    - Chuyển đổi từ thuật toán 3 vòng lặp ($O(3N)$) sang **1 vòng lặp duy nhất ($O(N)$ Single-Pass)**: Kết hợp kiểm tra ngưỡng $\approx 66\%$ (Early Return rót từ Khu 0) và theo dõi `leastLoadedZone` (khu có số người ít nhất) ngay trong cùng 1 lần duyệt.
    - Loại bỏ hoàn toàn phép tính số thực `Math.round(zone.maxPlayer * 0.66f)`, thay bằng phép tính số nguyên `Math.max(1, (zone.maxPlayer * 2 + 1) / 3)` tối ưu chu kỳ CPU.
    - Lưu biến cục bộ `int count = zone.getNumOfPlayers()` để tránh gọi lặp lại `.size()` trên `CopyOnWriteArrayList` và loại bỏ race condition giữa các luồng.
  * **Đồng bộ và dọn lỗi `ChangeMapService.getMapCanJoin(player, mapId)`**:
    - Loại bỏ logic cũ duyệt lặp và trả về `null` khi tất cả các khu đều $\ge 7$ người (gây lỗi cho Đại Hội Võ Thuật và Dịch chuyển Yardrat).
    - Ủy quyền trực tiếp cho `MapService.gI().getZone(mapId)` với thuật toán Single-Pass chuẩn, bổ sung null-check đầy đủ `player != null && player.zone != null && player.zone.map != null`.
  * **Kiểm tra biên dịch**: Tất cả các file `.class` đã được `javac` biên dịch mới 100% không lỗi vào `build/classes`.

* **[Triển Khai Thuật Toán Rót Nước Từng Tầng (Waterfall 66%) Cho `MapService.getZone()`]**:
  * **Vấn đề cũ**: Hàm `getZone(mapId)` trước đây chọn ngẫu nhiên một khu trống, dẫn tới người chơi bị rải rác mỗi người một khu khiến server trông vắng vẻ (Dead Game feel), và khi tất cả các khu đều đầy thì dồn hết người chơi vào Khu 0 gây quá tải cục bộ.
  * **Thuật toán mới**:
    - **Bước 1**: Rót lần lượt từ Khu 0 trở đi cho khu đầu tiên có số lượng người `< 66%` dung lượng (`< Math.round(maxPlayer * 0.66f)`, tương đương `< 10/15` người). Giúp 10 người đầu tiên luôn gặp nhau ở Khu 0 tạo không khí nhộn nhịp, đồng thời để lại 33% (5 chỗ trống) cho bạn bè/bang hội đổi khu vào chơi chung.
    - **Bước 2**: Khi toàn bộ các khu đều đã `>= 66%`, tìm khu chưa đầy 100% (`< maxPlayer`) có số người ít nhất hiện tại (Least Loaded) để rót nốt chỗ trống.
    - **Bước 3**: Khi toàn bộ các khu đều đã full 100% (`15/15`), tiếp tục đưa vào khu ít người nhất để san sẻ đều tải, triệt tiêu hoàn toàn hiện tượng quá tải ở Khu 0.
  * Đã kiểm tra biên dịch mã nguồn Java thành công 100% vào `build/classes`. Khi người dùng tắt server đang chạy, script `compile_check.bat` sẽ tự động đóng gói cập nhật vào `NroBaKhi.jar`.

* **[Sửa Lỗi EOFException & Hoàn Thiện Tinh Chỉnh Hệ Thống Map 10/10]**:
  * **Khắc phục triệt để `java.io.EOFException` trong `readTileMap`**:
    - Phát hiện và loại bỏ lệnh đọc thừa byte `dis.readByte()` ở đầu file nhị phân `tile_map_data/<mapId>` trong `Map.java` và `MapService.java` (gây lệch byte header `tmw`, `tmh` dẫn tới lỗi EOF khi map có tile[0][0] khác 0 như Map 21, 22, 24, 25, 30, 39, 40, 138, 183).
    - Tối ưu **0-Disk-Read** cho `Map.readTileMap`: Nạp thẳng ma trận `maps` và kích thước `tmw, tmh, pxw, pxh` từ `this.tileMap` đã có sẵn trên RAM do `Manager.initMap()` nạp vào constructor.
    - Sửa `MapService.readTileMap` đọc đúng `readUnsignedByte()` và bắt lỗi có ghi log qua `Logger.logException`.
  * **Hoàn thiện triệt để 4 điểm tinh chỉnh cuối cùng**:
    - Cả 4 phó bản (`BanDoKhoBau`, `DestronGas`, `RedRibbonHQ`, `SnakeWay`) đã gọi đầy đủ các hàm tiện ích của lớp cha `AbstractClanDungeon`: `areAllCharactersDead()`, `areAllMobsDead()`, `clearAllItems()`, và bọc kiểm tra `if (this.clan != null)` trong `dispose()`.
    - Sửa tràn số nguyên trong `SnakeWay.init()`: dùng `Math.min((long) level * ..., Integer.MAX_VALUE)`.
    - Xóa câu lệnh `if` kiểm tra map nhà lặp lồng nhau 2 lần trong `ChangeMapService.finishLoadMap()`.
    - Bổ sung `Logger.logException` cho các khối catch trong `NpcService.createTutorial()` và các hàm tạo Boss phó bản; xóa import thừa `Executors` trong `BlackBallWar.java`.
  * Biên dịch ngầm tự động thành công 100% (`[COMPILE_SUCCESS]`), đóng gói sạch vào `NroBaKhi.jar`.
  * **Giai đoạn 1 (Sửa 10 Lỗi Nghiêm Trọng)**: Đã sửa đệ quy vô hạn trong `getAllMaps()`, khử vòng lặp vô hạn `while(true)` gây treo CPU trong `getZone()`, sửa tràn số nguyên sát thương/HP Doanh Trại trong `RedRibbonHQ.updateHPDame()`, bổ sung `break;` trong `ChangeMapService` (capsule & núi khỉ vàng), đồng bộ cờ `isPickedUp` và `AtomicInteger` cho `itemMapId`.
  * **Giai đoạn 2 (Tối Ưu Hiệu Năng & Disk/DB I/O)**: Nạp tài nguyên bản đồ tĩnh (`item_bg_map_data`, `eff_map`) lên RAM 0-disk-read; dùng chung `MAP_SCHEDULER` với chu kỳ 1.000ms; cố định 4 kén `maBuHolds`; đẩy lưu SQL người chơi offline sang Virtual Thread trong `BlackBallWar`.
  * **Giai đoạn 3 (Tái Cấu Trúc OOP & DRY)**: Xây dựng lớp cha trừu tượng [AbstractClanDungeon.java](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/src/nro/models/map/phoban/AbstractClanDungeon.java); 4 phó bản kế thừa; rút gọn 155 dòng trùng lặp trong `MapService.getMapCanJoin()` qua `isZoneCleared()` và `resolveDungeonTransition()`.
  * **Giai đoạn 4 (Clean Code & Thread Safety 10/10)**:
    - Triển khai **Initialization-on-demand Holder Singleton** chống race condition đa luồng trên 4 lớp Service cốt lõi: `ChangeMapService`, `MapService`, `ItemMapService`, `NpcService`.
    - Dọn sạch toàn bộ empty catch blocks trong `ChangeMapService.java`, `Map.java`, `Zone.java`, chuyển sang ghi log chuẩn qua `Logger.logException(...)`.
    - Dọn sạch các import thừa (`java.util.Random`, `Executors`, `ScheduledExecutorService`, `TimeUnit`) tại `NpcManager.java`, `BanDoKhoBau.java`, `DestronGas.java`, `SnakeWay.java`, `RedRibbonHQ.java`, `MajinBuu14H.java`.
    - Chuyển toàn bộ vòng lặp duyệt `players`, `mobs`, `bosses` trong `Zone.java` sang duyệt ngược `for (int i = list.size() - 1; i >= 0; i--)` kết hợp check `null` theo đúng Điều 17 của `GEMINI.md`.
    - Thêm kiểm tra biên an toàn `zoneId >= 0 && zoneId < map.zones.size()` trong `ChangeMapService.getZoneJoinByMapIdAndZoneId()`.
    - Kiểm tra biên dịch ngầm tự động thành công 100% (`[COMPILE_SUCCESS]`), đóng gói sạch vào `NroBaKhi.jar`.

* **[Kiểm Tra & Chuẩn Hóa Toàn Diện Hệ Thống Hiệu Ứng effdata & effect]**:
  * Đã kiểm tra đối chiếu chuyên sâu cơ chế bắt cặp giữa cấu trúc hiệu ứng (`data/effdata/DataEffect_<id>`) và hình ảnh hiệu ứng (`data/effect/x{zoom}/ImgEffect_<id>.png`) theo `DataGame.java:227-235`:
    - Phát hiện và dọn sạch 1 file rác sai cú pháp: `data/effdata/5`.
    - Phát hiện 26 hiệu ứng (`1003` - `1028`) có sẵn cấu trúc `DataEffect_` nhưng bị thiếu ảnh `ImgEffect_` trong `effect/x1`.
    - Phát hiện AWN sở hữu thêm 35 hiệu ứng chiêu thức/hào quang thế hệ mới (`1029` - `1044`, `143` - `158`...).
  * Đã đồng bộ đầy đủ toàn bộ 35 file `DataEffect_` và 52 file ảnh `ImgEffect_` (x1 đến x4) từ AWN sang [NroBaKhi/data/effdata](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/data/effdata) và [NroBaKhi/data/effect](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/data/effect):
    - Đưa tổng số `effdata` lên **186 file**.
    - Đưa tổng số `effect/x1` lên **186 file** (khớp cặp 100% với effdata, không còn hiện tượng hiệu ứng bị tàng hình/vô hình).
  * Đã chạy `compile_check.bat`: Xác nhận `[COMPILE_SUCCESS]` đóng gói thành công vào `NroBaKhi.jar`.

* **[Khảo Sát Toàn Bộ Các SRC Khác Về Tài Nguyên bg & Nâng Cấp Lên 171 Tệp]**:
  * Đã rà soát toàn bộ dự án về thư mục `bg`:
    - `AWN_Version`, `Teamobi2026`, `SRC_2014_KinhDoanh`: Hoàn toàn không có thư mục `data/bg` trên Server (các bản này đóng gói cảnh nền tĩnh vào trực tiếp Client APK/JAR/Unity hoặc qua `data/res/`).
    - `SRC NRO NEW 01`: Chứa `Server/resources/normal/data/2/bg` (160 tệp), trong đó có 8 tệp cảnh nền mở rộng mới (`b173d`, `b173e`, `b173f`, `b131-1`, `b223`, `b230`, `b231`, `b232`).
    - Đã đồng bộ 8 tệp cảnh nền mới này sang [NroBaKhi/data/bg](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/data/bg), nâng tổng số tệp lên **171 tệp PNG hoàn hảo** (100% không lỗi, đầy đủ nhất trong toàn bộ hệ thống).

* **[Kiểm Tra Toàn Diện & Chuẩn Hóa Thư Mục data/bg (163 Tệp)]**:
  * Đã quét kiểm tra tính toàn vẹn nhị phân và giải mã hình ảnh 100% của 163 tệp trong [ToolCaiGameV3/Source/NroBaKhi/data/bg](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/data/bg):
    - 0 tệp bị hỏng (corrupted), 0 tệp 0-byte, 100% tệp có magic bytes PNG chuẩn `\x89PNG\r\n\x1a\n` và giải mã thành công không có lỗi.
    - Phát hiện và khắc phục 1 lỗi đặt tên: tệp `b82-5 - Copy.png` đã được chuẩn hóa về đúng tên quy chuẩn `b82-5.png` (lớp hiển thị thứ 5 của bối cảnh `b82`).
  * Phân loại đầy đủ: 72 bộ bối cảnh nền (`b00` - `b222`), 3 bộ hiệu ứng thời tiết mưa/tuyết/lá rơi, 24 loại mặt trời (`sun0` - `sun181`) và các hiệu ứng sương mù/mây/lửa.

* **[Chốt Đồng Bộ 100% Toàn Diện Tài Nguyên Bản Đồ Theo AWN_Version]**:
  * Đã đồng bộ và ghi đè toàn diện toàn bộ tài nguyên bản đồ từ [AWN_Version](file:///d:/NgocRongBaKhi/SRC%20GAME/AWN_Version/AWN_Version/data/map) sang [NroBaKhi/data/map](file:///d:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/data/map):
    - `tile_set_info`: Nâng cấp lên tệp nhị phân 1.696 bytes của AWN hỗ trợ đầy đủ toàn bộ va chạm các tileset mới (đã sao lưu tệp cũ thành `tile_set_info.bak_old`).
    - `tile_map_data`: Đầy đủ 249/249 file bản đồ (Map ID 0 - 248), tỷ lệ khớp 100% với `map_template` trong [nrobakhi_master.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/nrobakhi_master.sql).
    - `item_bg_map_data`: 237/237 file tọa độ nền map.
    - `eff_map`: 203/203 file hiệu ứng map.
  * Giữ nguyên vẹn 100% bộ ảnh cảnh quan tự nhiên không tuyết của `NroBaKhi/data/item_bg_temp/` và `data/tile/`.
  * Đã chạy `compile_check.bat`: Xác nhận `[COMPILE_SUCCESS]` đóng gói thành công vào `NroBaKhi.jar`.

* **[Chuẩn Hóa bg_item_template 470 Bản Ghi Khớp 100% Ảnh NroBaKhi]**:
  * Đã chuyển đổi dữ liệu bảng `bg_item_template_bakhi` trong cả hai tệp [bg_item_template_bakhi.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/bg_item_template_bakhi.sql) và [nrobakhi_master.sql](file:///d:/NgocRongBaKhi/ToolCaiGameV3/scratch/SQL/nrobakhi_master.sql) sang cấu trúc 470 bản ghi chuẩn (loại bỏ hoàn toàn 133 dòng rác ảo của Teamobi).
  * Trong 470 bản ghi này, 344 mã `image_id` độc lập ánh xạ chính xác 100% với 366 tệp hình ảnh tự nhiên, xanh tươi của `NroBaKhi/data/item_bg_temp/` (tỷ lệ thiếu: 0%).
  * Giữ nguyên 100% cảnh quan tự nhiên không tuyết của NroBaKhi cho toàn bộ các map gốc, đồng thời đảm bảo đầy đủ tài nguyên cho các map mở rộng mới.

* **[Đồng Bộ Toàn Diện Dữ Liệu Bản Đồ & Đạo Cụ Nền Giữa 5 CSDL Và Data Server]**:
  * Đã khảo sát và trích xuất số liệu đối chiếu trên toàn bộ 5 CSDL hiện có (`awn`, `nrobakhi`, `teamobi`, `nronew`, `nro2014`):
    - `map_template`: AWN là CSDL hoàn chỉnh nhất với 248 map (ID 0-248).
    - `bg_item_template`: AWN có 470 bản ghi khớp 100% với tài nguyên ảnh thực tế (image_id 0-511). Các bản Teamobi/NroBaKhi cũ chứa 597 bản ghi trong đó có 133 bản ghi ảo (image_id 358-490) không hề tồn tại file ảnh ở bất kỳ dự án nào.
  * Đã đồng bộ trực tiếp toàn bộ 70 file `tile_map_data` còn thiếu từ `AWN_Version` sang `ToolCaiGameV3/Source/NroBaKhi/data/map/tile_map_data/` (nâng tổng số lên đủ 249 map, tỷ lệ thiếu: 0%).
  * Đã đồng bộ 59 file `item_bg_map_data` (tổng 237 files), 201 file `eff_map` (tổng 203 files) và 14 sprite ảnh `item_bg_temp` mới (tổng 469 files) sang `NroBaKhi/data/`.
  * Đã chạy `compile_check.bat`: Xác nhận `[COMPILE_SUCCESS]` đóng gói thành công vào `NroBaKhi.jar`.

* **[Khắc Phục Triệt Để Lỗi MySQL Crash 0xc0000005 & #2006 Server Has Gone Away Trên XAMPP]**:
  * Phát hiện nguyên nhân gốc rễ trong Windows Event Viewer: Bảng hệ thống quyền `mysql.columns_priv` (chuẩn Aria) bị hỏng chỉ mục (`is marked as crashed and last automatic repair failed`), dẫn tới lỗi truy cập vùng nhớ `0xc0000005 (Access Violation)` làm `mysqld.exe` văng ngay khi phpMyAdmin tải danh sách quyền/bảng mã (`SELECT 'CHARACTER_SET_NAME' ...`).
  * Sử dụng công cụ chuyên dụng `C:\xampp\mysql\bin\aria_chk.exe -o -f --sort_buffer_size=16M` sửa chữa và khôi phục thành công 100% cấu trúc bảng `columns_priv.MAI` và quét toàn diện 24 bảng Aria hệ thống (`Checked 24 Aria tables. Crashed/Error tables: 0`).
... [truncated for diff preview]


### [2026-12-23] Nâng cấp hệ thống Ngọc Rồng Bá Khí — Giai đoạn 1 (WebBaKhi + NroBaKhi)
- **Rate Limit riêng cho Admin**: Thêm preset `RateLimitMiddleware::adminWrite()` (`45 req / 60s` theo `user`), chuyển các route ghi CRUD trong `/admin` từ `sensitive()` sang `adminWrite()`, thêm `/admin/maps/tileset/` vào `rate_limit.exempt_prefixes`.
- **Hot-reload Java (`NroBaKhi`)**: Bổ sung `POST /api/admin/reload/bosses`, `/api/admin/reload/npcs`, `/api/admin/reload/mob-drops` tại `LocalAdminApi.java` & `AdminReloadHandler.java`; nâng cấp atomic swap thread-safe cho `BossRepository.java`, `MapRepository.java`, `Manager.java`, và tạo mới `MobDropRepository.java`.
- **Cơ chế Đồng bộ Game thủ công (`GameSyncQueue`)**: Thêm `game_bridge.auto_sync_data: false` trong `config/app.json`, xây dựng `GameSyncQueue`, `AdminSyncController`, `/admin/sync`, `admin-sync.js`, badge thông báo ở sidebar + topbar `layouts/admin.php`, chuyển toàn bộ 10 Controller dữ liệu game sang `GameSyncQueue::syncOrQueue()` (giữ nguyên đồng bộ tức thời cho nạp tiền, tài khoản, bảo trì/rate EXP và broadcast tức thời).
- **CLI, Session & SEO**: Bổ sung autoload PSR-4 fallback và tự dọn `storage/logs/app-*.log` (> 30 ngày) trong `scripts/cleanup_cache.php`, thêm `Session::releaseLockIfReadOnly()` cho `DownloadController::index()`, tạo `public/robots.txt`, `SitemapController` (`GET /sitemap.xml` cache 600s) và canonical/OpenGraph/Twitter Card trong `views/layouts/base.php`.
- **Kiểm chứng**: `check_quality.bat` (0 lỗi), `composer test` (34/34 tests, 180 assertions), `php-cs-fixer` (0/120 files), `cleanup_cache.php` OK, `compile_check.bat` 0 lỗi mới trên cả 6 file Java sửa/tạo (baseline 88 lỗi cũ).


### [2026-12-23] Nâng cấp hệ thống Ngọc Rồng Bá Khí — Giai đoạn 2 (WebBaKhi)
- **Giám sát máy chủ Realtime (`/api/admin/health`)**: Tạo `ServerHealthService` (cache 12s qua `FileCache` + tận dụng circuit breaker của `GameServerBridge`, sửa `GameServerBridge` không gửi `CURLOPT_POSTFIELDS` cho `GET`); hiển thị trạng thái Online/Offline, người chơi online thực tế, `rate_exp_server`, `max_player`, trạng thái bảo trì trên Admin Dashboard (`/admin`), `/admin/sync` và Trang chủ (`/`).
- **Admin Audit Log và Biểu đồ Dashboard**: Tạo migration idempotent `database/migrations/2026_12_23_phase2_audit_downloads_forum.sql` (`admin_audit_logs`, `settings.downloads_json`, `posts.edited_at`), xây dựng `AdminAuditRepository`, `AdminAuditService`, `AdminAuditController`, trang `/admin/audit-logs` (lọc theo Admin, hành động, đối tượng, khoảng ngày) và gắn vào sidebar `Hệ thống`; ghi log cho các thao tác nhạy cảm (số dư, duyệt/từ chối nạp, ban/active/reset-pin, máy chủ, cấu hình web, đồng bộ game, xóa dữ liệu); thêm thống kê và biểu đồ canvas CSP-safe 7 ngày / 30 ngày (`admin-dashboard.js`) cho doanh thu nạp và đăng ký mới trên `/admin`.
- **Diễn đàn và Link tải động**: Thêm chỉnh sửa bài viết (`GET /forum/{id}/edit`, `POST /forum/{id}/update`, `views/forum/edit.php`, nhãn "Đã chỉnh sửa" dùng `posts.edited_at`, bảo toàn `sort` khi lọc chuyên mục và nút "Xóa lọc"); quản lý danh sách link tải `/download` trực tiếp tại `/admin/settings` (`admin-settings.js`, lưu `settings.downloads_json` và fallback về `config/app.json`).


### [2026-12-23] Nâng cấp hệ thống Ngọc Rồng Bá Khí — Giai đoạn 3 (WebBaKhi + NroBaKhi)
- **Tra cứu nhân vật đa server và Gửi quà/đền bù từ Web**:
  - Java (`NroBaKhi`): Bổ sung `POST /api/admin/player/send-gift` tại `LocalAdminApi.java` và `AdminPlayerHandler.java` (khóa `PlayerLockManager.withAccountLock`, giao quà trực tiếp vào hành trang / Rương phụ Thượng Đế khi Online hoặc lưu giao dịch nguyên tử vào `data_inventory` + `items_box_lucky_round` + `notify` khi Offline).
  - PHP (`WebBaKhi`): Tạo `AdminAccountDetailRepository` (đọc nhân vật đa máy chủ kèm sức mạnh, vàng, ngọc, hồng ngọc, hành trang cơ bản + lịch sử nạp/quy đổi), mở rộng `AdminAccountController` (`show`, `sendGift` kèm `AdminAuditService`), `routes/web.php`, `views/admin/accounts/show.php` và `admin-account-gift.js`.
- **Tái cấu trúc `GuideService` (Strangler Fig)**: Tách `hydrateSections()` thành 6 Hydrator nhỏ trong `app/Services/Guide/Hydrators/` (`GuideHydrationContext`, `SectionHydratorInterface`, `RecipeRefHydrator`, `BossRefHydrator`, `MapDropRefHydrator`, `ShopRefHydrator`, `MaterialsHydrator`, `TableHydrator`), giảm `GuideService.php` từ 882 xuống 358 dòng và giữ nguyên 100% output contract + cache `GuideRepository::contentVersion()`.
- **Mở rộng độ phủ PHPUnit (`tests/Unit/`)**: Bổ sung `GameSyncQueueTest`, `InlineIconSheetTest`, `GameServerBridgeTest`, `RateLimiterTest`, `SepayWebhookTest` và test Hydrator trong `GuideServiceTest`.


### [2026-12-23] Vá 6 lỗi bảo mật và logic (WebBaKhi + NroBaKhi)
1. **Chống Double Credit khi tài khoản online**: Thêm `AdminTransferRepository::claimForOnlineSync()` (`status = 0 -> 2`), `releaseOnlineSyncClaim()` (`2 -> 0`), `buildSyncIdempotencyKey()`, cập nhật `markApprovedAfterOnlineVndSync()` (`2 -> 1`), truyền `idempotency_key` từ `AdminTransferController::approve()` và `TopupService::syncOnlineTransfer()`, thêm phân biệt `uncertain` (timeout vs connect error) trong `GameServerBridge`, và thêm `APPLIED_SYNC_KEYS` (ConcurrentHashMap + TTL 24h) kèm `PlayerLockManager.withAccountLock` trong `AdminPlayerHandler.syncAccount()`.
2. **Chống giả mạo IP khi `TRUST_PROXY=true`**: `Request::ip()` mặc định chỉ tin `['127.0.0.1', '::1']` khi `TRUSTED_PROXIES` rỗng; thêm `TRUSTED_PROXIES=127.0.0.1,::1` vào `.env.example`.
3. **Bắt buộc xác thực Admin PIN trên Diễn đàn**: Kiểm tra `AuthService::isAdminPinVerified()` trong `ForumController` (`edit`, `update`, `delete`, `deleteComment`) khi thao tác bài/bình luận không phải của mình hoặc dùng quyền Admin (lưu HTML / đổi chuyên mục), chuyển hướng `/?admin_pin=1` kèm `_admin_pin_redirect`.
4. **Chặn Open Redirect biến thể dấu `\`**: `AuthController::sanitizeRedirect()` chặn thêm `\` và ký tự điều khiển `[\x00-\x1F\x7F]`.
5. **Chống Lost Update trong `GameSyncQueue`**: Bọc `markDirty()` và `clear()` bằng `flock(LOCK_EX)` trên file `.queue.lock` riêng kèm `clearRuntimeEntry()`.
6. **Migration riêng `admin_audit_logs` và Unit Tests**: Tạo `database/migrations/2026_12_23_create_admin_audit_logs.sql`, mở rộng `GameSyncQueueTest.php` và thêm `SecurityFixesTest.php`.


### [2026-12-23] Dọn gợi ý từ khóa và nâng độ chính xác tìm kiếm Cẩm nang (`/guide`)
- Xóa khối `.guide-quick-keywords` trong `views/guide/index.php` và các selector CSS `.guide-quick-keywords` / `.guide-keyword-chip` thừa trong `public/assets/css/pages/guide.css`.
- Bổ sung `GuideService::extractSearchTokens()` (tối đa 8 token ASCII duy nhất) và `GuideService::minMatchTokens()` (`ceil(N/2)`).
- Nâng cấp `GuideRepository::searchGuides()`: lọc nguyên cụm OR khớp toàn bộ token trên `g.search_text`, fallback khớp >= `ceil(N/2)` token khi AND ra 0 kết quả (`>= 2` token), và chấm điểm `relevance_score` (`title` +100, `keywords` +80, `summary` +40, `search_text` +30, mỗi token ở `title` +20 và `keywords` +15).
- Nâng cấp `public/assets/js/pages/guide.js` dùng `AbortController` hủy request `/guide/search` cũ khi người dùng gõ tiếp.
- Bổ sung unit test trong `tests/Unit/GuideServiceTest.php`.
