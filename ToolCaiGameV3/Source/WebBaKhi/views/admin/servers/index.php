<?php if (empty($servers)): ?>
    <div class="card">
        <p class="text-muted">Chưa có máy chủ nào được cấu hình.</p>
    </div>
<?php else: ?>
    <div class="stack stack--md">
        <?php foreach ($servers as $sv): ?>
            <div class="card">
                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px;">
                    <div>
                        <h2 class="card__title" style="margin-bottom: 4px;">
                            #<?= (int) $sv['id'] ?> — <?= e((string) $sv['name']) ?>
                        </h2>
                        <div class="text-muted" style="font-size: 0.85rem;">
                            Endpoint: <span class="tabular"><?= e((string) $sv['ip']) ?>:<?= (int) $sv['port'] ?></span>
                            &middot; DB: <code><?= e((string) $sv['db_name']) ?></code>
                        </div>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                        <span class="badge <?= (int) $sv['is_active'] === 1 ? 'badge--gold' : 'badge--orange' ?>">
                            <?= (int) $sv['is_active'] === 1 ? 'Đang bật' : 'Đang tắt' ?>
                        </span>
                        <span class="badge <?= (int) $sv['is_maintenance'] === 1 ? 'badge--orange' : 'badge--gold' ?>">
                            <?= (int) $sv['is_maintenance'] === 1 ? 'Đang bảo trì' : 'Bình thường' ?>
                        </span>
                        <form method="POST" action="<?= e(url('/admin/servers/' . (int) $sv['id'] . '/toggle-active')) ?>" data-confirm="Thay đổi trạng thái bật/tắt máy chủ này?">
                            <?= \App\Core\Csrf::field() ?>
                            <button class="btn btn--ghost" type="submit" style="padding: 6px 10px; font-size: 0.82rem;">Bật/Tắt</button>
                        </form>
                        <form method="POST" action="<?= e(url('/admin/servers/' . (int) $sv['id'] . '/toggle-maintenance')) ?>" data-confirm="Thay đổi trạng thái bảo trì máy chủ này?">
                            <?= \App\Core\Csrf::field() ?>
                            <button class="btn btn--danger" type="submit" style="padding: 6px 10px; font-size: 0.82rem;">Bảo trì</button>
                        </form>
                    </div>
                </div>

                <form method="POST" action="<?= e(url('/admin/servers/' . (int) $sv['id'] . '/update')) ?>" class="grid grid--4" style="gap: 12px; align-items: end;">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="form-group">
                        <label class="form-label" for="sv-name-<?= (int) $sv['id'] ?>">Tên máy chủ</label>
                        <input id="sv-name-<?= (int) $sv['id'] ?>" class="form-input" type="text" name="name" maxlength="100" required value="<?= e((string) $sv['name']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sv-exp-<?= (int) $sv['id'] ?>">Hệ số EXP</label>
                        <input id="sv-exp-<?= (int) $sv['id'] ?>" class="form-input" type="number" name="exp_rate" min="1" required value="<?= (int) $sv['exp_rate'] ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sv-max-<?= (int) $sv['id'] ?>">Giới hạn người chơi</label>
                        <input id="sv-max-<?= (int) $sv['id'] ?>" class="form-input" type="number" name="max_player" min="1" required value="<?= (int) $sv['max_player'] ?>">
                    </div>
                    <div class="form-group" style="display: flex; gap: 8px; align-items: end;">
                        <div style="flex: 1;">
                            <label class="form-label" for="sv-sort-<?= (int) $sv['id'] ?>">Thứ tự</label>
                            <input id="sv-sort-<?= (int) $sv['id'] ?>" class="form-input" type="number" name="sort_order" min="0" required value="<?= (int) $sv['sort_order'] ?>">
                        </div>
                        <button class="btn btn--primary" type="submit">Lưu</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
