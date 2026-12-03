<div style="margin-bottom: 14px;">
    <a class="btn btn--ghost" href="<?= e(url('/admin/accounts')) ?>">&larr; Danh sách tài khoản</a>
</div>

<div class="grid grid--2" style="gap: 18px;">
    <div class="card">
        <h2 class="card__title">Thông tin tài khoản #<?= (int) $account['id'] ?></h2>
        <div style="display: grid; gap: 10px; font-size: 0.94rem;">
            <div><strong>Username:</strong> <?= e($account['username']) ?></div>
            <div><strong>Email:</strong> <?= e($account['email'] ?? 'Chưa cập nhật') ?></div>
            <div><strong>Số dư Web:</strong> <?= number_format((int) $account['vnd'], 0, ',', '.') ?> đ</div>
            <div><strong>Hồng ngọc:</strong> <?= number_format((int) $account['hong_ngoc'], 0, ',', '.') ?></div>
            <div><strong>Tổng nạp:</strong> <?= number_format((int) $account['tongnap'], 0, ',', '.') ?> đ</div>
            <div><strong>Thành viên (Active):</strong> <?= (int) $account['active'] === 1 ? 'Đã mở' : 'Chưa mở' ?></div>
            <div><strong>Khóa (Ban):</strong> <?= (int) $account['ban'] === 1 ? 'Đang khóa' : 'Không' ?></div>
            <div><strong>Mã PIN:</strong> <?= !empty($account['pin']) ? 'Đã cài' : 'Chưa cài' ?></div>
            <div><strong>IP đăng ký/gần nhất:</strong> <?= e($account['ip_address'] ?? '—') ?></div>
        </div>

        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px;">
            <?php if ((int) $account['is_admin'] !== 1): ?>
                <form method="POST" action="<?= e(url('/admin/accounts/' . (int) $account['id'] . '/ban')) ?>" data-confirm="Thay đổi trạng thái khóa tài khoản này?">
                    <?= \App\Core\Csrf::field() ?>
                    <button class="btn btn--danger" type="submit"><?= (int) $account['ban'] === 1 ? 'Mở khóa (Unban)' : 'Khóa (Ban)' ?></button>
                </form>
            <?php endif; ?>

            <form method="POST" action="<?= e(url('/admin/accounts/' . (int) $account['id'] . '/active')) ?>">
                <?= \App\Core\Csrf::field() ?>
                <button class="btn btn--ghost" type="submit"><?= (int) $account['active'] === 1 ? 'Hủy Active' : 'Mở Active' ?></button>
            </form>

            <?php if (!empty($account['pin'])): ?>
                <form method="POST" action="<?= e(url('/admin/accounts/' . (int) $account['id'] . '/reset-pin')) ?>" data-confirm="Gỡ bỏ mã PIN của tài khoản này?">
                    <?= \App\Core\Csrf::field() ?>
                    <button class="btn btn--danger" type="submit">Gỡ mã PIN</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h2 class="card__title">Điều chỉnh số dư</h2>
        <form method="POST" action="<?= e(url('/admin/accounts/' . (int) $account['id'] . '/balance')) ?>" style="display: grid; gap: 12px;" data-confirm="Xác nhận điều chỉnh số dư cho tài khoản này?">
            <?= \App\Core\Csrf::field() ?>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="currency">Loại tiền</label>
                <select id="currency" class="form-input" name="currency">
                    <option value="vnd">Số dư Web (VNĐ)</option>
                    <option value="hong_ngoc">Hồng ngọc</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="delta">Số lượng (dương để cộng, âm để trừ)</label>
                <input id="delta" class="form-input" type="number" name="delta" required placeholder="Ví dụ: 50000 hoặc -10000">
            </div>
            <div>
                <button class="btn btn--primary" type="submit">Áp dụng</button>
            </div>
        </form>
    </div>
</div>
