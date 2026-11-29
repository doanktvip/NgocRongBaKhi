<section style="text-align: center; padding: 64px 16px;">
    <h1><?= e((string)($status ?? 404)) ?></h1>
    <p><?= e($message ?? 'Trang không tồn tại.') ?></p>
    <p><a href="<?= url('/') ?>">Quay về Trang chủ</a></p>
</section>