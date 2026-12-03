<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Hệ thống đang bảo trì') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Chakra+Petch:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages/error.css') ?>">
</head>
<body>
    <section class="error-page" data-tone="accent" style="min-height: 100vh; display: flex; align-items: center;">
        <div class="container">
            <div class="error-card">
                <div class="error-card__glow" aria-hidden="true"></div>

                <div id="maint-secret-trigger" class="error-badge" style="cursor: default; user-select: none;">
                    <img src="<?= asset('img/4.png') ?>" alt="" class="error-badge__orb" width="18" height="18" aria-hidden="true">
                    <span>MÃ LỖI 503 &bull; BẢO TRÌ HỆ THỐNG</span>
                </div>

                <div class="error-code" aria-hidden="true">503</div>

                <h1 class="error-title">Website đang bảo trì nâng cấp!</h1>

                <p class="error-desc">
                    <?= e($serverName ?? 'Ngọc Rồng Bá Khí') ?> đang tạm đóng để nâng cấp và tối ưu hệ thống. Vui lòng quay lại sau ít phút.
                </p>

                <?php if (!empty($fanpage) || !empty($group) || !empty($zalo)): ?>
                    <div class="error-actions">
                        <?php if (!empty($fanpage)): ?>
                            <a class="btn btn--primary" href="<?= e($fanpage) ?>" target="_blank" rel="noopener noreferrer">Fanpage</a>
                        <?php endif; ?>
                        <?php if (!empty($group)): ?>
                            <a class="btn btn--ghost" href="<?= e($group) ?>" target="_blank" rel="noopener noreferrer">Group Cộng đồng</a>
                        <?php endif; ?>
                        <?php if (!empty($zalo)): ?>
                            <a class="btn btn--ghost" href="<?= e($zalo) ?>" target="_blank" rel="noopener noreferrer">Nhóm Zalo</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <script>
        (function () {
            const trigger = document.getElementById('maint-secret-trigger');
            if (!trigger) return;
            let clicks = 0;
            let timer = null;
            trigger.addEventListener('click', function () {
                clicks += 1;
                clearTimeout(timer);
                if (clicks >= 5) {
                    window.location.href = <?= json_encode(url('/login')) ?>;
                    return;
                }
                timer = setTimeout(function () { clicks = 0; }, 1500);
            });
        })();
    </script>
</body>
</html>
