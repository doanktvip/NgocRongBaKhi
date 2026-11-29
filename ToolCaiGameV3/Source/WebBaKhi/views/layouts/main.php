<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? env('APP_NAME', 'Ngọc Rồng Ba Khí')) ?></title>
</head>
<body>
    <main>
        <?= $content ?>
    </main>
</body>
</html>