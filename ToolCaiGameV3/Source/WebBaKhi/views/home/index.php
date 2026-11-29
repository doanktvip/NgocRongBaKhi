<!-- Hero Banner -->
<section class="hero-banner">
    <h1 class="hero-title">Chào Mừng Đến Với Ngọc Rồng Ba Khí</h1>
    <p class="hero-subtitle">
        Máy chủ MMORPG 2D 7 Viên Ngọc Rồng đỉnh cao — Đồ họa chuẩn nguyên tác, lối chơi cày cuốc hấp dẫn, hệ thống chống lỗi dữ liệu toàn diện!
    </p>

    <!-- Download Multi-Platform -->
    <div class="download-grid">
        <a href="#download-pc" class="download-btn-card">
            <span style="font-size: 32px;">💻</span>
            <span class="download-name">Bản PC (Windows)</span>
            <span class="download-sub">Bản Mod HD Auto Mượt</span>
        </a>
        <a href="#download-android" class="download-btn-card">
            <span style="font-size: 32px;">📱</span>
            <span class="download-name">Bản Android (APK)</span>
            <span class="download-sub">Dung lượng nhẹ, tương thích cao</span>
        </a>
        <a href="#download-ios" class="download-btn-card">
            <span style="font-size: 32px;">🍏</span>
            <span class="download-name">Bản iOS (iPhone)</span>
            <span class="download-sub">Cài đặt qua TestFlight / IPA</span>
        </a>
        <a href="#download-java" class="download-btn-card">
            <span style="font-size: 32px;">☕</span>
            <span class="download-name">Bản Java (J2ME)</span>
            <span class="download-sub">Dành cho giả lập & máy cổ</span>
        </a>
    </div>
</section>

<!-- Content Grid -->
<div class="grid-2" style="margin-top: 30px;">
    <!-- Left Column: Thông báo & Bài viết diễn đàn -->
    <div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">📢 Tin Tức & Thông Báo Quan Trọng</h3>
                <a href="<?= url('/forum?category=notice') ?>" class="btn btn-dark btn-sm">Xem tất cả</a>
            </div>

            <?php if (!empty($pinnedPosts)): ?>
                <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px;">
                    <?php foreach ($pinnedPosts as $p): ?>
                        <div style="background: rgba(234, 88, 12, 0.08); border-left: 3px solid #EA580C; padding: 12px 14px; border-radius: 4px;">
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <span class="badge badge-notice">Ghim</span>
                                <a href="<?= url('/forum/' . $p['id']) ?>" style="font-weight: 700; color: #FFFFFF; font-size: 15px;">
                                    <?= e($p['title']) ?>
                                </a>
                            </div>
                            <div style="font-size: 12px; color: #9CA3AF; display: flex; gap: 16px;">
                                <span>📅 <?= date('d/m/Y', strtotime($p['created_at'])) ?></span>
                                <span>👁️ <?= number_format($p['views']) ?> lượt xem</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h4 style="margin-bottom: 12px; font-size: 15px; color: #D1D5DB; text-transform: uppercase;">Bài viết mới nhất</h4>
            <?php if (!empty($recentPosts)): ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach ($recentPosts as $p): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.06);">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span class="badge badge-<?= $p['category'] === 'event' ? 'event' : ($p['category'] === 'guide' ? 'guide' : 'chat') ?>">
                                    <?= strtoupper($p['category']) ?>
                                </span>
                                <a href="<?= url('/forum/' . $p['id']) ?>" style="color: #E5E7EB; font-weight: 500;">
                                    <?= e($p['title']) ?>
                                </a>
                            </div>
                            <span style="font-size: 12px; color: #6B7280;"><?= date('d/m', strtotime($p['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="color: #6B7280; font-size: 13px;">Chưa có bài viết nào.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Top Sức Mạnh & Thông Tin Server -->
    <div>
        <!-- Trạng thái máy chủ -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">⚡ Máy Chủ Ba Khí</h3>
                <span class="badge" style="background: #16A34A; color: #FFF;">Hoạt Động</span>
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 14px;">
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #9CA3AF;">Trạng thái:</span>
                    <span style="font-weight: 700; color: #4ADE80;">ONLINE</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #9CA3AF;">Phiên bản:</span>
                    <span style="font-weight: 700;"><?= e($stats['server_version']) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #9CA3AF;">Tỷ lệ kinh nghiệm:</span>
                    <span style="font-weight: 700; color: #F59E0B;"><?= e($stats['exp_rate']) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #9CA3AF;">Tổng cư dân:</span>
                    <span style="font-weight: 700;"><?= number_format($stats['total_players']) ?> chiến binh</span>
                </div>
            </div>
            <div style="margin-top: 16px;">
                <a href="<?= url('/payment') ?>" class="btn btn-primary btn-block">Nạp Tiền Nhận Thỏi Vàng</a>
            </div>
        </div>

        <!-- Top Sức Mạnh Preview -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">🏆 Top Sức Mạnh</h3>
                <a href="<?= url('/bang-xep-hang') ?>" class="btn btn-dark btn-sm">Xem tất cả</a>
            </div>
            <?php if (!empty($topPower)): ?>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php foreach ($topPower as $idx => $pl): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid rgba(255,255,255,0.05);">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-family: var(--font-heading); font-weight: 800; width: 20px; color: <?= $idx === 0 ? '#F59E0B' : ($idx === 1 ? '#94A3B8' : ($idx === 2 ? '#B45309' : '#6B7280')) ?>;">
                                    #<?= $idx + 1 ?>
                                </span>
                                <span style="font-weight: 600; color: #F3F4F6;"><?= e($pl['name']) ?></span>
                            </div>
                            <span style="font-family: var(--font-heading); font-weight: 700; color: #F59E0B; font-size: 13px;">
                                <?= number_format($pl['power']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="color: #6B7280; font-size: 13px;">Đang cập nhật dữ liệu bảng xếp hạng...</p>
            <?php endif; ?>
        </div>
    </div>
</div>
