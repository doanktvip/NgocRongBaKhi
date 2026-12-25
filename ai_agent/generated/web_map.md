# web_map.md — Bản Đồ Tự Động `WebBaKhi` (Auto-Generated)

> **Cập nhật tự động:** `2026-12-25 22:11:07` | **File PHP trong `app/`:** `133` | **Unit Tests:** `18` | **File JS:** `34`
> Không sửa tay file này. Chạy `ai_agent/scripts/refresh_context.bat` để cập nhật lại.

## 1. Các Tầng Lớp Trong `app/`
- **`app/Contracts` (2):** `CacheInterface`, `MiddlewareInterface`
- **`app/Controllers` (13):** `AccountController`, `AuthController`, `DownloadController`, `ForumController`, `GiftcodeController`, `GuideController`, `HomeController`, `PasswordResetController`, `PinController`, `RankingController`, `SepayWebhookController`, `SitemapController`, `TopupController`
- **`app/Controllers/Admin` (24):** `AdminAccountController`, `AdminAuditController`, `AdminBossController`, `AdminBoxDropController`, `AdminContentController`, `AdminDailyTaskController`, `AdminDashboardController`, `AdminGiftcodeController`, `AdminGuideController`, `AdminKolTaskController`, `AdminMapController`, `AdminNpcController`, `AdminRecipeController`, `AdminServerController`, `AdminSettingsController`, `AdminShopController`, `AdminSyncController`, `AdminTaskController`, `AdminTopupPackageController`, `AdminTransferController`, `FlagBagController`, `ItemCrudController`, `ItemMediaController`, `ItemOptionController`
- **`app/Core` (18):** `Config`, `Controller`, `Csrf`, `Database`, `ErrorHandler`, `FileCache`, `Flash`, `Logger`, `Paginator`, `RateLimiter`, `Request`, `Response`, `Router`, `Session`, `Settings`, `Validator`, `View`, `helpers`
- **`app/Http/Requests` (4):** `CreatePostRequest`, `LoginRequest`, `RegisterRequest`, `StoreItemRequest`
- **`app/Middlewares` (6):** `AdminMiddleware`, `AuthMiddleware`, `CsrfMiddleware`, `GuestMiddleware`, `MaintenanceMiddleware`, `RateLimitMiddleware`
- **`app/Repositories` (10):** `AccountRepository`, `ContentRepository`, `GiftcodeRepository`, `GuideRepository`, `PlayerRepository`, `PostRepository`, `RankingRepository`, `RankingTaskMapRepository`, `ServerRepository`, `TopupRepository`
- **`app/Repositories/Admin` (24):** `AdminAccountDetailRepository`, `AdminAccountRepository`, `AdminAuditRepository`, `AdminBossDropRepository`, `AdminBossRepository`, `AdminBoxDropRepository`, `AdminContentRepository`, `AdminDailyTaskRepository`, `AdminGiftcodeRepository`, `AdminGuideRepository`, `AdminItemOptionRepository`, `AdminItemRepository`, `AdminKolTaskRepository`, `AdminMapDropRepository`, `AdminMapRepository`, `AdminNpcRepository`, `AdminRecipeRepository`, `AdminServerRepository`, `AdminSettingsRepository`, `AdminShopRepository`, `AdminStatsRepository`, `AdminTaskRepository`, `AdminTopupPackageRepository`, `AdminTransferRepository`
- **`app/Services` (16):** `AuthService`, `CaptchaService`, `ContentFilter`, `ForumImageService`, `GameDataPath`, `GameIconService`, `GameServerBridge`, `GuideService`, `HtmlSanitizer`, `InlineIconSheet`, `MailService`, `PinService`, `PlayerJsonParser`, `ResetTokenService`, `ServerHealthService`, `TopupService`
- **`app/Services/Admin` (8):** `AdminAuditService`, `BossInputParser`, `BoxDropInputParser`, `DailyTaskInputParser`, `GameSyncQueue`, `KolTaskInputParser`, `MapInputParser`, `MapTileService`
- **`app/Services/Guide/Hydrators` (8):** `BossRefHydrator`, `GuideHydrationContext`, `MapDropRefHydrator`, `MaterialsHydrator`, `RecipeRefHydrator`, `SectionHydratorInterface`, `ShopRefHydrator`, `TableHydrator`

## 2. Thứ Tự Module Đồng Bộ (`GameSyncQueue::MODULES` — 11 modules)
| Key | Nhãn | Endpoint Java |
| :--- | :--- | :--- |
| `item_options` | Chỉ số vật phẩm (Item Options) | `/api/admin/reload/item-options` |
| `items` | Vật phẩm (Items) | `/api/admin/reload/items` |
| `shops` | Cửa hàng (Shops) | `/api/admin/reload/shops` |
| `giftcodes` | Giftcode | `/api/admin/reload/giftcodes` |
| `recipes` | Công thức ghép (Recipes) | `/api/admin/reload/recipes` |
| `tasks` | Nhiệm vụ (Tasks) | `/api/admin/reload/tasks` |
| `events` | Sự kiện (Events) | `/api/admin/reload/events` |
| `notifies` | Thông báo định kỳ (Notifies) | `/api/admin/reload/notifies` |
| `bosses` | Boss và Rớt đồ Boss | `/api/admin/reload/bosses` |
| `npcs` | NPC và Vị trí NPC | `/api/admin/reload/npcs` |
| `mob_drops` | Rớt đồ quái và Map | `/api/admin/reload/mob-drops` |

## 3. Unit Test Suites (`tests/Unit/` — 18 suites)
- `AuthServiceTest`, `BoxDropInputParserTest`, `ContentFilterTest`, `DailyTaskInputParserTest`, `FileCacheTest`, `GameServerBridgeTest`, `GameSyncQueueTest`, `GuideServiceTest`, `HtmlSanitizerTest`, `InlineIconSheetTest`, `KolTaskInputParserTest`, `PaginatorTest`, `PinServiceTest`, `RateLimiterTest`, `SecurityFixesTest`, `SepayWebhookTest`, `TopupServiceTest`, `ValidatorTest`

## 4. Danh Sách Route (`routes/web.php` — 227 routes)
| Method | Path (trong group tương ứng) | Controller::Action |
| :--- | :--- | :--- |
| `GET` | `/` | `HomeController::index` |
| `GET` | `/sitemap.xml` | `SitemapController::index` |
| `GET` | `/ranking` | `RankingController::index` |
| `GET` | `/download` | `DownloadController::index` |
| `GET` | `/giftcode` | `GiftcodeController::index` |
| `GET` | `/guide` | `GuideController::index` |
| `GET` | `/guide/search` | `GuideController::search` |
| `GET` | `/guide/{slug}` | `GuideController::show` |
| `GET` | `/login` | `AuthController::showLogin` |
| `POST` | `/login` | `AuthController::login` |
| `GET` | `/register` | `AuthController::showRegister` |
| `POST` | `/register` | `AuthController::register` |
| `GET` | `/forgot-password` | `PasswordResetController::showForgotPassword` |
| `POST` | `/forgot-password` | `PasswordResetController::forgotPassword` |
| `GET` | `/forgot-password/waiting` | `PasswordResetController::showForgotWaiting` |
| `GET` | `/forgot-password/status` | `PasswordResetController::forgotStatus` |
| `GET` | `/reset-password/confirm` | `PasswordResetController::confirmResetPassword` |
| `POST` | `/reset-password/confirm` | `PasswordResetController::processConfirmResetPassword` |
| `GET` | `/reset-password/cancel` | `PasswordResetController::showCancelResetPassword` |
| `POST` | `/reset-password/cancel` | `PasswordResetController::processCancelResetPassword` |
| `GET` | `/pin-reset/waiting` | `PinController::showPinWaiting` |
| `GET` | `/pin-reset/status` | `PinController::pinResetStatus` |
| `GET` | `/pin-reset/confirm` | `PinController::confirmResetPin` |
| `POST` | `/pin-reset/confirm` | `PinController::processConfirmResetPin` |
| `GET` | `/pin-reset` | `PinController::showResetPin` |
| `POST` | `/pin-reset` | `PinController::processResetPin` |
| `GET` | `/pin-reset/cancel` | `PinController::showCancelPinResetEmail` |
| `POST` | `/pin-reset/cancel` | `PinController::processCancelPinResetEmail` |
| `GET` | `/reset-password` | `PasswordResetController::showResetPassword` |
| `POST` | `/reset-password` | `PasswordResetController::resetPassword` |
| `POST` | `/logout` | `AuthController::logout` |
| `POST` | `/api/webhook/sepay` | `SepayWebhookController::handle` |
| `GET` | `/topup` | `TopupController::index` |
| `POST` | `/exchange` | `TopupController::exchange` |
| `GET` | `/status` | `TopupController::status` |
| `GET` | `/` | `AccountController::index` |
| `POST` | `/activate` | `AccountController::activate` |
| `POST` | `/password` | `AccountController::changePassword` |
| `POST` | `/email` | `AccountController::updateEmail` |
| `POST` | `/pin` | `PinController::updatePin` |
| `POST` | `/pin/verify` | `PinController::verifyPinSession` |
| `POST` | `/pin/lock` | `PinController::lockPin` |
| `POST` | `/pin/reset-request` | `PinController::requestPinReset` |
| `POST` | `/pin/reset-cancel` | `PinController::cancelPinReset` |
| `POST` | `/password-reset/cancel` | `AccountController::cancelPasswordReset` |
| `GET` | `/admin/pin` | `PinController::showAdminPin` |
| `POST` | `/admin/pin` | `PinController::verifyAdminPin` |
| `GET` | `/` | `AdminDashboardController::index` |
| `GET` | `/sync` | `AdminSyncController::index` |
| `POST` | `/sync/push` | `AdminSyncController::push` |
| `GET` | `/audit-logs` | `AdminAuditController::index` |
| `GET` | `/accounts` | `AdminAccountController::index` |
| `GET` | `/accounts/{id}` | `AdminAccountController::show` |
| `POST` | `/accounts/{id}/ban` | `AdminAccountController::toggleBan` |
| `POST` | `/accounts/{id}/active` | `AdminAccountController::toggleActive` |
| `POST` | `/accounts/{id}/balance` | `AdminAccountController::adjustBalance` |
| `POST` | `/accounts/{id}/reset-pin` | `AdminAccountController::resetPin` |
| `POST` | `/accounts/{id}/send-gift` | `AdminAccountController::sendGift` |
| `GET` | `/bosses` | `AdminBossController::index` |
| `GET` | `/bosses/create` | `AdminBossController::create` |
| `POST` | `/bosses` | `AdminBossController::store` |
| `GET` | `/bosses/items/search` | `AdminBossController::searchItems` |
| `GET` | `/bosses/{id}/edit` | `AdminBossController::edit` |
| `POST` | `/bosses/{id}/update` | `AdminBossController::update` |
| `POST` | `/bosses/{id}/toggle` | `AdminBossController::toggle` |
| `POST` | `/bosses/{id}/delete` | `AdminBossController::delete` |
| `POST` | `/bosses/{bossId}/drops` | `AdminBossController::storeDrop` |
| `POST` | `/bosses/drops/{dropId}/update` | `AdminBossController::updateDrop` |
| `POST` | `/bosses/drops/{dropId}/toggle` | `AdminBossController::toggleDrop` |
| `POST` | `/bosses/drops/{dropId}/delete` | `AdminBossController::deleteDrop` |
| `POST` | `/bosses/{id}/drops/than-linh` | `AdminBossController::storeThanLinhSet` |
| `GET` | `/box-drops` | `AdminBoxDropController::index` |
| `GET` | `/box-drops/items/search` | `AdminBoxDropController::searchItems` |
| `GET` | `/box-drops/items/base-options/{tempId}` | `AdminBoxDropController::baseOptions` |
| `GET` | `/box-drops/{boxId}/edit` | `AdminBoxDropController::edit` |
| `POST` | `/box-drops/{boxId}/drops` | `AdminBoxDropController::storeDrop` |
| `POST` | `/box-drops/drops/{dropId}/update` | `AdminBoxDropController::updateDrop` |
| `POST` | `/box-drops/drops/{dropId}/toggle` | `AdminBoxDropController::toggleDrop` |
| `POST` | `/box-drops/drops/{dropId}/delete` | `AdminBoxDropController::deleteDrop` |
| `POST` | `/box-drops/{boxId}/clone` | `AdminBoxDropController::cloneDrops` |
| `GET` | `/kol-tasks` | `AdminKolTaskController::index` |
| `GET` | `/kol-tasks/items/search` | `AdminKolTaskController::searchItems` |
| `POST` | `/kol-tasks` | `AdminKolTaskController::store` |
| `POST` | `/kol-tasks/badge` | `AdminKolTaskController::updateBadge` |
| `POST` | `/kol-tasks/{id}/update` | `AdminKolTaskController::update` |
| `POST` | `/kol-tasks/{id}/toggle` | `AdminKolTaskController::toggle` |
| `POST` | `/kol-tasks/{id}/delete` | `AdminKolTaskController::delete` |
| `GET` | `/daily-tasks` | `AdminDailyTaskController::index` |
| `GET` | `/daily-tasks/items/search` | `AdminDailyTaskController::searchItems` |
| `POST` | `/daily-tasks/templates/{kind}` | `AdminDailyTaskController::storeTemplate` |
| `POST` | `/daily-tasks/templates/{kind}/{id}/update` | `AdminDailyTaskController::updateTemplate` |
| `POST` | `/daily-tasks/templates/{kind}/{id}/toggle` | `AdminDailyTaskController::toggleTemplate` |
| `POST` | `/daily-tasks/templates/{kind}/{id}/delete` | `AdminDailyTaskController::deleteTemplate` |
| `POST` | `/daily-tasks/rewards` | `AdminDailyTaskController::storeReward` |
| `POST` | `/daily-tasks/rewards/{id}/update` | `AdminDailyTaskController::updateReward` |
| `POST` | `/daily-tasks/rewards/{id}/delete` | `AdminDailyTaskController::deleteReward` |
| `GET` | `/content` | `AdminContentController::index` |
| `POST` | `/events` | `AdminContentController::storeEvent` |
| `POST` | `/events/{id}/toggle` | `AdminContentController::toggleEvent` |
| `POST` | `/events/{id}/delete` | `AdminContentController::deleteEvent` |
| `POST` | `/notifies` | `AdminContentController::storeNotify` |
| `POST` | `/notifies/{id}/delete` | `AdminContentController::deleteNotify` |
| `POST` | `/posts/{id}/status` | `AdminContentController::togglePostStatus` |
| `POST` | `/posts/{id}/pin` | `AdminContentController::togglePostPin` |
| `GET` | `/settings` | `AdminSettingsController::index` |
| `POST` | `/settings` | `AdminSettingsController::update` |
| `GET` | `/servers` | `AdminServerController::index` |
| `POST` | `/servers/{id}/update` | `AdminServerController::update` |
| `POST` | `/servers/{id}/toggle-active` | `AdminServerController::toggleActive` |
| `POST` | `/servers/{id}/toggle-maintenance` | `AdminServerController::toggleMaintenance` |
| `GET` | `/giftcodes` | `AdminGiftcodeController::index` |
| `POST` | `/giftcodes` | `AdminGiftcodeController::store` |
| `POST` | `/giftcodes/batch` | `AdminGiftcodeController::storeBatch` |
| `POST` | `/giftcodes/{id}/update` | `AdminGiftcodeController::update` |
| `POST` | `/giftcodes/{id}/toggle-public` | `AdminGiftcodeController::togglePublic` |
| `POST` | `/giftcodes/{id}/delete` | `AdminGiftcodeController::delete` |
| `GET` | `/transfers` | `AdminTransferController::index` |
| `POST` | `/transfers/{id}/approve` | `AdminTransferController::approve` |
| `POST` | `/transfers/{id}/reject` | `AdminTransferController::reject` |
| `GET` | `/packages` | `AdminTopupPackageController::index` |
| `POST` | `/packages` | `AdminTopupPackageController::store` |
| `POST` | `/packages/{id}/update` | `AdminTopupPackageController::update` |
| `POST` | `/packages/{id}/toggle` | `AdminTopupPackageController::toggle` |
| `POST` | `/packages/{id}/delete` | `AdminTopupPackageController::delete` |
| `GET` | `/recipes` | `AdminRecipeController::index` |
| `GET` | `/recipes/create` | `AdminRecipeController::create` |
| `POST` | `/recipes` | `AdminRecipeController::store` |
| `GET` | `/recipes/{id}/edit` | `AdminRecipeController::edit` |
| `POST` | `/recipes/{id}/update` | `AdminRecipeController::update` |
| `POST` | `/recipes/{id}/toggle` | `AdminRecipeController::toggle` |
| `POST` | `/recipes/{id}/delete` | `AdminRecipeController::delete` |
| `GET` | `/guides` | `AdminGuideController::index` |
| `GET` | `/guides/create` | `AdminGuideController::create` |
| `POST` | `/guides` | `AdminGuideController::store` |
| `POST` | `/guides/categories` | `AdminGuideController::storeCategory` |
| `POST` | `/guides/categories/{id}/update` | `AdminGuideController::updateCategory` |
| `POST` | `/guides/categories/{id}/delete` | `AdminGuideController::deleteCategory` |
| `GET` | `/guides/{id}/edit` | `AdminGuideController::edit` |
| `POST` | `/guides/{id}/update` | `AdminGuideController::update` |
| `POST` | `/guides/{id}/toggle` | `AdminGuideController::toggle` |
| `POST` | `/guides/{id}/clone` | `AdminGuideController::clone` |
| `POST` | `/guides/{id}/delete` | `AdminGuideController::delete` |
| `GET` | `/items` | `ItemCrudController::index` |
| `GET` | `/items/create` | `ItemCrudController::create` |
| `POST` | `/items` | `ItemCrudController::store` |
| `GET` | `/items/search` | `ItemCrudController::search` |
| `GET` | `/items/effect/{id}` | `ItemMediaController::effectImage` |
| `GET` | `/items/effect-data/{id}` | `ItemMediaController::effectData` |
| `GET` | `/items/flag-bag/{id}` | `FlagBagController::flagBag` |
| `GET` | `/items/img-by-name/{name}` | `ItemMediaController::imgByName` |
| `GET` | `/items/img-by-name-meta/{name}` | `ItemMediaController::imgByNameMeta` |
| `GET` | `/items/part-preview` | `ItemMediaController::partPreview` |
| `GET` | `/items/icon/{zoom}/{id}` | `ItemMediaController::icon` |
| `GET` | `/items/icon-meta/{id}` | `ItemMediaController::iconMeta` |
| `GET` | `/items/{id}/json` | `ItemCrudController::detailJson` |
| `GET` | `/items/{id}/edit` | `ItemCrudController::edit` |
| `POST` | `/items/{id}/update` | `ItemCrudController::update` |
| `POST` | `/items/{id}/quick-update` | `ItemCrudController::quickUpdate` |
| `POST` | `/items/{id}/options` | `ItemOptionController::addOption` |
| `POST` | `/items/{id}/options/{optId}/update` | `ItemOptionController::updateOption` |
| `POST` | `/items/{id}/options/{optId}/delete` | `ItemOptionController::deleteOption` |
| `GET` | `/item-options` | `ItemOptionController::optionTemplates` |
| `GET` | `/npcs` | `AdminNpcController::index` |
| `GET` | `/npcs/create` | `AdminNpcController::create` |
| `POST` | `/npcs` | `AdminNpcController::store` |
| `POST` | `/npcs/map-placements/{id}/toggle` | `AdminNpcController::toggleMapPlacement` |
| `GET` | `/npcs/{id}/edit` | `AdminNpcController::edit` |
| `POST` | `/npcs/{id}/update` | `AdminNpcController::update` |
| `POST` | `/npcs/{id}/delete` | `AdminNpcController::delete` |
| `GET` | `/shops` | `AdminShopController::index` |
| `POST` | `/shops` | `AdminShopController::storeShop` |
| `GET` | `/shops/items/search` | `AdminShopController::searchItems` |
| `GET` | `/shops/items/base-options/{tempId}` | `AdminShopController::baseOptions` |
| `GET` | `/shops/{id}` | `AdminShopController::show` |
| `POST` | `/shops/{id}/update` | `AdminShopController::updateShop` |
| `POST` | `/shops/{id}/toggle` | `AdminShopController::toggleShop` |
| `POST` | `/shops/{id}/delete` | `AdminShopController::deleteShop` |
| `POST` | `/shops/{shopId}/tabs` | `AdminShopController::storeTab` |
| `POST` | `/shops/tabs/{tabId}/update` | `AdminShopController::updateTab` |
| `POST` | `/shops/tabs/{tabId}/toggle` | `AdminShopController::toggleTab` |
| `POST` | `/shops/tabs/{tabId}/move` | `AdminShopController::moveTab` |
| `POST` | `/shops/tabs/{tabId}/delete` | `AdminShopController::deleteTab` |
| `POST` | `/shops/tabs/{tabId}/items` | `AdminShopController::storeItem` |
| `POST` | `/shops/items/{itemId}/update` | `AdminShopController::updateItem` |
| `POST` | `/shops/items/{itemId}/toggle-sell` | `AdminShopController::toggleItemSell` |
| `POST` | `/shops/items/{itemId}/toggle-new` | `AdminShopController::toggleItemNew` |
| `POST` | `/shops/items/{itemId}/move` | `AdminShopController::moveItem` |
| `POST` | `/shops/items/{itemId}/delete` | `AdminShopController::deleteItem` |
| `GET` | `/maps` | `AdminMapController::index` |
| `GET` | `/maps/create` | `AdminMapController::create` |
| `POST` | `/maps` | `AdminMapController::store` |
| `GET` | `/maps/items/search` | `AdminMapController::searchItems` |
| `GET` | `/maps/{id}/edit` | `AdminMapController::edit` |
| `GET` | `/maps/{id}/tile-data` | `AdminMapController::tileData` |
| `POST` | `/maps/{id}/tile-data` | `AdminMapController::saveTiles` |
| `GET` | `/maps/tileset/{tileSetId}` | `AdminMapController::tilesetImage` |
| `POST` | `/maps/{id}/update` | `AdminMapController::update` |
| `POST` | `/maps/{id}/delete` | `AdminMapController::delete` |
| `POST` | `/maps/{mapId}/drops` | `AdminMapController::storeDrop` |
| `POST` | `/maps/drops/{dropId}/update` | `AdminMapController::updateDrop` |
| `POST` | `/maps/drops/{dropId}/toggle` | `AdminMapController::toggleDrop` |
| `POST` | `/maps/drops/{dropId}/delete` | `AdminMapController::deleteDrop` |
| `GET` | `/tasks` | `AdminTaskController::index` |
| `POST` | `/tasks/main` | `AdminTaskController::storeMain` |
| `POST` | `/tasks/main/{id}/update` | `AdminTaskController::updateMain` |
| `POST` | `/tasks/main/{id}/delete` | `AdminTaskController::deleteMain` |
| `POST` | `/tasks/main/{id}/subs` | `AdminTaskController::storeSub` |
| `POST` | `/tasks/subs/{id}/update` | `AdminTaskController::updateSub` |
| `POST` | `/tasks/subs/{id}/delete` | `AdminTaskController::deleteSub` |
| `POST` | `/tasks/subs/{id}/move` | `AdminTaskController::moveSub` |
| `POST` | `/item-options` | `ItemOptionController::storeTemplate` |
| `POST` | `/item-options/{id}/update` | `ItemOptionController::updateTemplate` |
| `POST` | `/item-options/{id}/delete` | `ItemOptionController::deleteTemplate` |
| `GET` | `/item-options/{id}/items` | `ItemOptionController::itemsUsingTemplate` |
| `GET` | `/forum` | `ForumController::index` |
| `GET` | `/forum/create` | `ForumController::create` |
| `POST` | `/forum/upload-image` | `ForumController::uploadImage` |
| `GET` | `/forum/{id}` | `ForumController::show` |
| `GET` | `/forum/{id}/edit` | `ForumController::edit` |
| `POST` | `/forum/{id}/update` | `ForumController::update` |
| `GET` | `/forum/{id}/comments` | `ForumController::comments` |
| `POST` | `/forum` | `ForumController::store` |
| `POST` | `/forum/{id}/comment` | `ForumController::comment` |
| `POST` | `/forum/{id}/like` | `ForumController::like` |
| `POST` | `/forum/{id}/pin` | `ForumController::pin` |
| `POST` | `/forum/{id}/delete` | `ForumController::delete` |
| `POST` | `/forum/comment/{commentId}/delete` | `ForumController::deleteComment` |