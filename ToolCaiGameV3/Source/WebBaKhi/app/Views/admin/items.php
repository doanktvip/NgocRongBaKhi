<div class="admin-items">
    <section class="panel-box admin-panel">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 class="panel-title" style="margin:0; border:none; text-align:left;">QUẢN LÝ VẬT PHẨM (ITEM TEMPLATE)</h2>
            <a href="/admin/dashboard" class="btn-action btn-perm" style="padding:8px 14px; text-decoration:none;">⬅ Quay Lại Dashboard</a>
        </div>

        <!-- Search Bar -->
        <form action="/admin/items" method="GET" style="margin-bottom:20px; display:flex; gap:10px;">
            <input type="text" name="search" class="form-control" placeholder="Tìm theo ID hoặc tên vật phẩm..." value="<?= htmlspecialchars($search ?? '') ?>" style="max-width:320px;">
            <button type="submit" class="btn-submit" style="width:auto; padding:0 20px;">Tìm Kiếm</button>
            <?php if (!empty($search)): ?>
                <a href="/admin/items" class="btn-action btn-ban" style="padding:10px 14px; text-decoration:none; display:inline-flex; align-items:center;">Xóa Lọc</a>
            <?php endif; ?>
        </form>

        <p style="margin-bottom:12px; color:var(--text-muted);">
            Tìm thấy <strong><?= number_format($totalItems ?? 0) ?></strong> vật phẩm (Trang <?= $page ?> / <?= $totalPages ?>).
            <span style="color:#27ae60; font-weight:bold;">⚡ Icon được nạp bảo mật trực tiếp từ data server (chỉ Admin mới xem được).</span>
        </p>

        <!-- Items Table -->
        <div class="table-responsive">
            <table class="nro-table">
                <thead>
                    <tr>
                        <th style="width:60px;">Icon</th>
                        <th style="width:70px;">ID</th>
                        <th>Tên Vật Phẩm</th>
                        <th style="width:90px;">Hành Tinh</th>
                        <th style="width:70px;">Loại</th>
                        <th>Mô Tả</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td style="text-align:center;">
                                    <!-- Gọi endpoint bảo mật /admin/icon chỉ dành cho Admin -->
                                    <img src="/admin/icon?id=<?= (int)($item['icon_id'] ?? 0) ?>"
                                         alt="<?= htmlspecialchars($item['name'] ?? '') ?>"
                                         width="32" height="32"
                                         style="vertical-align:middle; image-rendering:pixelated; background:#3e1e08; border-radius:4px; padding:2px;"
                                         onerror="this.src='/assets/img/icon.jpg'">
                                </td>
                                <td><strong>#<?= htmlspecialchars($item['id'] ?? '') ?></strong></td>
                                <td><strong style="color:var(--primary-color);"><?= htmlspecialchars($item['name'] ?? '') ?></strong></td>
                                <td>
                                    <?php
                                    $g = (int)($item['gender'] ?? 3);
                                    echo $g === 0 ? 'Trái Đất' : ($g === 1 ? 'Namếc' : ($g === 2 ? 'Xayda' : 'Mọi giới'));
                                    ?>
                                </td>
                                <td>Loại <?= htmlspecialchars($item['type'] ?? '0') ?></td>
                                <td style="font-size:13px; color:var(--text-muted);"><?= htmlspecialchars($item['description'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">Không tìm thấy vật phẩm nào.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div style="display:flex; justify-content:center; gap:8px; margin-top:20px;">
                <?php if ($page > 1): ?>
                    <a href="/admin/items?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="btn-action btn-perm" style="text-decoration:none;">⬅ Trang Trước</a>
                <?php endif; ?>
                <span style="padding:6px 12px; font-weight:bold;">Trang <?= $page ?> / <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?>
                    <a href="/admin/items?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="btn-action btn-perm" style="text-decoration:none;">Trang Sau ➡</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
