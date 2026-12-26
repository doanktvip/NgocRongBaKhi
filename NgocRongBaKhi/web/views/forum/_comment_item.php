<?php

use App\Core\Csrf;
use App\Services\PlayerJsonParser;

$cAdmin = (int) ($comment['is_admin'] ?? 0) === 1;
$cAvatar = PlayerJsonParser::avatarPath(null, $cAdmin);
$cOwner = $user !== null && (int) $user['id'] === (int) $comment['account_id'];
?>
<div class="forum-comment">
    <div class="forum-comment__head">
        <div class="forum-comment__author">
            <img src="<?= e(asset($cAvatar)) ?>" alt="avatar" style="width: 28px; height: 28px; border-radius: 6px; object-fit: contain;">
            <strong><?= e($comment['username']) ?></strong>
            <?php if ($cAdmin): ?>
                <span class="badge badge--orange">Admin</span>
            <?php endif; ?>
            <span class="text-muted"><?= e(date('d/m/Y H:i', strtotime((string) $comment['created_at']))) ?></span>
        </div>
        <?php if ($isAdmin || $cOwner): ?>
            <form method="POST" action="<?= e(url('/forum/comment/' . (int) $comment['id'] . '/delete')) ?>" data-confirm="Xóa bình luận này?" data-confirm-title="Xóa bình luận">
                <?= Csrf::field() ?>
                <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                <button class="btn btn--danger" type="submit" style="padding: 4px 10px; font-size: 0.78rem;">Xóa</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="forum-comment__body">
        <?= nl2br(e((string) $comment['noidung'])) ?>
    </div>

    <?php if ($canComment): ?>
        <details class="forum-reply-form">
            <summary>Trả lời</summary>
            <form method="POST" action="<?= e(url('/forum/' . (int) $post['id'] . '/comment')) ?>" style="margin-top: 8px; display: grid; gap: 8px;">
                <?= Csrf::field() ?>
                <input type="hidden" name="parent_id" value="<?= (int) $comment['id'] ?>">
                <textarea class="form-input" name="noidung" rows="2" required minlength="2" maxlength="1000" placeholder="Trả lời <?= e($comment['username']) ?>..."></textarea>
                <div>
                    <button class="btn btn--ghost" type="submit" style="padding: 6px 12px; font-size: 0.82rem;">Gửi trả lời</button>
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
                            <img src="<?= e(asset($rAvatar)) ?>" alt="avatar" style="width: 24px; height: 24px; border-radius: 6px; object-fit: contain;">
                            <strong><?= e($reply['username']) ?></strong>
                            <?php if ($rAdmin): ?>
                                <span class="badge badge--orange">Admin</span>
                            <?php endif; ?>
                            <span class="text-muted"><?= e(date('d/m/Y H:i', strtotime((string) $reply['created_at']))) ?></span>
                        </div>
                        <?php if ($isAdmin || $rOwner): ?>
                            <form method="POST" action="<?= e(url('/forum/comment/' . (int) $reply['id'] . '/delete')) ?>" data-confirm="Xóa bình luận này?" data-confirm-title="Xóa bình luận">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                                <button class="btn btn--danger" type="submit" style="padding: 3px 8px; font-size: 0.75rem;">Xóa</button>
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
