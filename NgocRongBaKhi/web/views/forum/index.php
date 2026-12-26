<?php

use App\Repositories\PostRepository;
use App\Services\PlayerJsonParser;

?>
<section class="forum-page">
    <div class="container">
        <div class="card">
            <div class="forum-header">
                <div>
                    <h1 class="forum-header__title">Diễn đàn Ngọc Rồng Bá Khí</h1>
                    <p class="forum-header__sub">Nơi trao đổi kinh nghiệm, báo lỗi và cập nhật tin tức mới nhất.</p>
                </div>
                <?php if ($canPost): ?>
                    <a class="btn btn--primary" href="<?= e(url('/forum/create')) ?>">+ Tạo bài viết mới</a>
                <?php elseif ($user === null): ?>
                    <a class="btn btn--primary" href="<?= e(url('/login?redirect=' . urlencode('/forum'))) ?>">Đăng nhập để đăng bài</a>
                <?php endif; ?>
            </div>

            <?php if ($user !== null && !$canPost): ?>
                <div class="alert alert--info" style="margin-bottom: 16px;">
                    Tài khoản của bạn chưa mở thành viên (Active) nên chỉ có thể xem bài viết.
                    <a href="<?= e(url('/account')) ?>" class="u-ml-xs" style="color: var(--accent-hover); font-weight: 600;">Mở thành viên ngay &rarr;</a>
                </div>
            <?php endif; ?>

            <div class="forum-toolbar">
                <div class="forum-cats">
                    <?php
                    $allQuery = [];
                    if ($keyword !== '') {
                        $allQuery['q'] = $keyword;
                    }
                    if ($sort !== 'latest') {
                        $allQuery['sort'] = $sort;
                    }
                    ?>
                    <a class="forum-cat <?= $activeCategory === null ? 'forum-cat--active' : '' ?>"
                       href="<?= e(url('/forum' . ($allQuery !== [] ? '?' . http_build_query($allQuery) : ''))) ?>">Tất cả</a>
                    <?php foreach ($categories as $catId => $catName): ?>
                        <?php
                        $catQuery = ['cat' => $catId];
                        if ($keyword !== '') {
                            $catQuery['q'] = $keyword;
                        }
                        if ($sort !== 'latest') {
                            $catQuery['sort'] = $sort;
                        }
                        ?>
                        <a class="forum-cat <?= $activeCategory === $catId ? 'forum-cat--active' : '' ?>"
                           href="<?= e(url('/forum?' . http_build_query($catQuery))) ?>">
                            <?= e($catName) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <form class="forum-search" method="GET" action="<?= e(url('/forum')) ?>">
                    <?php if ($activeCategory !== null): ?>
                        <input type="hidden" name="cat" value="<?= (int) $activeCategory ?>">
                    <?php endif; ?>
                    <select class="form-input js-auto-submit" name="sort" aria-label="Sắp xếp bài viết" style="min-width: 155px;">
                        <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Mới nhất</option>
                        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Nổi bật nhất</option>
                        <option value="most_commented" <?= $sort === 'most_commented' ? 'selected' : '' ?>>Nhiều bình luận</option>
                    </select>
                    <input class="form-input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="Tìm tiêu đề, nội dung...">
                    <button class="btn btn--ghost" type="submit">Tìm</button>
                    <?php if ($activeCategory !== null || $keyword !== '' || $sort !== 'latest'): ?>
                        <a class="btn btn--ghost" href="<?= e(url('/forum')) ?>">Xóa lọc</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (empty($posts)): ?>
                <div class="forum-empty">
                    <div class="forum-empty__icon">💬</div>
                    <p class="forum-empty__text">Chưa có bài viết nào phù hợp.</p>
                    <?php if ($canPost): ?>
                        <a class="btn btn--primary" href="<?= e(url('/forum/create')) ?>">Viết bài đầu tiên</a>
                    <?php elseif ($activeCategory !== null || $keyword !== ''): ?>
                        <a class="btn btn--ghost" href="<?= e(url('/forum')) ?>">Xem tất cả bài viết</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="forum-list">
                    <?php foreach ($posts as $post): ?>
                        <?php
                        $isAdminPost = (int) ($post['is_admin'] ?? 0) === 1;
                        $avatar = PlayerJsonParser::avatarPath(null, $isAdminPost);
                        $isPinned = (int) ($post['ghimbai'] ?? 0) === 1;
                        $catId = (int) $post['theloai'];
                        $postUrl = url('/forum/' . (int) $post['id']);
                        ?>
                        <a class="forum-item <?= $isPinned ? 'forum-item--pinned' : '' ?>" href="<?= e($postUrl) ?>">
                            <img class="forum-item__avatar" src="<?= e(asset($avatar)) ?>" alt="avatar">
                            <div class="forum-item__body">
                                <div class="forum-item__top">
                                    <?php if ($isPinned): ?>
                                        <span class="badge badge--gold">Ghim</span>
                                    <?php endif; ?>
                                    <span class="badge badge--cat-<?= $catId ?>"><?= e(PostRepository::categoryLabel($catId)) ?></span>
                                    <span class="forum-item__title"><?= e($post['tieude']) ?></span>
                                </div>
                                <div class="forum-item__meta">
                                    <span>
                                        Đăng bởi: <strong><?= e($post['username']) ?></strong>
                                        <?php if ($isAdminPost): ?>
                                            <span class="badge badge--orange" style="margin-left: 4px;">Admin</span>
                                        <?php endif; ?>
                                    </span>
                                    <span><?= e(date('d/m/Y H:i', strtotime((string) $post['created_at']))) ?></span>
                                    <?php if (!empty($post['edited_at'])): ?>
                                        <span class="badge">Đã chỉnh sửa</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="forum-item__stats">
                                <span>💬 <?= (int) $post['comment_count'] ?></span>
                                <span>❤ <?= (int) $post['likes'] ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?= $paginator->render(url($baseUrl)) ?>
            <?php endif; ?>
        </div>
    </div>
</section>
