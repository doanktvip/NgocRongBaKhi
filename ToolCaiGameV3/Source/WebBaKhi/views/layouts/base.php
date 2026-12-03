<?php
$pageTitle = $title ?? setting('Title', env('APP_NAME', config('brand.name', 'Ngọc Rồng Bá Khí')));
$metaDesc  = $description ?? setting('Description', '');
$metaKey   = $keywords ?? setting('Keywords', '');
$flashOk   = \App\Core\Flash::get('success');
$flashErr  = \App\Core\Flash::get('error');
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Chakra+Petch:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layouts/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layouts/footer.css') ?>">
    <script src="<?= asset('js/app.js') ?>" defer></script>
    <script src="<?= asset('js/favicon.js') ?>" data-base="<?= e(url('assets/img/')) ?>" data-count="<?= (int) config('ui.favicon_count', 7) ?>" data-interval="<?= (int) config('ui.favicon_interval_ms', 1000) ?>"></script>
    <?php foreach ($styles ?? [] as $css): ?>
        <link rel="stylesheet" href="<?= asset($css) ?>">
    <?php endforeach; ?>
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
        <script src="<?= asset($js) ?>"></script>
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

<script src="<?= asset('js/confirm-modal.js') ?>"></script>
</body>
</html>