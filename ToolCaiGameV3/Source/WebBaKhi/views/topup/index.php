<?php
$vnd          = (int) ($account['vnd'] ?? 0);
$hongNgoc     = (int) ($account['hong_ngoc'] ?? 0);
$tongnap      = (int) ($account['tongnap'] ?? 0);
$isOnline     = (int) ($account['server_login'] ?? -1) > 0;
$hasBankInfo  = $bankAccount !== '';
$quickAmounts = [];
foreach ($packages as $pkg) {
    $cost = (int) ($pkg['vnd_cost'] ?? 0);
    if ($cost >= $minAmount) {
        $quickAmounts[$cost] = $cost;
    }
}
if (empty($quickAmounts)) {
    foreach ([$minAmount, 50000, 100000, 200000, 500000] as $fallbackAmt) {
        $quickAmounts[$fallbackAmt] = $fallbackAmt;
    }
}
ksort($quickAmounts);
?>

<section class="topup-page">
    <div class="container">
        <div class="topup-header">
            <h1 class="topup-title">Nạp tiền và Quy đổi Hồng Ngọc</h1>
            <p class="topup-subtitle">Chuyển khoản tự động cộng <strong>VNĐ</strong> qua VietQR, sau đó đổi gói lấy <strong>Hồng Ngọc</strong> tùy thích.</p>
        </div>

        <div class="topup-balances">
            <div class="topup-stat-card topup-stat-card--vnd">
                <span class="topup-stat-card__label">Số dư VNĐ</span>
                <strong id="balance-vnd" class="topup-stat-card__value tabular"><?= number_format($vnd) ?> đ</strong>
            </div>
            <div class="topup-stat-card topup-stat-card--ruby">
                <span class="topup-stat-card__label">Hồng Ngọc</span>
                <strong id="balance-hong-ngoc" class="topup-stat-card__value tabular"><?= number_format($hongNgoc) ?></strong>
            </div>
            <div class="topup-stat-card">
                <span class="topup-stat-card__label">Tổng đã nạp</span>
                <strong id="balance-tongnap" class="topup-stat-card__value tabular"><?= number_format($tongnap) ?> đ</strong>
            </div>
        </div>

        <div class="topup-tabs" role="tablist">
            <button type="button" role="tab"
                    class="topup-tab <?= $activeTab === 'bank' ? 'is-active' : '' ?>"
                    aria-selected="<?= $activeTab === 'bank' ? 'true' : 'false' ?>"
                    data-topup-tab="bank">
                1. Nạp VNĐ qua Ngân hàng
            </button>
            <button type="button" role="tab"
                    class="topup-tab <?= $activeTab === 'exchange' ? 'is-active' : '' ?>"
                    aria-selected="<?= $activeTab === 'exchange' ? 'true' : 'false' ?>"
                    data-topup-tab="exchange">
                2. Đổi VNĐ sang Hồng Ngọc
                <?php if ($promoPercent > 0): ?>
                    <span class="badge badge--orange">+<?= $promoPercent ?>%</span>
                <?php endif; ?>
            </button>
        </div>

        <!-- TAB 1: NẠP VNĐ QUA VIETQR -->
        <div class="topup-pane" data-topup-pane="bank" <?= $activeTab !== 'bank' ? 'hidden' : '' ?>>
            <?php if (!$hasBankInfo): ?>
                <div class="alert alert--error" style="margin-bottom: 18px;">
                    Hệ thống chưa cấu hình số tài khoản ngân hàng. Vui lòng liên hệ Admin hoặc quay lại sau.
                </div>
            <?php else: ?>
                <div class="topup-bank-grid">
                    <div class="card topup-qr-card">
                        <h2 class="card__title">Quét mã VietQR</h2>
                        <div class="topup-qr-box">
                            <img id="vietqr-img" src="<?= e($vietQrUrl) ?>" alt="Mã VietQR nạp tiền">
                        </div>
                        <p class="topup-qr-hint">Mở ứng dụng ngân hàng và quét mã — số tiền &amp; nội dung sẽ tự điền sẵn.</p>
                    </div>

                    <div class="card">
                        <h2 class="card__title">Thông tin chuyển khoản</h2>

                        <div class="form-group" style="margin-bottom: 12px;">
                            <label class="form-label" for="topup-amount-input">Chọn hoặc nhập số tiền nạp (tối thiểu <?= number_format($minAmount) ?> đ)</label>
                            <div class="topup-quick-amounts">
                                <?php foreach ($quickAmounts as $amt): ?>
                                    <button type="button"
                                            class="topup-amt-btn <?= $amt === $defaultAmount ? 'is-active' : '' ?>"
                                            data-amount="<?= $amt ?>">
                                        <?= number_format($amt) ?> đ
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <input id="topup-amount-input"
                                   class="form-input tabular"
                                   type="number"
                                   min="<?= $minAmount ?>"
                                   step="1000"
                                   value="<?= $defaultAmount ?>">
                        </div>

                        <div class="topup-info-list">
                            <div class="topup-info-row">
                                <span class="topup-info-row__label">Ngân hàng</span>
                                <strong class="topup-info-row__value"><?= e($bankName ?: $bankCode) ?></strong>
                            </div>
                            <div class="topup-info-row">
                                <span class="topup-info-row__label">Số tài khoản</span>
                                <div class="topup-info-row__copy">
                                    <strong class="tabular"><?= e($bankAccount) ?></strong>
                                    <button type="button" class="btn btn--ghost btn--xs" data-copy-text="<?= e($bankAccount) ?>">Copy</button>
                                </div>
                            </div>
                            <div class="topup-info-row">
                                <span class="topup-info-row__label">Chủ tài khoản</span>
                                <strong class="topup-info-row__value"><?= e($bankOwner) ?></strong>
                            </div>
                            <div class="topup-info-row topup-info-row--highlight">
                                <span class="topup-info-row__label">Nội dung CK (bắt buộc)</span>
                                <div class="topup-info-row__copy">
                                    <code class="topup-code"><?= e($transferCode) ?></code>
                                    <button type="button" class="btn btn--primary btn--xs" data-copy-text="<?= e($transferCode) ?>">Copy</button>
                                </div>
                            </div>
                        </div>

                        <div class="topup-bank-actions">
                            <button type="button" id="btn-check-topup" class="btn btn--primary">Kiểm tra giao dịch</button>
                            <span id="topup-check-status" class="topup-check-status"></span>
                        </div>

                        <p class="topup-note">
                            Giao dịch nạp chỉ cộng vào <strong>Số dư VNĐ</strong> và <strong>Tổng nạp</strong>. Sau khi tiền vào, chuyển sang tab <strong>Đổi VNĐ sang Hồng Ngọc</strong> để chọn gói.
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card topup-history-card">
                <h2 class="card__title">Lịch sử nạp VNĐ</h2>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã GD</th>
                                <th>Số tiền</th>
                                <th>Ngân hàng</th>
                                <th>Nội dung</th>
                                <th>Trạng thái</th>
                                <th>Thời gian</th>
                            </tr>
                        </thead>
                        <tbody id="topup-transfers-tbody">
                            <?php if (empty($transfers)): ?>
                                <tr><td colspan="6" class="text-muted text-center">Bạn chưa có giao dịch nạp nào.</td></tr>
                            <?php else: ?>
                                <?php foreach ($transfers as $tx): ?>
                                    <?php
                                    $txStatus = (int) ($tx['status'] ?? 0);
                                    $badgeClass = $txStatus === 1 ? 'badge--green' : ($txStatus === -1 ? 'badge--red' : 'badge--orange');
                                    $badgeLabel = $txStatus === 1 ? 'Đã cộng' : ($txStatus === -1 ? 'Từ chối' : 'Chờ duyệt');
                                    ?>
                                    <tr>
                                        <td class="tabular"><code><?= e((string) ($tx['transaction_id'] ?? '')) ?></code></td>
                                        <td class="tabular"><strong>+<?= number_format((int) ($tx['amount'] ?? 0)) ?> đ</strong></td>
                                        <td><?= e((string) ($tx['bank_name'] ?? '—')) ?></td>
                                        <td><?= e((string) ($tx['description'] ?? '')) ?></td>
                                        <td><span class="badge <?= $badgeClass ?>"><?= $badgeLabel ?></span></td>
                                        <td class="tabular"><?= e((string) ($tx['created_at'] ?? '')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?= $transfersPaginator->render(url('/topup?tab=bank'), 'tpage') ?>
            </div>
        </div>

        <!-- TAB 2: ĐỔI VNĐ -> HỒNG NGỌC -->
        <div class="topup-pane" data-topup-pane="exchange" <?= $activeTab !== 'exchange' ? 'hidden' : '' ?>>
            <?php if ($isOnline): ?>
                <div class="alert alert--error" style="margin-bottom: 16px;">
                    Tài khoản của bạn đang đăng nhập trong game. Vui lòng <strong>thoát game</strong> trước khi đổi VNĐ sang Hồng Ngọc để tránh xung đột số dư.
                </div>
            <?php endif; ?>

            <?php if ($promoPercent > 0): ?>
                <div class="topup-promo-banner">
                    Sự kiện khuyến mãi đang diễn ra: tặng thêm <strong>+<?= $promoPercent ?>% Hồng Ngọc</strong> cho mọi gói quy đổi!
                </div>
            <?php endif; ?>

            <?php if (empty($packages)): ?>
                <div class="card">
                    <p class="text-muted" style="margin: 0;">Hiện chưa có gói quy đổi nào đang mở bán.</p>
                </div>
            <?php else: ?>
                <div class="topup-packages-grid">
                    <?php foreach ($packages as $pkg): ?>
                        <?php
                        $pkgId   = (int) $pkg['id'];
                        $pkgName = (string) $pkg['name'];
                        $cost    = (int) $pkg['vnd_cost'];
                        $baseHn  = (int) $pkg['hong_ngoc'];
                        $totalHn = \App\Services\TopupService::calculateExchangeHongNgoc($baseHn, $promoPercent);
                        $bonusHn = $totalHn - $baseHn;
                        $badge   = trim((string) ($pkg['badge'] ?? ''));
                        $canBuy  = !$isOnline && $vnd >= $cost;
                        ?>
                        <div class="topup-pkg-card <?= $badge !== '' ? 'is-featured' : '' ?>">
                            <?php if ($badge !== ''): ?>
                                <span class="topup-pkg-badge"><?= e($badge) ?></span>
                            <?php endif; ?>
                            <h3 class="topup-pkg-name"><?= e($pkgName) ?></h3>
                            <div class="topup-pkg-price tabular"><?= number_format($cost) ?> đ</div>
                            <div class="topup-pkg-reward">
                                <strong class="tabular"><?= number_format($totalHn) ?></strong>
                                <span>Hồng Ngọc</span>
                            </div>
                            <?php if ($bonusHn > 0): ?>
                                <div class="topup-pkg-bonus tabular">
                                    Gốc <?= number_format($baseHn) ?> + KM <?= number_format($bonusHn) ?> (+<?= $promoPercent ?>%)
                                </div>
                            <?php endif; ?>
                            <form method="POST"
                                  action="<?= e(url('/topup/exchange')) ?>"
                                  class="topup-pkg-form"
                                  data-confirm-title="Xác nhận quy đổi"
                                  data-confirm="Đổi <?= number_format($cost) ?> VNĐ lấy <?= number_format($totalHn) ?> Hồng Ngọc (<?= e($pkgName) ?>)?"
                                  data-confirm-ok="Đổi ngay">
                                <?= csrf_field() ?>
                                <input type="hidden" name="package_id" value="<?= $pkgId ?>">
                                <button type="submit"
                                        class="btn btn--primary btn--full"
                                        <?= $canBuy ? '' : 'disabled' ?>>
                                    <?= $isOnline ? 'Thoát game để đổi' : ($vnd >= $cost ? 'Đổi ngay' : 'Không đủ VNĐ') ?>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="card topup-history-card">
                <h2 class="card__title">Lịch sử quy đổi Hồng Ngọc</h2>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Gói</th>
                                <th>VNĐ đã trừ</th>
                                <th>Hồng Ngọc nhận</th>
                                <th>Thời gian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($exchanges)): ?>
                                <tr><td colspan="4" class="text-muted text-center">Bạn chưa có giao dịch quy đổi nào.</td></tr>
                            <?php else: ?>
                                <?php foreach ($exchanges as $ex): ?>
                                    <tr>
                                        <td><strong><?= e((string) ($ex['package_name'] ?? '')) ?></strong></td>
                                        <td class="tabular">-<?= number_format((int) ($ex['vnd_spent'] ?? 0)) ?> đ</td>
                                        <td class="tabular"><strong class="text-accent">+<?= number_format((int) ($ex['hong_ngoc_received'] ?? 0)) ?></strong></td>
                                        <td class="tabular"><?= e((string) ($ex['created_at'] ?? '')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?= $exchangesPaginator->render(url('/topup?tab=exchange'), 'epage') ?>
            </div>
        </div>
    </div>
</section>

<div id="topup-toast" class="topup-toast" hidden role="status" aria-live="polite"></div>

<script type="application/json" id="topup-page-config"><?= json_encode([
    'bankCode'     => $bankCode,
    'bankAccount'  => (string) preg_replace('/[^A-Za-z0-9]/', '', $bankAccount),
    'bankOwner'    => $bankOwner,
    'transferCode' => $transferCode,
    'template'     => $qrTemplate,
    'minAmount'    => $minAmount,
    'statusUrl'    => url('/topup/status'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
