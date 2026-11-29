<div class="card">
    <div class="card-header">
        <h3 class="card-title">🗄️ Kiểm Tra Toàn Vẹn Cơ Sở Dữ Liệu & Kinh Tế</h3>
    </div>

    <!-- Kinh tế toàn server -->
    <div class="grid-3" style="margin-bottom: 24px;">
        <div style="background: #12151C; padding: 16px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
            <span style="color: #9CA3AF; font-size: 13px;">TỔNG VND LƯU THÔNG:</span>
            <div style="font-family: var(--font-heading); font-size: 22px; font-weight: 800; color: #4ADE80; margin-top: 4px;">
                <?= number_format($economy['total_vnd'] ?? 0) ?> VNĐ
            </div>
        </div>
        <div style="background: #12151C; padding: 16px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
            <span style="color: #9CA3AF; font-size: 13px;">TỔNG THỎI VÀNG WEB:</span>
            <div style="font-family: var(--font-heading); font-size: 22px; font-weight: 800; color: #FBBF24; margin-top: 4px;">
                <?= number_format($economy['total_tv'] ?? 0) ?> Thỏi
            </div>
        </div>
        <div style="background: #12151C; padding: 16px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
            <span style="color: #9CA3AF; font-size: 13px;">TỔNG TIỀN NẠP LỊCH SỬ:</span>
            <div style="font-family: var(--font-heading); font-size: 22px; font-weight: 800; color: #F59E0B; margin-top: 4px;">
                <?= number_format($economy['total_nap'] ?? 0) ?> VNĐ
            </div>
        </div>
    </div>

    <!-- Số dòng các bảng CSDL -->
    <h4 style="font-size: 16px; margin-bottom: 12px; color: #EA580C;">Số Lượng Bản Ghi Các Bảng CSDL (Row Counts)</h4>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 30px;">
        <?php foreach ($tableStats as $tbName => $cnt): ?>
            <div style="background: #12151C; padding: 12px 14px; border-radius: var(--radius-sm); border: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                <span style="font-family: monospace; font-size: 13px; color: #D1D5DB;"><?= e($tbName) ?></span>
                <strong style="color: #60A5FA; font-family: var(--font-heading);"><?= is_numeric($cnt) ? number_format($cnt) : $cnt ?></strong>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Tra Cứu Item Template -->
    <h4 style="font-size: 16px; margin-bottom: 12px; color: #EA580C;">Tra Cứu Nhanh Item Template</h4>
    <form action="<?= url('/admin/check-data') ?>" method="GET" style="display: flex; gap: 10px; margin-bottom: 16px; max-width: 480px;">
        <input type="text" name="search_item" class="form-control" placeholder="Nhập tên vật phẩm hoặc ID..." value="<?= e($searchItem) ?>">
        <button type="submit" class="btn btn-dark btn-sm">Tra Cứu</button>
    </form>

    <?php if (!empty($foundItems)): ?>
        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên Vật Phẩm</th>
                        <th>Loại (Type)</th>
                        <th>Mô Tả</th>
                        <th>Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($foundItems as $it): ?>
                        <tr>
                            <td style="font-family: var(--font-heading); font-weight: 800; color: #F59E0B;">#<?= $it['id'] ?></td>
                            <td style="font-weight: 700; color: #FFFFFF;"><?= e($it['name']) ?></td>
                            <td><span class="badge badge-guide"><?= $it['type'] ?></span></td>
                            <td style="font-size: 13px; color: #9CA3AF;"><?= e($it['description']) ?></td>
                            <td>
                                <a href="<?= url('/admin/revoke?item_id=' . $it['id']) ?>" class="btn btn-dark btn-sm" style="padding: 4px 8px; font-size: 11px;">
                                    🔍 Quét Item Này
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
