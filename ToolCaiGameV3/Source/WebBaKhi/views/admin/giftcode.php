<?php $isAdmin = \App\Core\Auth::isAdmin(); ?>
<div class="card card-custom mb-4">
    <div class="card-header bg-transparent border-secondary py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="m-0 text-white fw-bold"><i class="fas fa-gift text-danger me-2"></i> Danh Sách Giftcode Trong Game (<?= number_format($total) ?>)</h5>
            <small class="text-muted">Các mã quà tặng cho người chơi nhập tại NPC Trưởng Lão hoặc Quy Lão</small>
        </div>
        <?php if ($isAdmin): ?>
            <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#createGiftcodeModal">
                <i class="fas fa-plus me-1"></i> Tạo Giftcode Mới
            </button>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover m-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Mã Code</th>
                        <th>Lượt còn lại</th>
                        <th>Phần thưởng (Chi tiết)</th>
                        <th>Ngày tạo</th>
                        <th>Hạn dùng</th>
                        <?php if ($isAdmin): ?><th class="text-center">Thao tác</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($giftcodes)): ?>
                        <tr><td colspan="<?= $isAdmin ? 7 : 6 ?>" class="text-center text-muted py-4">Chưa có mã giftcode nào</td></tr>
                    <?php else: ?>
                        <?php foreach ($giftcodes as $gc): ?>
                            <tr>
                                <td class="text-muted"><?= $gc['id'] ?></td>
                                <td>
                                    <span class="badge bg-danger fs-6 px-2 py-1 fw-bold"><?= htmlspecialchars($gc['code']) ?></span>
                                </td>
                                <td class="fw-bold text-info"><?= number_format($gc['count_left']) ?></td>
                                <td class="small">
                                    <?php
                                        $dt = json_decode($gc['detail'] ?? '{}', true) ?: [];
                                    ?>
                                    <div class="d-flex flex-wrap align-items-center gap-2 p-2 rounded bg-dark border border-secondary" style="max-width: 420px;">
                                        <?php if (!empty($dt['gold'])): ?>
                                            <span class="badge bg-black border border-warning text-warning d-flex align-items-center gap-1">
                                                <i class="fas fa-coins text-warning"></i> <?= number_format($dt['gold']) ?> Vàng
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($dt['gem'])): ?>
                                            <span class="badge bg-black border border-success text-success d-flex align-items-center gap-1">
                                                <i class="fas fa-gem text-success"></i> <?= number_format($dt['gem']) ?> Ngọc
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($dt['ruby'])): ?>
                                            <span class="badge bg-black border border-danger text-danger d-flex align-items-center gap-1">
                                                <i class="fas fa-heart text-danger"></i> <?= number_format($dt['ruby']) ?> Ruby
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($dt['item']) && is_array($dt['item'])): ?>
                                            <?php foreach ($dt['item'] as $it): ?>
                                                <?php $tId = (int)($it['id'] ?? 0); $tQty = (int)($it['quantity'] ?? 1); ?>
                                                <span class="badge bg-black border border-info text-light d-flex align-items-center gap-1">
                                                    <?= item_icon($tId, 22) ?>
                                                    <?= htmlspecialchars(\App\Models\ItemTemplate::findById($tId)['name'] ?? "Item #{$tId}") ?> x<?= $tQty ?>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars($gc['datecreate'] ?? '') ?></td>
                                <td class="small text-warning"><?= htmlspecialchars($gc['expired'] ?? '') ?></td>
                                <?php if ($isAdmin): ?>
                                    <td class="text-center">
                                        <form method="POST" action="/admin/giftcode/delete" onsubmit="return confirm('Bạn có chắc chắn muốn xóa giftcode này?');" class="d-inline">
                                            <input type="hidden" name="id" value="<?= $gc['id'] ?>">
                                            <input type="hidden" name="code" value="<?= htmlspecialchars($gc['code']) ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Xóa code">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                <?php endif; ?>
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
                            <a class="page-link bg-dark text-white border-secondary" href="/admin/giftcode?page=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<!-- Modal Tạo Giftcode -->
<div class="modal fade" id="createGiftcodeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="POST" action="/admin/giftcode/create">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-danger fw-bold"><i class="fas fa-gift me-2"></i> TẠO MÃ GIFTCODE MỚI</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-muted">Mã Code (để trống sẽ tự sinh ngẫu nhiên):</label>
                        <input type="text" name="code" class="form-control bg-dark text-white border-secondary text-uppercase" placeholder="VD: TANTHUBAKHI">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted">Số lượt nhập tối đa:</label>
                        <input type="number" name="count" class="form-control bg-dark text-white border-secondary" value="500">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small text-warning">Vàng:</label>
                            <input type="number" name="gold" class="form-control bg-dark text-white border-secondary" value="10000000">
                        </div>
                        <div class="col-4">
                            <label class="form-label small text-success">Ngọc xanh:</label>
                            <input type="number" name="gem" class="form-control bg-dark text-white border-secondary" value="1000">
                        </div>
                        <div class="col-4">
                            <label class="form-label small text-danger">Hồng ngọc:</label>
                            <input type="number" name="ruby" class="form-control bg-dark text-white border-secondary" value="500">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-muted">Item Template ID (nếu có):</label>
                            <input type="number" name="item_id" class="form-control bg-dark text-white border-secondary" placeholder="VD: 457">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted">Số lượng item:</label>
                            <input type="number" name="item_quantity" class="form-control bg-dark text-white border-secondary" value="1">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted">Hạn sử dụng:</label>
                        <input type="text" name="expired" class="form-control bg-dark text-white border-secondary" value="2030-01-01 00:00:00">
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger fw-bold">Tạo & Tự Động Kích Hoạt Trong Game</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
