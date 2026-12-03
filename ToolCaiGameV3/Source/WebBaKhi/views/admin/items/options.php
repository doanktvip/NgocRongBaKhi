<?php
$queryArgs = array_filter([
    'q'    => $keyword !== '' ? $keyword : null,
    'type' => $type !== null ? (string) $type : null,
], static fn ($v) => $v !== null);
$baseUrl = url('/admin/item-options' . (!empty($queryArgs) ? '?' . http_build_query($queryArgs) : ''));
?>

<div class="card" style="margin-bottom: 18px;">
    <form method="GET" action="<?= e(url('/admin/item-options')) ?>" class="grid grid--3" style="gap: 10px; align-items: end;">
        <div class="form-group">
            <label class="form-label" for="opt-q">Tìm kiếm</label>
            <input id="opt-q" class="form-input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="ID hoặc tên chỉ số...">
        </div>
        <div class="form-group">
            <label class="form-label" for="opt-type">Loại (type)</label>
            <input id="opt-type" class="form-input" type="number" name="type" min="0" value="<?= $type !== null ? (int) $type : '' ?>" placeholder="Tất cả">
        </div>
        <div style="display: flex; gap: 8px;">
            <button class="btn btn--primary" type="submit">Lọc</button>
            <a class="btn btn--ghost" href="<?= e(url('/admin/item-options')) ?>">Đặt lại</a>
        </div>
    </form>
</div>

<div class="card">
    <h2 class="card__title">Chỉ số Option Template (<?= number_format((int) $total) ?>)</h2>
    <?php if (empty($options)): ?>
        <p class="text-muted">Không có chỉ số nào khớp bộ lọc.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên hiển thị (name)</th>
                        <th>Loại (type)</th>
                        <th>Số vật phẩm đang dùng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($options as $opt): ?>
                        <tr>
                            <td class="tabular">#<?= (int) $opt['id'] ?></td>
                            <td><code><?= e((string) $opt['name']) ?></code></td>
                            <td class="tabular"><?= (int) $opt['type'] ?></td>
                            <td class="tabular"><?= number_format((int) $opt['item_count']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $paginator->render($baseUrl) ?>
    <?php endif; ?>
</div>
