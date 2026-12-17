<?php
use App\Repositories\PostRepository;

$serverName   = setting('ServerName', env('APP_NAME', config('brand.name', 'Ngọc Rồng Bá Khí')));
$serverOnline = (int) ($settings['status'] ?? 1) === 1;
$posts        = $paginator->getItems();
$hasEvents    = !empty($events);
$hasNotifies  = !empty($notifies);
?>

<section class="container">
    <div class="card home-card">
        <div class="card__header">
            <div>
                <h1><?= e($serverName) ?></h1>
                <p class="home-subtitle">
                    Cổng game MMORPG 2D cày cuốc chuẩn gốc, ổn định 24/7.
                </p>
            </div>
            <span class="badge <?= $serverOnline ? 'badge--orange' : '' ?>">
                <?= $serverOnline ? 'Máy chủ Online' : 'Đang bảo trì' ?>
            </span>
        </div>
    </div>

    <?php if ($hasEvents || $hasNotifies): ?>
        <div class="home-info-grid <?= ($hasEvents && $hasNotifies) ? 'home-info-grid--two' : '' ?>">
            <?php if ($hasEvents): ?>
                <div class="card home-card">
                    <div class="card__header">
                        <h2>Sự kiện đang diễn ra</h2>
                    </div>
                    <div class="home-events">
                        <?php foreach ($events as $ev): ?>
                            <span class="badge badge--gold">
                                <?= e($ev['title'] !== '' ? $ev['title'] : $ev['name']) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($hasNotifies): ?>
                <div class="card home-card">
                    <div class="card__header">
                        <h2>Thông báo máy chủ</h2>
                    </div>
                    <ul class="home-notifies">
                        <?php foreach ($notifies as $n): ?>
                            <li class="home-notifies__item">
                                <strong class="home-notifies__title"><?= e($n['name']) ?>:</strong>
                                <?= e($n['text']) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card__header">
            <h2>Tin tức &amp; Bài viết mới nhất</h2>
        </div>

        <?php if (empty($posts)): ?>
            <p class="home-empty">Chưa có bài viết nào được đăng tải.</p>
        <?php else: ?>
            <div class="home-posts">
                <?php foreach ($posts as $post): ?>
                    <article class="home-post">
                        <div class="home-post__head">
                            <?php if ((int) $post['ghimbai'] === 1): ?>
                                <span class="badge badge--gold">Ghim</span>
                            <?php endif; ?>
                            <span class="badge"><?= e(PostRepository::categoryLabel((int) $post['theloai'])) ?></span>
                            <a class="home-post__title" href="<?= e(url('/forum/' . (int) $post['id'])) ?>"><?= e($post['tieude']) ?></a>
                        </div>
                        <p class="home-post__excerpt">
                            <?= e(mb_strimwidth(trim(html_entity_decode(strip_tags((string) $post['noidung']), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 180, '...', 'UTF-8')) ?>
                        </p>
                        <div class="home-post__meta">
                            <span>Đăng bởi: <strong class="home-post__author"><?= e($post['username']) ?></strong></span>
                            <span><?= e(date('d/m/Y H:i', strtotime((string) $post['created_at']))) ?></span>
                            <span class="tabular"><?= (int) $post['comment_count'] ?> bình luận</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="home-pagination">
                <?= $paginator->render(url('/')) ?>
            </div>
        <?php endif; ?>
    </div>
</section>
