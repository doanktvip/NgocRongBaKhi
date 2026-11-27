<?php $isAdmin = \App\Core\Auth::isAdmin(); ?>
<div class="card card-custom mb-4">
    <div class="card-header bg-transparent border-secondary py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="m-0 text-white fw-bold"><i class="fas fa-users me-2"></i> Danh Sách Tài Khoản (<?= number_format($total) ?>)</h5>
        <form class="d-flex gap-2" method="GET" action="/admin/accounts">
            <input type="text" name="q" class="form-control form-control-sm bg-dark border-secondary text-white" placeholder="Tìm theo ID hoặc username..." value="<?= htmlspecialchars($keyword) ?>">
            <button class="btn btn-primary btn-sm px-3" type="submit"><i class="fas fa-search"></i></button>
            <?php if (!empty($keyword)): ?>
                <a href="/admin/accounts" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover m-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tài khoản</th>
                        <th>Số dư VNĐ</th>
                        <th>Thỏi vàng</th>
                        <th>Tổng nạp</th>
                        <th>Trạng thái</th>
                        <th>Vai trò</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($accounts)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Không tìm thấy tài khoản nào phù hợp</td></tr>
                    <?php else: ?>
                        <?php foreach ($accounts as $acc): ?>
                            <tr>
                                <td class="text-muted"><?= $acc['id'] ?></td>
                                <td class="fw-bold text-white"><?= htmlspecialchars($acc['username']) ?></td>
                                <td class="text-info"><?= number_format($acc['vnd']) ?> đ</td>
                                <td class="text-warning"><?= number_format($acc['thoi_vang']) ?></td>
                                <td class="text-success"><?= number_format($acc['tongnap']) ?> đ</td>
                                <td>
                                    <?php if ((int)$acc['ban'] === 1): ?>
                                        <span class="badge bg-danger"><i class="fas fa-lock"></i> Đã Khóa</span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><i class="fas fa-check"></i> Hoạt động</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                        $role = (int)$acc['is_admin'];
                                        if ($role === 2) {
                                            echo '<span class="badge bg-danger">Super Admin</span>';
                                        } elseif ($role === 1) {
                                            echo '<span class="badge bg-info">CTV (Mod)</span>';
                                        } else {
                                            echo '<span class="badge bg-secondary">Người chơi</span>';
                                        }
                                    ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($isAdmin): ?>
                                        <div class="btn-group btn-group-sm">
                                            <!-- Nút Khóa / Mở khóa -->
                                            <button class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#banModal<?= $acc['id'] ?>" title="Khóa/Mở khóa">
                                                <i class="fas <?= (int)$acc['ban'] === 1 ? 'fa-unlock' : 'fa-lock' ?>"></i>
                                            </button>
                                            <!-- Nút Phân quyền -->
                                            <button class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#roleModal<?= $acc['id'] ?>" title="Phân quyền CTV/Admin">
                                                <i class="fas fa-user-tag"></i>
                                            </button>
                                            <!-- Nút Nạp tiền / Thỏi vàng -->
                                            <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#moneyModal<?= $acc['id'] ?>" title="Cộng tiền/thỏi vàng">
                                                <i class="fas fa-coins"></i>
                                            </button>
                                        </div>

                                        <!-- Modal Ban/Unban -->
                                        <div class="modal fade" id="banModal<?= $acc['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content bg-dark text-white border-secondary">
                                                    <form method="POST" action="/admin/accounts/ban">
                                                        <input type="hidden" name="id" value="<?= $acc['id'] ?>">
                                                        <div class="modal-header border-secondary">
                                                            <h5 class="modal-title"><?= (int)$acc['ban'] === 1 ? 'Mở Khóa Tài Khoản' : 'Khóa Tài Khoản' ?></h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            Bạn có chắc chắn muốn <?= (int)$acc['ban'] === 1 ? 'MỞ KHÓA' : 'KHÓA' ?> tài khoản <strong><?= htmlspecialchars($acc['username']) ?></strong>?
                                                            <input type="hidden" name="ban" value="<?= (int)$acc['ban'] === 1 ? 0 : 1 ?>">
                                                        </div>
                                                        <div class="modal-footer border-secondary">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                                            <button type="submit" class="btn <?= (int)$acc['ban'] === 1 ? 'btn-success' : 'btn-danger' ?>">Xác nhận</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Modal Phân quyền -->
                                        <div class="modal fade" id="roleModal<?= $acc['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content bg-dark text-white border-secondary">
                                                    <form method="POST" action="/admin/accounts/set-role">
                                                        <input type="hidden" name="id" value="<?= $acc['id'] ?>">
                                                        <div class="modal-header border-secondary">
                                                            <h5 class="modal-title">Phân Quyền Vai Trò</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p>Tài khoản: <strong><?= htmlspecialchars($acc['username']) ?></strong></p>
                                                            <div class="mb-3">
                                                                <label class="form-label">Chọn vai trò:</label>
                                                                <select name="role" class="form-select bg-dark text-white border-secondary">
                                                                    <option value="0" <?= (int)$acc['is_admin'] === 0 ? 'selected' : '' ?>>Người chơi (Player thông thường)</option>
                                                                    <option value="1" <?= (int)$acc['is_admin'] === 1 ? 'selected' : '' ?>>Cộng tác viên (CTV - Chỉ tra cứu & hỗ trợ)</option>
                                                                    <option value="2" <?= (int)$acc['is_admin'] === 2 ? 'selected' : '' ?>>Super Admin (Toàn quyền quản trị)</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-secondary">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                                            <button type="submit" class="btn btn-info">Cập nhật vai trò</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Modal Nạp Tiền -->
                                        <div class="modal fade" id="moneyModal<?= $acc['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content bg-dark text-white border-secondary">
                                                    <form method="POST" action="/admin/accounts/add-money">
                                                        <input type="hidden" name="id" value="<?= $acc['id'] ?>">
                                                        <div class="modal-header border-secondary">
                                                            <h5 class="modal-title">Cộng Tiền / Thỏi Vàng</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p>Tài khoản: <strong><?= htmlspecialchars($acc['username']) ?></strong></p>
                                                            <div class="mb-3">
                                                                <label class="form-label">Cộng thêm VNĐ:</label>
                                                                <input type="number" name="vnd" class="form-control bg-dark text-white border-secondary" value="0" step="10000">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Cộng thêm Thỏi vàng:</label>
                                                                <input type="number" name="gold_bar" class="form-control bg-dark text-white border-secondary" value="0">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Cộng tích lũy Tổng nạp (VNĐ):</label>
                                                                <input type="number" name="tongnap" class="form-control bg-dark text-white border-secondary" value="0" step="10000">
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-secondary">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                                            <button type="submit" class="btn btn-success">Xác nhận cộng</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-secondary text-muted"><i class="fas fa-eye"></i> Chỉ xem</span>
                                    <?php endif; ?>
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
                            <a class="page-link bg-dark text-white border-secondary" href="/admin/accounts?page=<?= $i ?>&q=<?= urlencode($keyword) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>
