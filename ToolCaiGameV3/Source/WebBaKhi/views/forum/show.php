<?php

use App\Core\Csrf;
use App\Repositories\PostRepository;
use App\Services\HtmlSanitizer;
use App\Services\PlayerJsonParser;

$postAuthorAdmin = (int) ($post['is_admin'] ?? 0) === 1;
$postAvatar = PlayerJsonParser::avatarPath(null, $postAuthorAdmin);
$isPinned = (int) ($post['ghimbai'] ?? 0) === 1;
$catId = (int) $post['theloai'];
$safeContent = HtmlSanitizer::clean((string) $post['noidung']);
?>
<section class="forum-page">
    <div class="container">
        <div style="margin-bottom: 14px;">
            <a class="btn btn--ghost" href="<?= e(url('/forum')) ?>">&larr; Quay lại diễn đàn</a>
        </div>

        <article class="card" style="margin-bottom: 18px;">
            <div class="forum-detail__head">
                <div class="forum-detail__author">
                    <img class="forum-item__avatar" src="<?= e(asset($postAvatar)) ?>" alt="avatar">
                    <div>
                        <div>
                            <strong><?= e($post['username']) ?></strong>
                            <?php if ($postAuthorAdmin): ?>
                                <span class="badge badge--orange" style="margin-left: 4px;">Admin</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted" style="font-size: 0.82rem;">
                            <?= e(date('d/m/Y H:i', strtotime((string) $post['created_at']))) ?>
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 6px; align-items: center;">
                    <?php if ($isPinned): ?>
                        <span class="badge badge--gold">Ghim</span>
                    <?php endif; ?>
                    <span class="badge badge--cat-<?= $catId ?>"><?= e(PostRepository::categoryLabel($catId)) ?></span>
                </div>
            </div>

            <h1 class="forum-detail__title"><?= e($post['tieude']) ?></h1>

            <div class="forum-detail__content">
                <?= $safeContent ?>
            </div>

            <div class="forum-detail__actions">
                <?php if ($user !== null): ?>
                    <form id="forum-like-form" method="POST" action="<?= e(url('/forum/' . (int) $post['id'] . '/like')) ?>" style="display: inline;">
                        <?= Csrf::field() ?>
                        <button id="forum-like-btn"
                                class="btn <?= $hasLiked ? 'btn--primary' : 'btn--ghost' ?>"
                                type="submit"
                                data-csrf-token="<?= e(csrf_token()) ?>">
                            <?= $hasLiked ? '❤ Đã thích' : '🤍 Thích' ?> (<span id="forum-like-count"><?= (int) $post['likes'] ?></span>)
                        </button>
                    </form>
                <?php else: ?>
                    <span class="text-muted" style="font-size: 0.88rem;">❤ <?= (int) $post['likes'] ?> lượt thích</span>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                    <form method="POST" action="<?= e(url('/forum/' . (int) $post['id'] . '/pin')) ?>" style="display: inline;">
                        <?= Csrf::field() ?>
                        <button class="btn btn--ghost" type="submit">
                            <?= $isPinned ? 'Bỏ ghim' : 'Ghim bài' ?>
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($isAdmin || $isOwner): ?>
                    <form method="POST" action="<?= e(url('/forum/' . (int) $post['id'] . '/delete')) ?>" style="display: inline;" data-confirm="Bạn chắc chắn muốn xóa bài viết này?" data-confirm-title="Xóa bài viết">
                        <?= Csrf::field() ?>
                        <button class="btn btn--danger" type="submit">Xóa bài</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>

        <section class="card" id="comments">
            <h2 class="card__title">Bình luận (<?= (int) $totalComments ?>)</h2>

            <?php if ($canComment): ?>
                <form method="POST" action="<?= e(url('/forum/' . (int) $post['id'] . '/comment')) ?>" style="display: grid; gap: 10px; margin-bottom: 16px;">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="parent_id" value="0">
                    <textarea class="form-input" name="noidung" rows="3" required minlength="2" maxlength="1000" placeholder="Viết bình luận của bạn..."></textarea>
                    <div>
                        <button class="btn btn--primary" type="submit">Gửi bình luận</button>
                    </div>
                </form>
            <?php elseif ($user === null): ?>
                <p class="text-muted" style="margin-bottom: 14px;">
                    <a href="<?= e(url('/login?redirect=' . urlencode('/forum/' . (int) $post['id']))) ?>" style="color: var(--accent-hover);">Đăng nhập</a> để tham gia bình luận.
                </p>
            <?php else: ?>
                <p class="text-muted" style="margin-bottom: 14px;">
                    Tài khoản cần mở thành viên (Active) để bình luận.
                </p>
            <?php endif; ?>

            <?php if (empty($rootComments)): ?>
                <p class="text-muted">Chưa có bình luận nào. Hãy là người đầu tiên!</p>
            <?php else: ?>
                <div class="forum-comments" id="forum-comments-list">
                    <?php foreach ($rootComments as $comment): ?>
                        <?php
                        \App\Core\View::render('forum/_comment_item', [
                            'post' => $post,
                            'comment' => $comment,
                            'replies' => $repliesByParent[(int) $comment['id']] ?? [],
                            'user' => $user,
                            'canComment' => $canComment,
                            'isAdmin' => $isAdmin,
                        ], null);
                        ?>
                    <?php endforeach; ?>
                </div>

                <?php if (!empty($hasMoreComments)): ?>
                    <div style="margin-top: 16px; text-align: center;">
                        <button id="forum-load-more-comments"
                                class="btn btn--ghost"
                                type="button"
                                data-url="<?= e(url('/forum/' . (int) $post['id'] . '/comments')) ?>"
                                data-offset="<?= count($rootComments) ?>">
                            Xem thêm bình luận
                        </button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</section>

<script>
(function () {
    const form = document.getElementById('forum-like-form');
    const btn = document.getElementById('forum-like-btn');
    if (!form || !btn) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        btn.disabled = true;
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': btn.dataset.csrfToken || '',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });
            if (res.ok) {
                const data = await res.json();
                btn.classList.toggle('btn--primary', !!data.liked);
                btn.classList.toggle('btn--ghost', !data.liked);
                btn.innerHTML = (data.liked ? '❤ Đã thích' : '🤍 Thích') + ' (<span id="forum-like-count">' + Number(data.likes || 0) + '</span>)';
            }
        } catch (err) {
            form.submit();
        } finally {
            btn.disabled = false;
        }
    });
})();

(function () {
    const loadBtn = document.getElementById('forum-load-more-comments');
    const list = document.getElementById('forum-comments-list');
    if (!loadBtn || !list) return;

    loadBtn.addEventListener('click', async function () {
        loadBtn.disabled = true;
        const origText = loadBtn.textContent;
        loadBtn.textContent = 'Đang tải...';
        try {
            const url = loadBtn.dataset.url + '?offset=' + encodeURIComponent(loadBtn.dataset.offset || '0');
            const res = await fetch(url, { credentials: 'same-origin' });
            if (res.ok) {
                const data = await res.json();
                if (data.html) {
                    list.insertAdjacentHTML('beforeend', data.html);
                }
                if (data.has_more) {
                    loadBtn.dataset.offset = String(data.next_offset || 0);
                    loadBtn.textContent = origText;
                    loadBtn.disabled = false;
                } else {
                    loadBtn.remove();
                }
                return;
            }
        } catch (err) {
            // fallback
        }
        loadBtn.textContent = origText;
        loadBtn.disabled = false;
    });
})();
</script>
