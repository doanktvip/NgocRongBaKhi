<?php

use App\Core\Router;
use App\Controllers\AccountController;
use App\Controllers\Admin\AdminAccountController;
use App\Controllers\Admin\AdminAuditController;
use App\Controllers\Admin\AdminContentController;
use App\Controllers\Admin\AdminDashboardController;
use App\Controllers\Admin\AdminGiftcodeController;
use App\Controllers\Admin\AdminGuideController;
use App\Controllers\Admin\FlagBagController;
use App\Controllers\Admin\ItemCrudController;
use App\Controllers\Admin\ItemMediaController;
use App\Controllers\Admin\ItemOptionController;
use App\Controllers\Admin\AdminRecipeController;
use App\Controllers\Admin\AdminServerController;
use App\Controllers\Admin\AdminSettingsController;
use App\Controllers\Admin\AdminSyncController;
use App\Controllers\Admin\AdminTopupPackageController;
use App\Controllers\Admin\AdminBossController;
use App\Controllers\Admin\AdminBoxDropController;
use App\Controllers\Admin\AdminDailyTaskController;
use App\Controllers\Admin\AdminKolTaskController;
use App\Controllers\Admin\AdminTaskController;
use App\Controllers\Admin\AdminTransferController;
use App\Controllers\Admin\AdminNpcController;
use App\Controllers\Admin\AdminShopController;
use App\Controllers\Admin\AdminMapController;
use App\Controllers\AuthController;
use App\Controllers\DownloadController;
use App\Controllers\ForumController;
use App\Controllers\GiftcodeController;
use App\Controllers\GuideController;
use App\Controllers\HomeController;
use App\Controllers\PasswordResetController;
use App\Controllers\PinController;
use App\Controllers\RankingController;
use App\Controllers\SepayWebhookController;
use App\Controllers\SitemapController;
use App\Controllers\TopupController;
use App\Middlewares\AdminMiddleware;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\GuestMiddleware;
use App\Middlewares\RateLimitMiddleware;

// Trang chủ
Router::get('/', [HomeController::class, 'index']);
Router::get('/sitemap.xml', [SitemapController::class, 'index']);

// Bảng xếp hạng
Router::get('/ranking', [RankingController::class, 'index']);

// Tải game
Router::get('/download', [DownloadController::class, 'index']);

// Giftcode công khai
Router::get('/giftcode', [GiftcodeController::class, 'index']);

// Cẩm nang Hướng dẫn công khai
Router::get('/guide', [GuideController::class, 'index']);
Router::get('/guide/search', [GuideController::class, 'search'], [RateLimitMiddleware::forumSearch()]);
Router::get('/guide/{slug}', [GuideController::class, 'show']);

// Xác thực tài khoản
Router::get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
Router::post('/login', [AuthController::class, 'login'], [GuestMiddleware::class, RateLimitMiddleware::login()]);

Router::get('/register', [AuthController::class, 'showRegister'], [GuestMiddleware::class]);
Router::post('/register', [AuthController::class, 'register'], [GuestMiddleware::class, RateLimitMiddleware::register()]);

Router::get('/forgot-password', [PasswordResetController::class, 'showForgotPassword'], [GuestMiddleware::class]);
Router::post('/forgot-password', [PasswordResetController::class, 'forgotPassword'], [GuestMiddleware::class, RateLimitMiddleware::forgotPassword()]);
Router::get('/forgot-password/waiting', [PasswordResetController::class, 'showForgotWaiting'], [GuestMiddleware::class]);
Router::get('/forgot-password/status', [PasswordResetController::class, 'forgotStatus'], [GuestMiddleware::class]);
Router::get('/reset-password/confirm', [PasswordResetController::class, 'confirmResetPassword']);
Router::post('/reset-password/confirm', [PasswordResetController::class, 'processConfirmResetPassword'], [RateLimitMiddleware::sensitive()]);
Router::get('/reset-password/cancel', [PasswordResetController::class, 'showCancelResetPassword']);
Router::post('/reset-password/cancel', [PasswordResetController::class, 'processCancelResetPassword'], [RateLimitMiddleware::sensitive()]);
Router::get('/pin-reset/waiting', [PinController::class, 'showPinWaiting'], [AuthMiddleware::class]);
Router::get('/pin-reset/status', [PinController::class, 'pinResetStatus'], [AuthMiddleware::class]);
Router::get('/pin-reset/confirm', [PinController::class, 'confirmResetPin']);
Router::post('/pin-reset/confirm', [PinController::class, 'processConfirmResetPin'], [RateLimitMiddleware::sensitive()]);
Router::get('/pin-reset', [PinController::class, 'showResetPin']);
Router::post('/pin-reset', [PinController::class, 'processResetPin'], [RateLimitMiddleware::sensitive()]);
Router::get('/pin-reset/cancel', [PinController::class, 'showCancelPinResetEmail']);
Router::post('/pin-reset/cancel', [PinController::class, 'processCancelPinResetEmail'], [RateLimitMiddleware::sensitive()]);
Router::get('/reset-password', [PasswordResetController::class, 'showResetPassword']);
Router::post('/reset-password', [PasswordResetController::class, 'resetPassword'], [RateLimitMiddleware::sensitive()]);
Router::post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);

// Webhook thanh toán SePay (đã miễn CSRF qua CsrfMiddleware, xác thực bằng Authorization: Apikey)
Router::post('/api/webhook/sepay', [SepayWebhookController::class, 'handle']);

// Nạp VNĐ & Quy đổi Hồng Ngọc (cho phép khách xem trước bảng giá quy đổi)
Router::get('/topup', [TopupController::class, 'index']);
Router::group(['prefix' => '/topup', 'middleware' => AuthMiddleware::class], function () {
    Router::post('/exchange', [TopupController::class, 'exchange'], [RateLimitMiddleware::sensitive()]);
    Router::get('/status', [TopupController::class, 'status']);
});

// Hồ sơ tài khoản
Router::group(['prefix' => '/account', 'middleware' => AuthMiddleware::class], function () {
    Router::get('/', [AccountController::class, 'index']);
    Router::post('/activate', [AccountController::class, 'activate'], [RateLimitMiddleware::sensitive()]);
    Router::post('/password', [AccountController::class, 'changePassword'], [RateLimitMiddleware::sensitive()]);
    Router::post('/email', [AccountController::class, 'updateEmail'], [RateLimitMiddleware::sensitive()]);
    Router::post('/pin', [PinController::class, 'updatePin'], [RateLimitMiddleware::pinVerify()]);
    Router::post('/pin/verify', [PinController::class, 'verifyPinSession'], [RateLimitMiddleware::pinVerify()]);
    Router::post('/pin/lock', [PinController::class, 'lockPin']);
    Router::post('/pin/reset-request', [PinController::class, 'requestPinReset'], [RateLimitMiddleware::sensitive()]);
    Router::post('/pin/reset-cancel', [PinController::class, 'cancelPinReset'], [RateLimitMiddleware::pinVerify()]);
    Router::post('/password-reset/cancel', [AccountController::class, 'cancelPasswordReset'], [RateLimitMiddleware::sensitive()]);
});

// Xác thực PIN Admin
Router::get('/admin/pin', [PinController::class, 'showAdminPin'], [AuthMiddleware::class]);
Router::post('/admin/pin', [PinController::class, 'verifyAdminPin'], [AuthMiddleware::class, RateLimitMiddleware::pinVerify()]);

// Khu vực Quản trị
Router::group(['prefix' => '/admin', 'middleware' => AdminMiddleware::class], function () {
    Router::get('/', [AdminDashboardController::class, 'index']);

    Router::get('/sync', [AdminSyncController::class, 'index']);
    Router::post('/sync/push', [AdminSyncController::class, 'push'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/audit-logs', [AdminAuditController::class, 'index']);

    Router::get('/accounts', [AdminAccountController::class, 'index']);
    Router::get('/accounts/{id}', [AdminAccountController::class, 'show']);
    Router::post('/accounts/{id}/ban', [AdminAccountController::class, 'toggleBan'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/accounts/{id}/active', [AdminAccountController::class, 'toggleActive'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/accounts/{id}/balance', [AdminAccountController::class, 'adjustBalance'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/accounts/{id}/reset-pin', [AdminAccountController::class, 'resetPin'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/accounts/{id}/send-gift', [AdminAccountController::class, 'sendGift'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/bosses', [AdminBossController::class, 'index']);
    Router::get('/bosses/create', [AdminBossController::class, 'create']);
    Router::post('/bosses', [AdminBossController::class, 'store'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/bosses/items/search', [AdminBossController::class, 'searchItems']);
    Router::get('/bosses/{id}/edit', [AdminBossController::class, 'edit']);
    Router::post('/bosses/{id}/update', [AdminBossController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/bosses/{id}/toggle', [AdminBossController::class, 'toggle'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/bosses/{id}/delete', [AdminBossController::class, 'delete'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/bosses/{bossId}/drops', [AdminBossController::class, 'storeDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/bosses/drops/{dropId}/update', [AdminBossController::class, 'updateDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/bosses/drops/{dropId}/toggle', [AdminBossController::class, 'toggleDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/bosses/drops/{dropId}/delete', [AdminBossController::class, 'deleteDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/bosses/{id}/drops/than-linh', [AdminBossController::class, 'storeThanLinhSet'], [RateLimitMiddleware::adminWrite()]);

    // Quản lý Drop Hộp Quà (item_box_drop_template, type = 18)
    Router::get('/box-drops', [AdminBoxDropController::class, 'index']);
    Router::get('/box-drops/items/search', [AdminBoxDropController::class, 'searchItems']);
    Router::get('/box-drops/items/base-options/{tempId}', [AdminBoxDropController::class, 'baseOptions']);
    Router::get('/box-drops/{boxId}/edit', [AdminBoxDropController::class, 'edit']);
    Router::post('/box-drops/{boxId}/drops', [AdminBoxDropController::class, 'storeDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/box-drops/drops/{dropId}/update', [AdminBoxDropController::class, 'updateDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/box-drops/drops/{dropId}/toggle', [AdminBoxDropController::class, 'toggleDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/box-drops/drops/{dropId}/delete', [AdminBoxDropController::class, 'deleteDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/box-drops/{boxId}/clone', [AdminBoxDropController::class, 'cloneDrops'], [RateLimitMiddleware::adminWrite()]);

    // Quản lý Nhiệm vụ KOL Theo Tháng (task_kol_template + Danh hiệu KOL #1297)
    Router::get('/kol-tasks', [AdminKolTaskController::class, 'index']);
    Router::get('/kol-tasks/items/search', [AdminKolTaskController::class, 'searchItems']);
    Router::post('/kol-tasks', [AdminKolTaskController::class, 'store'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/kol-tasks/badge', [AdminKolTaskController::class, 'updateBadge'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/kol-tasks/{id}/update', [AdminKolTaskController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/kol-tasks/{id}/toggle', [AdminKolTaskController::class, 'toggle'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/kol-tasks/{id}/delete', [AdminKolTaskController::class, 'delete'], [RateLimitMiddleware::adminWrite()]);

    // Quản lý Nhiệm vụ Hằng ngày (Bò Mộng), Nhiệm vụ Bang hội và Phần thưởng
    Router::get('/daily-tasks', [AdminDailyTaskController::class, 'index']);
    Router::get('/daily-tasks/items/search', [AdminDailyTaskController::class, 'searchItems']);
    Router::post('/daily-tasks/templates/{kind}', [AdminDailyTaskController::class, 'storeTemplate'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/daily-tasks/templates/{kind}/{id}/update', [AdminDailyTaskController::class, 'updateTemplate'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/daily-tasks/templates/{kind}/{id}/toggle', [AdminDailyTaskController::class, 'toggleTemplate'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/daily-tasks/templates/{kind}/{id}/delete', [AdminDailyTaskController::class, 'deleteTemplate'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/daily-tasks/rewards', [AdminDailyTaskController::class, 'storeReward'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/daily-tasks/rewards/{id}/update', [AdminDailyTaskController::class, 'updateReward'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/daily-tasks/rewards/{id}/delete', [AdminDailyTaskController::class, 'deleteReward'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/content', [AdminContentController::class, 'index']);
    Router::post('/events', [AdminContentController::class, 'storeEvent'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/events/{id}/toggle', [AdminContentController::class, 'toggleEvent'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/events/{id}/delete', [AdminContentController::class, 'deleteEvent'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/notifies', [AdminContentController::class, 'storeNotify'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/notifies/{id}/delete', [AdminContentController::class, 'deleteNotify'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/posts/{id}/status', [AdminContentController::class, 'togglePostStatus'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/posts/{id}/pin', [AdminContentController::class, 'togglePostPin'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/settings', [AdminSettingsController::class, 'index']);
    Router::post('/settings', [AdminSettingsController::class, 'update'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/servers', [AdminServerController::class, 'index']);
    Router::post('/servers/{id}/update', [AdminServerController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/servers/{id}/toggle-active', [AdminServerController::class, 'toggleActive'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/servers/{id}/toggle-maintenance', [AdminServerController::class, 'toggleMaintenance'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/giftcodes', [AdminGiftcodeController::class, 'index']);
    Router::post('/giftcodes', [AdminGiftcodeController::class, 'store'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/giftcodes/batch', [AdminGiftcodeController::class, 'storeBatch'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/giftcodes/{id}/update', [AdminGiftcodeController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/giftcodes/{id}/toggle-public', [AdminGiftcodeController::class, 'togglePublic'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/giftcodes/{id}/delete', [AdminGiftcodeController::class, 'delete'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/transfers', [AdminTransferController::class, 'index']);
    Router::post('/transfers/{id}/approve', [AdminTransferController::class, 'approve'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/transfers/{id}/reject', [AdminTransferController::class, 'reject'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/packages', [AdminTopupPackageController::class, 'index']);
    Router::post('/packages', [AdminTopupPackageController::class, 'store'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/packages/{id}/update', [AdminTopupPackageController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/packages/{id}/toggle', [AdminTopupPackageController::class, 'toggle'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/packages/{id}/delete', [AdminTopupPackageController::class, 'delete'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/recipes', [AdminRecipeController::class, 'index']);
    Router::get('/recipes/create', [AdminRecipeController::class, 'create']);
    Router::post('/recipes', [AdminRecipeController::class, 'store'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/recipes/{id}/edit', [AdminRecipeController::class, 'edit']);
    Router::post('/recipes/{id}/update', [AdminRecipeController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/recipes/{id}/toggle', [AdminRecipeController::class, 'toggle'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/recipes/{id}/delete', [AdminRecipeController::class, 'delete'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/guides', [AdminGuideController::class, 'index']);
    Router::get('/guides/create', [AdminGuideController::class, 'create']);
    Router::post('/guides', [AdminGuideController::class, 'store'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/guides/categories', [AdminGuideController::class, 'storeCategory'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/guides/categories/{id}/update', [AdminGuideController::class, 'updateCategory'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/guides/categories/{id}/delete', [AdminGuideController::class, 'deleteCategory'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/guides/{id}/edit', [AdminGuideController::class, 'edit']);
    Router::post('/guides/{id}/update', [AdminGuideController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/guides/{id}/toggle', [AdminGuideController::class, 'toggle'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/guides/{id}/clone', [AdminGuideController::class, 'clone'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/guides/{id}/delete', [AdminGuideController::class, 'delete'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/items', [ItemCrudController::class, 'index']);
    Router::get('/items/create', [ItemCrudController::class, 'create']);
    Router::post('/items', [ItemCrudController::class, 'store'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/items/search', [ItemCrudController::class, 'search']);
    Router::get('/items/effect/{id}', [ItemMediaController::class, 'effectImage']);
    Router::get('/items/effect-data/{id}', [ItemMediaController::class, 'effectData']);
    Router::get('/items/flag-bag/{id}', [FlagBagController::class, 'flagBag']);
    Router::get('/items/img-by-name/{name}', [ItemMediaController::class, 'imgByName']);
    Router::get('/items/img-by-name-meta/{name}', [ItemMediaController::class, 'imgByNameMeta']);
    Router::get('/items/part-preview', [ItemMediaController::class, 'partPreview']);
    Router::get('/items/icon/{zoom}/{id}', [ItemMediaController::class, 'icon']);
    Router::get('/items/icon-meta/{id}', [ItemMediaController::class, 'iconMeta']);
    Router::get('/items/{id}/json', [ItemCrudController::class, 'detailJson']);
    Router::get('/items/{id}/edit', [ItemCrudController::class, 'edit']);
    Router::post('/items/{id}/update', [ItemCrudController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/items/{id}/quick-update', [ItemCrudController::class, 'quickUpdate'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/items/{id}/options', [ItemOptionController::class, 'addOption'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/items/{id}/options/{optId}/update', [ItemOptionController::class, 'updateOption'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/items/{id}/options/{optId}/delete', [ItemOptionController::class, 'deleteOption'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/item-options', [ItemOptionController::class, 'optionTemplates']);

    // Quản lý NPC
    Router::get('/npcs', [AdminNpcController::class, 'index']);
    Router::get('/npcs/create', [AdminNpcController::class, 'create']);
    Router::post('/npcs', [AdminNpcController::class, 'store'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/npcs/map-placements/{id}/toggle', [AdminNpcController::class, 'toggleMapPlacement'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/npcs/{id}/edit', [AdminNpcController::class, 'edit']);
    Router::post('/npcs/{id}/update', [AdminNpcController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/npcs/{id}/delete', [AdminNpcController::class, 'delete'], [RateLimitMiddleware::adminWrite()]);

    // Quản lý Shop (để route tĩnh trước {id})
    Router::get('/shops', [AdminShopController::class, 'index']);
    Router::post('/shops', [AdminShopController::class, 'storeShop'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/shops/items/search', [AdminShopController::class, 'searchItems']);
    Router::get('/shops/items/base-options/{tempId}', [AdminShopController::class, 'baseOptions']);
    Router::get('/shops/{id}', [AdminShopController::class, 'show']);
    Router::post('/shops/{id}/update', [AdminShopController::class, 'updateShop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/{id}/toggle', [AdminShopController::class, 'toggleShop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/{id}/delete', [AdminShopController::class, 'deleteShop'], [RateLimitMiddleware::adminWrite()]);

    // Tab trong Shop
    Router::post('/shops/{shopId}/tabs', [AdminShopController::class, 'storeTab'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/tabs/{tabId}/update', [AdminShopController::class, 'updateTab'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/tabs/{tabId}/toggle', [AdminShopController::class, 'toggleTab'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/tabs/{tabId}/move', [AdminShopController::class, 'moveTab'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/tabs/{tabId}/delete', [AdminShopController::class, 'deleteTab'], [RateLimitMiddleware::adminWrite()]);

    // Vật phẩm trong Tab Shop
    Router::post('/shops/tabs/{tabId}/items', [AdminShopController::class, 'storeItem'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/items/{itemId}/update', [AdminShopController::class, 'updateItem'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/items/{itemId}/toggle-sell', [AdminShopController::class, 'toggleItemSell'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/items/{itemId}/toggle-new', [AdminShopController::class, 'toggleItemNew'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/items/{itemId}/move', [AdminShopController::class, 'moveItem'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/shops/items/{itemId}/delete', [AdminShopController::class, 'deleteItem'], [RateLimitMiddleware::adminWrite()]);

    // Quản lý Map & rớt đồ quái (mob_drop_template)
    Router::get('/maps', [AdminMapController::class, 'index']);
    Router::get('/maps/create', [AdminMapController::class, 'create']);
    Router::post('/maps', [AdminMapController::class, 'store'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/maps/items/search', [AdminMapController::class, 'searchItems']);
    Router::get('/maps/{id}/edit', [AdminMapController::class, 'edit']);
    Router::get('/maps/{id}/tile-data', [AdminMapController::class, 'tileData']);
    Router::post('/maps/{id}/tile-data', [AdminMapController::class, 'saveTiles'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/maps/tileset/{tileSetId}', [AdminMapController::class, 'tilesetImage']);
    Router::post('/maps/{id}/update', [AdminMapController::class, 'update'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/maps/{id}/delete', [AdminMapController::class, 'delete'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/maps/{mapId}/drops', [AdminMapController::class, 'storeDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/maps/drops/{dropId}/update', [AdminMapController::class, 'updateDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/maps/drops/{dropId}/toggle', [AdminMapController::class, 'toggleDrop'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/maps/drops/{dropId}/delete', [AdminMapController::class, 'deleteDrop'], [RateLimitMiddleware::adminWrite()]);

    Router::get('/tasks', [AdminTaskController::class, 'index']);
    Router::post('/tasks/main', [AdminTaskController::class, 'storeMain'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/tasks/main/{id}/update', [AdminTaskController::class, 'updateMain'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/tasks/main/{id}/delete', [AdminTaskController::class, 'deleteMain'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/tasks/main/{id}/subs', [AdminTaskController::class, 'storeSub'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/tasks/subs/{id}/update', [AdminTaskController::class, 'updateSub'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/tasks/subs/{id}/delete', [AdminTaskController::class, 'deleteSub'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/tasks/subs/{id}/move', [AdminTaskController::class, 'moveSub'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/item-options', [ItemOptionController::class, 'storeTemplate'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/item-options/{id}/update', [ItemOptionController::class, 'updateTemplate'], [RateLimitMiddleware::adminWrite()]);
    Router::post('/item-options/{id}/delete', [ItemOptionController::class, 'deleteTemplate'], [RateLimitMiddleware::adminWrite()]);
    Router::get('/item-options/{id}/items', [ItemOptionController::class, 'itemsUsingTemplate']);
});

// Diễn đàn
Router::get('/forum', [ForumController::class, 'index']);
Router::get('/forum/create', [ForumController::class, 'create'], [AuthMiddleware::class]);
Router::post('/forum/upload-image', [ForumController::class, 'uploadImage'], [AdminMiddleware::class, RateLimitMiddleware::forumUpload()]);
Router::get('/forum/{id}', [ForumController::class, 'show']);
Router::get('/forum/{id}/edit', [ForumController::class, 'edit'], [AuthMiddleware::class]);
Router::post('/forum/{id}/update', [ForumController::class, 'update'], [AuthMiddleware::class, RateLimitMiddleware::forumPost()]);
Router::get('/forum/{id}/comments', [ForumController::class, 'comments'], [RateLimitMiddleware::forumReadComments()]);
Router::post('/forum', [ForumController::class, 'store'], [AuthMiddleware::class, RateLimitMiddleware::forumPost()]);
Router::post('/forum/{id}/comment', [ForumController::class, 'comment'], [AuthMiddleware::class, RateLimitMiddleware::forumComment()]);
Router::post('/forum/{id}/like', [ForumController::class, 'like'], [AuthMiddleware::class, RateLimitMiddleware::forumLike()]);
Router::post('/forum/{id}/pin', [ForumController::class, 'pin'], [AdminMiddleware::class]);
Router::post('/forum/{id}/delete', [ForumController::class, 'delete'], [AuthMiddleware::class, RateLimitMiddleware::forumDelete()]);
Router::post('/forum/comment/{commentId}/delete', [ForumController::class, 'deleteComment'], [AuthMiddleware::class, RateLimitMiddleware::forumDelete()]);
