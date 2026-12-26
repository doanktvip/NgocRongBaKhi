<div class="card u-mb-md">
    <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-md u-mb-md">
        <div>
            <h2 class="card__title" style="margin-bottom: 4px;">Thêm gói quy đổi VNĐ &rarr; Hồng Ngọc</h2>
            <p class="u-muted u-text-sm" style="margin: 0;">
                Khuyến mãi sự kiện hiện tại: <strong>+<?= (int) ($promoPercent ?? 0) ?>%</strong>
                (<a href="<?= e(url('/admin/settings')) ?>">Chỉnh tại Cấu hình Web</a>).
            </p>
        </div>
    </div>

    <form method="POST" action="<?= e(url('/admin/packages')) ?>" class="grid grid--3" style="gap: 10px; align-items: end;">
        <?= \App\Core\Csrf::field() ?>
        <div class="form-group">
            <label class="form-label" for="pkg-name">Tên gói</label>
            <input id="pkg-name" class="form-input" type="text" name="name" maxlength="100" required placeholder="VD: Gói 50K">
        </div>
        <div class="form-group">
            <label class="form-label" for="pkg-vnd">Giá trừ (VNĐ)</label>
            <input id="pkg-vnd" class="form-input" type="number" name="vnd_cost" min="1000" step="1000" required placeholder="50000">
        </div>
        <div class="form-group">
            <label class="form-label" for="pkg-hn">Hồng Ngọc nhận</label>
            <input id="pkg-hn" class="form-input" type="number" name="hong_ngoc" min="1" required placeholder="3000">
        </div>
        <div class="form-group">
            <label class="form-label" for="pkg-badge">Nhãn nổi bật (tùy chọn)</label>
            <input id="pkg-badge" class="form-input" type="text" name="badge" maxlength="30" placeholder="VD: Phổ biến, VIP">
        </div>
        <div class="form-group">
            <label class="form-label" for="pkg-sort">Thứ tự sắp xếp</label>
            <input id="pkg-sort" class="form-input" type="number" name="sort_order" value="0">
        </div>
        <div class="form-group u-flex u-gap-sm u-items-center">
            <select class="form-input" name="is_active" style="max-width: 120px;">
                <option value="1">Đang bật</option>
                <option value="0">Tạm ẩn</option>
            </select>
            <button type="submit" class="btn btn--primary">+ Thêm gói</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 class="card__title">Danh sách gói quy đổi (<?= count($packages) ?>)</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên gói</th>
                    <th>Giá (VNĐ)</th>
                    <th>Hồng Ngọc</th>
                    <th>Nhãn</th>
                    <th>Thứ tự</th>
                    <th class="u-text-center">Trạng thái</th>
                    <th class="u-text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($packages)): ?>
                    <tr><td colspan="8" class="u-text-center u-muted">Chưa có gói quy đổi nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($packages as $pkg): ?>
                        <?php
                        $pid    = (int) $pkg['id'];
                        $active = (int) ($pkg['is_active'] ?? 0) === 1;
                        $formId = 'pkg-edit-' . $pid;
                        ?>
                        <tr>
                            <td class="tabular">#<?= $pid ?></td>
                            <td>
                                <input class="form-input" type="text" name="name" maxlength="100" required form="<?= e($formId) ?>" value="<?= e((string) $pkg['name']) ?>" style="min-width: 130px;">
                            </td>
                            <td>
                                <input class="form-input tabular" type="number" name="vnd_cost" min="1000" step="1000" required form="<?= e($formId) ?>" value="<?= (int) $pkg['vnd_cost'] ?>" style="width: 120px;">
                            </td>
                            <td>
                                <input class="form-input tabular" type="number" name="hong_ngoc" min="1" required form="<?= e($formId) ?>" value="<?= (int) $pkg['hong_ngoc'] ?>" style="width: 105px;">
                            </td>
                            <td>
                                <input class="form-input" type="text" name="badge" maxlength="30" form="<?= e($formId) ?>" value="<?= e((string) ($pkg['badge'] ?? '')) ?>" placeholder="—" style="width: 120px;">
                            </td>
                            <td>
                                <input class="form-input tabular" type="number" name="sort_order" form="<?= e($formId) ?>" value="<?= (int) ($pkg['sort_order'] ?? 0) ?>" style="width: 72px;">
                                <input type="hidden" name="is_active" form="<?= e($formId) ?>" value="<?= $active ? '1' : '0' ?>">
                            </td>
                            <td class="u-text-center">
                                <form method="POST" action="<?= e(url("/admin/packages/{$pid}/toggle")) ?>" class="u-inline">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="badge <?= $active ? 'badge--green' : 'badge--orange' ?>" style="border: 0; cursor: pointer;">
                                        <?= $active ? 'Đang bật' : 'Tạm ẩn' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="u-text-right u-nowrap">
                                <form id="<?= e($formId) ?>" method="POST" action="<?= e(url("/admin/packages/{$pid}/update")) ?>" class="u-inline">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn btn--primary btn--sm">Lưu</button>
                                </form>
                                <form method="POST"
                                      action="<?= e(url("/admin/packages/{$pid}/delete")) ?>"
                                      class="u-inline"
                                      data-confirm-title="Xác nhận xóa gói"
                                      data-confirm="Xóa gói quy đổi #<?= $pid ?> (<?= e((string) $pkg['name']) ?>)?"
                                      data-confirm-danger="1">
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
