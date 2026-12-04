<div class="card" style="margin-bottom: 18px;">
    <h2 class="card__title">Tạo Giftcode mới</h2>
    <form method="POST" action="<?= e(url('/admin/giftcodes')) ?>" class="stack stack--sm">
        <?= \App\Core\Csrf::field() ?>
        <div class="grid grid--3" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="gc-code">Mã Giftcode</label>
                <input id="gc-code" class="form-input" type="text" name="code" required minlength="3" maxlength="50" placeholder="VD: BAKHI2026">
            </div>
            <div class="form-group">
                <label class="form-label" for="gc-count">Số lượt sử dụng</label>
                <input id="gc-count" class="form-input" type="number" name="count_left" min="0" required value="100">
            </div>
            <div class="form-group">
                <label class="form-label" for="gc-expired">Hết hạn lúc</label>
                <input id="gc-expired" class="form-input" type="datetime-local" name="expired" required>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="gc-detail">Phần thưởng (JSON)</label>
            <textarea id="gc-detail" class="form-input" name="detail" rows="2" required placeholder='[{"id":457,"quantity":10,"options":[[30,0]]}]'></textarea>
        </div>
        <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
            <input type="checkbox" name="is_public" value="1">
            <span>Hiển thị công khai trên <code>/giftcode</code></span>
        </label>
        <div>
            <button class="btn btn--primary" type="submit">Tạo Giftcode</button>
        </div>
    </form>
</div>

<div class="card">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px;">
        <h2 class="card__title" style="margin: 0;">Danh sách Giftcode</h2>
        <form method="GET" action="<?= e(url('/admin/giftcodes')) ?>" style="display: flex; gap: 8px;">
            <input class="form-input" type="search" name="q" value="<?= e($keyword ?? '') ?>" placeholder="Tìm theo mã code...">
            <button class="btn btn--ghost" type="submit">Tìm</button>
        </form>
    </div>

    <?php if (empty($giftcodes)): ?>
        <p class="text-muted">Không có Giftcode nào.</p>
    <?php else: ?>
        <div class="stack stack--md">
            <?php $now = time(); ?>
            <?php foreach ($giftcodes as $gc): ?>
                <?php
                $expTs      = strtotime((string) ($gc['expired'] ?? '')) ?: 0;
                $isExpired  = $expTs > 0 && $expTs <= $now;
                $isOut      = (int) ($gc['count_left'] ?? 0) <= 0;
                $expLocal   = $expTs > 0 ? date('Y-m-d\TH:i', $expTs) : '';
                ?>
                <div style="border: 1px solid var(--border); border-radius: 10px; padding: 14px;">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <strong>#<?= (int) $gc['id'] ?> &mdash; <code><?= e((string) $gc['code']) ?></code></strong>
                            <?php if ($isExpired): ?>
                                <span class="badge badge--orange">Hết hạn</span>
                            <?php elseif ($isOut): ?>
                                <span class="badge badge--orange">Hết lượt</span>
                            <?php else: ?>
                                <span class="badge badge--gold">Còn hiệu lực</span>
                            <?php endif; ?>
                            <?php if ((int) ($gc['is_public'] ?? 0) === 1): ?>
                                <span class="badge badge--gold">Công khai</span>
                            <?php else: ?>
                                <span class="badge">Riêng tư</span>
                            <?php endif; ?>
                            <span class="text-muted" style="font-size: 0.82rem;">Tạo: <?= e((string) $gc['datecreate']) ?></span>
                        </div>
                        <div style="display: flex; gap: 6px;">
                            <form method="POST" action="<?= e(url('/admin/giftcodes/' . (int) $gc['id'] . '/toggle-public')) ?>">
                                <?= \App\Core\Csrf::field() ?>
                                <button class="btn btn--ghost" type="submit" style="padding: 4px 10px; font-size: 0.8rem;">
                                    <?= (int) ($gc['is_public'] ?? 0) === 1 ? 'Ẩn' : 'Công khai' ?>
                                </button>
                            </form>
                            <form method="POST" action="<?= e(url('/admin/giftcodes/' . (int) $gc['id'] . '/delete')) ?>" data-confirm="Xóa Giftcode <?= e((string) $gc['code']) ?>?">
                                <?= \App\Core\Csrf::field() ?>
                                <button class="btn btn--danger" type="submit" style="padding: 4px 10px; font-size: 0.8rem;">Xóa</button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="<?= e(url('/admin/giftcodes/' . (int) $gc['id'] . '/update')) ?>" class="stack stack--sm">
                        <?= \App\Core\Csrf::field() ?>
                        <div class="grid grid--2" style="gap: 10px;">
                            <div class="form-group">
                                <label class="form-label">Số lượt còn lại</label>
                                <input class="form-input" type="number" name="count_left" min="0" required value="<?= (int) $gc['count_left'] ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Hết hạn lúc</label>
                                <input class="form-input" type="datetime-local" name="expired" required value="<?= e($expLocal) ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phần thưởng (JSON)</label>
                            <textarea class="form-input" name="detail" rows="2" required><?= e((string) $gc['detail']) ?></textarea>
                        </div>
                        <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input type="checkbox" name="is_public" value="1" <?= (int) ($gc['is_public'] ?? 0) === 1 ? 'checked' : '' ?>>
                            <span>Hiển thị công khai trên <code>/giftcode</code></span>
                        </label>
                        <div>
                            <button class="btn btn--primary" type="submit" style="padding: 6px 14px; font-size: 0.85rem;">Lưu thay đổi</button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
        <?= $paginator->render(url('/admin/giftcodes' . ($keyword !== '' ? '?q=' . urlencode($keyword) : ''))) ?>
    <?php endif; ?>
</div>
