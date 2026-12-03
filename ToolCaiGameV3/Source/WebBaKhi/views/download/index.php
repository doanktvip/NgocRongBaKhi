<section class="download-page">
    <div class="container">
        <div class="card" style="margin-bottom: 20px;">
            <div class="download-header">
                <h1 class="download-header__title">Tải game Ngọc Rồng Bá Khí</h1>
                <p class="download-header__sub">Chọn phiên bản phù hợp với thiết bị của bạn để bắt đầu trải nghiệm.</p>
            </div>

            <div class="download-grid">
                <?php foreach ($downloads as $item): ?>
                    <article class="download-card">
                        <div class="download-card__top">
                            <?php if ($item['icon'] !== ''): ?>
                                <img class="download-card__icon" src="<?= e(asset($item['icon'])) ?>" alt="<?= e($item['name']) ?>">
                            <?php endif; ?>
                            <div>
                                <h2 class="download-card__title"><?= e($item['name']) ?></h2>
                                <div class="download-card__meta">
                                    <?php if ($item['version'] !== ''): ?>
                                        <span class="badge badge--orange"><?= e($item['version']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($item['size'] !== ''): ?>
                                        <span>Dung lượng: <?= e($item['size']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($item['updated_at'] !== ''): ?>
                                        <span>Cập nhật: <?= e($item['updated_at']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($item['note'] !== ''): ?>
                                    <p class="download-card__note"><?= e($item['note']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="download-card__actions">
                            <?php if ($item['href'] !== ''): ?>
                                <?php if ($item['is_external']): ?>
                                    <a class="btn btn--primary" href="<?= e($item['href']) ?>" target="_blank" rel="noopener noreferrer">Tải xuống ngay</a>
                                <?php else: ?>
                                    <a class="btn btn--primary" href="<?= e(url($item['href'])) ?>" download>Tải xuống ngay</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <button class="btn btn--ghost" type="button" disabled>Sắp ra mắt</button>
                            <?php endif; ?>

                            <?php if ($item['mirror_href'] !== ''): ?>
                                <?php if ($item['mirror_ext']): ?>
                                    <a class="btn btn--ghost" href="<?= e($item['mirror_href']) ?>" target="_blank" rel="noopener noreferrer">Link dự phòng</a>
                                <?php else: ?>
                                    <a class="btn btn--ghost" href="<?= e(url($item['mirror_href'])) ?>" download>Link dự phòng</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <h2 class="card__title">Hướng dẫn cài đặt &amp; Lưu ý</h2>
            <ul class="download-guide__list">
                <li><strong>PC (Windows):</strong> Tải file về rồi giải nén toàn bộ thư mục trước khi mở game. Nếu Windows Defender cảnh báo nhầm, hãy thêm thư mục game vào danh sách loại trừ (Exclusions).</li>
                <li><strong>Android (APK):</strong> Bật tùy chọn <em>"Cài đặt ứng dụng từ nguồn không xác định"</em> trong phần Cài đặt bảo mật của điện thoại rồi mở file <code>.apk</code> để cài.</li>
                <li><strong>iOS (iPhone/iPad):</strong> Cài đặt qua TestFlight hoặc ứng dụng cài đặt; nếu dùng bản ký chứng chỉ doanh nghiệp, vào <em>Cài đặt → Cài đặt chung → Quản lý VPN &amp; Thiết bị</em> để tin cậy nhà phát triển.</li>
            </ul>
        </div>
    </div>
</section>
