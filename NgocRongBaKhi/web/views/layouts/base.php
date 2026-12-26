<?php
$siteName  = (string) setting('ServerName', env('APP_NAME', config('brand.name', 'Ngọc Rồng Bá Khí')));
$pageTitle = $title ?? setting('Title', $siteName);
$metaDesc  = $description ?? setting('Description', '');
$metaKey   = $keywords ?? setting('Keywords', '');
$flashOk   = \App\Core\Flash::get('success');
$flashErr  = \App\Core\Flash::get('error');
$appUrlCfg = rtrim(trim((string) env('APP_URL', '')), '/');
if ($appUrlCfg === '' || preg_match('#^https?://#i', $appUrlCfg) !== 1) {
    $hostHdr = trim((string) \App\Core\Request::header('Host', 'localhost'));
    $appUrlCfg = (\App\Core\Request::isHttps() ? 'https://' : 'http://') . ($hostHdr !== '' ? $hostHdr : 'localhost');
}
$canonicalUrl = $canonical ?? ($appUrlCfg . url(\App\Core\Request::path()));
$ogImageUrl   = $ogImage ?? ($appUrlCfg . asset('img/1.png'));
$ogTypeVal    = $ogType ?? 'website';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <?php if ($metaDesc !== ''): ?>
        <meta name="description" content="<?= e($metaDesc) ?>">
    <?php endif; ?>
    <?php if ($metaKey !== ''): ?>
        <meta name="keywords" content="<?= e($metaKey) ?>">
    <?php endif; ?>
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:type" content="<?= e($ogTypeVal) ?>">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <?php if ($metaDesc !== ''): ?>
        <meta property="og:description" content="<?= e($metaDesc) ?>">
    <?php endif; ?>
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= e($ogImageUrl) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <?php if ($metaDesc !== ''): ?>
        <meta name="twitter:description" content="<?= e($metaDesc) ?>">
    <?php endif; ?>
    <meta name="twitter:image" content="<?= e($ogImageUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Chakra+Petch:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layouts/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layouts/footer.css') ?>">
    <script src="<?= asset('js/app.js') ?>" defer></script>
    <script src="<?= asset('js/favicon.js') ?>" data-base="<?= e(url('assets/img/')) ?>" data-count="<?= (int) config('ui.favicon_count', 7) ?>" data-interval="<?= (int) config('ui.favicon_interval_ms', 1000) ?>" defer></script>
    <?php foreach ($styles ?? [] as $css): ?>
        <link rel="stylesheet" href="<?= asset($css) ?>">
    <?php endforeach; ?>
    <?= \App\Services\InlineIconSheet::renderStyleTag() ?>
</head>
<body>
    <?php \App\Core\View::partial('layouts/header', get_defined_vars()); ?>

    <main>
        <?php if ($flashOk || $flashErr): ?>
            <div class="container">
                <?php if ($flashOk): ?>
                    <div class="alert alert--success" role="status"><?= e($flashOk) ?></div>
                <?php endif; ?>
                <?php if ($flashErr): ?>
                    <div class="alert alert--error" role="alert"><?= e($flashErr) ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <?php \App\Core\View::partial('layouts/footer', get_defined_vars()); ?>

    <?php foreach ($scripts ?? [] as $js): ?>
        <script src="<?= asset($js) ?>" defer></script>
    <?php endforeach; ?>
<div id="confirm-modal" class="modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title">
    <div class="modal">
        <h3 id="confirm-modal-title" class="modal__title">Xác nhận thao tác</h3>
        <p id="confirm-modal-body" class="modal__body"></p>
        <div class="modal__actions">
            <button id="confirm-modal-cancel" class="btn btn--ghost" type="button">Hủy</button>
            <button id="confirm-modal-ok" class="btn btn--primary" type="button">Xác nhận</button>
        </div>
    </div>
</div>

<?php if (is_admin() && !\App\Services\AuthService::isAdminPinVerified()): ?>
<div id="admin-pin-modal" class="modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="admin-pin-modal-title">
    <div class="modal modal--pin">
        <h3 id="admin-pin-modal-title" class="modal__title">Xác thực mã PIN Admin</h3>
        <p class="modal__body">Nhập mã PIN 6 chữ số để truy cập khu vực quản trị.</p>
        <form method="POST" action="<?= url('/admin/pin') ?>">
            <?= csrf_field() ?>
            <div class="modal__pin-field">
                <label class="modal__pin-label" for="admin-pin-input">Mã PIN</label>
                <input id="admin-pin-input" name="pin" type="password" inputmode="numeric" maxlength="6" pattern="\d{6}" class="modal__pin-input" placeholder="••••••" autocomplete="one-time-code" required>
            </div>
            <div class="modal__actions">
                <button id="admin-pin-modal-cancel" class="btn btn--ghost" type="button">Hủy</button>
                <button type="submit" class="btn btn--primary">Xác nhận</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="<?= asset('js/confirm-modal.js') ?>" defer></script>
</body>
</html>