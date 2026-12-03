<?php
$isAdmin     = (int) ($account['is_admin'] ?? 0) === 1;
$isActive    = (int) ($account['active'] ?? 0) === 1;
$serverLogin = (int) ($account['server_login'] ?? -1);
$onlineLabel = 'Offline';
if ($serverLogin > 0) {
    $onlineLabel = 'Online: Server #' . $serverLogin;
    foreach ($servers ?? [] as $sv) {
        if ((int) $sv['id'] === $serverLogin) {
            $onlineLabel = 'Online: ' . $sv['name'];
            break;
        }
    }
}
$createdAt   = !empty($account['create_time']) ? date('d/m/Y H:i', strtotime((string) $account['create_time'])) : '—';

$curPassErr   = $passwordErrors['current_password'][0] ?? null;
$newPassErr   = $passwordErrors['new_password'][0] ?? null;
$emailErr     = $emailErrors['email'][0] ?? null;
$emailPassErr = $emailErrors['email_current_password'][0] ?? null;
?>

<section class="account-page">
    <div class="container">
        <!-- Đầu trang hồ sơ: Avatar + Thông tin tài khoản & nhân vật -->
        <div class="card account-hero">
            <div class="account-hero__main">
                <div class="account-avatar">
                    <img
                        src="<?= asset($avatarPath) ?>"
                        alt="Avatar <?= e($character ? $character['name'] : $account['username']) ?>"
                        width="72"
                        height="72"
                    >
                </div>

                <div class="account-identity">
                    <div class="account-identity__top">
                        <h1 class="account-identity__name"><?= e($account['username']) ?></h1>
                        <?php if ($isAdmin): ?>
                            <span class="badge badge--gold">Quản trị viên</span>
                        <?php endif; ?>
                        <span class="badge <?= $isActive ? 'badge--orange' : '' ?>">
                            <?= $isActive ? 'Đã kích hoạt' : 'Chưa kích hoạt' ?>
                        </span>
                        <span class="badge <?= $serverLogin > 0 ? 'badge--orange' : '' ?>">
                            <?= e($onlineLabel) ?>
                        </span>
                    </div>

                    <?php if ($character): ?>
                        <div class="account-character-meta">
                            <span>Nhân vật: <strong><?= e($character['name']) ?></strong></span>
                            <span class="account-dot" aria-hidden="true">&bull;</span>
                            <span>Sức mạnh: <strong class="tabular"><?= number_format($character['power'], 0, ',', '.') ?></strong></span>
                        </div>
                    <?php else: ?>
                        <div class="account-no-char">
                            <span>Tài khoản chưa tạo nhân vật trong game.</span>
                            <a href="<?= url('/download') ?>" class="account-inline-link">Tải game ngay &rarr;</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="account-hero__actions">
                <?php if (!$isActive): ?>
                    <?php $costFormatted = number_format((int) ($activationCost ?? config('membership.activation_cost', 10000)), 0, ',', '.') . ' đ'; ?>
                    <form
                        method="POST"
                        action="<?= url('/account/activate') ?>"
                        onsubmit="return confirm('Xác nhận mở thành viên với giá <?= e($costFormatted) ?>?');"
                    >
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--primary">Mở thành viên (<?= e($costFormatted) ?>)</button>
                    </form>
                <?php endif; ?>
                <a href="<?= url('/topup') ?>" class="btn btn--primary">Nạp tiền / Đổi hồng ngọc</a>
            </div>
        </div>

        <!-- 3 thẻ số dư tài khoản -->
        <div class="grid grid--3 account-stats">
            <div class="card stat-card">
                <span class="stat-card__label">Số dư Web</span>
                <strong class="stat-card__value stat-card__value--accent tabular">
                    <?= number_format((int) $account['vnd'], 0, ',', '.') ?> đ
                </strong>
            </div>

            <div class="card stat-card">
                <span class="stat-card__label">Hồng ngọc chờ rút</span>
                <strong class="stat-card__value stat-card__value--gold tabular">
                    <?= number_format((int) $account['hong_ngoc'], 0, ',', '.') ?> hồng ngọc
                </strong>
            </div>

            <div class="card stat-card">
                <span class="stat-card__label">Tổng nạp tích lũy</span>
                <strong class="stat-card__value tabular">
                    <?= number_format((int) $account['tongnap'], 0, ',', '.') ?> đ
                </strong>
            </div>
        </div>

        <!-- Thông tin chi tiết tài khoản -->
        <div class="card account-section">
            <div class="card__header">
                <h2>Thông tin tài khoản</h2>
                <?php if (!empty($servers)): ?>
                    <div class="server-switcher" role="navigation" aria-label="Chọn máy chủ">
                        <?php foreach ($servers as $sv): ?>
                            <?php $isSel = (int) $sv['id'] === (int) ($selectedServerId ?? 1); ?>
                            <a
                                href="<?= url('/account?server=' . (int) $sv['id']) ?>"
                                class="server-pill <?= $isSel ? 'is-active' : '' ?>"
                            >
                                <?= e($sv['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <dl class="account-info-list">
                <div class="account-info-row">
                    <dt>Tên đăng nhập</dt>
                    <dd><?= e($account['username']) ?></dd>
                </div>
                <div class="account-info-row">
                    <dt>Email</dt>
                    <dd><?= e($account['email'] ?: 'Chưa cập nhật') ?></dd>
                </div>
                <?php if ($character): ?>
                    <div class="account-info-row">
                        <dt>Tên nhân vật</dt>
                        <dd><?= e($character['name']) ?></dd>
                    </div>
                    <div class="account-info-row">
                        <dt>Sức mạnh</dt>
                        <dd class="tabular"><?= number_format($character['power'], 0, ',', '.') ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </div>

        <!-- Bảo mật: Đổi mật khẩu & Cập nhật Email -->
        <div id="security" class="grid grid--2 account-section">
            <div class="card">
                <div class="card__header">
                    <h2>Đổi mật khẩu</h2>
                </div>

                <form method="POST" action="<?= url('/account/password') ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label for="current_password" class="form-label">Mật khẩu hiện tại</label>
                        <div class="password-field">
                            <input
                                type="password"
                                id="current_password"
                                name="current_password"
                                class="form-input <?= $curPassErr ? 'is-invalid' : '' ?>"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="password-toggle" data-toggle-password="current_password" aria-label="Hiện mật khẩu" aria-pressed="false">
                                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        <?php if ($curPassErr): ?>
                            <p class="form-error"><?= e($curPassErr) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="new_password" class="form-label">Mật khẩu mới</label>
                        <div class="password-field">
                            <input
                                type="password"
                                id="new_password"
                                name="new_password"
                                class="form-input <?= $newPassErr ? 'is-invalid' : '' ?>"
                                placeholder="Tối thiểu 6 ký tự"
                                autocomplete="new-password"
                                maxlength="50"
                                required
                            >
                            <button type="button" class="password-toggle" data-toggle-password="new_password" aria-label="Hiện mật khẩu" aria-pressed="false">
                                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        <?php if ($newPassErr): ?>
                            <p class="form-error"><?= e($newPassErr) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="new_password_confirmation" class="form-label">Nhập lại mật khẩu mới</label>
                        <div class="password-field">
                            <input
                                type="password"
                                id="new_password_confirmation"
                                name="new_password_confirmation"
                                class="form-input <?= $newPassErr ? 'is-invalid' : '' ?>"
                                autocomplete="new-password"
                                maxlength="50"
                                required
                            >
                            <button type="button" class="password-toggle" data-toggle-password="new_password_confirmation" aria-label="Hiện mật khẩu" aria-pressed="false">
                                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn--primary btn--full">Cập nhật mật khẩu</button>
                </form>
            </div>

            <div class="card">
                <div class="card__header">
                    <h2>Cập nhật Email</h2>
                </div>

                <form method="POST" action="<?= url('/account/email') ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label for="account_email" class="form-label">Địa chỉ email mới</label>
                        <input
                            type="email"
                            id="account_email"
                            name="email"
                            class="form-input <?= $emailErr ? 'is-invalid' : '' ?>"
                            value="<?= e($oldEmail) ?>"
                            placeholder="nhapemail@domain.com"
                            maxlength="255"
                            required
                        >
                        <?php if ($emailErr): ?>
                            <p class="form-error"><?= e($emailErr) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="email_current_password" class="form-label">Xác nhận mật khẩu hiện tại</label>
                        <div class="password-field">
                            <input
                                type="password"
                                id="email_current_password"
                                name="email_current_password"
                                class="form-input <?= $emailPassErr ? 'is-invalid' : '' ?>"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="password-toggle" data-toggle-password="email_current_password" aria-label="Hiện mật khẩu" aria-pressed="false">
                                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        <?php if ($emailPassErr): ?>
                            <p class="form-error"><?= e($emailPassErr) ?></p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn--ghost btn--full">Lưu email mới</button>
                </form>
            </div>
        </div>

        <div class="card account-section" style="margin-bottom: 20px;">
            <h2 class="card__title">Mã PIN bảo vệ (Web &amp; Game)</h2>
            <?php
            $hasPin = !empty($account['pin']);
            $pinUnlockedGame = (int) ($account['pin_unlocked'] ?? 0) === 1;
            $pinVerifiedWeb = \App\Services\AuthService::isPinVerified();
            $isAdminAcc = (int) ($account['is_admin'] ?? 0) === 1;
            $pinResetAt = (int) ($account['pin_reset_at'] ?? 0);
            $hasPinReset = !empty($account['pin_reset_token']) && $pinResetAt > 0;
            $hasPasswordReset = !empty($account['newpass']) && str_contains((string) $account['newpass'], '|');
            ?>

            <?php if ($hasPasswordReset): ?>
                <div class="alert alert--info" style="margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span>Tài khoản đang có một yêu cầu đặt lại mật khẩu qua email.</span>
                    <form method="POST" action="<?= e(url('/account/password-reset/cancel')) ?>" style="margin: 0;">
                        <?= \App\Core\Csrf::field() ?>
                        <button class="btn btn--danger" type="submit" style="padding: 6px 12px; font-size: 0.82rem;">Hủy yêu cầu đặt lại mật khẩu</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($hasPinReset): ?>
                <div class="alert alert--error" style="margin-bottom: 14px;">
                    <div style="margin-bottom: 8px;">
                        <?php if (time() < $pinResetAt): ?>
                            Đang chờ gỡ mã PIN (còn khoảng <strong><?= ceil(($pinResetAt - time()) / 3600) ?> giờ</strong>, đến <?= e(date('d/m/Y H:i', $pinResetAt)) ?>).
                        <?php else: ?>
                            Đã hết thời gian chờ! Bạn có thể bấm nút bên dưới để gỡ mã PIN cũ.
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                        <?php if (time() >= $pinResetAt): ?>
                            <form method="POST" action="<?= e(url('/account/pin/reset-complete')) ?>" style="margin: 0;">
                                <?= \App\Core\Csrf::field() ?>
                                <button class="btn btn--primary" type="submit">Hoàn tất gỡ mã PIN</button>
                            </form>
                        <?php endif; ?>
                        <form method="POST" action="<?= e(url('/account/pin/reset-cancel')) ?>" style="display: flex; gap: 8px; align-items: center; margin: 0;">
                            <?= \App\Core\Csrf::field() ?>
                            <input class="form-input" type="password" name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="Nhập PIN cũ để hủy" style="max-width: 170px;">
                            <button class="btn btn--ghost" type="submit">Hủy yêu cầu</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$hasPin): ?>
                <p class="text-muted" style="margin-bottom: 14px;">
                    Bạn chưa cài đặt mã PIN. Hãy đăng ký mã PIN 6 chữ số để bảo vệ tài khoản trên cả Web và Game.
                </p>
                <form method="POST" action="<?= e(url('/account/pin')) ?>" style="display: grid; gap: 12px; max-width: 420px;">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="pin-password">Mật khẩu tài khoản</label>
                        <input id="pin-password" class="form-input" type="password" name="password" required placeholder="Nhập mật khẩu để xác nhận">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="new-pin">Mã PIN mới (6 chữ số)</label>
                        <input id="new-pin" class="form-input" type="password" name="new_pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="Nhập 6 chữ số">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="confirm-pin">Xác nhận mã PIN mới</label>
                        <input id="confirm-pin" class="form-input" type="password" name="new_pin_confirmation" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="Nhập lại 6 chữ số">
                    </div>
                    <div>
                        <button class="btn btn--primary" type="submit">Đăng ký mã PIN</button>
                    </div>
                </form>
            <?php elseif (!$pinVerifiedWeb): ?>
                <div class="alert alert--info" style="margin-bottom: 14px;">
                    Tài khoản đang khóa bảo vệ bằng mã PIN. Vui lòng nhập mã PIN để sử dụng các chức năng Đổi mật khẩu, Đổi email, Kích hoạt thành viên và Đổi PIN.
                </div>
                <form method="POST" action="<?= e(url('/account/pin/verify')) ?>" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 12px;">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 200px; max-width: 320px;">
                        <label class="form-label" for="verify-pin">Nhập mã PIN (6 chữ số)</label>
                        <input id="verify-pin" class="form-input" type="password" name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="••••••">
                    </div>
                    <button class="btn btn--primary" type="submit">Mở khóa phiên web</button>
                </form>
                <?php if (!$hasPinReset): ?>
                    <form method="POST" action="<?= e(url('/account/pin/reset-request')) ?>" onsubmit="return confirm('Gửi yêu cầu gỡ mã PIN qua email? Sẽ có thời gian chờ bảo mật.');" style="margin: 0;">
                        <?= \App\Core\Csrf::field() ?>
                        <button class="btn btn--ghost" type="submit" style="padding: 6px 12px; font-size: 0.84rem;">Quên mã PIN? Gửi yêu cầu gỡ PIN</button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert--success" style="margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span>Phiên web hiện tại đã mở khóa mã PIN.</span>
                    <form method="POST" action="<?= e(url('/account/pin/lock-session')) ?>" style="margin: 0;">
                        <?= \App\Core\Csrf::field() ?>
                        <button class="btn btn--ghost" type="submit" style="padding: 5px 12px; font-size: 0.82rem;">Khóa phiên PIN ngay</button>
                    </form>
                </div>
                <details style="margin-bottom: 14px;">
                    <summary style="cursor: pointer; font-weight: 600; color: var(--accent-hover);">Đổi mã PIN</summary>
                    <form method="POST" action="<?= e(url('/account/pin')) ?>" style="display: grid; gap: 12px; max-width: 420px; margin-top: 12px;">
                        <?= \App\Core\Csrf::field() ?>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="current-pin">Mã PIN hiện tại</label>
                            <input id="current-pin" class="form-input" type="password" name="current_pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="6 chữ số hiện tại">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="new-pin">Mã PIN mới (6 chữ số)</label>
                            <input id="new-pin" class="form-input" type="password" name="new_pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="6 chữ số mới">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="confirm-pin">Xác nhận mã PIN mới</label>
                            <input id="confirm-pin" class="form-input" type="password" name="new_pin_confirmation" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="Nhập lại 6 chữ số mới">
                        </div>
                        <div>
                            <button class="btn btn--primary" type="submit">Cập nhật mã PIN</button>
                        </div>
                    </form>
                </details>
                <?php if (!$isAdminAcc): ?>
                    <form method="POST" action="<?= e(url('/account/pin/toggle')) ?>" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 8px;">
                        <?= \App\Core\Csrf::field() ?>
                        <?php if (!$pinUnlockedGame): ?>
                            <input class="form-input" type="password" name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="Nhập PIN để mở khóa trong game" style="max-width: 240px;">
                            <button class="btn btn--ghost" type="submit">Mở khóa PIN trong game</button>
                        <?php else: ?>
                            <button class="btn btn--danger" type="submit">Khóa PIN trong game</button>
                        <?php endif; ?>
                    </form>
                    <p class="text-muted" style="font-size: 0.82rem; margin: 0;">
                        Lưu ý: Trạng thái mở khóa PIN trong game sẽ tự động khóa lại sau khi bạn thoát game.
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <!-- Lịch sử nạp gần đây -->
        <div class="card account-section">
            <div class="card__header">
                <h2>Lịch sử nạp gần đây</h2>
                <a href="<?= url('/topup') ?>" class="account-inline-link">Xem tất cả &rarr;</a>
            </div>

            <?php if (empty($transfers)): ?>
                <p class="account-empty">Bạn chưa có giao dịch nạp tiền nào.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã GD</th>
                                <th>Ngân hàng</th>
                                <th>Số tiền</th>
                                <th>Hồng ngọc</th>
                                <th>Trạng thái</th>
                                <th>Thời gian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transfers as $tx): ?>
                                <?php
                                $st = (int) ($tx['status'] ?? 0);
                                $stLabel = match ($st) {
                                    1  => 'Thành công',
                                    0  => 'Đang chờ',
                                    default => 'Thất bại',
                                };
                                $stClass = $st === 1 ? 'badge--orange' : '';
                                ?>
                                <tr>
                                    <td class="tabular"><?= e($tx['transaction_id']) ?></td>
                                    <td><?= e($tx['bank_name']) ?></td>
                                    <td class="tabular"><?= number_format((int) $tx['amount'], 0, ',', '.') ?> đ</td>
                                    <td class="tabular"><?= number_format((int) $tx['hong_ngoc_nhan'], 0, ',', '.') ?></td>
                                    <td><span class="badge <?= $stClass ?>"><?= e($stLabel) ?></span></td>
                                    <td class="tabular"><?= e(date('d/m/Y H:i', strtotime((string) $tx['created_at']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</section>