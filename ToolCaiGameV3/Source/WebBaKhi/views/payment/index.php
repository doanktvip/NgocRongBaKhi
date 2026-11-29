<div class="card">
    <div class="card-header">
        <h2 class="card-title">💳 Nạp Tiền & Chuyển Khoản Tự Động</h2>
        <span style="color: #9CA3AF; font-size: 13px;">Tài khoản nạp: <strong style="color: #F59E0B;"><?= e($username) ?></strong></span>
    </div>

    <!-- Payment Methods Tab Nav -->
    <div style="display: flex; gap: 8px; margin-bottom: 24px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
        <button type="button" class="btn btn-primary btn-sm pay-tab-btn" onclick="switchPayTab('tab-bank', this)">
            🏦 Chuyển Khoản VietQR / SePay (Khuyên Dùng +10%)
        </button>
        <button type="button" class="btn btn-dark btn-sm pay-tab-btn" onclick="switchPayTab('tab-card', this)">
            📱 Nạp Thẻ Cào (Viettel, Vina, Mobi, Zing)
        </button>
        <button type="button" class="btn btn-dark btn-sm pay-tab-btn" onclick="switchPayTab('tab-history', this)">
            📜 Lịch Sử Giao Dịch
        </button>
    </div>

    <!-- TAB 1: Chuyển Khoản Ngân Hàng VietQR -->
    <div id="tab-bank" class="pay-tab-content">
        <div class="grid-2">
            <div>
                <h3 style="color: #F59E0B; font-size: 16px; margin-bottom: 12px;">Thông Tin Tài Khoản Ngân Hàng</h3>
                <div style="background: #12151C; padding: 18px; border-radius: var(--radius-sm); border: 1px solid var(--border-color); display: flex; flex-direction: column; gap: 12px; font-size: 14px;">
                    <div>
                        <span style="color: #9CA3AF; display: block; font-size: 12px;">NGÂN HÀNG:</span>
                        <strong style="color: #FFFFFF; font-size: 15px;">MB BANK (Ngân hàng Quân Đội)</strong>
                    </div>
                    <div>
                        <span style="color: #9CA3AF; display: block; font-size: 12px;">SỐ TÀI KHOẢN:</span>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <strong style="color: #4ADE80; font-family: var(--font-heading); font-size: 18px;">999988889999</strong>
                            <button type="button" class="btn btn-dark btn-sm" onclick="copyText('999988889999', this)">Sao Chép</button>
                        </div>
                    </div>
                    <div>
                        <span style="color: #9CA3AF; display: block; font-size: 12px;">CHỦ TÀI KHOẢN:</span>
                        <strong style="color: #FFFFFF;">NGOC RONG BA KHI</strong>
                    </div>
                    <div>
                        <span style="color: #9CA3AF; display: block; font-size: 12px;">NỘI DUNG CHUYỂN KHOẢN (BẮT BUỘC CHÍNH XÁC):</span>
                        <div style="display: flex; align-items: center; gap: 8px; margin-top: 4px;">
                            <strong style="color: #EA580C; font-family: var(--font-heading); font-size: 18px;"><?= e($transferContent) ?></strong>
                            <button type="button" class="btn btn-primary btn-sm" onclick="copyText('<?= e($transferContent) ?>', this)">Sao Chép Cú Pháp</button>
                        </div>
                    </div>
                </div>

                <div class="alert alert-success" style="margin-top: 16px; font-size: 13px;">
                    💡 Hệ thống tự động kiểm tra biến động số dư và cộng tiền sau 30-60 giây kể từ khi chuyển khoản thành công.
                </div>
            </div>

            <!-- VietQR Image -->
            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; background: #12151C; padding: 20px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <div style="background: #FFFFFF; padding: 12px; border-radius: 8px; margin-bottom: 12px;">
                    <img src="https://api.vietqr.io/image/970422-999988889999-print.jpg?accountName=NGOC%20RONG%20BA%20KHI&addInfo=<?= urlencode($transferContent) ?>" 
                         alt="Mã VietQR Chuyển Khoản" style="width: 220px; height: 220px; display: block; object-fit: contain;">
                </div>
                <span style="font-size: 13px; color: #9CA3AF; text-align: center;">Mở App Ngân Hàng Quét Mã QR để tự điền nội dung</span>
            </div>
        </div>
    </div>

    <!-- TAB 2: Nạp Thẻ Cào -->
    <div id="tab-card" class="pay-tab-content" style="display: none;">
        <form action="<?= url('/payment/card') ?>" method="POST" style="max-width: 540px; margin: 0 auto;">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Loại Thẻ Cào</label>
                <select name="telco" class="form-control" required>
                    <option value="VIETTEL">Viettel</option>
                    <option value="VINAPHONE">Vinaphone</option>
                    <option value="MOBIFONE">Mobifone</option>
                    <option value="ZING">Zing Card</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Mệnh Giá Thẻ</label>
                <select name="amount" class="form-control" required>
                    <option value="10000">10.000 VNĐ</option>
                    <option value="20000">20.000 VNĐ</option>
                    <option value="30000">30.000 VNĐ</option>
                    <option value="50000">50.000 VNĐ</option>
                    <option value="100000">100.000 VNĐ</option>
                    <option value="200000">200.000 VNĐ</option>
                    <option value="300000">300.000 VNĐ</option>
                    <option value="500000">500.000 VNĐ</option>
                    <option value="1000000">1.000.000 VNĐ</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Mã Số Serial</label>
                <input type="text" name="serial" class="form-control" placeholder="Nhập số serial in trên thẻ..." required>
            </div>

            <div class="form-group">
                <label class="form-label">Mã Thẻ (Mã Cào)</label>
                <input type="text" name="pin" class="form-control" placeholder="Nhập mã thẻ dưới lớp cào..." required>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 20px;">Gửi Thẻ Cào</button>
        </form>
    </div>

    <!-- TAB 3: Lịch Sử Giao Dịch -->
    <div id="tab-history" class="pay-tab-content" style="display: none;">
        <h3 style="font-size: 15px; margin-bottom: 12px; color: #EA580C;">Lịch Sử Nạp Thẻ Cào</h3>
        <div class="table-responsive" style="margin-bottom: 24px;">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Loại Thẻ</th>
                        <th>Mệnh Giá</th>
                        <th>Số Serial</th>
                        <th>Trạng Thái</th>
                        <th>Thời Gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($cardHistory)): ?>
                        <?php foreach ($cardHistory as $cd): ?>
                            <tr>
                                <td><span class="badge badge-guide"><?= e($cd['telco']) ?></span></td>
                                <td style="font-weight: 700; color: #F59E0B;"><?= number_format($cd['declared_value']) ?>đ</td>
                                <td style="font-family: monospace;"><?= e($cd['serial']) ?></td>
                                <td>
                                    <?php if ($cd['status'] === 1): ?>
                                        <span class="badge" style="background: #16A34A; color: #FFF;">Thành Công</span>
                                    <?php elseif ($cd['status'] === 2): ?>
                                        <span class="badge badge-notice">Thất Bại</span>
                                    <?php else: ?>
                                        <span class="badge badge-gold">Đang Xử Lý</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 12px; color: #6B7280;"><?= date('d/m/Y H:i', strtotime($cd['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; color: #6B7280;">Chưa có giao dịch thẻ cào nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h3 style="font-size: 15px; margin-bottom: 12px; color: #4ADE80;">Lịch Sử Chuyển Khoản Ngân Hàng</h3>
        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Mã Giao Dịch</th>
                        <th>Ngân Hàng</th>
                        <th>Số Tiền</th>
                        <th>Nội Dung</th>
                        <th>Trạng Thái</th>
                        <th>Thời Gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($bankHistory)): ?>
                        <?php foreach ($bankHistory as $bk): ?>
                            <tr>
                                <td style="font-family: monospace;"><?= e($bk['tran_id']) ?></td>
                                <td><?= e($bk['bank_name']) ?></td>
                                <td style="font-weight: 700; color: #4ADE80;">+<?= number_format($bk['amount']) ?>đ</td>
                                <td style="font-size: 13px; color: #9CA3AF;"><?= e($bk['description']) ?></td>
                                <td><span class="badge" style="background: #16A34A; color: #FFF;">Thành Công</span></td>
                                <td style="font-size: 12px; color: #6B7280;"><?= date('d/m/Y H:i', strtotime($bk['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align: center; color: #6B7280;">Chưa có giao dịch chuyển khoản nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function switchPayTab(tabId, btn) {
    document.querySelectorAll('.pay-tab-content').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.pay-tab-btn').forEach(b => {
        b.classList.remove('btn-primary');
        b.classList.add('btn-dark');
    });
    document.getElementById(tabId).style.display = 'block';
    btn.classList.remove('btn-dark');
    btn.classList.add('btn-primary');
}

function copyText(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
        const orig = btn.innerText;
        btn.innerText = 'Đã chép!';
        setTimeout(() => btn.innerText = orig, 2000);
    });
}
</script>
