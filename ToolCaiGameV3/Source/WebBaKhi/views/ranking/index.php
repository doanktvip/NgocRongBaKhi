<div class="card">
    <div class="card-header">
        <h2 class="card-title">🏆 Bảng Xếp Hạng Cao Thủ Ngọc Rồng</h2>
    </div>

    <!-- Tab navigation -->
    <div style="display: flex; gap: 10px; margin-bottom: 24px;">
        <a href="<?= url('/bang-xep-hang?tab=power') ?>" class="btn <?= ($currentTab ?? 'power') === 'power' ? 'btn-primary' : 'btn-dark' ?> btn-sm">
            ⚡ Top Sức Mạnh
        </a>
        <a href="<?= url('/bang-xep-hang?tab=recharge') ?>" class="btn <?= ($currentTab ?? '') === 'recharge' ? 'btn-primary' : 'btn-dark' ?> btn-sm">
            💎 Top Nạp Thẻ
        </a>
        <a href="<?= url('/bang-xep-hang?tab=task') ?>" class="btn <?= ($currentTab ?? '') === 'task' ? 'btn-primary' : 'btn-dark' ?> btn-sm">
            📜 Top Nhiệm Vụ
        </a>
    </div>

    <?php 
        $list = [];
        $unitLabel = 'Chỉ số';
        if ($currentTab === 'power') {
            $list = $topPower;
            $unitLabel = 'Sức Mạnh';
        } elseif ($currentTab === 'recharge') {
            $list = $topRecharge;
            $unitLabel = 'Tổng Nạp (VND)';
        } elseif ($currentTab === 'task') {
            $list = $topTask;
            $unitLabel = 'Nhiệm Vụ';
        }
    ?>

    <!-- Podium Top 3 -->
    <?php if (count($list) >= 3): ?>
        <div class="podium-container">
            <!-- Rank 2: Bạc -->
            <div class="podium-item podium-rank-2">
                <div class="podium-avatar">🥈</div>
                <div style="font-weight: 700; color: #E5E7EB; margin-bottom: 4px; font-size: 14px; text-align: center;">
                    <?= e($list[1]['name'] ?? $list[1]['username'] ?? 'Chiến binh') ?>
                </div>
                <div style="font-size: 12px; color: #94A3B8; margin-bottom: 6px;">
                    <?= number_format($list[1]['power'] ?? $list[1]['tongnap'] ?? $list[1]['task_id'] ?? 0) ?>
                </div>
                <div class="podium-bar">
                    <span>#2</span>
                </div>
            </div>

            <!-- Rank 1: Vàng -->
            <div class="podium-item podium-rank-1">
                <div class="podium-avatar">👑</div>
                <div style="font-weight: 800; color: #F59E0B; margin-bottom: 4px; font-size: 15px; text-align: center;">
                    <?= e($list[0]['name'] ?? $list[0]['username'] ?? 'Bá Chủ') ?>
                </div>
                <div style="font-size: 13px; color: #FBBF24; margin-bottom: 6px; font-weight: 700;">
                    <?= number_format($list[0]['power'] ?? $list[0]['tongnap'] ?? $list[0]['task_id'] ?? 0) ?>
                </div>
                <div class="podium-bar">
                    <span>#1</span>
                </div>
            </div>

            <!-- Rank 3: Đồng -->
            <div class="podium-item podium-rank-3">
                <div class="podium-avatar">🥉</div>
                <div style="font-weight: 700; color: #E5E7EB; margin-bottom: 4px; font-size: 14px; text-align: center;">
                    <?= e($list[2]['name'] ?? $list[2]['username'] ?? 'Chiến binh') ?>
                </div>
                <div style="font-size: 12px; color: #D97706; margin-bottom: 6px;">
                    <?= number_format($list[2]['power'] ?? $list[2]['tongnap'] ?? $list[2]['task_id'] ?? 0) ?>
                </div>
                <div class="podium-bar">
                    <span>#3</span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Full Table Ranks -->
    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <tr>
                    <th style="width: 10%;">Hạng</th>
                    <th style="width: 45%;">Tên Chiến Binh</th>
                    <th style="width: 20%;">Hành Tinh</th>
                    <th style="width: 25%; text-align: right;"><?= $unitLabel ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list)): ?>
                    <?php foreach ($list as $idx => $item): ?>
                        <tr>
                            <td>
                                <span style="font-family: var(--font-heading); font-weight: 800; font-size: 14px; color: <?= $idx === 0 ? '#F59E0B' : ($idx === 1 ? '#94A3B8' : ($idx === 2 ? '#B45309' : '#9CA3AF')) ?>;">
                                    #<?= $idx + 1 ?>
                                </span>
                            </td>
                            <td style="font-weight: 600; color: #FFFFFF;">
                                <?= e($item['name'] ?? $item['username'] ?? 'Vô danh') ?>
                            </td>
                            <td>
                                <?php 
                                    $gender = (int)($item['gender'] ?? 0);
                                    $planet = $gender === 0 ? 'Trái Đất' : ($gender === 1 ? 'Namếc' : 'Xayda');
                                    $badgeClass = $gender === 0 ? 'badge-guide' : ($gender === 1 ? 'badge-chat' : 'badge-notice');
                                ?>
                                <span class="badge <?= $badgeClass ?>"><?= $planet ?></span>
                            </td>
                            <td style="text-align: right; font-family: var(--font-heading); font-weight: 700; color: #F59E0B; font-size: 15px;">
                                <?= number_format($item['power'] ?? $item['tongnap'] ?? $item['task_id'] ?? 0) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #6B7280; padding: 20px;">Đang đồng bộ dữ liệu xếp hạng...</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
