<?php
$code    = (int) ($status ?? 404);
$path    = \App\Core\Request::path();
$method  = \App\Core\Request::method();
$isDebug = \App\Core\ErrorHandler::isDebug();

$meta = match ($code) {
    400 => ['label' => 'Yêu cầu không hợp lệ', 'heading' => 'Dữ liệu gửi lên chưa đúng định dạng!', 'tone' => 'warning'],
    401 => ['label' => 'Chưa đăng nhập', 'heading' => 'Bạn cần đăng nhập để vào khu vực này!', 'tone' => 'warning'],
    403 => ['label' => 'Truy cập bị từ chối', 'heading' => 'Bạn không có quyền thực hiện thao tác này!', 'tone' => 'warning'],
    404 => ['label' => 'Không tìm thấy', 'heading' => 'Trang bạn đang tìm không tồn tại!', 'tone' => 'accent'],
    405 => ['label' => 'Phương thức không hợp lệ', 'heading' => 'Phương thức truy cập không được hỗ trợ!', 'tone' => 'warning'],
    429 => ['label' => 'Thao tác quá nhanh', 'heading' => 'Hệ thống đang tạm giới hạn tốc độ!', 'tone' => 'warning'],
    500 => ['label' => 'Lỗi máy chủ', 'heading' => 'Máy chủ đang gặp sự cố bất ngờ!', 'tone' => 'danger'],
    default => ['label' => 'Sự cố hệ thống', 'heading' => 'Đã có lỗi xảy ra khi xử lý yêu cầu!', 'tone' => 'accent'],
};

$displayMessage = $message ?? 'Trang bạn đang tìm có thể đã bị di chuyển hoặc không còn tồn tại.';
$copyPayload    = "[{$code}] {$method} {$path}";

$retrySeconds = 0;
if ($code === 429 && preg_match('/(\d+)\s*giây/u', $displayMessage, $m)) {
    $retrySeconds = (int) $m[1];
}
$retryUrl = ($method !== 'GET') ? url($path) : '';
?>

<section class="error-page" data-tone="<?= e($meta['tone']) ?>">
    <div class="container">
        <div class="error-card">
            <div class="error-card__glow" aria-hidden="true"></div>

            <div class="error-badge">
                <img src="<?= asset('img/4.png') ?>" alt="" class="error-badge__orb" width="18" height="18" aria-hidden="true">
                <span>MÃ LỖI <?= $code ?> &bull; <?= e($meta['label']) ?></span>
            </div>

            <div class="error-code" aria-hidden="true"><?= $code ?></div>

            <h1 class="error-title"><?= e($meta['heading']) ?></h1>

            <?php if ($retrySeconds > 0): ?>
                <p class="error-desc" data-countdown-text>
                    Bạn thao tác quá nhanh. Vui lòng thử lại sau <strong data-countdown="<?= $retrySeconds ?>"><?= $retrySeconds ?></strong> giây.
                </p>
            <?php else: ?>
                <p class="error-desc"><?= e($displayMessage) ?></p>
            <?php endif; ?>

            <?php if ($isDebug): ?>
                <div class="error-meta">
                    <code class="error-path" title="<?= e($method . ' ' . $path) ?>">
                        <?= e($method . ' ' . $path) ?>
                    </code>
                    <button
                        type="button"
                        class="error-copy"
                        data-error-copy="<?= e($copyPayload) ?>"
                        aria-label="Sao chép thông tin debug"
                    >
                        Copy Debug
                    </button>
                </div>
            <?php endif; ?>

            <div class="error-actions">
                <a href="<?= url('/') ?>" class="btn btn--primary">
                    <svg class="error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5M5 9.5V20a1 1 0 0 0 1 1h4.5v-6h3v6H18a1 1 0 0 0 1-1V9.5"/>
                    </svg>
                    <span>Quay về Trang chủ</span>
                </a>

                <?php if ($code === 500 || $code === 429): ?>
                    <button
                        type="button"
                        class="btn btn--ghost"
                        data-error-reload
                        <?= $retryUrl !== '' ? 'data-retry-url="' . e($retryUrl) . '"' : '' ?>
                        <?= $retrySeconds > 0 ? 'disabled' : '' ?>
                    >
                        <?= $retrySeconds > 0 ? "Thử lại sau ({$retrySeconds}s)" : 'Thử tải lại trang' ?>
                    </button>
                <?php else: ?>
                    <button type="button" class="btn btn--ghost" data-error-back data-fallback="<?= e(url('/')) ?>">
                        Quay lại trang trước
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>