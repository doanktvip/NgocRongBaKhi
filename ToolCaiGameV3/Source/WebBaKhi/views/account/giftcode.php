<div class="card">
    <div class="card-header">
        <h2 class="card-title">🎁 Mã Quà Tặng Tân Thủ & Tri Ân (Giftcode)</h2>
    </div>

    <p style="color: #9CA3AF; margin-bottom: 20px; font-size: 14px;">
        Thu thập các mã Giftcode máy chủ dưới đây và vào game gặp <strong>NPC Quy Lão Kame (Đảo Kame)</strong> để nhập và nhận thưởng miễn phí!
    </p>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">
        <?php if (!empty($publicCodes)): ?>
            <?php foreach ($publicCodes as $code): ?>
                <div style="background: #12151C; border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 18px; position: relative;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <span style="font-family: var(--font-heading); font-size: 18px; font-weight: 800; color: #F59E0B; letter-spacing: 1px;">
                            <?= e($code['code']) ?>
                        </span>
                        <button type="button" class="btn btn-dark btn-sm" onclick="copyGiftcode('<?= e($code['code']) ?>', this)">
                            Sao Chép
                        </button>
                    </div>

                    <div style="font-size: 13px; color: #D1D5DB; margin-bottom: 12px;">
                        <strong style="color: #9CA3AF; display: block; margin-bottom: 6px;">Phần thưởng bao gồm:</strong>
                        <?php if (!empty($code['rewards']) && is_array($code['rewards'])): ?>
                            <ul style="margin-left: 18px; line-height: 1.6;">
                                <?php foreach ($code['rewards'] as $rw): ?>
                                    <li><?= e($rw['name'] ?? 'Vật phẩm') ?>: <strong>x<?= $rw['quantity'] ?? 1 ?></strong></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <span>Thỏi vàng, ngọc xanh và trang bị tân thủ ngẫu nhiên.</span>
                        <?php endif; ?>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 12px; color: #6B7280; border-top: 1px solid rgba(255,255,255,0.06); padding-top: 8px;">
                        <span>Lượt dùng: <?= number_format($code['count_left'] ?? 0) ?></span>
                        <span>HSD: Vĩnh viễn</span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align: center; color: #6B7280; padding: 24px; grid-column: 1 / -1;">
                Hiện tại chưa có mã quà tặng công khai. Vui lòng theo dõi Fanpage hoặc Diễn đàn để nhận mã sớm nhất!
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function copyGiftcode(code, btn) {
    navigator.clipboard.writeText(code).then(() => {
        const originalText = btn.innerText;
        btn.innerText = 'Đã chép!';
        btn.style.color = '#4ADE80';
        setTimeout(() => {
            btn.innerText = originalText;
            btn.style.color = '';
        }, 2000);
    });
}
</script>
