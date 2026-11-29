<h1><?= e($title) ?> — Đang ở trang <?= $paginator->page() ?>/<?= $paginator->totalPages() ?></h1>

<style>
    .pagination-list { list-style: none; display: flex; gap: 6px; padding: 0; }
    .page-link { display: inline-block; padding: 6px 12px; border: 1px solid #444; border-radius: 4px; text-decoration: none; color: #222; }
    .page-item.active .page-link { background: #ea580c; color: #fff; border-color: #ea580c; }
    .page-item.disabled .page-link { border: none; color: #888; }
</style>

<?= $paginator->render(url('/')) ?>