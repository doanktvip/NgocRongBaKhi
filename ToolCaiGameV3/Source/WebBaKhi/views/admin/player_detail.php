<?php 
    $isAdmin = \App\Core\Auth::isAdmin();
    $dp = $player['data_point_raw'] ?? [];
    $di = $player['data_inventory_raw'] ?? [];
?>
<div class="mb-3">
    <a href="/admin/players" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> Quay lại danh sách nhân vật
    </a>
</div>

<div class="row g-4">
    <!-- Cột Thông Tin Tổng Quan -->
    <div class="col-lg-4">
        <div class="card card-custom mb-4 text-center p-4">
            <div class="mb-3">
                <img src="/images/favicon-32x32.png" width="72" height="72" class="rounded-circle border border-warning p-1">
            </div>
            <h4 class="text-white fw-bold mb-1"><?= htmlspecialchars($player['name']) ?></h4>
            <div class="mb-3">
                <?php
                    echo match ((int)$player['gender']) {
                        0 => '<span class="badge bg-primary">Trái Đất</span>',
                        1 => '<span class="badge bg-success">Namec</span>',
                        2 => '<span class="badge bg-danger">Xayda</span>',
                        default => '<span class="badge bg-secondary">Khác</span>'
                    };
                ?>
                <span class="badge bg-dark border border-secondary text-light">ID: <?= $player['id'] ?></span>
            </div>

            <!-- Trạng thái Online/Offline -->
            <div class="p-3 rounded mb-3 <?= $isOnline ? 'bg-danger bg-opacity-25 border border-danger' : 'bg-secondary bg-opacity-25 border border-secondary' ?>">
                <?php if ($isOnline): ?>
                    <div class="text-danger fw-bold"><i class="fas fa-circle blink me-2"></i> NHÂN VẬT ĐANG ONLINE</div>
                    <small class="text-muted d-block mt-1">Được bảo vệ bởi cơ chế RAM Precedence (Điều 16 GEMINI.md). Không thể chỉnh sửa trực tiếp qua Web!</small>
                <?php else: ?>
                    <div class="text-success fw-bold"><i class="fas fa-power-off me-2"></i> NHÂN VẬT ĐANG OFFLINE</div>
                    <small class="text-muted d-block mt-1">An toàn để chỉnh sửa dữ liệu mà không sợ bị RAM Server ghi đè.</small>
                <?php endif; ?>
            </div>

            <ul class="list-group list-group-flush text-start small bg-transparent">
                <li class="list-group-item bg-transparent text-light border-secondary d-flex justify-content-between">
                    <span class="text-muted">Account ID:</span>
                    <span class="fw-bold"><?= $player['account_id'] ?></span>
                </li>
                <li class="list-group-item bg-transparent text-light border-secondary d-flex justify-content-between">
                    <span class="text-muted">Hành Tinh:</span>
                    <span class="fw-bold"><?= match((int)$player['gender']) { 0=>'Trái Đất', 1=>'Namec', 2=>'Xayda', default=>'Khác' } ?></span>
                </li>
                <li class="list-group-item bg-transparent text-light border-secondary d-flex justify-content-between">
                    <span class="text-muted">Vàng hành trang:</span>
                    <span class="text-warning fw-bold"><?= number_format($player['gold']) ?></span>
                </li>
                <li class="list-group-item bg-transparent text-light border-secondary d-flex justify-content-between">
                    <span class="text-muted">Ngọc xanh:</span>
                    <span class="text-success fw-bold"><?= number_format($player['gem']) ?></span>
                </li>
                <li class="list-group-item bg-transparent text-light border-secondary d-flex justify-content-between">
                    <span class="text-muted">Hồng ngọc (Ruby):</span>
                    <span class="text-danger fw-bold"><?= number_format($player['ruby']) ?></span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Cột Chỉnh Sửa Chỉ Số / Xem Chi Tiết -->
    <div class="col-lg-8">
        <div class="card card-custom mb-4">
            <div class="card-header bg-transparent border-secondary py-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 text-white fw-bold"><i class="fas fa-sliders-h me-2"></i> Chỉ Số Nhân Vật & Tài Sản</h5>
                <?php if (!$isAdmin): ?>
                    <span class="badge bg-info">Chế độ CTV (Chỉ xem)</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($isOnline && $isAdmin): ?>
                    <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning mb-4">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>CẢNH BÁO:</strong> Người chơi hiện đang đăng nhập trong máy chủ game. Để tránh lỗi đồng bộ RAM (làm mất chỉ số vừa sửa hoặc làm crash game), nút <strong>Lưu Chỉnh Sửa</strong> đã bị tạm khóa. Hãy yêu cầu người chơi thoát game trước!
                    </div>
                <?php endif; ?>

                <form method="POST" action="/admin/players/update">
                    <input type="hidden" name="id" value="<?= $player['id'] ?>">

                    <h6 class="text-warning fw-bold mb-3 border-bottom border-secondary pb-2">1. TIỀM NĂNG & SỨC MẠNH</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Sức mạnh (Power):</label>
                            <input type="number" name="power" class="form-control bg-dark text-white border-secondary" value="<?= $player['power'] ?>" <?= (!$isAdmin || $isOnline) ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Tiềm năng (tiemNang):</label>
                            <input type="number" name="tiem_nang" class="form-control bg-dark text-white border-secondary" value="<?= $player['tiemNang'] ?>" <?= (!$isAdmin || $isOnline) ? 'readonly' : '' ?>>
                        </div>
                    </div>

                    <h6 class="text-info fw-bold mb-3 border-bottom border-secondary pb-2">2. CHỈ SỐ GỐC (HP, KI, SỨC ĐÁNH)</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label text-muted small">Máu gốc (HPg):</label>
                            <input type="number" name="hpg" class="form-control bg-dark text-white border-secondary" value="<?= $dp[5] ?? 2000 ?>" <?= (!$isAdmin || $isOnline) ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">Thể lực/KI gốc (MPg):</label>
                            <input type="number" name="mpg" class="form-control bg-dark text-white border-secondary" value="<?= $dp[6] ?? 2000 ?>" <?= (!$isAdmin || $isOnline) ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">Sức đánh gốc (Dameg):</label>
                            <input type="number" name="dameg" class="form-control bg-dark text-white border-secondary" value="<?= $dp[7] ?? 100 ?>" <?= (!$isAdmin || $isOnline) ? 'readonly' : '' ?>>
                        </div>
                    </div>

                    <h6 class="text-success fw-bold mb-3 border-bottom border-secondary pb-2">3. TIỀN TỆ HÀNH TRANG</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label text-muted small">Vàng (Tối đa 2 tỷ):</label>
                            <input type="number" name="gold" class="form-control bg-dark text-white border-secondary" value="<?= $player['gold'] ?>" max="2000000000" <?= (!$isAdmin || $isOnline) ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">Ngọc xanh (Gem):</label>
                            <input type="number" name="gem" class="form-control bg-dark text-white border-secondary" value="<?= $player['gem'] ?>" <?= (!$isAdmin || $isOnline) ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">Hồng ngọc (Ruby):</label>
                            <input type="number" name="ruby" class="form-control bg-dark text-white border-secondary" value="<?= $player['ruby'] ?>" <?= (!$isAdmin || $isOnline) ? 'readonly' : '' ?>>
                        </div>
                    </div>

                    <?php if ($isAdmin && !$isOnline): ?>
                        <div class="text-end">
                            <button type="submit" class="btn btn-warning px-4 fw-bold shadow">
                                <i class="fas fa-save me-2"></i> LƯU THAY ĐỔI
                            </button>
                        </div>
                    <?php elseif (!$isAdmin): ?>
                        <div class="text-muted small fst-italic">
                            <i class="fas fa-info-circle me-1"></i> Bạn đang đăng nhập với quyền Cộng tác viên (CTV), tính năng chỉnh sửa dữ liệu người chơi bị vô hiệu hóa để bảo đảm tính minh bạch.
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Khung Hiển Thị Hình Ảnh Vật Phẩm (Item Visual Slots) -->
        <div class="card card-custom mb-4">
            <div class="card-header bg-transparent border-secondary py-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 text-info fw-bold"><i class="fas fa-tshirt me-2"></i> Trang Bị Đang Mặc & Túi Đồ Hành Trang</h5>
                <span class="badge bg-secondary">Chuẩn Icon 2D Game</span>
            </div>
            <div class="card-body">
                <!-- 1. Trang bị trên người (Body) -->
                <h6 class="text-warning fw-bold mb-3"><i class="fas fa-shield-alt me-1"></i> 1. TRANG BỊ TRÊN NGƯỜI (BODY)</h6>
                <?php
                    $slotNames = [
                        0 => 'Áo', 1 => 'Quần', 2 => 'Găng', 3 => 'Giày', 4 => 'Rada',
                        5 => 'Cải trang', 6 => 'Avatar', 7 => 'Giáp tập', 8 => 'Đeo lưng/Cờ', 9 => 'Thú cưỡi/Pet'
                    ];
                ?>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php foreach ($slotNames as $sIdx => $sName): ?>
                        <?php $item = $bodyItems[$sIdx] ?? ['empty' => true]; ?>
                        <div class="text-center p-2 rounded border <?= !$item['empty'] ? 'border-info bg-dark' : 'border-secondary bg-black bg-opacity-50' ?>" style="width: 72px; min-height: 80px;" title="<?= !$item['empty'] ? htmlspecialchars($item['name']) . " (ID: {$item['id']})" : "Ô {$sName} trống" ?>">
                            <?php if (!$item['empty']): ?>
                                <img src="/icon/<?= $item['icon_id'] ?>.png" width="38" height="38" class="item-img" onerror="this.src='/icon/0.png'" style="image-rendering:pixelated; object-fit:contain;">
                                <div class="text-truncate small text-info fw-bold mt-1" style="font-size:0.7rem;"><?= htmlspecialchars($item['name']) ?></div>
                            <?php else: ?>
                                <div class="text-muted d-flex align-items-center justify-content-center" style="height: 38px; font-size: 1.2rem;">
                                    <i class="fas fa-plus opacity-25"></i>
                                </div>
                                <div class="text-muted small" style="font-size:0.7rem;"><?= $sName ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- 2. Hành trang (Bag) -->
                <h6 class="text-success fw-bold mb-3"><i class="fas fa-box-open me-1"></i> 2. VẬT PHẨM TRONG HÀNH TRANG (BAG)</h6>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (empty($bagItems)): ?>
                        <div class="text-muted small fst-italic">Hành trang đang trống</div>
                    <?php else: ?>
                        <?php foreach ($bagItems as $bIdx => $bItem): ?>
                            <div class="text-center p-2 rounded border <?= !$bItem['empty'] ? 'border-secondary bg-dark position-relative' : 'border-secondary bg-black bg-opacity-25' ?>" style="width: 64px; height: 64px;" title="<?= !$bItem['empty'] ? htmlspecialchars($bItem['name']) . " (ID: {$bItem['id']})" : "Ô {$bIdx} trống" ?>">
                                <?php if (!$bItem['empty']): ?>
                                    <img src="/icon/<?= $bItem['icon_id'] ?>.png" width="34" height="34" onerror="this.src='/icon/0.png'" style="image-rendering:pixelated; object-fit:contain;">
                                    <?php if (($bItem['quantity'] ?? 1) > 1): ?>
                                        <span class="badge bg-warning text-dark position-absolute bottom-0 end-0 m-1 py-0 px-1" style="font-size: 0.65rem;">x<?= number_format($bItem['quantity']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="text-muted opacity-25 d-flex align-items-center justify-content-center h-100" style="font-size:0.8rem;">
                                        <?= $bIdx + 1 ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
