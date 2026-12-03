<div class="grid grid--2" style="gap: 18px; margin-bottom: 20px;">
    <div class="card">
        <h2 class="card__title">Sự kiện (Event)</h2>
        <form method="POST" action="<?= e(url('/admin/events')) ?>" style="display: flex; gap: 8px; margin-bottom: 14px;">
            <?= \App\Core\Csrf::field() ?>
            <input class="form-input" type="text" name="name" required maxlength="255" placeholder="Tên sự kiện mới...">
            <button class="btn btn--primary" type="submit">Thêm</button>
        </form>
        <?php if (empty($events)): ?>
            <p class="text-muted">Chưa có sự kiện nào.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        <?php foreach ($events as $ev): ?>
                            <tr>
                                <td><?= e($ev['name']) ?></td>
                                <td>
                                    <span class="badge <?= (int) $ev['active'] === 1 ? 'badge--gold' : 'badge--orange' ?>">
                                        <?= (int) $ev['active'] === 1 ? 'Đang bật' : 'Đang tắt' ?>
                                    </span>
                                </td>
                                <td style="display: flex; gap: 6px;">
                                    <form method="POST" action="<?= e(url('/admin/events/' . (int) $ev['id'] . '/toggle')) ?>">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button class="btn btn--ghost" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">Bật/Tắt</button>
                                    </form>
                                    <form method="POST" action="<?= e(url('/admin/events/' . (int) $ev['id'] . '/delete')) ?>" data-confirm="Xóa sự kiện này?">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button class="btn btn--danger" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= $eventPaginator->render(url('/admin/content?npage=' . $notifyPaginator->page() . '&page=' . $paginator->page()), 'epage') ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 class="card__title">Thông báo (Notify)</h2>
        <form method="POST" action="<?= e(url('/admin/notifies')) ?>" style="display: grid; gap: 8px; margin-bottom: 14px;">
            <?= \App\Core\Csrf::field() ?>
            <input class="form-input" type="text" name="name" required placeholder="Tiêu đề thông báo...">
            <textarea class="form-input" name="content" rows="2" required placeholder="Nội dung thông báo..."></textarea>
            <div>
                <button class="btn btn--primary" type="submit">Thêm thông báo</button>
            </div>
        </form>
        <?php if (empty($notifies)): ?>
            <p class="text-muted">Chưa có thông báo nào.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        <?php foreach ($notifies as $nf): ?>
                            <tr>
                                <td><strong><?= e($nf['name']) ?></strong></td>
                                <td>
                                    <form method="POST" action="<?= e(url('/admin/notifies/' . (int) $nf['id'] . '/delete')) ?>" data-confirm="Xóa thông báo này?">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button class="btn btn--danger" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= $notifyPaginator->render(url('/admin/content?epage=' . $eventPaginator->page() . '&page=' . $paginator->page()), 'npage') ?>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2 class="card__title">Bài viết Diễn đàn</h2>
    <?php if (empty($posts)): ?>
        <p class="text-muted">Chưa có bài viết nào.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tiêu đề</th>
                        <th>Tác giả</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $p): ?>
                        <tr>
                            <td class="tabular">#<?= (int) $p['id'] ?></td>
                            <td>
                                <a href="<?= e(url('/forum/' . (int) $p['id'])) ?>" target="_blank" style="color: var(--accent-hover);">
                                    <?= e($p['tieude']) ?>
                                </a>
                                <?php if ((int) $p['ghimbai'] === 1): ?>
                                    <span class="badge badge--gold">Ghim</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($p['username']) ?></td>
                            <td><?= (int) $p['trangthai'] === 0 ? 'Công khai' : 'Đang ẩn' ?></td>
                            <td style="display: flex; gap: 6px;">
                                <form method="POST" action="<?= e(url('/admin/posts/' . (int) $p['id'] . '/pin')) ?>">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button class="btn btn--ghost" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">
                                        <?= (int) $p['ghimbai'] === 1 ? 'Bỏ ghim' : 'Ghim' ?>
                                    </button>
                                </form>
                                <form method="POST" action="<?= e(url('/admin/posts/' . (int) $p['id'] . '/status')) ?>">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button class="btn btn--danger" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">
                                        <?= (int) $p['trangthai'] === 0 ? 'Ẩn bài' : 'Hiện bài' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $paginator->render(url('/admin/content?epage=' . $eventPaginator->page() . '&npage=' . $notifyPaginator->page())) ?>
    <?php endif; ?>
</div>
