# java_map.md — Bản Đồ Tự Động `NroBaKhi` (Auto-Generated)

> **Cập nhật tự động:** `2026-12-25 15:17:43` | **Tổng số file Java:** `655` | **JARs trong `lib/`:** `9`
> Không sửa tay file này. Chạy `ai_agent/scripts/refresh_context.bat` (hoặc `python ai_agent/scripts/refresh_context.py`) để cập nhật lại.

## 1. Danh Sách `.jar` Thực Tế Trong `NroBaKhi/lib/` (9 files)
- `HikariCP-5.1.0.jar`, `apache-commons-lang.jar`, `gson-2.8.2.jar`, `json-simple-1.1.jar`, `log4j-1.2.17.jar`, `lombok.jar`, `mysql-connector-java8-5.1.23.jar`, `slf4j-api-2.0.0-alpha1.jar`, `slf4j-simple-2.0.0-alpha1.jar`

## 2. Endpoint `LocalAdminApi.java` (18 routes)
| Method | Endpoint | Handler |
| :--- | :--- | :--- |
| `GET` | `/api/admin/health` | `AdminServerHandler.health()` |
| `POST` | `/api/admin/reload/item-options` | `AdminReloadHandler.reloadItemOptions()` |
| `POST` | `/api/admin/reload/items` | `AdminReloadHandler.reloadItems(body)` |
| `POST` | `/api/admin/reload/shops` | `AdminReloadHandler.reloadShops()` |
| `POST` | `/api/admin/reload/giftcodes` | `AdminReloadHandler.reloadGiftCodes()` |
| `POST` | `/api/admin/reload/events` | `AdminReloadHandler.reloadEvents()` |
| `POST` | `/api/admin/reload/notifies` | `AdminReloadHandler.reloadNotifies()` |
| `POST` | `/api/admin/reload/tasks` | `AdminReloadHandler.reloadTasks()` |
| `POST` | `/api/admin/reload/recipes` | `AdminReloadHandler.reloadRecipes()` |
| `POST` | `/api/admin/reload/bosses` | `AdminReloadHandler.reloadBosses()` |
| `POST` | `/api/admin/reload/npcs` | `AdminReloadHandler.reloadNpcs()` |
| `POST` | `/api/admin/reload/mob-drops` | `AdminReloadHandler.reloadMobDrops()` |
| `POST` | `/api/admin/server/config` | `AdminServerHandler.updateConfig(body)` |
| `POST` | `/api/admin/server/maintenance` | `AdminServerHandler.maintenance(body)` |
| `POST` | `/api/admin/player/kick` | `AdminPlayerHandler.kick(body)` |
| `POST` | `/api/admin/player/sync-account` | `AdminPlayerHandler.syncAccount(body)` |
| `POST` | `/api/admin/player/send-gift` | `AdminPlayerHandler.sendGift(body)` |
| `POST` | `/api/admin/broadcast` | `AdminPlayerHandler.broadcast(body)` |

## 3. Phân Bố Package (`src/nro/` — 94 packages)
| Package | Số file | File lớn nhất (dòng) |
| :--- | :---: | :--- |
| `nro.consts` | 18 | `ConstItem.java` (854) |
| `nro.data` | 5 | `ResultSetImpl.java` (456) |
| `nro.interfaces` | 10 | `IMessage.java` (83) |
| `nro.models.account` | 1 | `AccountContext.java` (35) |
| `nro.models.boss` | 6 | `BossesData.java` (2945) |
| `nro.models.boss.Android` | 8 | `Poc.java` (55) |
| `nro.models.boss.Baby` | 1 | `Baby.java` (141) |
| `nro.models.boss.Black_Goku` | 1 | `BlackGoku.java` (43) |
| `nro.models.boss.Boss_Manager` | 15 | `BossManager.java` (345) |
| `nro.models.boss.Boss_mini` | 6 | `Odo.java` (245) |
| `nro.models.boss.Broly` | 2 | `Broly.java` (202) |
| `nro.models.boss.Cell` | 3 | `SieuBoHung.java` (114) |
| `nro.models.boss.Cold` | 1 | `Cooler.java` (127) |
| `nro.models.boss.Frieza` | 1 | `Fide.java` (30) |
| `nro.models.boss.Golden_fireza` | 1 | `GoldenFrieza.java` (222) |
| `nro.models.boss.MajinBuu_12h` | 9 | `Cadic.java` (324) |
| `nro.models.boss.MajinBuu_14h` | 2 | `Mabu2H.java` (165) |
| `nro.models.boss.Nappa` | 3 | `Kuku.java` (28) |
| `nro.models.boss.Tau_PayPay` | 1 | `TaoPaiPai.java` (55) |
| `nro.models.boss.ban_do_kho_bau` | 1 | `TrungUyXanhLo.java` (111) |
| `nro.models.boss.con_duong_ran_doc` | 3 | `CADICH.java` (210) |
| `nro.models.boss.cumber` | 1 | `Cumber.java` (48) |
| `nro.models.boss.dai_hoi_vo_thuat` | 14 | `The23rdMartialArtCongress.java` (144) |
| `nro.models.boss.doanh_trai` | 6 | `NinjaAoTim.java` (195) |
| `nro.models.boss.event.Halloween` | 3 | `BiMa.java` (116) |
| `nro.models.boss.event_hung_vuong` | 2 | `SonTinh.java` (213) |
| `nro.models.boss.event_noel` | 1 | `OngGiaNoel.java` (175) |
| `nro.models.boss.event_tet` | 1 | `LanCon.java` (222) |
| `nro.models.boss.event_trung_thu` | 3 | `NguyetThan.java` (209) |
| `nro.models.boss.khi_gas` | 2 | `DrLychee.java` (160) |
| `nro.models.boss.luyen_tap_tu_dong` | 10 | `TrainingBoss.java` (215) |
| `nro.models.boss.ma_vuong_picolo` | 1 | `Pocolo.java` (302) |
| `nro.models.boss.nhan_ban` | 1 | `NhanBan.java` (133) |
| `nro.models.boss.sieu_hang` | 2 | `SuperRank.java` (326) |
| `nro.models.boss.tieu_doi_sat_thu` | 5 | `TDT.java` (67) |
| `nro.models.boss.tieu_doi_sat_thu_namek` | 5 | `SO2_NM.java` (60) |
| `nro.models.boss.trai_dat` | 6 | `BUJIN.java` (102) |
| `nro.models.boss.vo_dai_hat_mit` | 6 | `DeathOrAliveArena.java` (188) |
| `nro.models.boss.yardrat` | 19 | `Yardart.java` (267) |
| `nro.models.bot` | 7 | `Bot.java` (272) |
| `nro.models.clan` | 3 | `Clan.java` (369) |
| `nro.models.event` | 5 | `VuaHung.java` (348) |
| `nro.models.event.interfaces` | 1 | `IEvent.java` (19) |
| `nro.models.event.list` | 8 | `Halloween.java` (18) |
| `nro.models.intrinsic` | 2 | `Intrinsic.java` (58) |
| `nro.models.item` | 3 | `Item.java` (507) |
| `nro.models.map` | 6 | `Map.java` (647) |
| `nro.models.map.phoban` | 10 | `RedRibbonHQ.java` (367) |
| `nro.models.map.timed_map` | 10 | `BlackBallWarService.java` (254) |
| `nro.models.mob` | 5 | `Mob.java` (1211) |
| `nro.models.mob.bigboss` | 9 | `GauTuongCuop.java` (164) |
| `nro.models.npc` | 8 | `NpcFactory.java` (702) |
| `nro.models.npc.list` | 59 | `QuyLaoKame.java` (617) |
| `nro.models.player` | 29 | `NPoint.java` (1607) |
| `nro.models.player.badges` | 3 | `BagesTemplate.java` (91) |
| `nro.models.player.equipment` | 2 | `BodyEquipment.java` (202) |
| `nro.models.player.inventory` | 2 | `WardrobeBox.java` (85) |
| `nro.models.player.location` | 1 | `PlayerLocation.java` (55) |
| `nro.models.player.minigame` | 2 | `WoodChestData.java` (65) |
| `nro.models.player.security` | 1 | `AccountProtection.java` (74) |
| `nro.models.player.system` | 3 | `Template.java` (348) |
| `nro.models.player.training` | 1 | `OfflineTrainingData.java` (83) |
| `nro.models.player.vip` | 1 | `PlayerVipState.java` (32) |
| `nro.models.player.wallet` | 1 | `PlayerWallet.java` (226) |
| `nro.models.radar` | 3 | `Card.java` (79) |
| `nro.models.shop` | 11 | `Shop.java` (91) |
| `nro.models.shop.ky_gui` | 2 | `ConsignItem.java` (41) |
| `nro.models.skill` | 4 | `SkillUtil.java` (335) |
| `nro.models.super_rank` | 1 | `SuperRankBuilder.java` (32) |
| `nro.models.task` | 10 | `SubTaskMain.java` (138) |
| `nro.network` | 11 | `Message.java` (247) |
| `nro.protocol.handlers` | 10 | `UtilityPacketHandlers.java` (221) |
| `nro.protocol.presenter` | 28 | `CombatPresenter.java` (825) |
| `nro.protocol.router` | 3 | `PacketRouter.java` (89) |
| `nro.repositories` | 19 | `SuperRankRepository.java` (404) |
| `nro.repositories.interfaces` | 13 | `ITransactionHistoryRepository.java` (22) |
| `nro.repositories.player` | 7 | `PlayerHydrator.java` (406) |
| `nro.server` | 11 | `Manager.java` (526) |
| `nro.server.admin` | 5 | `AdminPlayerHandler.java` (370) |
| `nro.server.managers` | 13 | `CombineRecipeManager.java` (432) |
| `nro.services` | 36 | `SkillService.java` (1240) |
| `nro.services.dungeon` | 3 | `NgocRongNamecService.java` (474) |
| `nro.services.func` | 8 | `Input.java` (732) |
| `nro.services.func.useitem` | 5 | `GiftBoxHandler.java` (1092) |
| `nro.services.map` | 6 | `ChangeMapService.java` (893) |
| `nro.services.shenron` | 5 | `SummonDragon.java` (531) |
| `nro.shared.concurrency` | 2 | `GameScheduler.java` (193) |
| `nro.shared.event` | 6 | `InMemoryEventBus.java` (84) |
| `nro.systems.combine` | 32 | `CombineService.java` (499) |
| `nro.systems.matches` | 10 | `PVPService.java` (260) |
| `nro.systems.matches.dai_hoi_vo_thuat` | 8 | `WorldMartialArtsTournament.java` (296) |
| `nro.systems.matches.giai_dau` | 3 | `WorldMartialArtsTournamentManager.java` (264) |
| `nro.systems.minigame` | 5 | `ConSoMayManGold.java` (271) |
| `nro.utils` | 7 | `Util.java` (598) |

## 4. Chỉ Mục Hàm Cho Các File Java Lớn (≥ 500 dòng — 35 files)
> Dùng bảng này để đọc đúng `StartLine..EndLine`, không đọc toàn bộ file.

### `nro/models/boss/BossesData.java` (2945 dòng)
- `TRUNG_UY_TRANG` (L1139), `TRUNG_UY_XANH_LO` (L1166), `TRUNG_UY_THEP` (L1193), `NINJA_AO_TIM` (L1219), `NINJA_CLONE` (L1245), `ROBOT_VE_SI` (L1271), `TRUNG_UY_XANH_LO_BDKB` (L1294)

### `nro/models/player/NPoint.java` (1607 dòng)
- `initDefaultNewPlayer` (L164), `calPoint` (L186), `getRealTlNeDon` (L193), `createOptionAppliers` (L228), `setPointWhenWearClothes` (L319), `applyEquippedCardStats` (L325), `applyEquippedBodyItemOptions` (L332), `addOption` (L358), `applyOption` (L364), `setDameTrainArmor` (L371), `setBasePoint` (L402), `setTinhNhatNguyetAn` (L415), `setHpHoi` (L421), `setMpHoi` (L434), `setHpMax` (L447), `setHp` (L588), `setMpMax` (L592), `setMp` (L685), `getHP` (L689), `setHP` (L693), `getMP` (L701), `setMP` (L705), `setDame` (L713), `setDame` (L853), `setDef` (L861), `setCrit` (L870), `resetPoint` (L887), `addHp` (L959), `addMp` (L970), `setHp` (L982), `setMp` (L990), `setIsCrit` (L998), `getDameAttack` (L1010), `getCurrPercentHP` (L1221), `getCurrPercentMP` (L1228), `setFullHpMp` (L1232), `subHP` (L1237), `subMP` (L1245), `calSucManhTiemNang` (L1256), `calSubTNSM` (L1339) ...

### `nro/models/player/Player.java` (1473 dòng)
- `markPowerUpdated` (L110), `createDefaultPlayer` (L431), `isDie` (L478), `sendMessage` (L493), `isPl` (L499), `update` (L503), `autoSendBadges` (L680), `percentGold` (L704), `percentGem` (L729), `getHat` (L756), `getAura` (L760), `getEffFront` (L764), `getHead` (L768), `getBody` (L772), `getLeg` (L776), `getFlagBag` (L780), `getMount` (L784), `injured` (L788), `setTemporaryEnemies` (L792), `setBom` (L798), `setDie` (L802), `setDie` (L806), `setClanMember` (L875), `isAdmin` (L884), `setJustRevivaled` (L888), `isActive` (L893), `sendNewPet` (L897), `fixBlackBallWar` (L1192), `move` (L1217), `getDuaHauStartTime` (L1227), `setDuaHauStartTime` (L1231), `dispose` (L1235), `getLastChatMessage` (L1415), `setLastChatMessage` (L1419), `hasEffect` (L1423), `spreadEffectToNearbyPlayers` (L1428), `setName` (L1458), `resetName` (L1462), `isMabuPet` (L1469)

### `nro/services/SkillService.java` (1240 dòng)
- `gI` (L65), `registerAttackSkills` (L69), `registerAloneSkill` (L75), `registerAttackSkill` (L79), `initSkillRegistries` (L83), `useSkill` (L107), `useNewSkillNotFocus` (L182), `updateSkillSpecial` (L209), `sendCurrLevelSpecial` (L318), `newSkillNotFocus` (L336), `learSkillSpecial` (L340), `useSkillAttack` (L360), `executeKaioken` (L427), `executeStandardAttack` (L444), `executeQckk` (L470), `executeMakankosappo` (L506), `executeSocola` (L524), `executeNuotChung` (L551), `executeDaDonTho` (L581), `executeDichChuyenTucThoi` (L591), `executeThoiMien` (L614), `executeTroi` (L629), `useSkillAlone` (L652), `executeThaiDuongHaSan` (L662), `executeDeTrung` (L698), `executeBienKhi` (L709), `executeKhienNangLuong` (L714), `applyHuytSaoBuff` (L721), `executeHuytSao` (L732), `executeTaiTaoNangLuong` (L764), `executeTuSat` (L770), `useSkillBuffToPlayer` (L829), `phanSatThuong` (L879), `hutHPMP` (L902), `playerAttackPlayer` (L922), `playerAttackMob` (L970), `sendPlayerPrepareSkill` (L1013), `sendPlayerPrepareBom` (L1017), `canUseSkillWithMana` (L1021), `canUseSkillWithCooldown` (L1055) ...

### `nro/services/ItemService.java` (1217 dòng)
- `gI` (L35), `getItemIdByIcon` (L39), `createItemNull` (L48), `createItemFromItemShop` (L53), `copyItem` (L65), `createNewItem` (L79), `createNewItem` (L83), `getOptionItemTemplate` (L99), `otpts` (L111), `createItemSetKichHoat` (L141), `OpenSKH` (L152), `OpenVeTangNgoc` (L215), `createItemSKH` (L278), `optionItemSKH` (L291), `pagramItemSKH` (L306), `getOptionIdsBySKH` (L319), `randomSKHId` (L352), `createItemFromItemMap` (L372), `getItemOptionTemplate` (L380), `getPercentTrainArmor` (L403), `isTrainArmor` (L425), `isOutOfDateTime` (L444), `OpenItem736` (L463), `OpenItem648` (L507), `caitrang2011` (L552), `caitrangChristmas` (L565), `phuKien2011` (L581), `phuKienChristmas` (L596), `vanBay2011` (L611), `daBaoVe` (L621), `randomRac` (L627), `randomRac2` (L636), `vanBayChrimas` (L649), `optionRac` (L659), `vatphamsk` (L676), `randTempItemDoSao` (L709), `randTempItemKichHoat` (L742), `randDoSao` (L761), `randOptionItemKichHoat` (L788), `randDoTL` (L866) ...

### `nro/models/mob/Mob.java` (1211 dòng)
- `setTiemNang` (L112), `isDie` (L116), `setDie` (L120), `addTemporaryEnemies` (L125), `injured` (L131), `getTiemNangForPlayer` (L270), `update` (L303), `isBigBoss` (L362), `attack` (L369), `getPlayerCanAttack` (L390), `getFirstPlayerCanAttack` (L415), `mobAttackPlayer` (L442), `sendMobAttackMe` (L482), `sendMobAttackPlayer` (L486), `hoiSinh` (L490), `lvMob` (L496), `sendMobHoiSinh` (L507), `hoi_hp` (L511), `sendEffect` (L517), `sendMobDieAffterAttacked` (L521), `hutItem` (L527), `mobReward` (L551), `getItemMobReward` (L565), `dropItemTask` (L1116), `sendMobStillAliveAffterAttacked` (L1143), `hoiSinhMobPhoBan` (L1147), `hoiSinhMobTayKarin` (L1153), `sendSieuQuai` (L1159), `sendDisable` (L1163), `sendDoneMove` (L1167), `sendFire` (L1171), `sendIce` (L1175), `sendWind` (L1179), `sendMobMaxHp` (L1183), `phanSatThuong` (L1187), `startDie` (L1204)

### `nro/models/player/Pet.java` (1168 dòng)
- `changeStatus` (L71), `joinMapMaster` (L85), `goHome` (L98), `getTextStatus` (L121), `fusionGogeta` (L154), `fusion2` (L190), `fusion3` (L211), `fusion` (L233), `unFusion` (L259), `fusionEffect` (L270), `moveIdle` (L278), `masterDoesNotAttack` (L292), `update` (L306), `askPea` (L564), `useSkill3` (L589), `useSkill4` (L657), `useSkill5` (L690), `increasePoint` (L749), `followMaster` (L758), `followMaster` (L774), `getAvatar` (L789), `getHead` (L805), `getBody` (L841), `getLeg` (L880), `findPlayerAttack` (L919), `cantAttack` (L938), `findMobAttack` (L945), `updatePower` (L961), `openSkill2` (L988), `openSkill3` (L1027), `openSkill4` (L1051), `openSkill5` (L1068), `getSkill` (L1088), `transform` (L1092), `canAttack` (L1117), `petSay` (L1128), `dispose` (L1159)

### `nro/models/boss/Boss.java` (1112 dòng)
- `getCurrentBossData` (L224), `initBase` (L235), `initSkill` (L256), `resetBase` (L274), `getHead` (L285), `getBody` (L296), `getLeg` (L307), `getFlagBag` (L319), `getAura` (L324), `getEffFront` (L329), `getMapJoin` (L333), `changeStatus` (L341), `getPlayerAttack` (L346), `changeToTypePK` (L365), `changeToTypeNonPK` (L370), `updateInfo` (L375), `update` (L380), `rest` (L435), `afk` (L447), `respawn` (L452), `joinMap` (L462), `joinMapByZone` (L553), `notifyJoinMap` (L562), `canSendNotify` (L568), `chatS` (L577), `doneChatS` (L600), `chatM` (L605), `active` (L625), `attack` (L635), `getSkillAttack` (L668), `checkPlayerDie` (L733), `getRangeCanAttackWithSkillSelect` (L739), `die` (L750), `reward` (L770), `dropTo` (L774), `dropFree` (L778), `dropForMe` (L782), `dropPickOne` (L786), `dropPickOneFree` (L790), `rewardEventPoint` (L794) ...

### `nro/services/func/useitem/GiftBoxHandler.java` (1092 dòng)
- `gI` (L93), `openRuongGo` (L97), `calculateRequiredEmptySlots` (L234), `randClothes` (L283), `openCSKB` (L292), `OpenHopThanlinh` (L322), `OpenHopQuaThuong` (L379), `OpenTrungRongNhi` (L412), `randomInRange` (L452), `OpenHopQuaVip` (L457), `OpenHopQuaGokuDay` (L490), `OpenHopQuaGokuDayVangNgoc` (L523), `OpenHopQuaGokuDayVip` (L556), `OpenHopQuaCadic` (L597), `NoelItemBox` (L630), `HopQuaChinhChu` (L723), `HopQuaNheNhang` (L765), `BlackGokuItemBoxEventNoel` (L807), `C5` (L858), `C7` (L886), `ChuLunBox` (L914), `NonNoelDo` (L947), `CapsuleKichHoat` (L977), `openLevel12EquipmentBox` (L982), `receiveLevel12EquipmentSet` (L993), `TuiVang` (L1035), `RuongNgocRong` (L1052)

### `nro/services/InventoryService.java` (1080 dòng)
- `gI` (L43), `findItem` (L51), `findItemBody` (L64), `findItemBag` (L68), `findItemBox` (L72), `isExistItem` (L76), `isExistItemBody` (L84), `isExistItemBag` (L88), `isExistItemBox` (L92), `copyList` (L100), `copyItemsBody` (L108), `copyItemsBag` (L112), `copyItemsBox` (L116), `throwItem` (L124), `removeItem` (L158), `removeItem` (L163), `removeItemBag` (L177), `removeItemBag` (L181), `removeItemBody` (L185), `removeItemPetBody` (L189), `removeItemBox` (L193), `subQuantityItemsBag` (L201), `subQuantityItemsBody` (L205), `subQuantityItemsBox` (L209), `subQuantityItem` (L213), `sortItems` (L231), `finditemBongHoa` (L253), `sortItemv2` (L262), `putItemBag` (L279), `putItemBox` (L290), `putItemBody` (L301), `itemBagToBody` (L381), `itemBodyToBag` (L399), `itemBagToPetBody` (L424), `itemPetBodyToBag` (L448), `itemBoxToBodyOrBag` (L461), `itemBagToBox` (L506), `itemBodyToBox` (L532), `sendItemBags` (L550), `sendItemBody` (L554) ...

### `nro/services/ShopService.java` (1058 dòng)
- `gI` (L63), `opendShop` (L67), `getShop` (L108), `resolveShop` (L117), `resolveShopBua` (L124), `openShopType0` (L178), `openShopDanhHieu` (L186), `openShopType1` (L194), `openShopType3` (L202), `openShopType4` (L210), `openShopType8` (L218), `takeItem` (L226), `subMoneyByItemShop` (L268), `subMoneyByItemShopV2` (L303), `buyItemBua` (L345), `learnKyNang` (L366), `buyItem` (L430), `checkAutoTrainPurchase` (L664), `updateAutoTrainPurchase` (L677), `buyDanhHieu` (L693), `changeDanhHieu` (L718), `subIemByItemShop` (L739), `showConfirmSellItem` (L781), `sellItem` (L822), `getItemSideBoxLuckyRound` (L891), `buyItemDaBan` (L937), `buyItemHD` (L976), `buyMagicPean` (L1046)

### `nro/services/Service.java` (1028 dòng)
- `gI` (L73), `showYourNumber` (L77), `SendImgSkill9` (L81), `sendPetFollow` (L85), `sendBadgesPlayer` (L89), `sendChibi` (L93), `sendHaveChibiFollowToAllMap` (L97), `ClosePanel` (L101), `sendChibiFollowToMe` (L105), `showListTop` (L109), `showListTopTraiDat` (L113), `showListTopNamek` (L117), `showListTopXayda` (L121), `showTopClanBDKB` (L125), `showMyTopClanBDKB` (L129), `showTopClanKhiGas` (L133), `showTopClanCDRD` (L137), `sendMessAllPlayer` (L141), `sendMessAllPlayerIgnoreMe` (L145), `sendMessAllPlayerInMap` (L149), `sendMessAllPlayerInMap` (L168), `sendMessAnotherNotMeInMap` (L205), `Send_Info_NV` (L240), `Send_Info_NV_do_Injure` (L244), `sendInfoPlayerEatPea` (L248), `reload_HP_NV` (L252), `resetPoint` (L256), `clearMap` (L260), `isMessageContainsThang` (L264), `chat` (L268), `chatJustForMe` (L272), `getNpc` (L276), `Transport` (L289), `Transport` (L293), `point` (L297), `name` (L301), `player` (L320), `messageNotLogin` (L324), `messageNotMap` (L328), `messageSubCommand` (L332) ...

### `nro/services/map/ChangeMapService.java` (893 dòng)
- `gI` (L56), `openChangeMapTab` (L63), `openZoneUI` (L72), `changeZone` (L93), `changeMapBySpaceShip` (L134), `changeMapBySpaceShip` (L152), `changeMapInYard` (L176), `changeMapInYard` (L195), `changeMap` (L208), `changeMap` (L220), `changeMapYardrat` (L232), `changeMap` (L236), `changeMapWaypoint` (L373), `resetPoint` (L438), `finishLoadMap` (L448), `sendEffectMeToMap` (L515), `sendEffectMapToMe` (L519), `spaceShipArrive` (L523), `goToMap` (L527), `exitMap` (L548), `goToTuongLai` (L580), `goToDBKB` (L590), `goToQuaKhu` (L628), `goToPotaufeu` (L632), `effectChangeMap` (L636), `checkMapCanJoin` (L640), `checkMapCanJoinByYardart` (L813), `checkJoinSpecialMap` (L820), `checkJoinMapMaBu` (L843), `changeMapNonSpaceship` (L859), `getMapCanJoin` (L864), `getZoneJoinByMapIdAndZoneId` (L871), `getMapById` (L884)

### `nro/services/ClanService.java` (887 dòng)
- `gI` (L67), `getClanById` (L71), `getClanById` (L75), `getClans` (L97), `getClan` (L121), `clanMessage` (L148), `clanDonate` (L169), `joinClan` (L216), `clanRemote` (L234), `clanInvite` (L258), `sendInviteClan` (L279), `acceptJoinClan` (L306), `acceptAskJoinClan` (L344), `cancelAskJoinClan` (L413), `askForPea` (L441), `askForJoinClan` (L467), `changeInfoClan` (L517), `createClan` (L528), `sendListClan` (L574), `sendListMemberClan` (L578), `sendMyClan` (L589), `sendClanId` (L593), `showMenuLeaveClan` (L597), `showMenuNhuongPc` (L603), `changeSlogan` (L613), `changeFlag` (L625), `leaveClan` (L659), `catChuc` (L696), `kickOut` (L722), `removeClanPlayer` (L758), `phongPho` (L763), `phongPc` (L788), `chat` (L816), `checkDoneTaskJoinClan` (L834), `close` (L842), `capsule` (L846)

### `nro/consts/ConstItem.java` (854 dòng)
- *(Chủ yếu là hằng số / dữ liệu tĩnh — dùng `grep` theo tên hằng số)*

### `nro/protocol/presenter/CombatPresenter.java` (825 dòng)
- `gI` (L30), `sendInfoNV` (L34), `sendInfoNVDoInjure` (L55), `sendInfoPlayerEatPea` (L76), `reloadHpNV` (L97), `sendPlayerVS` (L117), `sendPVB` (L138), `sendPVP` (L165), `sendTypePK` (L181), `sendPowerInfo` (L197), `sendPercentPowerInfo` (L215), `sendMabu` (L233), `sendBigBoss` (L248), `sendBigBoss2` (L268), `sendBigBoss2` (L285), `sendMabuAttackSkill` (L302), `sendImgSkill9` (L333), `releaseCooldownSkill` (L349), `releaseCooldownSkill` (L375), `sendTimeSkill` (L395), `sendTimeSkill` (L420), `sendMabuHold` (L443), `sendMabuHoldToMe` (L469), `sendEffMabuEat` (L490), `logicEffect` (L510), `removeEffectChar` (L535), `resetPoint` (L555), `stealMoney` (L576), `sendBotAttack` (L594), `sendPhanSatThuong` (L620), `sendNewSkill` (L642), `sendTriThuongHit` (L705), `sendPlayerAttackPlayer` (L725), `sendPlayerPrepareSkill` (L749), `sendPlayerAttackMob` (L768), `sendThachDauInvite` (L786), `sendArenaTypePK` (L807)

### `nro/services/func/Input.java` (732 dòng)
- `gI` (L93), `doInput` (L100), `createForm` (L587), `createForm` (L591), `createFormChangePassword` (L595), `createFormGiveItem` (L601), `createFormGetItem` (L605), `createFormGiftCode` (L609), `createFormMBV` (L613), `createFormBangHoi` (L617), `createFormFindPlayer` (L621), `createFormFindPlayer1` (L625), `createFormNapThe` (L630), `createFormTangRuby` (L635), `createFormTradeGold` (L640), `createFormTradeGem` (L644), `createFormChangeName` (L648), `createFormChangeNameByItem` (L653), `createFormChooseLevelBDKB` (L657), `createFormChooseLevelCDRD` (L661), `createFormChooseLevelKGHD` (L665), `createFormSenditem1` (L669), `createFormBanSLL` (L678), `createFormGiaiTanBangHoi` (L682), `createFormConSoMayMan_Gold` (L686), `createFormConSoMayMan_Gem` (L690), `createFormTrongDua` (L694), `createFormBotQuai` (L698), `createFormBotBoss` (L703), `createFormBotItem` (L708), `createFormBotAttackPlayer` (L716)

### `nro/services/DropItemService.java` (730 dòng)
- `gI` (L147), `to` (L151), `to` (L155), `free` (L159), `free` (L163), `forMe` (L167), `forMe` (L171), `clampX` (L175), `getGroundY` (L188), `getBeneficiary` (L196), `hasCharmThuHut` (L206), `dropItem` (L210), `dropItem` (L224), `dropItemsSpread` (L235), `dropItemForMe` (L246), `dropGoldOnPlayerDie` (L256), `throwItemFromBag` (L266), `pickOne` (L329), `otherwise` (L337), `at` (L345), `at` (L359), `atPlayer` (L366), `withOwnerId` (L373), `rate` (L378), `rate` (L382), `chance` (L393), `item` (L397), `item` (L408), `item` (L412), `equipment` (L432), `equipment` (L444), `thanLinh` (L456), `gold` (L460), `goldPiles` (L481), `itemPiles` (L491), `random` (L501), `randomCount` (L513), `burst` (L527), `weighted` (L542), `option` (L571) ...

### `nro/models/npc/NpcFactory.java` (702 dòng)
- `createNPC` (L178), `openBaseMenu` (L187), `confirmMenu` (L194), `createNpcRongThieng` (L205), `confirmMenu` (L208), `createNpcConMeo` (L266), `confirmMenu` (L269)

### `nro/services/RewardService.java` (695 dòng)
- `gI` (L35), `getListItemLuckyRound` (L40), `itemRand` (L179), `rewardLancon` (L187), `initChiSoItem` (L218), `initChiSoItem` (L222), `buildClothesBaseOptions` (L229), `buildDestroyClothesOptions` (L412), `putOpts` (L431), `SetClothes` (L436), `initBaseOptionClothes` (L459), `initActivationOption` (L471), `rewardCapsuleTet` (L480), `createItemReward` (L603), `randTempIdDoCap` (L620), `randTempIdDoCap` (L650), `randItemDoCap` (L664), `randItemDoCap` (L678), `randItemDoThanLinh` (L691)

### `nro/models/player/DropItem.java` (675 dòng)
- `update` (L38), `dispose` (L53), `to` (L64), `to` (L68), `free` (L75), `free` (L79), `getBeneficiary` (L87), `hasCharmThuHut` (L97), `clampX` (L101), `getGroundY` (L114), `item` (L153), `item` (L163), `item` (L167), `equipment` (L187), `thanLinh` (L198), `equipment` (L205), `random` (L216), `randomCount` (L227), `burst` (L240), `weighted` (L254), `pool` (L282), `rate` (L297), `rate` (L306), `option` (L317), `star` (L325), `randomStar` (L333), `autoPick` (L342), `spread` (L350), `pickOne` (L359), `execute` (L368), `drop` (L376), `executeAll` (L383), `rate` (L489), `rate` (L493), `otherwise` (L499), `item` (L505), `item` (L510), `item` (L515), `equipment` (L520), `thanLinh` (L528) ...

### `nro/services/func/useitem/ConsumableHandler.java` (662 dòng)
- `gI` (L70), `randomInRange` (L74), `eatPea` (L79), `eatGrapes` (L127), `PhaoBong` (L145), `PhaoBongVip` (L173), `KemTraiCay` (L205), `QuaThieuNhi` (L249), `ThucAnChoThan` (L296), `useItemTime` (L327), `useTDLT` (L514), `ItemManhGiay` (L523), `XuongCho` (L536), `VeTangNgoc` (L628), `LoaTheGioi` (L633), `ItemSieuThanThuy` (L638)

### `nro/protocol/presenter/ZonePresenter.java` (656 dòng)
- `sendPlayerInfo` (L37), `sendMapInfo` (L123), `exitMap` (L245), `sendDisappear` (L263), `clearMap` (L281), `setPos` (L298), `setPos2` (L321), `setPos0` (L342), `moveFast` (L365), `loadMob` (L386), `sendInfoCharMoiToMe` (L416), `charDie` (L471), `hsChar` (L504), `transport` (L541), `transport` (L560), `getPlayerMenu` (L579), `switchToCreateChar` (L602), `sendMessage` (L619), `sendPlayerMove` (L637)

### `nro/models/map/Map.java` (647 dòng)
- `getPlayersInMap` (L126), `initZone` (L134), `initNpc` (L174), `initNpc` (L178), `addNpc` (L198), `run` (L208), `loadStaticMapAssets` (L220), `readOptionalAsset` (L231), `initMobSpawns` (L243), `initMob` (L301), `initMob` (L350), `initTrapMap` (L360), `initItem` (L378), `initBoss` (L413), `mapIdNextMabu` (L446), `getNpc` (L463), `yPhysicInTop` (L473), `LastY` (L508), `tileTypeAt` (L528), `moveXY` (L540), `isTileTop` (L587), `readTileMap` (L596)

### `nro/models/npc/list/QuyLaoKame.java` (617 dòng)
- `openBaseMenu` (L95), `confirmMenu` (L118), `handleBaseMenu` (L156), `handleTalk` (L176), `handleTradeRuacon` (L203), `learnSkill` (L210), `handleMenu12` (L224), `handleMenu0` (L245), `handleSkillLearning` (L272), `handleClanMapChange` (L290), `handleClanDissolution` (L298), `handleTreasureMap` (L304), `handleMenu4` (L316), `handleMenuTreasureMap` (L322), `handleMenuAcceptGoToBDKB` (L384), `handleKOLQuest` (L390), `handleKOLQuestRewardConfirm` (L468), `formatRewardDetails` (L605)

### `nro/services/TaskService.java` (602 dòng)
- `gI` (L44), `getTaskMainById` (L50), `sendTaskMain` (L58), `sendNextTaskMain` (L62), `sendUpdateCountSubTask` (L66), `sendNextSubTask` (L70), `sendInfoCurrentTask` (L86), `checkDoneTaskTalkNpc` (L98), `checkDoneTaskJoinClan` (L105), `checkDoneTaskGetItemBox` (L111), `checkDoneTaskPower` (L117), `checkDoneTaskUseTiemNang` (L123), `checkDoneTaskUseItem` (L129), `checkDoneTaskGoToMap` (L135), `checkDoneTaskPickItem` (L144), `checkDoneTaskFind7Stars` (L156), `checkDoneTaskNangCS` (L162), `checkDoneTaskConfirmMenuNpc` (L168), `checkDoneTaskKillBoss` (L182), `checkDoneTaskKillMob` (L189), `getIdTask` (L195), `getSideTaskTemplateById` (L204), `changeSideTask` (L208), `removeSideTask` (L225), `paySideTask` (L230), `checkDoneSideTaskKillMob` (L304), `checkDoneSideTaskPickItem` (L370), `notifyProcessSideTask` (L379), `getClanTaskTemplateById` (L427), `changeClanTask` (L431), `removeClanTask` (L446), `payClanTask` (L452), `checkDoneClanTaskKillMob` (L482), `checkDoneClanTaskPickItem` (L548), `notifyProcessClanTask` (L557)

### `nro/models/map/Zone.java` (599 dòng)
- `nextItemMapId` (L43), `isFullPlayer` (L93), `addBot` (L97), `getBots` (L116), `removeBot` (L122), `udMob` (L138), `udNonInteractiveNPC` (L148), `udItem` (L163), `update` (L185), `getNumOfPlayers` (L213), `getNumOfBosses` (L217), `isBossCanJoin` (L221), `addPlayer` (L230), `udPlayer` (L258), `removePlayer` (L267), `getItemMapByItemMapId` (L276), `getItemMapByTempId` (L288), `getItemMapsForPlayer` (L300), `getPlayerInMap` (L321), `getPlayerInMapOffline` (L330), `addItem` (L339), `removeItemMap` (L345), `getRandomPlayerInMap` (L349), `load_Me_To_Another` (L366), `load_Another_To_Me` (L397), `loadBoss` (L425), `infoPlayer` (L450), `mapInfo` (L454), `isInTrap` (L458), `sendBigBoss` (L468), `getMaBuHold` (L482), `setMaBuHold` (L507), `isKhongCoTrongTaiTrongKhu` (L529), `findNearestPlayer` (L563), `findNearestMob` (L581)

### `nro/utils/Util.java` (598 dòng)
- `createIdBossClone` (L41), `contains` (L45), `numberToMoney` (L49), `convertSecondsToTime` (L64), `convertMilliseconds` (L79), `getHead` (L87), `msToThang` (L98), `powerToString` (L135), `getDistance` (L150), `getDistance` (L154), `getDistance` (L158), `getDistance` (L162), `getDistance` (L166), `nextInt` (L170), `nextInt` (L174), `nextLong` (L178), `nextLong` (L182), `nextInt` (L186), `getOne` (L197), `replace` (L201), `isTrue` (L205), `isTrue` (L210), `isTrue` (L218), `highlightsItem` (L222), `isTrue` (L227), `tinhgio` (L235), `format` (L264), `haveSpecialCharacter` (L268), `canDoWithTime` (L275), `removeAccent` (L303), `removeAccent` (L311), `addArray` (L319), `randomBossId` (L333), `isAfterMidnight` (L341), `isTimeDifferenceGreaterThanNDays` (L350), `formatNumber` (L357), `threadPool` (L399), `formatBytes` (L409), `setTimeout` (L421), `addSlashes` (L432) ...

### `nro/protocol/presenter/GameDataPresenter.java` (555 dòng)
- `gI` (L41), `sendVersionGame` (L45), `updateData` (L69), `updateMap` (L104), `updateSkill` (L143), `sendEffectTemplate` (L221), `sendBgItemVersion` (L252), `sendItemBGTemplate` (L270), `sendDataItemBG` (L291), `sendIcon` (L313), `sendSmallVersion` (L351), `requestMobTemplate` (L369), `sendTileSetInfo` (L386), `sendMapTemp` (L402), `sendHeadAvatar` (L422), `sendImageByName` (L434), `sendVersionRes` (L458), `sendSizeRes` (L474), `sendRes` (L495), `sendLinkIP` (L539)

### `nro/services/shenron/SummonDragon.java` (531 dòng)
- `active` (L102), `gI` (L133), `openMenuSummonShenron` (L137), `summonShenron` (L143), `reSummonShenron` (L186), `sendBlackGokuhesShenron` (L191), `activeShenron` (L212), `checkShenronBall` (L222), `sendNotifyShenronAppear` (L258), `confirmWish` (L264), `showConfirmShenron` (L445), `reOpenShenronWishes` (L494), `shenronLeave` (L514)
