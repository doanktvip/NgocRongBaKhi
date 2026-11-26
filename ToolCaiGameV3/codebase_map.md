# CODEBASE_MAP.md — Bản Đồ Mã Nguồn & Chỉ Mục Dòng (NgocRongBaKhi)

Tài liệu này là **Chỉ mục định vị nhanh (Zero-Search Codebase Index)** cho toàn bộ **554 tệp Java** (`ToolCaiGameV3/Source/NroBaKhi/src/nro/`) và **33 tệp PHP** (`ToolCaiGameV3/Source/WebTeamobi`).

**Quy tắc dành cho AI Agent:**
* Khi người dùng mô tả bằng ngôn ngữ trong game (Ví dụ: "sửa rơi đồ", "fix đệ tử"), hãy tra cứu ngay **Mục 0 (Ma Trận Tính Năng Game)** bên dưới để biết đích danh tệp.
* Trước khi đọc một tệp lớn, hãy tra cứu **Mục 2 (Line-Range Index)** để chỉ đọc đúng khoảng dòng (`StartLine` .. `EndLine`) cần sửa, tuyệt đối không đọc cả file hàng ngàn dòng gây tốn token.

---

## 0. Ma Trận Tra Cứu Nhanh Theo Tính Năng Game (Feature-to-File Matrix)

| Ngôn Ngữ Game Thường Dùng | Tệp Chịu Trách Nhiệm Chính | Hàm / Vị Trí Cụ Thể |
| :--- | :--- | :--- |
| **Nhặt đồ, rơi đồ, rớt vật phẩm trên Map** | `nro.models.map.ItemMap.java`<br>`nro.network.packet.ItemMapPacket.java`<br>`nro.services.DropItemService.java`<br>`nro.services.InventoryService.java`<br>`nro.services.Service.java` | `ItemMapPacket.dropItemMap()`<br>`DropItemService.dropItem()`<br>`Service.dropItemMap()`<br>`InventoryService.addItemBag()`<br>`ItemMap.isPicked()` |
| **Đập đồ, nâng cấp sao pha lê, chuyển hóa, ép đồ** | `nro.systems.combine.CombineService.java`<br>`nro.systems.combine.CombineSystem.java` | `CombineService.combine()` (`L34–L200`)<br>`CombineService.showInfoCombine()` |
| **Đệ tử (Pet), gọi đệ, đệ ăn đậu, mở kỹ năng đệ** | `nro.models.player.Pet.java`<br>`nro.services.PetService.java`<br>`nro.services.func.useitem.SkillAndPetHandler.java` | `PetService.changeStatus()`<br>`SkillAndPetHandler.openPetSkill()`<br>`Pet.followMaster()` |
| **Sử dụng vật phẩm, mở hộp quà, bùa, capsule** | `nro.services.func.UseItem.java`<br>`nro.services.func.useitem.*` | `GiftBoxHandler.java` (hộp quà, rương)<br>`ConsumableHandler.java` (đậu, bùa)<br>`MiniPetHandler.java` (pet theo sau) |
| **Boss xuất hiện, chiêu thức boss, tỉ lệ rơi đồ boss** | `nro.models.boss.Boss_Manager.BossManager.java`<br>`nro.models.boss.Boss.java`<br>`nro.services.RewardService.java` | `BossManager.update()`<br>`Boss.afk()` / `Boss.attack()`<br>`RewardService.initChiSoItem()` |
| **Giao dịch người chơi (Trade), Ký gửi (Siêu thị)** | `nro.services.func.Trade.java`<br>`nro.services.ShopService.java`<br>`nro.models.shop.ky_gui.ConsignShopService.java` | `Trade.openTabTrade()`<br>`ShopService.buyItemShop()`<br>`ConsignShopService.consignItem()` |
| **Nhiệm vụ chính tuyến, Bò Mộng, Bang hội** | `nro.services.TaskService.java`<br>`nro.models.task.TaskOrder.java` | `TaskService.doneTask()` (`L618`)<br>`TaskService.checkDoneTaskKillBoss()` (`L394`) |
| **Kỹ năng (Skill), hồi chiêu, đánh quái, đánh người** | `nro.services.SkillService.java`<br>`nro.models.skill.Skill.java` | `SkillService.useSkill()` (`L48`)<br>`SkillService.playerAttackPlayer()` (`L961`) |
| **Lệnh Chat Admin / GM** | `nro.server.Command.java` | `initAdminCommands()` (`L56`)<br>`initParameterizedCommands()` (`L71`) |
| **Nạp tiền Web, Duyệt đơn, Tạo Giftcode, Hot-Reload** | `WebTeamobi/admin/` (`giftcode.php`, `vang.php`)<br>`nro.database.ShopDAO.java` | `ShopDAO.pollReloadRequests()`<br>`ajax_create_giftcode.php` |

---

## 1. Bản Đồ 10 Phân Tầng Kiến Trúc Chuẩn (554 Tệp Java Trong `src/nro/`)

### 1.1. Tầng Lõi Server & Quản Lý Vòng Đời (`nro.server`, `nro.server.managers` — 20 files)
* **`nro.server` (11 files)** — Khởi động, điều phối luồng, quản lý client và bảo trì:
  * `ServerManager.java` (324 dòng): Hàm `main()` (`L86`), khởi chạy luồng dịch vụ/Boss (`run()` `L106`), cập nhật BXH (`startTopUpdater()` `L157`), mở Socket (`activeServerSocket()` `L203`), đóng server bảo trì (`close()` `L268`).
  * `Manager.java` (1.173 dòng): Bộ nhớ tĩnh toàn cục (`MAPS`, `ITEM_TEMPLATES`, `MOB_TEMPLATES`, `NPCS`, `CLANS`, `SHOPS`). Nạp toàn bộ dữ liệu MySQL (`loadDatabase()` `L288`), đọc cấu hình `Config.properties` (`loadProperties()` `L1032`).
  * `Controller.java` (952 dòng): Bộ điều phối 58 mã lệnh mạng (`onMessage()` `L76`, `createChar()` `L867`, `sendInfo()` `L916`).
  * `Client.java` (209 dòng): Quản lý người chơi online (`players_id`, `players_userId`, `players_name`), kick session (`kickSession()` `L131`).
  * `Command.java` (317 dòng): Xử lý lệnh Chat Admin/GM (`chat()` `L246`).
  * `MenuController.java`, `Maintenance.java`, `AutoMaintenance.java`, `ServerNotify.java`, `ServerLog.java`, `AutoUpdate_NhanQuaFree.java`.
* **`nro.server.managers` (9 files)**: Quản lý BXH và sự kiện (`GiftCodeManager`, `PVPManager`, `SuperRankManager`, `TopBanDoKhoBau`, `TopConDuongRanDoc`, `TopKhiGasHuyDiet`, `ShenronEventManager`...).

### 1.2. Tầng Mạng & Giao Thức TCP Socket (`nro.network`, `nro.network.packet` — 13 files)
* `Network.java`, `Session.java`, `MySession.java`: Quản lý Socket và phiên làm việc ảo (Virtual Threads).
* `Collector.java`, `Sender.java`: Luồng đọc/ghi gói tin qua `LinkedBlockingDeque`.
* `Message.java`, `MessageSendCollect.java`: Mã hóa/giải mã XOR nhị phân.
* `packet/ItemMapPacket.java`: Gói tin vật phẩm trên bản đồ (cmd 68: rớt đồ, cmd -19: nhặt đồ, cmd -21: biến mất).

### 1.3. Tầng Cơ Sở Dữ Liệu & Gói Tin Dữ Liệu Nền (`nro.database`, `nro.data` — 14 files)
* **`nro.database` (9 files)** — Truy cập dữ liệu (DAO / Data Access Layer):
  * `AccountDAO.java`: Quản lý tài khoản (`updatePassword`, `updateLastTimeLogout`, `subVnd`, `buyMembership`, `banAccount`).
  * `ClanDAO.java`: Quản lý bang hội (`insertClan`, `updateClan`, `deleteClan`, `updateLastTimeOpenDoanhTrai`, `updateThanhTichBDKB`, `removeMemberFromClan`).
  * `MrBlue.java` (1.207 dòng): Xác thực đăng nhập (`login()`), giải mã các cột JSON nhân vật (`loadPlayer()`).
  * `PlayerDAO.java` (1.103 dòng): Tạo nhân vật mới (`createNewPlayer()`), đóng gói JSON lưu xuống MySQL (`updatePlayer()`), kiểm tra tên (`isNameExist`), đổi tên (`changeName`), cập nhật máy đấm.
  * `ShopDAO.java`, `SuperRankDAO.java`, `HistoryTransactionDAO.java`, `EventDAO.java`, `TraningDAO.java`.
* **`nro.data` (5 files)**: Kết nối HikariCP (`LocalManager.java`) và gửi gói tin dữ liệu nền (`DataGame.java`, `ItemData.java`, `LocalResultSet.java`, `ResultSetImpl.java`).

### 1.4. Tầng Giao Diện Toàn Cục (`nro.interfaces` — 11 files)
* `INetwork.java`, `ISession.java`, `IMessage.java`, `IMessageHandler.java`, `IKeySessionHandler.java`, `IBoss.java`, `IEventBoss.java`, `IPVP.java`, `IServerClose.java`, `ISessionAcceptHandler.java`, `IMessageSendCollect.java`.

### 1.5. Tầng Dịch Vụ Nghiệp Vụ Game (`nro.services` — 61 files)
* **`nro.services` (33 files)**:
  * `Service.java` (2.372 dòng): Điều phối trung tâm các gói tin người chơi, ủy quyền các phân hệ chuyên trách.
  * `ShopService.java` (1.299 dòng): Quản lý nghiệp vụ mua bán vật phẩm tại NPC Shop, kiểm tra vàng ngọc và trừ tiền.
  * `ConsignShopService.java` (528 dòng): Quản lý nghiệp vụ ký gửi vật phẩm, mua hàng ký gửi và nhận tiền từ chợ.
  * `RankService.java`: Quản lý hiển thị các loại Bảng Xếp Hạng (Sức mạnh, Hành tinh, BDKB, Khí Gas, CDRD), triệt tiêu code trùng lặp.
  * `ChatService.java`: Quản lý chat thế giới, chat riêng tư, lọc spam và kiểm duyệt nội dung.
  * `FlagService.java`: Quản lý đổi cờ PK, UI cờ và đồng bộ cờ giữa người chơi và đệ tử.
  * `EffectService.java`: Quản lý gửi gói tin hiệu ứng (-128), Pet theo sau (31), Chibi và Cải trang.
  * `PlayerAppearanceService.java`: Quản lý tính toán ngoại hình nhân vật (Avatar, Đầu, Thân, Chân, Cờ, Thú cưỡi, Aura).
  * `BadgesService.java` & `BadgesTaskService.java`: Quản lý bật/tắt danh hiệu và kiểm tra tiến độ nhiệm vụ danh hiệu.
  * `RewardService.java` (1.881 dòng): Khởi tạo chỉ số gốc cho trang bị rơi ra, vòng quay thượng đế, kích hoạt SKH.
  * `TaskService.java` (1.654 dòng): Kiểm tra tiến độ và trao thưởng Nhiệm vụ chính tuyến, Bò Mộng, Bang hội.
  * `SkillService.java` (1.330 dòng): Xử lý kỹ năng tấn công, trị thương, tự nổ, dịch chuyển, đẻ trứng.
  * `InventoryService.java` (1.212 dòng): Quản lý Túi, Rương, Thân và Đệ tử.
  * `ItemService.java`, `ClanService.java`, `DropItemService.java`, `EffectSkillService.java`, `PetService.java`, `PlayerService.java`...
* **`nro.services.func` (7 files) & `nro.services.func.useitem` (5 files)**:
  * `UseItem.java` kèm 5 Handler: `GiftBoxHandler`, `ConsumableHandler`, `SkillAndPetHandler`, `TeleportAndRadarHandler`, `MiniPetHandler`.
  * `Trade.java` (giao dịch nguyên tử 2 chiều, chống bug Dup và chống deadlock), `Input.java`, `LuckyRound.java`, `TransactionService.java`, `BuyBackService.java`, `MiniGame.java`.
* **`nro.services.map` (6 files)**: `ChangeMapService.java`, `MapService.java`, `ItemMapService.java`, `EffectMapService.java`, `NpcManager.java`, `NpcService.java`.
* **`nro.services.shenron` (5 files)**: Rồng Thần Trái Đất, Namek, Rồng Xương, Rồng Event.
* **`nro.services.dungeon` (3 files)** & **`nro.services.daily_giftcode` (2 files)**.

### 1.6. Tầng Hệ Thống Tính Năng Phụ Trợ (`nro.systems` — 59 files)
* **`nro.systems.combine` (32 files)**: 30 class chuyên biệt đập đồ, pha lê hóa, tẩy sách, kích hoạt tại Bà Hạt Mít & Whis.
* **`nro.systems.matches` (22 files)**: Đại hội võ thuật 23, giải đấu sinh tử, võ đài hạt mít, PvP, trả thù.
* **`nro.systems.minigame` (5 files)**: Con số may mắn, Chọn ai đây (Vàng / Ngọc).

### 1.7. Tầng Hằng Số & Tiện Ích Dùng Chung (`nro.consts`, `nro.utils` — 29 files)
* **`nro.consts` (21 files)**: `ConstPlayer`, `ConstItem`, `ConstTask`, `ConstMap`, `ConstNpc`, `ConstMob`, `Cmd_message`...
* **`nro.utils` (8 files)**: `Util`, `TimeUtil`, `StringUtil`, `SystemMetrics`, `Logger`, `FileIO`, `Functions`, `FileRunner`.

### 1.8. Tầng Thực Thể Game Thuần Túy (`nro.models` — 344 files)
* **`nro.models.player` (28 files), `player.badges` (3 files), `player.system` (3 files)**: `Player`, `PlayerCombatHandler`, `NPoint`, `Pet`, `Inventory`, `DropItem`, `EffectSkin`, `SetClothes`...
* **`nro.models.boss` (153 files) & `boss.con_duong_ran_doc` (3 files)**: Vòng đời Boss, AI chiêu thức, BossesData, BossID.
* **`nro.models.npc` (8 files) & `npc.list` (59 files)**: `Npc`, `NpcFactory` và 59 NPC cụ thể.
* **`nro.models.mob` (5 files) & `mob.bigboss` (9 files)**: Quái thường và Quái BigBoss.
* **`nro.models.map` (13 files)**: `Map`, `Zone`, phó bản clan (`AbstractClanDungeon`), bản đồ giới hạn giờ.
* **`nro.models.bot` (7 files)**: Hệ thống Bot giả lập người chơi.
* **`nro.models.shop` (11 files) & `shop.ky_gui` (2 files)**: Thực thể Cửa hàng NPC (`Shop`, `ItemShop`, `TabShop`) và Thực thể Chợ ký gửi (`ConsignItem`, `ConsignShopManager`).
* **`nro.models.event` (5 files), `event.list` (8 files), `event.interfaces` (1 file)**.
* **`nro.models.clan` (3 files), `item` (2 files), `skill` (4 files - bao gồm `SkillUtil`), `task` (9 files), `intrinsic` (2 files), `radar` (3 files)**.

---

## 2. Chỉ Mục Dòng (Line-Range Index) Cho 10 Tệp Lớn Nhất

Khi cần đọc hoặc sửa các tệp dưới đây, hãy dùng công cụ `view_file` với đúng `StartLine` và `EndLine` tương ứng:

### 2.1. `nro/services/Service.java` (2.372 dòng)
* **`L72–L225`**: Hiển thị con số may mắn, các hàm ủy quyền sang `EffectService` (`sendPetFollow`, `sendBadgesPlayer`, `sendChibi`).
* **`L228–L280`**: Các hàm ủy quyền BXH sang `RankService` (`showListTop`, `showListTopTraiDat`, `showListTopNamek`, `showListTopXayda`...).
* **`L290–L480`**: Gửi gói tin Quảng bá (Broadcast) toàn server hoặc trong phạm vi `Zone` (`sendMessAllPlayer`, `sendMessAllPlayerInMap`, `sendMessAnotherNotMeInMap`, `Send_Info_NV`, `clearMap`).
* **`L485–L750`**: Chat khu vực (`chat`), ủy quyền chat riêng sang `ChatService`, dịch chuyển tàu (`Transport`), gửi chỉ số (`point`), gửi toàn bộ thông tin nhân vật (`player`).
* **`L755–L1100`**: Cộng sức mạnh & tiềm năng (`addSMTN`), tính cấp độ (`getCurrLevel`), hồi sinh/chết (`hsChar`, `charDie`), đánh quái (`attackMob`).
* **`L1105–L1350`**: Gửi ngoại hình Cải trang (`Send_Caitrang`), Cờ đeo lưng (`sendFlagBag`), các loại Thông báo màn hình (`sendThongBaoOK`, `sendThongBaoAllPlayer`, `sendBigMessage`, `sendThongBao`), gửi tiền tệ (`sendMoney`).
* **`L1355–L1500`**: Ủy quyền Cờ PK sang `FlagService` (`openFlagUI`, `changeFlag`, `chooseFlag`), đánh người chơi (`attackPlayer`), hồi chiêu kỹ năng (`releaseCooldownSkill`, `sendTimeSkill`), rơi vật phẩm ra bản đồ (`dropItemMap`).
* **`L1505–L1800`**: Thông tin Đệ tử (`showInfoPet`), tốc độ & tọa độ (`sendSpeedPlayer`, `setPos`), menu tương tác người chơi (`getPlayerMenu`), đổi mật khẩu (`changePassword`).
* **`L1805–L2150`**: Thiết lập Client (`setClientType`), Vệ tinh (`dropSatellite`), Mã bảo vệ (`mabaove`), ủy quyền Hiệu ứng sang `EffectService` (`sendEffPlayer`, `sendEffCaiTrang`), PvP (`sendPVP`).
* **`L2155–L2372`**: Gọi phân thân (`callNhanBan`), BigBoss (`sendBigBoss`), Ma Bư (`sendMabuHold`, `sendMabuEat`), cập nhật điểm Máy Đấm (`updatePlayerTotalDamage`, `updatePlayerPointMayDam`), đồng bộ Bot (`sendInfoCharMoiToMe`).

### 2.2. `nro/models/player/NPoint.java` (2.162 dòng)
* **`L213–L580`**: Hàm trung tâm `calPoint()` (`L213`) và `setPointWhenWearClothes()` (`L228`) — Duyệt qua toàn bộ trang bị nhân vật & đệ tử để kích hoạt Set trang bị, Bông tai, Cải trang, Chân mệnh.
* **`L583–L765`**: Hàm `addOption(ItemOption io)` (`L583`) — `switch (io.optionTemplate.id)` cộng từng loại chỉ số Option vào nhân vật.
* **`L766–L1355`**: Tính tốc độ (`setSpeed` `L766`), chỉ số cơ bản (`setBasePoint` `L819`), hồi HP/MP (`setHpHoi` `L850`, `setMpHoi` `L871`), máu tối đa (`setHpMax` `L892`), KI tối đa (`setMpMax` `L1041`), sức đánh (`setDame` `L1171`), giáp (`setDef` `L1330`), chí mạng (`setCrit` `L1339`).
* **`L1356–L1810`**: Reset chỉ số trước khi tính lại (`resetPoint` `L1356`), cộng/trừ HP/MP, tính sát thương gây ra thực tế (`getDameAttack` `L1464`), tính tiềm năng nhận được khi đánh quái (`calSucManhTiemNang` `L1690`), trừ sát thương qua giáp (`subDameInjureWithDeff` `L1801`).
* **`L1811–L2162`**: Giới hạn sức mạnh theo cấp mở giới hạn (`getPowerLimit` `L1815`, `getHpMpLimit` `L1869`, `getDameLimit` `L1896`), cộng điểm tiềm năng (`increasePoint` `L1986`), vòng lặp hồi phục tự nhiên (`update` `L2102`).

### 2.3. `nro/models/player/Player.java` (1.419 dòng)
* **`L1–L390`**: Khai báo toàn bộ thuộc tính của `Player` và hàm khởi tạo `Player()` (`L356`).
* **`L394–L620`**: Kiểm tra chết (`isDie` `L394`), vòng lặp `run()` (`L420`), hàm cập nhật mỗi giây `update()` (`L433`).
* **`L638–L674`**: Tham chiếu tĩnh sang `PlayerAppearanceService` và các hàm tỉ lệ cược minigame.
* **`L675–L726`**: Các getter ngoại hình ủy quyền sang `PlayerAppearanceService` (`getHat`, `getAura`, `getEffFront`, `getHead`, `getBody`, `getLeg`, `getFlagBag`, `getMount`).
* **`L728–L730`**: Ủy quyền nhận sát thương sang `PlayerCombatHandler.injured()`.
* **`L738–L830`**: Xử lý tự phát nổ (`setBom`), xử lý khi chết (`setDie`).
* **`L835–L1419`**: Triệu hồi MiniPet (`sendNewPet`), giải phóng bộ nhớ khi thoát (`dispose`).

### 2.4. `nro/services/RewardService.java` (1.881 dòng)
* **`L37–L214`**: Danh sách vật phẩm Vòng quay thượng đế (`getListItemLuckyRound` `L37`), thưởng Lân con (`rewardLancon` `L184`).
* **`L215–L1013`**: Khởi tạo chỉ số ngẫu nhiên cho vật phẩm (`initChiSoItem` `L219`).
* **`L1014–L1669`**: Khởi tạo chỉ số gốc cho quần áo, găng, giày, рада theo cấp (`initBaseOptionClothes` `L1014`).
* **`L1670–L1881`**: Khởi tạo Option Set Kích Hoạt (`initActivationOption` `L1670`), thưởng Capsule Tết (`rewardCapsuleTet` `L1679`), random đồ cấp (`randItemDoCap` `L1857`).

### 2.5. `nro/services/TaskService.java` (1.654 dòng)
* **`L55–L156`**: Lấy nhiệm vụ và gửi gói tin cập nhật nhiệm vụ xuống Client (`sendTaskMain` `L72`, `sendNextTaskMain` `L105`, `sendUpdateCountSubTask` `L125`).
* **`L157–L617`**: Các hàm kiểm tra hoàn thành nhiệm vụ theo hành động: nói chuyện NPC (`checkDoneTaskTalkNpc` `L157`), vào bang (`L255`), đạt mốc sức mạnh (`L267`), đi tới bản đồ (`L312`), nhặt đồ (`L344`), giết Boss (`checkDoneTaskKillBoss` `L394`), giết Quái (`checkDoneTaskKillMob` `L478`).
* **`L618–L1135`**: Hàm trung tâm `doneTask(Player, int idTaskCustom)` (`L618`) và trao thưởng nhiệm vụ (`rewardDoneTask` `L1089`).
* **`L1250–L1654`**: Nhiệm vụ hàng ngày Bò Mộng (`changeSideTask` `L1257`, `paySideTask` `L1279`) và Nhiệm vụ Bang hội (`changeClanTask` `L1483`, `payClanTask` `L1504`).

### 2.6. `nro/services/SkillService.java` (1.330 dòng)
* **`L48–L359`**: Điều phối dùng kỹ năng (`useSkill` `L48`), kỹ năng mới (`useNewSkillNotFocus` `L122`, `updateSkillSpecial` `L149`, `learSkillSpecial` `L340`).
* **`L360–L656`**: Kỹ năng tấn công mục tiêu (`useSkillAttack` `L360`). *(Lưu ý: `Skill.DA_DON_THO` tạo `new Thread` ở `L562`)*.
* **`L657–L902`**: Kỹ năng tự thân (`useSkillAlone` `L657` - Thái dương hạ san, Khiên năng lượng, Hóa khỉ, Tự sát, Đẻ trứng, Huýt sáo) và kỹ năng hỗ trợ (`useSkillBuffToPlayer` `L847` - Trị thương).
* **`L903–L1330`**: Phản sát thương (`L903`), hút HP/MP (`L941`), đánh người (`playerAttackPlayer` `L961`), đánh quái (`playerAttackMob` `L1020`), kiểm tra KI/Cooldown (`L1099..L1250`).

---

## 3. Bản Đồ Mã Nguồn Web & Admin (`ToolCaiGameV3/Source/WebTeamobi`)

### 3.1. Các Tệp Trang Chủ & Người Dùng (`WebTeamobi/`)
* `config.php` (18 dòng) & `connect.php` (5 dòng): Cấu hình MySQLi (`localhost`, `root`, `nrobakhi`) và đường dẫn Zalo/TestFlight.
* `dang-nhap.php` (120 dòng), `dang-ky.php` (140 dòng), `dangky.php` (77 dòng), `doimatkhau.php` (68 dòng): Xác thực tài khoản người chơi.
* `tai-khoan.php` (1.291 dòng): Trang quản lý tài khoản người chơi, nạp thẻ, lịch sử giao dịch, đổi mật khẩu.
* `bxh01.php` (332 dòng) & `bxh02.php` (327 dòng): Bảng xếp hạng Sức mạnh, Nhiệm vụ, Tổng nạp, Thỏi vàng (parse trực tiếp các cột JSON `data_point`, `data_task`, `items_bag`, `items_box` từ bảng `player`).
* `forum.php` (390 dòng), `forum_data.php` (257 dòng), `bai-viet.php` (164 dòng), `post_detail_logic.php` (137 dòng): Diễn đàn cộng đồng, đăng bài và bình luận.

### 3.2. Các Tệp Quản Trị Viên (`WebTeamobi/admin/`)
* `panel.php` (423 dòng): Bảng điều khiển trung tâm của Admin.
* `player.php` (842 dòng): Tìm kiếm, xem và chỉnh sửa trực tiếp chỉ số nhân vật (`data_point`), đệ tử (`pet`), hành trang (`items_body`, `items_bag`, `items_box`) trong bảng `player`.
* `account.php` (826 dòng): Quản lý danh sách tài khoản `account` (khóa/mở khóa, cộng VNĐ/Tổng nạp, thêm tài khoản).
* `vang.php` (573 dòng), `ngoc.php` (553 dòng), `itemshop.php` (158 dòng), `ajax_update_shop.php` (52 dòng): Quản lý vật phẩm bán trong Cửa hàng (`item_shop`, `item_shop_option`) và gửi tín hiệu `shop_reload_request` cho Java Server nạp lại.
* `giftcode.php` (473 dòng), `taocode.php` (460 dòng), `ajax_create_giftcode.php` (56 dòng): Tạo và quản lý Giftcode kèm tín hiệu `giftcode_reload_request`.
* `item.php` (518 dòng), `map.php` (533 dòng), `giaodich.php` (228 dòng): Tra cứu danh sách `item_template`, `map_template` và lịch sử `history_transaction`.
