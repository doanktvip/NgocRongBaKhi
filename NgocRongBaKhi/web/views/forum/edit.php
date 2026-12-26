<?php

use App\Core\Csrf;
use App\Repositories\PostRepository;

$postId = (int) $post['id'];
$currentCat = (int) $post['theloai'];
?>
<?php if ($isAdmin): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css">
<?php endif; ?>
<section class="forum-page">
    <div class="container">
        <div style="margin-bottom: 14px;">
            <a class="btn btn--ghost" href="<?= e(url('/forum/' . $postId)) ?>">&larr; Quay lại bài viết</a>
        </div>

        <div class="card">
            <div class="forum-header" style="margin-bottom: 18px;">
                <div>
                    <h1 class="forum-header__title">Chỉnh sửa bài viết</h1>
                    <p class="forum-header__sub">Cập nhật tiêu đề và nội dung bài viết #<?= $postId ?>.</p>
                </div>
            </div>

            <?php if ($isAdmin && empty($adminPinVerified)): ?>
                <div class="alert alert--info" style="margin-bottom: 16px;">
                    Phiên Admin PIN chưa xác thực hoặc đã hết hạn. Nếu bạn cần tải ảnh mới lên bài viết, hãy
                    <a href="<?= e(url('/admin/pin')) ?>" style="color: var(--accent-hover); font-weight: 700;">xác thực PIN Admin tại đây</a>.
                </div>
            <?php endif; ?>

            <form id="forum-create-form" method="POST" action="<?= e(url('/forum/' . $postId . '/update')) ?>" style="display: grid; gap: 16px;">
                <?= Csrf::field() ?>

                <div class="grid grid--2" style="gap: 14px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="post-title">Tiêu đề</label>
                        <input id="post-title" class="form-input" type="text" name="tieude" required minlength="5" maxlength="120" value="<?= e((string) $post['tieude']) ?>">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="post-cat">Chuyên mục</label>
                        <?php if ($isAdmin): ?>
                            <select id="post-cat" class="form-input" name="theloai">
                                <?php foreach ($categories as $catId => $catName): ?>
                                    <option value="<?= (int) $catId ?>" <?= $catId === $currentCat ? 'selected' : '' ?>><?= e($catName) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="hidden" name="theloai" value="<?= $currentCat ?>">
                            <input id="post-cat" class="form-input" type="text" value="<?= e(PostRepository::categoryLabel($currentCat)) ?>" disabled>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="post-content-input">Nội dung bài viết</label>
                    <?php if ($isAdmin): ?>
                        <input type="hidden" id="post-content-input" name="noidung" value="">
                        <script type="application/json" id="quill-initial-html"><?= json_encode((string) $editableContent, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
                        <div class="forum-editor-wrap">
                            <div id="quill-editor"
                                 data-upload-url="<?= e(url('/forum/upload-image')) ?>"
                                 data-csrf-token="<?= e(csrf_token()) ?>"
                                 data-content-min="<?= (int) $contentMin ?>"
                                 data-content-max="<?= (int) $contentMax ?>"></div>
                        </div>
                    <?php else: ?>
                        <textarea id="post-content-input" class="form-input" name="noidung" rows="10" required minlength="<?= (int) $contentMin ?>" maxlength="<?= (int) $contentMax ?>"><?= e((string) $editableContent) ?></textarea>
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button class="btn btn--primary" type="submit">Lưu thay đổi</button>
                    <a class="btn btn--ghost" href="<?= e(url('/forum/' . $postId)) ?>">Hủy</a>
                </div>
            </form>
        </div>
    </div>
</section>
<?php if ($isAdmin): ?>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<?php endif; ?>
