<section class="auth-page container">
    <div class="auth-card card" style="text-align: center;">
        <h1 class="auth-card__title"><?= e($heading) ?></h1>
        <p class="auth-card__sub"><?= e($sub) ?></p>

        <form method="POST" action="<?= e($actionUrl) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="uid" value="<?= (int) $uid ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <button class="btn btn--danger" type="submit">Xác nhận hủy yêu cầu</button>
        </form>
    </div>
</section>
