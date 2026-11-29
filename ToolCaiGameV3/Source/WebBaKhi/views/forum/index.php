<div class="card">
    <div class="card-header">
        <h2 class="card-title">💬 Diễn Đàn Cộng Đồng Ba Khí</h2>
    </div>

    <!-- Category Tabs -->
    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px;">
        <a href="<?= url('/forum?category=all') ?>" class="btn <?= ($category ?? 'all') === 'all' ? 'btn-primary' : 'btn-dark' ?> btn-sm">Tất cả</a>
        <a href="<?= url('/forum?category=notice') ?>" class="btn <?= ($category ?? '') === 'notice' ? 'btn-primary' : 'btn-dark' ?> btn-sm">Thông Báo</a>
        <a href="<?= url('/forum?category=event') ?>" class="btn <?= ($category ?? '') === 'event' ? 'btn-primary' : 'btn-dark' ?> btn-sm">Sự Kiện</a>
        <a href="<?= url('/forum?category=guide') ?>" class="btn <?= ($category ?? '') === 'guide' ? 'btn-primary' : 'btn-dark' ?> btn-sm">Hướng Dẫn</a>
        <a href="<?= url('/forum?category=chat') ?>" class="btn <?= ($category ?? '') === 'chat' ? 'btn-primary' : 'btn-dark' ?> btn-sm">Thảo Luận</a>
    </div>

    <!-- Posts Table / List -->
    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <tr>
                    <th style="width: 50%;">Chủ Đề</th>
                    <th style="width: 20%;">Chuyên Mục</th>
                    <th style="width: 15%;">Lượt Xem</th>
                    <th style="width: 15%;">Thời Gian</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($paginator) && !empty($paginator->getItems())): ?>
                    <?php foreach ($paginator->getItems() as $post): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <?php if (!empty($post['is_pinned'])): ?>
                                        <span class="badge badge-notice">Ghim</span>
                                    <?php endif; ?>
                                    <a href="<?= url('/forum/' . $post['id']) ?>" style="font-weight: 600; color: #FFFFFF; font-size: 15px;">
                                        <?= e($post['title']) ?>
                                    </a>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-<?= $post['category'] === 'notice' ? 'notice' : ($post['category'] === 'event' ? 'event' : ($post['category'] === 'guide' ? 'guide' : 'chat')) ?>">
                                    <?= strtoupper($post['category']) ?>
                                </span>
                            </td>
                            <td style="color: #9CA3AF;">👁️ <?= number_format($post['views']) ?></td>
                            <td style="color: #6B7280; font-size: 13px;"><?= date('d/m/Y', strtotime($post['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #6B7280; padding: 24px;">Không tìm thấy bài viết nào trong mục này.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if (!empty($paginator) && $paginator->getTotalPages() > 1): ?>
        <div style="display: flex; justify-content: center; gap: 8px; margin-top: 24px;">
            <?php for ($i = 1; $i <= $paginator->getTotalPages(); $i++): ?>
                <a href="<?= url('/forum?category=' . urlencode($category) . '&page=' . $i) ?>" 
                   class="btn <?= $i === $paginator->getCurrentPage() ? 'btn-primary' : 'btn-dark' ?> btn-sm">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
