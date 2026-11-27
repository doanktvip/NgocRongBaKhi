<div class="card card-custom mb-4">
    <div class="card-header bg-transparent border-secondary py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="m-0 text-white fw-bold"><i class="fas fa-exchange-alt text-warning me-2"></i> Lịch Sử Giao Dịch Người Chơi</h5>
            <small class="text-muted">Công cụ hỗ trợ Cộng tác viên & Admin phát hiện hành vi gian lận / lừa đảo (Scam)</small>
        </div>
        <form class="d-flex gap-2" method="GET" action="/admin/tradelog">
            <input type="text" name="q" class="form-control form-control-sm bg-dark border-secondary text-white" placeholder="Tìm theo tên người chơi 1 hoặc 2..." value="<?= htmlspecialchars($keyword) ?>">
            <button class="btn btn-warning btn-sm px-3" type="submit"><i class="fas fa-search"></i></button>
            <?php if (!empty($keyword)): ?>
                <a href="/admin/tradelog" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover m-0">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Bên giao dịch 1</th>
                        <th>Vật phẩm bên 1 đưa</th>
                        <th>Bên giao dịch 2</th>
                        <th>Vật phẩm bên 2 đưa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Không có bản ghi giao dịch nào</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $row): ?>
                            <tr>
                                <td class="text-muted small" style="white-space: nowrap;">
                                    <?= htmlspecialchars($row['time_tran'] ?? '') ?>
                                </td>
                                <td class="fw-bold text-primary">
                                    <i class="fas fa-user me-1"></i> <?= htmlspecialchars($row['player_1'] ?? '') ?>
                                </td>
                                <td class="small text-light">
                                    <div class="p-2 rounded bg-dark border border-secondary" style="max-width: 320px; overflow-x: auto;">
                                        <?= htmlspecialchars($row['item_player_1'] ?? 'Không có') ?>
                                    </div>
                                </td>
                                <td class="fw-bold text-success">
                                    <i class="fas fa-user me-1"></i> <?= htmlspecialchars($row['player_2'] ?? '') ?>
                                </td>
                                <td class="small text-light">
                                    <div class="p-2 rounded bg-dark border border-secondary" style="max-width: 320px; overflow-x: auto;">
                                        <?= htmlspecialchars($row['item_player_2'] ?? 'Không có') ?>
                                    </div>
                                </td>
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
                            <a class="page-link bg-dark text-white border-secondary" href="/admin/tradelog?page=<?= $i ?>&q=<?= urlencode($keyword) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>
