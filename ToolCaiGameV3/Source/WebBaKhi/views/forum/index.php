<?php

use App\Core\Csrf;
use App\Models\Post;
use App\Services\PlayerJsonParser;

?>
<div class="card">
    <div class="forum-header">
        <div>
            <h1 class="forum-header__title">Diễn đàn Ngọc Rồng Bá Khí</h1>
            <p class="forum-header__sub">Nơi trao đổi kinh nghiệm, báo lỗi và cập nhật tin tức mới nhất.</p>
        </div>
        <?php if ($user === null): ?>
            <a class="btn btn-primary" href="/login">Đăng nhập để đăng bài</a>
        <?php endif; ?>
    </div>

    <?php if ($canPost): ?>
        <details class="forum-composer card" style="padding: 14px 16px;">
            <summary>+ Tạo bài viết mới</summary>
            <form method="POST" action="/forum" style="margin-top: 14px; display: grid; gap: 12px;">
                <?= Csrf::field() ?>
                <div class="grid-2" style="gap: 12px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="post-title">Tiêu đề</label>
                        <input id="post-title" class="form-input" type="text" name="tieude" required minlength="5" maxlength="120" placeholder="Nhập tiêu đề bài viết...">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="post-cat">Chuyên mục</label>
                        <select id="post-cat" class="form-select" name="theloai">
                            <?php foreach ($categories as $catId => $catName): ?>
                                <?php if ($catId === 0 && (int) ($user['is_admin'] ?? 0) !== 1) continue; ?>
                                <option value="<?= (int) $catId ?>" <?= $catId === 4 ? 'selected' : '' ?>><?= e($catName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="post-content">Nội dung</label>
                    <textarea id="post-content" class="form-input" name="noidung" rows="5" required minlength="10" maxlength="5000" placeholder="Chia sẻ nội dung của bạn..."></textarea>
                </div>
                <div>
                    <button class="btn btn-primary" type="submit">Đăng bài viết</button>
                </div>
            </form>
        </details>
    <?php elseif ($user !== null): ?>
        <div class="alert alert-info" style="margin-bottom: 16px;">
            Tài khoản của bạn chưa mở thành viên (Active) nên chỉ có thể xem bài viết.
        </div>
    <?php endif; ?>

    <div class="forum-toolbar">
        <div class="forum-cats">
            <a class="forum-cat <?= $activeCategory === null ? 'forum-cat--active' : '' ?>" href="/forum<?= $keyword !== '' ? '?q=' . urlencode($keyword) : '' ?>">Tất cả</a>
            <?php foreach ($categories as $catId => $catName): ?>
                <?php
                $catQuery = ['cat' => $catId];
                if ($keyword !== '') {
                    $catQuery['q'] = $keyword;
                }
                ?>
                <a class="forum-cat <?= $activeCategory === $catId ? 'forum-cat--active' : '' ?>" href="/forum?<?= http_build_query($catQuery) ?>">
                    <?= e($catName) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form class="forum-search" method="GET" action="/forum">
            <?php if ($activeCategory !== null): ?>
                <input type="hidden" name="cat" value="<?= (int) $activeCategory ?>">
            <?php endif; ?>
            <input class="form-input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="Tìm tiêu đề, nội dung...">
            <button class="btn btn-secondary" type="submit">Tìm</button>
        </form>
    </div>

    <?php if (empty($posts)): ?>
        <p class="text-muted">Chưa có bài viết nào phù hợp.</p>
    <?php else: ?>
        <div class="forum-list">
            <?php foreach ($posts as $post): ?>
                <?php
                $isAdminPost = (int) ($post['is_admin'] ?? 0) === 1;
                $avatar = PlayerJsonParser::avatarPath(null, $isAdminPost);
                $isPinned = (int) ($post['ghimbai'] ?? 0) === 1;
                ?>
                <article class="forum-item <?= $isPinned ? 'forum-item--pinned' : '' ?>">
                    <img class="forum-item__avatar" src="<?= e($avatar) ?>" alt="avatar">
                    <div class="forum-item__body">
                        <div class="forum-item__top">
                            <?php if ($isPinned): ?>
                                <span class="badge badge-primary">Ghim</span>
                            <?php endif; ?>
                            <span class="badge badge-info"><?= e(Post::categoryLabel((int) $post['theloai'])) ?></span>
                            <a class="forum-item__title" href="/forum/<?= (int) $post['id'] ?>">
                                <?= e($post['tieude']) ?>
                            </a>
                        </div>
                        <div class="forum-item__meta">
                            <span>
                                Đăng bởi: <strong><?= e($post['username']) ?></strong>
                                <?php if ($isAdminPost): ?>
                                    <span class="badge badge-danger" style="margin-left: 4px;">Admin</span>
                                <?php endif; ?>
                            </span>
                            <span><?= e(date('d/m/Y H:i', strtotime((string) $post['created_at']))) ?></span>
                        </div>
                    </div>
                    <div class="forum-item__stats">
                        <span>👁 <?= (int) $post['views'] ?></span>
                        <span>💬 <?= (int) $post['comment_count'] ?></span>
                        <span>❤ <?= (int) $post['likes'] ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?= $paginator->render($baseUrl) ?>
    <?php endif; ?>
</div>
