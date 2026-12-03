<div class="card">
    <form class="admin-toolbar" method="GET" action="<?= e(url('/admin/accounts')) ?>">
        <input class="form-input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="Tìm username hoặc email..." style="max-width: 260px;">
        <select class="form-input" name="filter" onchange="this.form.submit()" style="max-width: 180px;">
            <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Tất cả</option>
            <option value="online" <?= $filter === 'online' ? 'selected' : '' ?>>Đang Online</option>
            <option value="banned" <?= $filter === 'banned' ? 'selected' : '' ?>>Bị khóa (Ban)</option>
            <option value="admin" <?= $filter === 'admin' ? 'selected' : '' ?>>Quản trị viên</option>
        </select>
        <button class="btn btn--primary" type="submit">Lọc</button>
    </form>

    <?php if (empty($accounts)): ?>
        <p class="text-muted">Không tìm thấy tài khoản nào.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Số dư Web</th>
                        <th>Hồng ngọc</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $acc): ?>
                        <tr>
                            <td class="tabular">#<?= (int) $acc['id'] ?></td>
                            <td>
                                <strong><?= e($acc['username']) ?></strong>
                                <?php if ((int) $acc['is_admin'] === 1): ?>
                                    <span class="badge badge--gold">Admin</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($acc['email'] ?? '—') ?></td>
                            <td class="tabular"><?= number_format((int) $acc['vnd'], 0, ',', '.') ?> đ</td>
                            <td class="tabular"><?= number_format((int) $acc['hong_ngoc'], 0, ',', '.') ?></td>
                            <td>
                                <?php if ((int) $acc['ban'] === 1): ?>
                                    <span class="badge badge--orange">Bị khóa</span>
                                <?php elseif ((int) $acc['server_login'] > 0): ?>
                                    <span class="badge badge--gold">Online S<?= (int) $acc['server_login'] ?></span>
                                <?php else: ?>
                                    <span class="text-muted">Bình thường</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a class="btn btn--ghost" href="<?= e(url('/admin/accounts/' . (int) $acc['id'])) ?>" style="padding: 5px 10px; font-size: 0.82rem;">Chi tiết</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $paginator->render(url($baseUrl)) ?>
    <?php endif; ?>
</div>
