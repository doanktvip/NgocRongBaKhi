<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? env('APP_NAME', 'Ngọc Rồng Ba Khí')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Chakra+Petch:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <script src="<?= asset('js/app.js') ?>" defer></script>
    <script src="<?= asset('js/favicon.js') ?>" data-base="<?= asset('img/') ?>" data-count="7" data-interval="1000"></script>
    <?php foreach ($styles ?? [] as $css): ?>
        <link rel="stylesheet" href="<?= asset($css) ?>">
    <?php endforeach; ?>
</head>
<body>
    <?php \App\Core\View::partial('layouts/header', get_defined_vars()); ?>

    <main>
        <?= $content ?>
    </main>

    <?php \App\Core\View::partial('layouts/footer', get_defined_vars()); ?>

    <?php foreach ($scripts ?? [] as $js): ?>
        <script src="<?= asset($js) ?>"></script>
    <?php endforeach; ?>
</body>
</html>