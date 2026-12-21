<form method="POST" action="<?= e(url('/admin/settings')) ?>" class="stack stack--lg">
    <?= \App\Core\Csrf::field() ?>

    <div class="grid grid--2" style="gap: 18px;">
        <div class="card">
            <h2 class="card__title">Thông tin chung &amp; Trạng thái</h2>
            <div class="stack stack--sm">
                <div class="form-group">
                    <label class="form-label" for="ServerName">Tên Server</label>
                    <input id="ServerName" class="form-input" type="text" name="ServerName" value="<?= e((string) ($settings['ServerName'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="Title">Tiêu đề Website (Title)</label>
                    <input id="Title" class="form-input" type="text" name="Title" value="<?= e((string) ($settings['Title'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="Description">Mô tả (Description)</label>
                    <textarea id="Description" class="form-input" name="Description" rows="2"><?= e((string) ($settings['Description'] ?? '')) ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="Keywords">Từ khóa (Keywords)</label>
                    <input id="Keywords" class="form-input" type="text" name="Keywords" value="<?= e((string) ($settings['Keywords'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="status">Trạng thái Website</label>
                    <select id="status" class="form-input" name="status">
                        <option value="1" <?= (int) ($settings['status'] ?? 1) === 1 ? 'selected' : '' ?>>Online (Hoạt động)</option>
                        <option value="0" <?= (int) ($settings['status'] ?? 1) === 0 ? 'selected' : '' ?>>Bảo trì</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 class="card__title">Liên kết cộng đồng &amp; Hỗ trợ</h2>
            <div class="stack stack--sm">
                <div class="form-group">
                    <label class="form-label" for="Fanpage">Fanpage</label>
                    <input id="Fanpage" class="form-input" type="url" name="Fanpage" placeholder="https://..." value="<?= e((string) ($settings['Fanpage'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="Group">Group Cộng đồng</label>
                    <input id="Group" class="form-input" type="url" name="Group" placeholder="https://..." value="<?= e((string) ($settings['Group'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="Zalo">Nhóm Zalo</label>
                    <input id="Zalo" class="form-input" type="url" name="Zalo" placeholder="https://..." value="<?= e((string) ($settings['Zalo'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="EmailSupport">Email hỗ trợ</label>
                    <input id="EmailSupport" class="form-input" type="email" name="EmailSupport" placeholder="support@..." value="<?= e((string) ($settings['EmailSupport'] ?? '')) ?>">
                </div>
            </div>
        </div>

        <div class="card">
            <h2 class="card__title">Thông tin ngân hàng nạp tiền</h2>
            <div class="stack stack--sm">
                <div class="form-group">
                    <label class="form-label" for="bank_name">Tên ngân hàng</label>
                    <?php
                    $currentBank = (string) ($settings['bank_name'] ?? '');
                    $bankList    = $banks ?? [];
                    $hasMatch    = false;
                    foreach ($bankList as $bVal => $bLabel) {
                        if (strcasecmp($currentBank, $bVal) === 0) {
                            $hasMatch = true;
                            break;
                        }
                    }
                    ?>
                    <select id="bank_name" class="form-input" name="bank_name">
                        <option value="">-- Chọn ngân hàng --</option>
                        <?php if ($currentBank !== '' && !$hasMatch): ?>
                            <option value="<?= e($currentBank) ?>" selected><?= e($currentBank) ?> (hiện tại)</option>
                        <?php endif; ?>
                        <?php foreach ($bankList as $bVal => $bLabel): ?>
                            <option value="<?= e($bVal) ?>" <?= strcasecmp($currentBank, $bVal) === 0 ? 'selected' : '' ?>><?= e($bLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="bank_account">Số tài khoản</label>
                    <input id="bank_account" class="form-input" type="text" name="bank_account" value="<?= e((string) ($settings['bank_account'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="bank_owner">Chủ tài khoản</label>
                    <input id="bank_owner" class="form-input" type="text" name="bank_owner" value="<?= e((string) ($settings['bank_owner'] ?? '')) ?>">
                </div>
                <div class="grid grid--2" style="gap: 10px;">
                    <div class="form-group">
                        <label class="form-label" for="topup_prefix">Tiền tố nội dung CK</label>
                        <input id="topup_prefix" class="form-input" type="text" name="topup_prefix" maxlength="20" placeholder="NROBK" value="<?= e((string) ($settings['topup_prefix'] ?? 'NROBK')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="topup_min_amount">Nạp tối thiểu (VNĐ)</label>
                        <input id="topup_min_amount" class="form-input" type="number" name="topup_min_amount" min="1000" max="100000000" step="1000" value="<?= (int) ($settings['topup_min_amount'] ?? 10000) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="topup_promo_percent">Khuyến mãi đổi Hồng Ngọc (%)</label>
                        <input id="topup_promo_percent" class="form-input" type="number" name="topup_promo_percent" min="0" max="200" value="<?= (int) ($settings['topup_promo_percent'] ?? 0) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="vietqr_template">Mẫu ảnh VietQR</label>
                        <?php $curTpl = (string) ($settings['vietqr_template'] ?? 'compact2'); ?>
                        <select id="vietqr_template" class="form-input" name="vietqr_template">
                            <option value="compact2" <?= $curTpl === 'compact2' ? 'selected' : '' ?>>compact2 (đầy đủ)</option>
                            <option value="compact" <?= $curTpl === 'compact' ? 'selected' : '' ?>>compact (gọn)</option>
                            <option value="qr_only" <?= $curTpl === 'qr_only' ? 'selected' : '' ?>>qr_only (chỉ mã QR)</option>
                            <option value="print" <?= $curTpl === 'print' ? 'selected' : '' ?>>print (in ấn)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 class="card__title">Cloudflare Turnstile</h2>
            <div class="stack stack--sm">
                <div class="form-group">
                    <label class="form-label" for="SiteKey">Site Key</label>
                    <input id="SiteKey" class="form-input" type="text" name="SiteKey" value="<?= e((string) ($settings['SiteKey'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="SecretKey">Secret Key</label>
                    <input id="SecretKey" class="form-input" type="password" name="SecretKey" value="" autocomplete="new-password" placeholder="<?= !empty($hasSecretKey) ? 'Đã cấu hình — để trống nếu giữ nguyên' : 'Nhập Secret Key mới...' ?>">
                </div>
            </div>
        </div>
    </div>

    <div>
        <button class="btn btn--primary" type="submit">Lưu cấu hình</button>
    </div>
</form>
