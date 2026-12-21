<div class="card u-mb-md">
    <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-md u-mb-md">
        <h2 class="card__title" style="margin: 0;">Danh sách bài hướng dẫn (<?= count($guides) ?>)</h2>
        <a href="<?= e(url('/admin/guides/create')) ?>" class="btn btn--primary">+ Thêm bài hướng dẫn</a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tiêu đề &amp; Slug</th>
                    <th>Danh mục</th>
                    <th class="u-text-center">Lượt xem</th>
                    <th class="u-text-center">Trạng thái</th>
                    <th class="u-text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($guides)): ?>
                    <tr><td colspan="6" class="u-text-center u-muted">Chưa có bài hướng dẫn nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($guides as $g): ?>
                        <?php
                        $gid = (int) $g['id'];
                        $active = (int) ($g['is_active'] ?? 0) === 1;
                        ?>
                        <tr>
                            <td class="tabular">#<?= $gid ?></td>
                            <td>
                                <div>
                                    <?php if ((int) ($g['is_pinned'] ?? 0) === 1): ?>
                                        <span class="badge badge--gold">Ghim</span>
                                    <?php endif; ?>
                                    <strong><?= e((string) $g['title']) ?></strong>
                                </div>
                                <div class="u-muted u-text-xs">
                                    <a href="<?= e(url('/guide/' . rawurlencode((string) $g['slug']))) ?>" target="_blank" rel="noopener">/guide/<?= e((string) $g['slug']) ?></a>
                                </div>
                            </td>
                            <td><?= e((string) ($g['category_name'] ?? '—')) ?></td>
                            <td class="u-text-center tabular"><?= number_format((int) ($g['views'] ?? 0)) ?></td>
                            <td class="u-text-center">
                                <form method="POST" action="<?= e(url("/admin/guides/{$gid}/toggle")) ?>" class="u-inline">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="badge <?= $active ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;">
                                        <?= $active ? 'Đang bật' : 'Tạm ẩn' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="u-text-right u-nowrap">
                                <a href="<?= e(url("/admin/guides/{$gid}/edit")) ?>" class="btn btn--primary btn--sm">Sửa</a>
                                <form method="POST" action="<?= e(url("/admin/guides/{$gid}/clone")) ?>" class="u-inline">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn btn--ghost btn--sm">Nhân bản</button>
                                </form>
                                <form method="POST" action="<?= e(url("/admin/guides/{$gid}/delete")) ?>" class="u-inline" data-confirm-title="Xác nhận xóa" data-confirm="Xóa bài hướng dẫn #<?= $gid ?>?" data-confirm-danger="1">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn btn--danger btn--sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2 class="card__title">Quản lý Danh mục Cẩm nang (<?= count($categories) ?>)</h2>
    <form method="POST" action="<?= e(url('/admin/guides/categories')) ?>" class="grid grid--3 u-mb-md" style="gap: 10px; align-items: end;">
        <?= \App\Core\Csrf::field() ?>
        <div class="form-group">
            <label class="form-label" for="gc-name">Tên danh mục</label>
            <input id="gc-name" class="form-input" type="text" name="name" required placeholder="VD: Sự kiện Tết">
        </div>
        <div class="form-group">
            <label class="form-label" for="gc-slug">Slug (tự sinh nếu trống)</label>
            <input id="gc-slug" class="form-input" type="text" name="slug" placeholder="su-kien-tet">
        </div>
        <div class="form-group u-flex u-gap-sm u-items-center">
            <input class="form-input" type="number" name="sort_order" value="0" style="width: 80px;" title="Thứ tự">
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="btn btn--primary">+ Thêm danh mục</button>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th>Slug</th>
                    <th>Thứ tự</th>
                    <th class="u-text-center">Số bài</th>
                    <th class="u-text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                    <?php
                    $cid = (int) $c['id'];
                    $fid = 'gcat-' . $cid;
                    ?>
                    <tr>
                        <td class="tabular">#<?= $cid ?></td>
                        <td><input class="form-input" type="text" name="name" form="<?= e($fid) ?>" value="<?= e((string) $c['name']) ?>" required style="min-width: 140px;"></td>
                        <td><input class="form-input" type="text" name="slug" form="<?= e($fid) ?>" value="<?= e((string) $c['slug']) ?>" style="min-width: 130px;"></td>
                        <td>
                            <input class="form-input tabular" type="number" name="sort_order" form="<?= e($fid) ?>" value="<?= (int) $c['sort_order'] ?>" style="width: 72px;">
                            <input type="hidden" name="is_active" form="<?= e($fid) ?>" value="<?= (int) $c['is_active'] ?>">
                            <input type="hidden" name="icon" form="<?= e($fid) ?>" value="<?= e((string) $c['icon']) ?>">
                        </td>
                        <td class="u-text-center tabular"><?= (int) ($c['guide_count'] ?? 0) ?></td>
                        <td class="u-text-right u-nowrap">
                            <form id="<?= e($fid) ?>" method="POST" action="<?= e(url("/admin/guides/categories/{$cid}/update")) ?>" class="u-inline">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="btn btn--primary btn--sm">Lưu</button>
                            </form>
                            <form method="POST" action="<?= e(url("/admin/guides/categories/{$cid}/delete")) ?>" class="u-inline" data-confirm-title="Xóa danh mục" data-confirm="Xóa danh mục #<?= $cid ?>?" data-confirm-danger="1">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="btn btn--danger btn--sm">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
