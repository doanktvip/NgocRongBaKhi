<?php

use App\Core\Csrf;
use App\Models\Post;
use App\Services\PlayerJsonParser;

$postAuthorAdmin = (int) ($post['is_admin'] ?? 0) === 1;
$postAvatar = PlayerJsonParser::avatarPath(null, $postAuthorAdmin);
$isPinned = (int) ($post['ghimbai'] ?? 0) === 1;
?>
<div style="margin-bottom: 12px;">
    <a class="btn btn-secondary" href="/forum">&larr; Quay lại diễn đàn</a>
</div>

<article class="card" style="margin-bottom: 18px;">
    <div class="forum-detail__head">
        <div class="forum-detail__author">
            <img class="forum-item__avatar" src="<?= e($postAvatar) ?>" alt="avatar">
            <div>
                <div>
                    <strong><?= e($post['username']) ?></strong>
                    <?php if ($postAuthorAdmin): ?>
                        <span class="badge badge-danger" style="margin-left: 4px;">Admin</span>
                    <?php endif; ?>
                </div>
                <div class="text-muted" style="font-size: 0.82rem;">
                    <?= e(date('d/m/Y H:i', strtotime((string) $post['created_at']))) ?>
                    &middot; 👁 <?= (int) $post['views'] ?> lượt xem
                </div>
            </div>
        </div>
        <div style="display: flex; gap: 6px; align-items: center;">
            <?php if ($isPinned): ?>
                <span class="badge badge-primary">Ghim</span>
            <?php endif; ?>
            <span class="badge badge-info"><?= e(Post::categoryLabel((int) $post['theloai'])) ?></span>
        </div>
    </div>

    <h1 class="forum-detail__title"><?= e($post['tieude']) ?></h1>

    <div class="forum-detail__content">
        <?= nl2br(e((string) $post['noidung'])) ?>
    </div>

    <div class="forum-detail__actions">
        <?php if ($user !== null): ?>
            <form method="POST" action="/forum/<?= (int) $post['id'] ?>/like" style="display: inline;">
                <?= Csrf::field() ?>
                <button class="btn <?= $hasLiked ? 'btn-primary' : 'btn-secondary' ?>" type="submit" <?= $hasLiked ? 'disabled' : '' ?>>
                    ❤ Thích (<?= (int) $post['likes'] ?>)
                </button>
            </form>
        <?php else: ?>
            <span class="text-muted" style="font-size: 0.88rem;">❤ <?= (int) $post['likes'] ?> lượt thích</span>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <form method="POST" action="/forum/<?= (int) $post['id'] ?>/pin" style="display: inline;">
                <?= Csrf::field() ?>
                <button class="btn btn-secondary" type="submit">
                    <?= $isPinned ? 'Bỏ ghim' : 'Ghim bài' ?>
                </button>
            </form>
        <?php endif; ?>

        <?php if ($isAdmin || $isOwner): ?>
            <form method="POST" action="/forum/<?= (int) $post['id'] ?>/delete" style="display: inline;" onsubmit="return confirm('Bạn chắc chắn muốn xóa bài viết này?');">
                <?= Csrf::field() ?>
                <button class="btn btn-danger" type="submit">Xóa bài</button>
            </form>
        <?php endif; ?>
    </div>
</article>

<section class="card">
    <h2 class="card-title">Bình luận (<?= (int) $totalComments ?>)</h2>

    <?php if ($canComment): ?>
        <form method="POST" action="/forum/<?= (int) $post['id'] ?>/comment" style="display: grid; gap: 10px; margin-bottom: 16px;">
            <?= Csrf::field() ?>
            <input type="hidden" name="parent_id" value="0">
            <textarea class="form-input" name="noidung" rows="3" required minlength="2" maxlength="1000" placeholder="Viết bình luận của bạn..."></textarea>
            <div>
                <button class="btn btn-primary" type="submit">Gửi bình luận</button>
            </div>
        </form>
    <?php elseif ($user === null): ?>
        <p class="text-muted" style="margin-bottom: 14px;">
            <a href="/login" style="color: var(--primary);">Đăng nhập</a> để tham gia bình luận.
        </p>
    <?php else: ?>
        <p class="text-muted" style="margin-bottom: 14px;">
            Tài khoản cần mở thành viên (Active) để bình luận.
        </p>
    <?php endif; ?>

    <?php if (empty($rootComments)): ?>
        <p class="text-muted">Chưa có bình luận nào. Hãy là người đầu tiên!</p>
    <?php else: ?>
        <div class="forum-comments">
            <?php foreach ($rootComments as $comment): ?>
                <?php
                $cAdmin = (int) ($comment['is_admin'] ?? 0) === 1;
                $cAvatar = PlayerJsonParser::avatarPath(null, $cAdmin);
                $cOwner = $user !== null && (int) $user['id'] === (int) $comment['account_id'];
                $replies = $repliesByParent[(int) $comment['id']] ?? [];
                ?>
                <div class="forum-comment">
                    <div class="forum-comment__head">
                        <div class="forum-comment__author">
                            <img src="<?= e($cAvatar) ?>" alt="avatar" style="width: 28px; height: 28px; border-radius: 6px; object-fit: contain;">
                            <strong><?= e($comment['username']) ?></strong>
                            <?php if ($cAdmin): ?>
                                <span class="badge badge-danger">Admin</span>
                            <?php endif; ?>
                            <span class="text-muted"><?= e(date('d/m/Y H:i', strtotime((string) $comment['created_at']))) ?></span>
                        </div>
                        <?php if ($isAdmin || $cOwner): ?>
                            <form method="POST" action="/forum/comment/<?= (int) $comment['id'] ?>/delete" onsubmit="return confirm('Xóa bình luận này?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                                <button class="btn btn-danger" type="submit" style="padding: 4px 10px; font-size: 0.78rem;">Xóa</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div class="forum-comment__body">
                        <?= nl2br(e((string) $comment['noidung'])) ?>
                    </div>

                    <?php if ($canComment): ?>
                        <details class="forum-reply-form">
                            <summary>Trả lời</summary>
                            <form method="POST" action="/forum/<?= (int) $post['id'] ?>/comment" style="margin-top: 8px; display: grid; gap: 8px;">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="parent_id" value="<?= (int) $comment['id'] ?>">
                                <textarea class="form-input" name="noidung" rows="2" required minlength="2" maxlength="1000" placeholder="Trả lời <?= e($comment['username']) ?>..."></textarea>
                                <div>
                                    <button class="btn btn-secondary" type="submit" style="padding: 6px 12px; font-size: 0.82rem;">Gửi trả lời</button>
                                </div>
                            </form>
                        </details>
                    <?php endif; ?>

                    <?php if (!empty($replies)): ?>
                        <div class="forum-replies">
                            <?php foreach ($replies as $reply): ?>
                                <?php
                                $rAdmin = (int) ($reply['is_admin'] ?? 0) === 1;
                                $rAvatar = PlayerJsonParser::avatarPath(null, $rAdmin);
                                $rOwner = $user !== null && (int) $user['id'] === (int) $reply['account_id'];
                                ?>
                                <div>
                                    <div class="forum-comment__head" style="margin-bottom: 4px;">
                                        <div class="forum-comment__author">
                                            <img src="<?= e($rAvatar) ?>" alt="avatar" style="width: 24px; height: 24px; border-radius: 6px; object-fit: contain;">
                                            <strong><?= e($reply['username']) ?></strong>
                                            <?php if ($rAdmin): ?>
                                                <span class="badge badge-danger">Admin</span>
                                            <?php endif; ?>
                                            <span class="text-muted"><?= e(date('d/m/Y H:i', strtotime((string) $reply['created_at']))) ?></span>
                                        </div>
                                        <?php if ($isAdmin || $rOwner): ?>
                                            <form method="POST" action="/forum/comment/<?= (int) $reply['id'] ?>/delete" onsubmit="return confirm('Xóa bình luận này?');">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                                                <button class="btn btn-danger" type="submit" style="padding: 3px 8px; font-size: 0.75rem;">Xóa</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <div class="forum-comment__body">
                                        <?= nl2br(e((string) $reply['noidung'])) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
