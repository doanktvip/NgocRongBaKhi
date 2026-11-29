<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? env('APP_NAME', 'Ngọc Rồng Ba Khí')) ?></title>
    <script src="<?= asset('js/favicon.js') ?>" data-base="<?= asset('img/') ?>" data-count="7" data-interval="400"></script>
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