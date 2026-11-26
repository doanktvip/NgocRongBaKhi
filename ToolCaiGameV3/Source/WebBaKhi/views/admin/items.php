<div class="row g-4">
    <!-- Cột Tìm Kiếm Vật Phẩm -->
    <div class="col-lg-4">
        <div class="card card-custom mb-4">
            <div class="card-header bg-transparent border-secondary py-3">
                <h5 class="m-0 text-white fw-bold"><i class="fas fa-search me-2 text-info"></i> Tra Cứu Vật Phẩm</h5>
                <small class="text-muted">Nhập Item ID hoặc tên để quét toàn server</small>
            </div>
            <div class="card-body">
                <form method="GET" action="<?= url('/admin/items') ?>" class="mb-3">
                    <div class="mb-3">
                        <label class="form-label small text-muted">Nhập Item ID trực tiếp:</label>
                        <div class="input-group">
                            <input type="number" name="item_id" class="form-control bg-dark text-white border-secondary" placeholder="VD: 457 (Thỏi vàng)..." value="<?= $itemId ?? '' ?>">
                            <button class="btn btn-info px-3" type="submit"><i class="fas fa-search"></i> Quét</button>
                        </div>
                    </div>
                </form>

                <hr class="border-secondary my-3">

                <!-- Tìm theo tên -->
                <form method="GET" action="<?= url('/admin/items') ?>">
                    <label class="form-label small text-muted">Hoặc tìm theo tên món đồ:</label>
                    <div class="input-group mb-2">
                        <input type="text" name="q" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="VD: cải trang, thỏi vàng, sao pha lê..." value="<?= htmlspecialchars($keyword) ?>">
                        <button class="btn btn-outline-info btn-sm" type="submit"><i class="fas fa-filter"></i> Tìm</button>
                    </div>
                </form>

                <?php if (!empty($suggestItems)): ?>
                    <div class="list-group list-group-flush border border-secondary rounded mt-3" style="max-height: 320px; overflow-y: auto;">
                        <?php foreach ($suggestItems as $sItem): ?>
                            <a href="<?= url('/admin/items?item_id=' . $sItem['id']) ?>" class="list-group-item list-group-item-action bg-dark text-white border-secondary d-flex align-items-center gap-2 py-2">
                                <img src="/icon/<?= $sItem['icon_id'] ?>.png" width="30" height="30" onerror="this.src='/icon/0.png'" style="image-rendering:pixelated; object-fit:contain;">
                                <div class="text-truncate flex-grow-1">
                                    <div class="fw-bold small text-info"><?= htmlspecialchars($sItem['name']) ?></div>
                                    <small class="text-muted" style="font-size:0.75rem;">ID: <?= $sItem['id'] ?></small>
                                </div>
                                <i class="fas fa-chevron-right text-muted small"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($itemInfo): ?>
            <!-- Thẻ Chi Tiết Món Đồ -->
            <div class="card card-custom text-center p-4 border-info">
                <div class="mb-3">
                    <img src="/icon/<?= $itemInfo['icon_id'] ?>.png" width="72" height="72" class="p-2 rounded bg-black border border-info shadow" onerror="this.src='/icon/0.png'" style="image-rendering:pixelated; object-fit:contain;">
                </div>
                <h4 class="text-info fw-bold mb-1"><?= htmlspecialchars($itemInfo['name']) ?></h4>
                <div class="text-muted small mb-3">ID: <strong><?= $itemInfo['id'] ?></strong> &middot; Icon ID: <strong><?= $itemInfo['icon_id'] ?></strong></div>
                <p class="small text-light bg-dark p-2 rounded border border-secondary"><?= htmlspecialchars($itemInfo['description'] ?? 'Không có mô tả') ?></p>

                <div class="p-3 rounded bg-info bg-opacity-10 border border-info mt-2">
                    <div class="small text-muted text-uppercase fw-bold">Tổng Lưu Hành Toàn Server</div>
                    <div class="fs-3 fw-bold text-warning mt-1"><?= number_format($totalQuantity) ?> <small class="fs-6 text-muted">cái</small></div>
                    <div class="small text-info mt-1"><?= count($holders) ?> người chơi đang sở hữu</div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Cột Danh Sách Người Đang Ôm Đồ -->
    <div class="col-lg-8">
        <div class="card card-custom">
            <div class="card-header bg-transparent border-secondary py-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 text-white fw-bold"><i class="fas fa-users-cog me-2 text-warning"></i> Danh Sách Người Chơi Đang Sở Hữu</h5>
                <?php if ($itemInfo): ?>
                    <span class="badge bg-info"><?= count($holders) ?> nhân vật</span>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if (!$itemInfo && $itemId === null): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-search-plus fa-4x mb-3 text-secondary opacity-50"></i>
                        <h5>Chưa chọn vật phẩm để quét</h5>
                        <p class="small">Nhập Item ID ở cột bên trái để bắt đầu quét toàn bộ CSDL bảng player.</p>
                    </div>
                <?php elseif (!$itemInfo): ?>
                    <div class="text-center text-danger py-5">
                        <i class="fas fa-exclamation-triangle fa-3x mb-2"></i>
                        <h5>Không tìm thấy Item ID <?= $itemId ?></h5>
                    </div>
                <?php elseif (empty($holders)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-box-open fa-3x mb-2 text-success"></i>
                        <h5>Hiện không có người chơi nào đang sở hữu vật phẩm này!</h5>
                        <p class="small text-muted">Vật phẩm chưa xuất hiện hoặc đã bị tiêu hao hết.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom table-hover m-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Tên Nhân Vật</th>
                                    <th>Account ID</th>
                                    <th class="text-center">Số Lượng</th>
                                    <th>Vị Trí Cất Giữ</th>
                                    <th>Trạng Thái</th>
                                    <th class="text-center">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($holders as $idx => $h): ?>
                                    <tr>
                                        <td>
                                            <?php if ($idx === 0): ?><span class="badge bg-danger">Ôm nhiều nhất</span>
                                            <?php elseif ($idx < 3): ?><span class="badge bg-warning text-dark">Top <?= $idx + 1 ?></span>
                                            <?php else: ?><?= $idx + 1 ?><?php endif; ?>
                                        </td>
                                        <td class="fw-bold text-white">
                                            <i class="fas fa-user me-1 text-info"></i> <?= htmlspecialchars($h['name']) ?>
                                        </td>
                                        <td class="text-muted"><?= $h['account_id'] ?></td>
                                        <td class="text-center text-warning fw-bold fs-6">
                                            x<?= number_format($h['quantity']) ?>
                                        </td>
                                        <td class="small text-light">
                                            <?= htmlspecialchars($h['locations']) ?>
                                        </td>
                                        <td>
                                            <?php if ($h['is_online']): ?>
                                                <span class="badge bg-danger"><i class="fas fa-circle text-danger blink"></i> Online</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Offline</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= url('/admin/players/detail?id=' . $h['player_id']) ?>" class="btn btn-outline-info btn-sm">
                                                <i class="fas fa-eye me-1"></i> Xem Túi Đồ
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
