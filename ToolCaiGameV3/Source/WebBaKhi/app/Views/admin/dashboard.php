<div class="admin-dashboard">
    <section class="panel-box admin-panel">
        <h2 class="panel-title">BẢNG ĐIỀU KHIỂN QUẢN TRỊ VIÊN (ADMIN PANEL)</h2>

        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Tổng Tài Khoản</h3>
                <p class="stat-number"><?= number_format($totalAccounts ?? 0) ?></p>
            </div>
            <div class="stat-card">
                <h3>Tổng Nhân Vật</h3>
                <p class="stat-number"><?= number_format($totalPlayers ?? 0) ?></p>
            </div>
            <div class="stat-card">
                <h3>Vật Phẩm (Icons)</h3>
                <p class="stat-number"><a href="/admin/items" style="color:var(--primary-color); text-decoration:none;">Xem Vật Phẩm ➡</a></p>
            </div>
            <div class="stat-card">
                <h3>Trạng Thái Server</h3>
                <p class="stat-number text-online">Đang Hoạt Động</p>
            </div>
        </div>

        <!-- Account Management Table -->
        <h3 class="sub-title">Danh Sách Tài Khoản Gần Đây</h3>
        <div class="table-responsive">
            <table class="nro-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên Tài Khoản</th>
                        <th>Số Dư (VNĐ)</th>
                        <th>Quyền Admin</th>
                        <th>Trạng Thái Khóa</th>
                        <th>Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($accounts)): ?>
                        <?php foreach ($accounts as $acc): ?>
                            <tr>
                                <td><?= htmlspecialchars($acc['id'] ?? '') ?></td>
                                <td><strong><?= htmlspecialchars($acc['username'] ?? '') ?></strong></td>
                                <td><?= number_format($acc['vnd'] ?? 0) ?> đ</td>
                                <td>
                                    <?php if (!empty($acc['is_admin']) && $acc['is_admin'] == 1): ?>
                                        <span class="badge badge-admin">Admin</span>
                                    <?php else: ?>
                                        <span class="badge badge-user">Thành Viên</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($acc['ban']) && $acc['ban'] == 1): ?>
                                        <span class="badge badge-banned">Đang Khóa</span>
                                    <?php else: ?>
                                        <span class="badge badge-active">Bình Thường</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <!-- Toggle Ban Button -->
                                    <form action="/admin/toggle-ban" method="POST" style="display:inline;">
                                        <input type="hidden" name="id" value="<?= $acc['id'] ?>">
                                        <input type="hidden" name="ban" value="<?= (!empty($acc['ban']) && $acc['ban'] == 1) ? 0 : 1 ?>">
                                        <button type="submit" class="btn-action <?= (!empty($acc['ban']) && $acc['ban'] == 1) ? 'btn-unban' : 'btn-ban' ?>">
                                            <?= (!empty($acc['ban']) && $acc['ban'] == 1) ? 'Mở Khóa' : 'Khóa' ?>
                                        </button>
                                    </form>

                                    <!-- Toggle Admin Button -->
                                    <form action="/admin/toggle-admin" method="POST" style="display:inline;">
                                        <input type="hidden" name="id" value="<?= $acc['id'] ?>">
                                        <input type="hidden" name="is_admin" value="<?= (!empty($acc['is_admin']) && $acc['is_admin'] == 1) ? 0 : 1 ?>">
                                        <button type="submit" class="btn-action btn-perm">
                                            <?= (!empty($acc['is_admin']) && $acc['is_admin'] == 1) ? 'Hạ Quyền' : 'Nâng Admin' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">Chưa có tài khoản nào trong hệ thống.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
