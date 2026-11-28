<div class="home-page">
    <!-- Download Box -->
    <section id="download" class="panel-box download-panel">
        <h2 class="panel-title">TẢI GAME NGỌC RỒNG BA KHI</h2>
        <div class="download-grid">
            <a href="/assets/download/NRO.apk" class="download-btn btn-apk">
                <span class="icon">📱</span>
                <span class="text">Bản Android (APK)<small>Dành cho điện thoại Android</small></span>
            </a>
            <a href="/assets/download/NRO.rar" class="download-btn btn-pc">
                <span class="icon">💻</span>
                <span class="text">Bản PC (Máy Tính)<small>Chạy mượt mà trên Windows</small></span>
            </a>
            <a href="#" class="download-btn btn-ios">
                <span class="icon">🍎</span>
                <span class="text">Bản iOS (iPhone)<small>Cài đặt qua TestFlight / IPA</small></span>
            </a>
        </div>
    </section>

    <!-- Server Highlights -->
    <section class="panel-box intro-panel">
        <h2 class="panel-title">TÍNH NĂNG NỔI BẬT</h2>
        <div class="features-list">
            <div class="feature-item">
                <h3>🔥 Đệ Tử & Cải Trang VIP</h3>
                <p>Hệ thống kỹ năng đệ tử đa dạng, cải trang chuẩn truyện tranh, hiệu ứng cực đẹp.</p>
            </div>
            <div class="feature-item">
                <h3>⚡ Tối Ưu Tốc Độ Cao</h3>
                <p>Máy chủ sử dụng Virtual Threads Java 21 thế hệ mới, chống giật lag, chống mất đồ 100%.</p>
            </div>
            <div class="feature-item">
                <h3>💎 Cày Cuốc Công Bằng</h3>
                <p>Nhiệm vụ, boss săn ngọc và vàng dồi dào, cân bằng sức mạnh giữa dân cày và nạp thẻ.</p>
            </div>
        </div>
    </section>

    <!-- Top Ranking Board -->
    <section id="ranking" class="panel-box ranking-panel">
        <h2 class="panel-title">BẢNG XẾP HẠNG CAO THỦ</h2>
        <div class="table-responsive">
            <table class="nro-table">
                <thead>
                    <tr>
                        <th>Hạng</th>
                        <th>Nhân Vật</th>
                        <th>Hành Tinh</th>
                        <th>Sức Mạnh</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($topPower)): ?>
                        <?php foreach ($topPower as $index => $player): ?>
                            <tr>
                                <td class="rank-badge rank-<?= $index + 1 ?>">#<?= $index + 1 ?></td>
                                <td class="player-name"><strong><?= htmlspecialchars($player['name'] ?? 'N/A') ?></strong></td>
                                <td>
                                    <?php
                                    $gender = (int)($player['gender'] ?? 0);
                                    echo $gender === 0 ? 'Trái Đất' : ($gender === 1 ? 'Namếc' : 'Xayda');
                                    ?>
                                </td>
                                <td class="player-power"><?= number_format($player['power'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center">Chưa có dữ liệu bảng xếp hạng.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
