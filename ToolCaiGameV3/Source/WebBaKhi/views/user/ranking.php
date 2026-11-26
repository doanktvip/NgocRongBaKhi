<style>
    .rank-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
    .rank-table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 0.9rem; }
    .rank-table th { background: rgba(15, 23, 42, 0.8); padding: 12px; text-align: left; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; border-bottom: 2px solid var(--card-border); }
    .rank-table td { padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); }
    .rank-num { font-weight: 900; width: 40px; text-align: center; }
    .top-1 { color: #facc15; font-size: 1.1rem; }
    .top-2 { color: #e2e8f0; font-size: 1.05rem; }
    .top-3 { color: #f97316; font-size: 1rem; }
    @media (max-width: 800px) { .rank-grid { grid-template-columns: 1fr; } }
</style>

<div class="rank-grid">
    <div class="card">
        <h3 class="card-title" style="color:#38bdf8;"><i class="fa-solid fa-fire"></i> Top 20 Sức Mạnh Cao Nhất</h3>
        <table class="rank-table">
            <thead>
                <tr>
                    <th style="width:50px;">Hạng</th>
                    <th>Nhân vật</th>
                    <th>Hành tinh</th>
                    <th style="text-align:right;">Sức Mạnh</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topPower as $idx => $p): ?>
                    <tr>
                        <td class="rank-num <?= $idx == 0 ? 'top-1' : ($idx == 1 ? 'top-2' : ($idx == 2 ? 'top-3' : '')) ?>">
                            <?= $idx + 1 ?>
                        </td>
                        <td style="font-weight:700; color:#fff;"><?= htmlspecialchars($p['name']) ?></td>
                        <td style="color:var(--text-muted);"><?= $p['gender'] == 0 ? 'Trái Đất' : ($p['gender'] == 1 ? 'Namếc' : 'Xayda') ?></td>
                        <td style="text-align:right; font-weight:800; color:#facc15;"><?= number_format($p['power']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3 class="card-title" style="color:#f59e0b;"><i class="fa-solid fa-crown"></i> Top 20 Phú Hộ Nạp Thẻ</h3>
        <table class="rank-table">
            <thead>
                <tr>
                    <th style="width:50px;">Hạng</th>
                    <th>Tài khoản</th>
                    <th style="text-align:right;">Tổng Nạp</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topNap as $idx => $a): ?>
                    <tr>
                        <td class="rank-num <?= $idx == 0 ? 'top-1' : ($idx == 1 ? 'top-2' : ($idx == 2 ? 'top-3' : '')) ?>">
                            <?= $idx + 1 ?>
                        </td>
                        <td style="font-weight:700; color:#fff;"><?= htmlspecialchars(substr($a['username'], 0, 3) . '***' . substr($a['username'], -2)) ?></td>
                        <td style="text-align:right; font-weight:800; color:#38bdf8;"><?= number_format($a['tongnap']) ?> đ</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
