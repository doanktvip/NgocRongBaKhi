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
                    <th>Tiêu đề và Slug</th>
                    <th>Danh mục</th>
                    <th class="u-text-center">Trạng thái</th>
                    <th class="u-text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($guides)): ?>
                    <tr><td colspan="5" class="u-text-center u-muted">Chưa có bài hướng dẫn nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($guides as $g): ?>
                        <?php
                        $gid = (int) $g['id'];
                        $status = (string) ($g['status'] ?? 'draft');
                        $statusCls = $status === 'published' ? 'badge--green' : ($status === 'archived' ? 'badge--red' : 'badge--orange');
                        $statusLbl = $status === 'published' ? 'Đã xuất bản' : ($status === 'archived' ? 'Lưu trữ' : 'Bản nháp');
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
                            <td class="u-text-center">
                                <form method="POST" action="<?= e(url("/admin/guides/{$gid}/toggle")) ?>" class="u-inline">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="badge <?= $statusCls ?>" style="border:0;cursor:pointer;">
                                        <?= $statusLbl ?>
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
    <form method="POST" action="<?= e(url('/admin/guides/categories')) ?>" class="grid grid--4 u-mb-md" style="gap: 10px; align-items: end;">
        <?= \App\Core\Csrf::field() ?>
        <div class="form-group">
            <label class="form-label" for="gc-name">Tên danh mục</label>
            <input id="gc-name" class="form-input" type="text" name="name" required placeholder="VD: Sự kiện Tết">
        </div>
        <div class="form-group">
            <label class="form-label" for="gc-parent">Danh mục cha</label>
            <select id="gc-parent" class="form-input" name="parent_id">
                <option value="">— Cấp gốc —</option>
                <?php foreach ($categories as $pc): ?>
                    <option value="<?= (int) $pc['id'] ?>"><?= e((string) $pc['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="gc-desc">Mô tả ngắn</label>
            <input id="gc-desc" class="form-input" type="text" name="description" maxlength="200" placeholder="Mô tả danh mục...">
        </div>
        <div class="form-group u-flex u-gap-sm u-items-center">
            <input class="form-input" type="number" name="sort_order" value="0" style="width: 72px;" title="Thứ tự">
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="btn btn--primary">+ Thêm</button>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th>Danh mục cha</th>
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
                    $curParent = isset($c['parent_id']) && $c['parent_id'] !== null ? (int) $c['parent_id'] : 0;
                    ?>
                    <tr>
                        <td class="tabular">#<?= $cid ?></td>
                        <td>
                            <input class="form-input" type="text" name="name" form="<?= e($fid) ?>" value="<?= e((string) $c['name']) ?>" required style="min-width: 140px;">
                            <input class="form-input" type="text" name="description" form="<?= e($fid) ?>" value="<?= e((string) ($c['description'] ?? '')) ?>" placeholder="Mô tả ngắn..." style="min-width: 140px; margin-top: 4px; font-size: 0.82rem;">
                        </td>
                        <td>
                            <select class="form-input" name="parent_id" form="<?= e($fid) ?>" style="min-width: 130px;">
                                <option value="">— Cấp gốc —</option>
                                <?php foreach ($categories as $pc): ?>
                                    <?php if ((int) $pc['id'] === $cid) continue; ?>
                                    <option value="<?= (int) $pc['id'] ?>" <?= $curParent === (int) $pc['id'] ? 'selected' : '' ?>><?= e((string) $pc['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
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
