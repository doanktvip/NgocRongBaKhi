<div class="card card-custom mb-4">
    <div class="card-header bg-transparent border-secondary py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="m-0 text-white fw-bold"><i class="fas fa-gamepad me-2"></i> Quản Lý Nhân Vật (<?= number_format($total) ?>)</h5>
        <form class="d-flex gap-2" method="GET" action="/admin/players">
            <input type="text" name="q" class="form-control form-control-sm bg-dark border-secondary text-white" placeholder="Tìm theo tên nhân vật..." value="<?= htmlspecialchars($keyword) ?>">
            <button class="btn btn-success btn-sm px-3" type="submit"><i class="fas fa-search"></i></button>
            <?php if (!empty($keyword)): ?>
                <a href="/admin/players" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover m-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên nhân vật</th>
                        <th>Hành tinh</th>
                        <th>Sức mạnh</th>
                        <th>Tiềm năng</th>
                        <th>Vàng</th>
                        <th>Ngọc</th>
                        <th>Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($players)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">Không tìm thấy nhân vật nào</td></tr>
                    <?php else: ?>
                        <?php foreach ($players as $pl): ?>
                            <tr>
                                <td class="text-muted"><?= $pl['id'] ?></td>
                                <td class="fw-bold text-white"><?= htmlspecialchars($pl['name']) ?></td>
                                <td>
                                    <?php
                                        echo match ((int)$pl['gender']) {
                                            0 => '<span class="badge bg-primary">Trái Đất</span>',
                                            1 => '<span class="badge bg-success">Namec</span>',
                                            2 => '<span class="badge bg-danger">Xayda</span>',
                                            default => '<span class="badge bg-secondary">Khác</span>'
                                        };
                                    ?>
                                </td>
                                <td class="text-warning fw-bold"><?= number_format($pl['power']) ?></td>
                                <td class="text-info"><?= number_format($pl['tiemNang']) ?></td>
                                <td class="text-warning"><?= number_format($pl['gold']) ?></td>
                                <td class="text-success"><?= number_format($pl['gem']) ?></td>
                                <td>
                                    <?php if (\App\Models\Player::isOnline($pl['id'])): ?>
                                        <span class="badge bg-danger"><i class="fas fa-circle text-danger blink"></i> Online</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Offline</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="/admin/players/detail?id=<?= $pl['id'] ?>" class="btn btn-outline-info btn-sm">
                                        <i class="fas fa-eye me-1"></i> Chi tiết
                                    </a>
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
                            <a class="page-link bg-dark text-white border-secondary" href="/admin/players?page=<?= $i ?>&q=<?= urlencode($keyword) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>
