<div class="card card-custom mb-4">
    <div class="card-header bg-transparent border-secondary py-3">
        <h5 class="m-0 text-white fw-bold"><i class="fas fa-clipboard-list text-info me-2"></i> Nhật Ký Hoạt Động Quản Trị (Audit Log - <?= number_format($total) ?>)</h5>
        <small class="text-muted">Ghi nhận toàn bộ thao tác của Cộng tác viên và Super Admin nhằm ngăn chặn gian lận, tuồn đồ hoặc lạm quyền</small>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover m-0 small">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Người thực hiện</th>
                        <th>Vai trò</th>
                        <th>Hành động</th>
                        <th>Mục tiêu</th>
                        <th>Chi tiết thay đổi</th>
                        <th>Địa chỉ IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Chưa có bản ghi hoạt động nào</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="text-muted" style="white-space: nowrap;"><?= htmlspecialchars($log['created_at']) ?></td>
                                <td class="fw-bold text-white"><?= htmlspecialchars($log['username']) ?></td>
                                <td>
                                    <?php if ((int)$log['role'] === 2): ?>
                                        <span class="badge bg-danger">Super Admin</span>
                                    <?php elseif ((int)$log['role'] === 1): ?>
                                        <span class="badge bg-success">CTV</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Khác</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-dark border border-secondary text-info"><?= htmlspecialchars($log['action']) ?></span>
                                </td>
                                <td class="fw-bold text-light"><?= htmlspecialchars($log['target_name'] ?? '') ?></td>
                                <td class="text-muted"><?= htmlspecialchars($log['details'] ?? '') ?></td>
                                <td><code><?= htmlspecialchars($log['ip_address'] ?? '127.0.0.1') ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-transparent border-secondary py-3 d-flex justify-content-center">
            <nav>
                <ul class="pagination pagination-sm m-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link bg-dark text-white border-secondary" href="/admin/logs?page=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>
