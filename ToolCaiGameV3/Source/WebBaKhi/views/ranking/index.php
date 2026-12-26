<?php
use App\Services\PlayerJsonParser;

$showServerFilter = $tab !== 'topup' && !empty($servers);
$buildUrl = static function (array $overrides) use ($tab, $dungeon, $selectedServerId): string {
    $params = ['tab' => $overrides['tab'] ?? $tab];
    $targetTab = $params['tab'];

    if ($targetTab !== 'topup') {
        $params['server'] = $overrides['server'] ?? $selectedServerId;
    }
    if ($targetTab === 'clan') {
        $params['dungeon'] = $overrides['dungeon'] ?? $dungeon;
    }

    return url('/ranking?' . http_build_query($params));
};

$formatDuration = static function (int $ms): string {
    if ($ms <= 0) {
        return '—';
    }
    $sec = (int) round($ms / 1000);
    if ($sec < 60) {
        return $sec . 's';
    }
    $min = intdiv($sec, 60);
    $rem = $sec % 60;
    return $min . 'p ' . $rem . 's';
};

$rows      = $paginator->getItems();
$startRank = $paginator->offset();
$baseUrl   = $buildUrl([]);
?>

<section class="ranking-page">
    <div class="container">
        <div class="card ranking-head-card">
            <div class="card__header">
                <h1>Bảng xếp hạng</h1>

                <?php if ($showServerFilter): ?>
                    <div class="server-switcher" role="navigation" aria-label="Chọn máy chủ">
                        <?php foreach ($servers as $sv): ?>
                            <?php $isSel = (int) $sv['id'] === (int) $selectedServerId; ?>
                            <a
                                href="<?= e($buildUrl(['server' => (int) $sv['id']])) ?>"
                                class="server-pill <?= $isSel ? 'is-active' : '' ?>"
                            >
                                <?= e($sv['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ranking-controls">
                <div class="ranking-tabs" role="tablist" aria-label="Loại bảng xếp hạng">
                    <?php foreach ($tabs as $key => $label): ?>
                        <a
                            href="<?= e($buildUrl(['tab' => $key])) ?>"
                            class="btn <?= $tab === $key ? 'btn--primary' : 'btn--ghost' ?>"
                        >
                            <?= e($label) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if ($tab === 'topup'): ?>
                    <p class="ranking-note">Bảng xếp hạng nạp thẻ được tính chung trên toàn hệ thống tài khoản.</p>
                <?php endif; ?>

                <?php if ($tab === 'clan'): ?>
                    <div class="ranking-subtabs" role="tablist" aria-label="Lọc theo phó bản bang hội">
                        <?php foreach ($dungeons as $dKey => $dLabel): ?>
                            <a
                                href="<?= e($buildUrl(['tab' => 'clan', 'dungeon' => $dKey])) ?>"
                                class="server-pill <?= $dungeon === $dKey ? 'is-active' : '' ?>"
                            >
                                <?= e($dLabel) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($myAccountId)): ?>
            <div class="ranking-my-bar">
                <?php if (!empty($myRank) && !empty($myRank['row'])): ?>
                    <?php $mr = $myRank['row']; ?>
                    <span class="badge badge--gold">Hạng của bạn: #<?= (int) $myRank['rank'] ?></span>
                    <?php if ($tab === 'topup'): ?>
                        <strong><?= e((string) ($mr['username'] ?? '')) ?></strong>
                        <span class="text-muted tabular">&middot; Tổng nạp: <?= number_format((int) ($mr['tongnap'] ?? 0), 0, ',', '.') ?> đ</span>
                    <?php elseif ($tab === 'clan'): ?>
                        <strong><?= e((string) ($mr['name'] ?? $mr['NAME'] ?? '')) ?></strong>
                        <span class="text-muted tabular">&middot; Sức mạnh bang: <?= number_format((int) ($mr['power_point'] ?? 0), 0, ',', '.') ?></span>
                    <?php elseif ($tab === 'power'): ?>
                        <strong><?= e((string) ($mr['name'] ?? '')) ?></strong>
                        <span class="text-muted tabular">&middot; Tổng sức mạnh: <?= number_format((int) ($mr['total_power'] ?? 0), 0, ',', '.') ?></span>
                    <?php else: ?>
                        <strong><?= e((string) ($mr['name'] ?? '')) ?></strong>
                        <span class="text-muted tabular">&middot; <?= e(!empty($mr['task_name']) ? $mr['task_name'] : 'NV #' . (int) ($mr['task_id'] ?? 0)) ?> &mdash; <?= e(!empty($mr['sub_task_name']) ? $mr['sub_task_name'] : 'Bước ' . (int) ($mr['sub_task'] ?? 0)) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="text-muted">Bạn chưa có dữ liệu xếp hạng ở mục này.</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <?php if (empty($rows)): ?>
                <p class="ranking-empty">Chưa có dữ liệu xếp hạng cho mục này.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Hạng</th>
                                <?php if ($tab === 'power'): ?>
                                    <th>Nhân vật</th>
                                    <th>Hành tinh</th>
                                    <th>Sức mạnh</th>
                                    <th>Đệ tử</th>
                                    <th>Tổng sức mạnh</th>
                                <?php elseif ($tab === 'task'): ?>
                                    <th>Nhân vật</th>
                                    <th>Hành tinh</th>
                                    <th>Nhiệm vụ chính</th>
                                    <th>Nhiệm vụ phụ</th>
                                <?php elseif ($tab === 'topup'): ?>
                                    <th>Tài khoản</th>
                                    <th>Tổng nạp tích lũy</th>
                                <?php else: ?>
                                    <th><?= $dungeon === 'power' ? 'Bang hội' : 'Tên bang' ?></th>
                                    <th>Bang chủ</th>
                                    <?php if ($dungeon === 'power'): ?>
                                        <th>Thành viên</th>
                                        <th>Cấp bang</th>
                                        <th>Sức mạnh bang</th>
                                    <?php else: ?>
                                        <th>Cấp độ đạt được</th>
                                        <th>Thời gian hoàn thành</th>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $idx => $row): ?>
                                <?php
                                $rank = $startRank + $idx + 1;
                                $rankClass = $rank <= 3 ? "rank-num rank-num--{$rank}" : 'rank-num';
                                $isMe = false;
                                if (!empty($myAccountId)) {
                                    if ($tab === 'topup') {
                                        $isMe = (int) ($row['id'] ?? 0) === (int) $myAccountId;
                                    } elseif ($tab === 'clan') {
                                        $isMe = isset($myClanId) && (int) $myClanId >= 0 && isset($row['id']) && (int) $row['id'] === (int) $myClanId;
                                    } else {
                                        $isMe = (int) ($row['account_id'] ?? 0) === (int) $myAccountId;
                                    }
                                }
                                ?>
                                <tr class="<?= $isMe ? 'ranking-row--me' : '' ?>">
                                    <td class="tabular">
                                        <span class="<?= $rankClass ?>">#<?= $rank ?></span>
                                        <?php if ($isMe): ?>
                                            <span class="badge badge--gold" style="margin-left: 4px;"><?= $tab === 'clan' ? 'Bang của bạn' : 'Bạn' ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <?php if ($tab === 'power'): ?>
                                        <td><strong><?= e($row['name']) ?></strong></td>
                                        <td><?= e(PlayerJsonParser::genderLabel(isset($row['gender']) ? (int) $row['gender'] : null)) ?></td>
                                        <td class="tabular"><?= number_format((int) ($row['power'] ?? 0), 0, ',', '.') ?></td>
                                        <td class="tabular"><?= number_format((int) ($row['pet_power'] ?? 0), 0, ',', '.') ?></td>
                                        <td class="tabular"><strong><?= number_format((int) ($row['total_power'] ?? 0), 0, ',', '.') ?></strong></td>
                                    <?php elseif ($tab === 'task'): ?>
                                        <td><strong><?= e($row['name']) ?></strong></td>
                                        <td><?= e(PlayerJsonParser::genderLabel(isset($row['gender']) ? (int) $row['gender'] : null)) ?></td>
                                        <td><?= e(!empty($row['task_name']) ? $row['task_name'] : 'NV #' . (int) ($row['task_id'] ?? 0)) ?></td>
                                        <td><?= e(!empty($row['sub_task_name']) ? $row['sub_task_name'] : 'Bước ' . (int) ($row['sub_task'] ?? 0)) ?></td>
                                    <?php elseif ($tab === 'topup'): ?>
                                        <td><strong><?= e($row['username']) ?></strong></td>
                                        <td class="tabular"><?= number_format((int) ($row['tongnap'] ?? 0), 0, ',', '.') ?> đ</td>
                                    <?php else: ?>
                                        <td>
                                            <strong><?= e((string) ($row['name'] ?? $row['NAME'] ?? '')) ?></strong>
                                            <?php if (!empty($row['NAME_2'])): ?>
                                                <span class="badge">[<?= e($row['NAME_2']) ?>]</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($row['leader_name'] ?? '—') ?></td>
                                        <?php if ($dungeon === 'power'): ?>
                                            <td class="tabular"><?= (int) ($row['member_count'] ?? 0) ?> / <?= (int) ($row['max_member'] ?? 10) ?></td>
                                            <td class="tabular">Lv. <?= (int) ($row['level'] ?? $row['LEVEL'] ?? 1) ?></td>
                                            <td class="tabular"><?= number_format((int) ($row['power_point'] ?? 0), 0, ',', '.') ?></td>
                                        <?php else: ?>
                                            <td class="tabular">Cấp <?= (int) ($row['dungeon_level'] ?? 0) ?></td>
                                            <td class="tabular"><?= e($formatDuration((int) ($row['dungeon_time'] ?? 0))) ?></td>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?= $paginator->render($baseUrl) ?>
            <?php endif; ?>
        </div>
    </div>
</section>
