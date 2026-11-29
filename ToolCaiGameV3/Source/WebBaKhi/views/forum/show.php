<div class="card">
    <div class="card-header">
        <div>
            <span class="badge badge-<?= $post['category'] === 'notice' ? 'notice' : 'event' ?>">
                <?= strtoupper($post['category']) ?>
            </span>
            <h1 style="font-size: 24px; margin-top: 8px;"><?= e($post['title']) ?></h1>
            <div style="font-size: 13px; color: #9CA3AF; margin-top: 6px; display: flex; gap: 16px;">
                <span>📅 Đăng ngày: <?= date('d/m/Y H:i', strtotime($post['created_at'])) ?></span>
                <span>👁️ Lượt xem: <?= number_format($post['views']) ?></span>
            </div>
        </div>
        <a href="<?= url('/forum') ?>" class="btn btn-dark btn-sm">Quay Lại</a>
    </div>

    <!-- Content -->
    <div style="padding: 16px 0; font-size: 15px; line-height: 1.8; color: #E5E7EB; border-bottom: 1px solid var(--border-color);">
        <?= nl2br(e($post['content'])) ?>
    </div>

    <!-- Comments Section -->
    <div style="margin-top: 30px;">
        <h3 style="font-size: 18px; margin-bottom: 16px;">Bình Luận (<?= count($comments) ?>)</h3>

        <!-- Add Comment Form -->
        <?php if (auth()): ?>
            <form action="<?= url('/forum/' . $post['id'] . '/comment') ?>" method="POST" style="margin-bottom: 24px;">
                <?= csrf_field() ?>
                
                <!-- Sticker Picker Bar -->
                <div style="display: flex; gap: 6px; margin-bottom: 8px; flex-wrap: wrap; background: #12151C; padding: 8px 12px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                    <span style="font-size: 12px; color: #9CA3AF; line-height: 24px; margin-right: 4px;">Chèn biểu cảm:</span>
                    <?php 
                        $stickers = ['🐲', '⚡', '🔥', '💥', '🥋', '🏆', '⭐', '🐒', '💯', '❤️', '👏', '😎'];
                        foreach ($stickers as $st): 
                    ?>
                        <button type="button" class="sticker-btn" onclick="insertSticker('<?= $st ?>')" style="background: none; border: none; font-size: 18px; cursor: pointer; padding: 2px 4px; border-radius: 4px;">
                            <?= $st ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="form-group">
                    <textarea name="content" id="comment-textarea" class="form-control" rows="3" placeholder="Nhập bình luận của bạn tại đây..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Gửi Bình Luận</button>
            </form>
        <?php else: ?>
            <div style="background: rgba(255, 255, 255, 0.05); padding: 14px; border-radius: var(--radius-sm); margin-bottom: 20px; text-align: center;">
                <p style="color: #9CA3AF;">Vui lòng <a href="<?= url('/login') ?>" style="color: #F59E0B; font-weight: 600;">Đăng Nhập</a> để tham gia thảo luận bài viết này.</p>
            </div>
        <?php endif; ?>

        <!-- List Comments -->
        <div style="display: flex; flex-direction: column; gap: 14px;">
            <?php if (!empty($comments)): ?>
                <?php foreach ($comments as $cm): ?>
                    <div style="display: flex; gap: 12px; background: #12151C; padding: 14px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                        <div style="width: 40px; height: 40px; border-radius: 50%; background: #2A3140; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #F59E0B; font-size: 16px;">
                            <?= strtoupper(mb_substr($cm['author_name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div style="flex: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                <span style="font-weight: 700; color: #F3F4F6;"><?= e($cm['author_name'] ?? 'Thành viên') ?></span>
                                <span style="font-size: 12px; color: #6B7280;"><?= date('d/m/Y H:i', strtotime($cm['created_at'])) ?></span>
                            </div>
                            <div style="color: #D1D5DB; font-size: 14px; line-height: 1.5;">
                                <?= nl2br(e($cm['content'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #6B7280; font-size: 13px;">Chưa có bình luận nào cho bài viết này. Hãy là người đầu tiên để lại ý kiến!</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function insertSticker(emoji) {
    const textarea = document.getElementById('comment-textarea');
    if (!textarea) return;
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const text = textarea.value;
    textarea.value = text.substring(0, start) + emoji + text.substring(end);
    textarea.focus();
    textarea.selectionStart = textarea.selectionEnd = start + emoji.length;
}
</script>
