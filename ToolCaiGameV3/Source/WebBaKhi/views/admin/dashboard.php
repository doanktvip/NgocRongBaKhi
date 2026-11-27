<div class="row g-3 mb-4">
    <!-- Thống kê tổng tài khoản -->
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small text-uppercase fw-bold">Tổng Tài Khoản</div>
                    <div class="fs-3 fw-bold text-white mt-1"><?= number_format($totalAccount) ?></div>
                </div>
                <div class="fs-1 text-primary opacity-50"><i class="fas fa-users"></i></div>
            </div>
            <div class="mt-2 small text-muted">
                <span class="text-danger fw-bold"><i class="fas fa-lock"></i> <?= $totalBan ?></span> bị khóa
            </div>
        </div>
    </div>

    <!-- Thống kê nhân vật -->
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small text-uppercase fw-bold">Tổng Nhân Vật</div>
                    <div class="fs-3 fw-bold text-white mt-1"><?= number_format($totalPlayer) ?></div>
                </div>
                <div class="fs-1 text-success opacity-50"><i class="fas fa-gamepad"></i></div>
            </div>
            <div class="mt-2 small text-muted">
                Trong toàn bộ 3 vũ trụ NRO
            </div>
        </div>
    </div>

    <!-- Thống kê tổng nạp -->
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small text-uppercase fw-bold">Tổng Nạp Tích Lũy</div>
                    <div class="fs-3 fw-bold text-warning mt-1"><?= number_format($totalNap) ?> <small class="fs-6">đ</small></div>
                </div>
                <div class="fs-1 text-warning opacity-50"><i class="fas fa-coins"></i></div>
            </div>
            <div class="mt-2 small text-muted">
                Doanh thu thực tế trên hệ thống
            </div>
        </div>
    </div>

    <!-- Thống kê nhân sự quản trị -->
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small text-uppercase fw-bold">Đội Ngũ Quản Trị</div>
                    <div class="fs-3 fw-bold text-info mt-1"><?= $totalAdmin + $totalMod ?></div>
                </div>
                <div class="fs-1 text-info opacity-50"><i class="fas fa-user-shield"></i></div>
            </div>
            <div class="mt-2 small text-muted">
                <span class="text-danger fw-bold"><?= $totalAdmin ?> Admin</span> &middot; <span class="text-success fw-bold"><?= $totalMod ?> CTV</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Top 5 người chơi mạnh nhất -->
    <div class="col-lg-6">
        <div class="card card-custom h-100">
            <div class="card-header bg-transparent border-secondary py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold text-warning"><i class="fas fa-trophy me-2"></i> TOP 5 SỨC MẠNH CAO NHẤT</h6>
                <a href="/admin/players" class="btn btn-outline-warning btn-sm">Xem tất cả</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom table-hover m-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tên nhân vật</th>
                                <th>Hành tinh</th>
                                <th class="text-end">Sức mạnh</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topPlayers as $idx => $pl): ?>
                                <tr>
                                    <td>
                                        <?php if ($idx === 0): ?><span class="badge bg-warning text-dark">Top 1</span>
                                        <?php elseif ($idx === 1): ?><span class="badge bg-secondary">Top 2</span>
                                        <?php elseif ($idx === 2): ?><span class="badge bg-dark border border-warning text-warning">Top 3</span>
                                        <?php else: ?>Top <?= $idx + 1 ?><?php endif; ?>
                                    </td>
                                    <td class="fw-bold text-light"><?= htmlspecialchars($pl['name']) ?></td>
                                    <td>
                                        <?php
                                            echo match ((int)$pl['gender']) {
                                                0 => '<span class="text-primary">Trái Đất</span>',
                                                1 => '<span class="text-success">Namec</span>',
                                                2 => '<span class="text-danger">Xayda</span>',
                                                default => 'Khác'
                                            };
                                        ?>
                                    </td>
                                    <td class="text-end text-warning fw-bold"><?= number_format($pl['power']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Nhật ký 8 thao tác admin gần nhất -->
    <div class="col-lg-6">
        <div class="card card-custom h-100">
            <div class="card-header bg-transparent border-secondary py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold text-info"><i class="fas fa-history me-2"></i> NHẬT KÝ THAO TÁC GẦN ĐÂY</h6>
                <a href="/admin/logs" class="btn btn-outline-info btn-sm">Xem nhật ký</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom table-hover m-0 small">
                        <thead>
                            <tr>
                                <th>Thời gian</th>
                                <th>Người thao tác</th>
                                <th>Hành động</th>
                                <th>Mục tiêu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLogs)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Chưa có nhật ký ghi nhận</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentLogs as $log): ?>
                                    <tr>
                                        <td class="text-muted"><?= htmlspecialchars($log['created_at']) ?></td>
                                        <td>
                                            <span class="badge <?= (int)$log['role'] === 2 ? 'bg-danger' : 'bg-success' ?>">
                                                <?= htmlspecialchars($log['username']) ?>
                                            </span>
                                        </td>
                                        <td class="fw-bold"><?= htmlspecialchars($log['action']) ?></td>
                                        <td class="text-truncate" style="max-width: 150px;"><?= htmlspecialchars($log['target_name'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
