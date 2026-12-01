<?php
use App\Models\Post;

$serverName   = setting('ServerName', env('APP_NAME', config('brand.name', 'Ngọc Rồng Ba Khí')));
$serverOnline = (int) ($settings['status'] ?? 1) === 1;
$posts        = $paginator->getItems();
?>

<section class="container">
    <div class="card" style="margin-bottom: var(--sp-6);">
        <div class="card__header">
            <div>
                <h1><?= e($serverName) ?></h1>
                <p style="margin-bottom: 0; color: var(--text-muted);">
                    Cổng game MMORPG 2D cày cuốc chuẩn gốc, ổn định 24/7.
                </p>
            </div>
            <span class="badge <?= $serverOnline ? 'badge--orange' : '' ?>">
                <?= $serverOnline ? 'Máy chủ Online' : 'Đang bảo trì' ?>
            </span>
        </div>
    </div>

    <?php if (!empty($events)): ?>
        <div class="card" style="margin-bottom: var(--sp-6);">
            <div class="card__header">
                <h2>Sự kiện đang diễn ra</h2>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: var(--sp-2);">
                <?php foreach ($events as $ev): ?>
                    <span class="badge badge--gold">
                        <?= e($ev['title'] !== '' ? $ev['title'] : $ev['name']) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($notifies)): ?>
        <div class="card" style="margin-bottom: var(--sp-6);">
            <div class="card__header">
                <h2>Thông báo máy chủ</h2>
            </div>
            <ul style="margin: 0; padding-left: var(--sp-4); color: var(--text-muted);">
                <?php foreach ($notifies as $n): ?>
                    <li style="margin-bottom: var(--sp-2);">
                        <strong style="color: var(--text);"><?= e($n['name']) ?>:</strong>
                        <?= e($n['text']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card__header">
            <h2>Tin tức &amp; Bài viết mới nhất</h2>
        </div>

        <?php if (empty($posts)): ?>
            <p style="color: var(--text-muted); margin-bottom: 0;">Chưa có bài viết nào được đăng tải.</p>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: var(--sp-4);">
                <?php foreach ($posts as $post): ?>
                    <article style="padding-bottom: var(--sp-4); border-bottom: 1px solid var(--border);">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: var(--sp-2); margin-bottom: var(--sp-2);">
                            <?php if ((int) $post['ghimbai'] === 1): ?>
                                <span class="badge badge--gold">Ghim</span>
                            <?php endif; ?>
                            <span class="badge"><?= e(Post::categoryLabel((int) $post['theloai'])) ?></span>
                            <strong style="font-size: 1.05rem;"><?= e($post['tieude']) ?></strong>
                        </div>
                        <p style="color: var(--text-muted); margin-bottom: var(--sp-2);">
                            <?= e(mb_strimwidth(strip_tags((string) $post['noidung']), 0, 180, '...', 'UTF-8')) ?>
                        </p>
                        <div style="font-size: 13px; color: var(--text-dim); display: flex; gap: var(--sp-4); flex-wrap: wrap;">
                            <span>Đăng bởi: <strong style="color: var(--text-muted);"><?= e($post['player_name'] ?: $post['username']) ?></strong></span>
                            <span><?= e(date('d/m/Y H:i', strtotime((string) $post['created_at']))) ?></span>
                            <span class="tabular"><?= (int) $post['views'] ?> lượt xem</span>
                            <span class="tabular"><?= (int) $post['comment_count'] ?> bình luận</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div style="margin-top: var(--sp-4);">
                <?= $paginator->render(url('/')) ?>
            </div>
        <?php endif; ?>
    </div>
</section>
