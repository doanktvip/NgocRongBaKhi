<section class="container">
    <h1><?= e($title) ?> — Đang ở trang <?= $paginator->page() ?>/<?= $paginator->totalPages() ?></h1>

    <?= $paginator->render(url('/')) ?>
</section>