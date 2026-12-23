<?php

use App\Core\Csrf;
use App\Services\InlineIconSheet;

$accountId = (int) $account['id'];
$serverPlayers = is_array($serverPlayers ?? null) ? $serverPlayers : [];
$recentTransfers = is_array($recentTransfers ?? null) ? $recentTransfers : [];
$recentExchanges = is_array($recentExchanges ?? null) ? $recentExchanges : [];
$servers = is_array($servers ?? null) ? $servers : [];
$onlineServerId = (int) ($account['server_login'] ?? -1);
?>
<div style="margin-bottom: 14px;">
    <a class="btn btn--ghost" href="<?= e(url('/admin/accounts')) ?>">&larr; Danh sách tài khoản</a>
</div>

<div class="grid grid--2 u-mb-md" style="gap: 18px;">
    <div class="card">
        <h2 class="card__title">Thông tin tài khoản #<?= $accountId ?></h2>
        <div style="display: grid; gap: 10px; font-size: 0.94rem;">
            <div><strong>Username:</strong> <?= e((string) $account['username']) ?></div>
            <div><strong>Email:</strong> <?= e((string) ($account['email'] ?? 'Chưa cập nhật')) ?></div>
            <div><strong>Trạng thái Online:</strong>
                <?php if ($onlineServerId > 0): ?>
                    <span class="badge badge--green">Online tại Server #<?= $onlineServerId ?></span>
                <?php else: ?>
                    <span class="badge">Offline</span>
                <?php endif; ?>
            </div>
            <div class="tabular"><strong>Số dư Web:</strong> <?= number_format((int) $account['vnd'], 0, ',', '.') ?> đ</div>
            <div class="tabular"><strong>Hồng ngọc Web:</strong> <?= number_format((int) $account['hong_ngoc'], 0, ',', '.') ?></div>
            <div class="tabular"><strong>Tổng nạp:</strong> <?= number_format((int) $account['tongnap'], 0, ',', '.') ?> đ</div>
            <div><strong>Thành viên (Active):</strong> <?= (int) $account['active'] === 1 ? 'Đã mở' : 'Chưa mở' ?></div>
            <div><strong>Khóa (Ban):</strong> <?= (int) $account['ban'] === 1 ? 'Đang khóa' : 'Không' ?></div>
            <div><strong>Mã PIN:</strong> <?= !empty($account['pin']) ? 'Đã cài' : 'Chưa cài' ?></div>
            <div><strong>IP đăng ký/gần nhất:</strong> <?= e((string) ($account['ip_address'] ?? '—')) ?></div>
        </div>

        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px;">
            <?php if ((int) $account['is_admin'] !== 1): ?>
                <form method="POST" action="<?= e(url('/admin/accounts/' . $accountId . '/ban')) ?>" data-confirm="Thay đổi trạng thái khóa tài khoản này?">
                    <?= Csrf::field() ?>
                    <button class="btn btn--danger" type="submit"><?= (int) $account['ban'] === 1 ? 'Mở khóa (Unban)' : 'Khóa (Ban)' ?></button>
                </form>
            <?php endif; ?>

            <form method="POST" action="<?= e(url('/admin/accounts/' . $accountId . '/active')) ?>">
                <?= Csrf::field() ?>
                <button class="btn btn--ghost" type="submit"><?= (int) $account['active'] === 1 ? 'Hủy Active' : 'Mở Active' ?></button>
            </form>

            <?php if (!empty($account['pin'])): ?>
                <form method="POST" action="<?= e(url('/admin/accounts/' . $accountId . '/reset-pin')) ?>" data-confirm="Gỡ bỏ mã PIN của tài khoản này?">
                    <?= Csrf::field() ?>
                    <button class="btn btn--danger" type="submit">Gỡ mã PIN</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h2 class="card__title">Điều chỉnh số dư Web</h2>
        <form method="POST" action="<?= e(url('/admin/accounts/' . $accountId . '/balance')) ?>" style="display: grid; gap: 12px;" data-confirm="Xác nhận điều chỉnh số dư cho tài khoản này?">
            <?= Csrf::field() ?>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="currency">Loại tiền</label>
                <select id="currency" class="form-input" name="currency">
                    <option value="vnd">Số dư Web (VNĐ)</option>
                    <option value="hong_ngoc">Hồng ngọc</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="delta">Số lượng (dương để cộng, âm để trừ)</label>
                <input id="delta" class="form-input" type="number" name="delta" required placeholder="Ví dụ: 50000 hoặc -10000">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="balance-reason">Lý do (lưu nhật ký quản trị)</label>
                <input id="balance-reason" class="form-input" type="text" name="reason" maxlength="255" placeholder="Ví dụ: Đền bù lỗi nạp...">
            </div>
            <div>
                <button class="btn btn--primary" type="submit">Áp dụng</button>
            </div>
        </form>
    </div>
</div>

<div class="card u-mb-md">
    <h2 class="card__title">Gửi quà / Đền bù trực tiếp vào Game</h2>
    <p class="u-muted u-text-sm" style="margin-top: -6px; margin-bottom: 14px;">
        Nếu nhân vật đang Online: cộng trực tiếp vào hành trang (đầy túi sẽ tự chuyển sang Rương phụ Thượng Đế).
        Nếu đang Offline: lưu an toàn vào Rương phụ Thượng Đế và tiền tệ của nhân vật.
    </p>
    <form method="POST" action="<?= e(url('/admin/accounts/' . $accountId . '/send-gift')) ?>" class="stack stack--md" data-confirm="Xác nhận gửi quà/đền bù này vào tài khoản #<?= $accountId ?>?">
        <?= Csrf::field() ?>
        <div class="grid grid--2" style="gap: 12px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="gift-server">Máy chủ nhận quà</label>
                <select id="gift-server" class="form-input" name="server_id" required>
                    <?php foreach ($servers as $sv): ?>
                        <?php $sid = (int) $sv['id']; ?>
                        <option value="<?= $sid ?>" <?= $sid === $onlineServerId ? 'selected' : '' ?>>
                            #<?= $sid ?> — <?= e((string) ($sv['name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="gift-message">Lời nhắn / Thông báo cho người chơi</label>
                <input id="gift-message" class="form-input" type="text" name="message" maxlength="300" placeholder="Ví dụ: Quà đền bù bảo trì từ BQT Ngọc Rồng Bá Khí">
            </div>
        </div>

        <div class="grid grid--3" style="gap: 12px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="gift-gold">Vàng (Gold)</label>
                <input id="gift-gold" class="form-input" type="number" name="gold" min="0" max="200000000000" value="0">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="gift-gem">Ngọc xanh (Gem)</label>
                <input id="gift-gem" class="form-input" type="number" name="gem" min="0" max="1000000000" value="0">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="gift-ruby">Hồng ngọc (Ruby in-game)</label>
                <input id="gift-ruby" class="form-input" type="number" name="ruby" min="0" max="1000000000" value="0">
            </div>
        </div>

        <div class="grid grid--3" style="gap: 12px; align-items: start;">
            <div class="form-group" style="margin-bottom: 0; position: relative;">
                <label class="form-label" for="gift-item-search">Tìm vật phẩm theo tên / ID</label>
                <input id="gift-item-search" class="form-input" type="text" autocomplete="off"
                       data-search-url="<?= e(url('/admin/maps/items/search')) ?>"
                       placeholder="Gõ tên vật phẩm để chọn nhanh...">
                <div id="gift-item-results" hidden style="margin-top: 4px; display: grid; gap: 4px; max-height: 200px; overflow-y: auto; border: 1px solid var(--border); border-radius: 8px; padding: 6px; background: var(--bg-elevated, #12151f);"></div>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="gift-item-id">Item ID (để trống nếu chỉ gửi tiền)</label>
                <input id="gift-item-id" class="form-input" type="number" name="item_id" min="0" placeholder="VD: 457">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="gift-item-qty">Số lượng vật phẩm</label>
                <input id="gift-item-qty" class="form-input" type="number" name="item_qty" min="1" max="99999" value="1">
            </div>
        </div>

        <div>
            <div class="u-flex-wrap u-justify-between u-items-center u-gap-sm u-mb-xs">
                <span class="u-text-sm u-muted">Chỉ số (Option) đi kèm vật phẩm (tùy chọn)</span>
                <button type="button" class="btn btn--ghost btn--xs" id="btn-add-gift-opt">+ Thêm Option</button>
            </div>
            <div id="gift-options-list" class="stack stack--xs"></div>
            <template id="gift-opt-row-tpl">
                <div class="js-gift-opt-row u-flex-wrap u-gap-sm u-items-center">
                    <input class="form-input" type="number" name="opt_id[]" min="0" placeholder="Option ID (VD: 30)" style="width: 170px;">
                    <input class="form-input" type="number" name="opt_param[]" value="0" placeholder="Tham số (param)" style="width: 170px;">
                    <button type="button" class="btn btn--danger btn--xs js-remove-gift-opt">Xóa</button>
                </div>
            </template>
        </div>

        <div>
            <button class="btn btn--primary" type="submit">Gửi quà vào Game</button>
        </div>
    </form>
</div>

<div class="card u-mb-md">
    <h2 class="card__title">Nhân vật trên các Máy chủ</h2>
    <?php if (empty($serverPlayers)): ?>
        <p class="text-muted">Chưa có máy chủ nào đang kích hoạt.</p>
    <?php else: ?>
        <div class="stack stack--md">
            <?php foreach ($serverPlayers as $sp): ?>
                <div style="padding: 14px; border: 1px solid var(--border); border-radius: 10px;">
                    <div class="u-flex-wrap u-justify-between u-items-center u-gap-sm u-mb-sm">
                        <strong>Server #<?= (int) $sp['server_id'] ?> — <?= e((string) $sp['server_name']) ?></strong>
                        <?php if ((string) ($sp['error'] ?? '') !== ''): ?>
                            <span class="badge badge--red"><?= e((string) $sp['error']) ?></span>
                        <?php elseif (empty($sp['found'])): ?>
                            <span class="badge">Chưa tạo nhân vật</span>
                        <?php else: ?>
                            <span class="badge <?= $onlineServerId === (int) $sp['server_id'] ? 'badge--green' : 'badge--orange' ?>">
                                <?= $onlineServerId === (int) $sp['server_id'] ? 'Đang Online' : 'Đã tạo nhân vật' ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($sp['found']) && is_array($sp['player'])):
                        $pl = $sp['player'];
                    ?>
                        <div class="u-flex-wrap u-gap-md u-text-sm u-mb-sm tabular">
                            <span>Nhân vật: <strong><?= e((string) $pl['name']) ?></strong> (#<?= (int) $pl['id'] ?>)</span>
                            <span>Hành tinh: <strong><?= e((string) $pl['gender_label']) ?></strong></span>
                            <span>Sức mạnh: <strong><?= number_format((int) $pl['power'], 0, ',', '.') ?></strong></span>
                            <span>Tổng lực: <strong><?= number_format((int) $pl['total_power'], 0, ',', '.') ?></strong></span>
                            <span style="color: var(--gold);">Vàng: <strong><?= number_format((int) $pl['gold'], 0, ',', '.') ?></strong></span>
                            <span>Ngọc xanh: <strong><?= number_format((int) $pl['gem'], 0, ',', '.') ?></strong></span>
                            <span style="color: #fb7185;">Hồng ngọc: <strong><?= number_format((int) $pl['ruby'], 0, ',', '.') ?></strong></span>
                            <span>Hành trang: <strong><?= (int) $pl['bag_used'] ?>/<?= (int) $pl['bag_total'] ?></strong></span>
                            <span>Rương phụ: <strong><?= (int) $pl['lucky_count'] ?></strong></span>
                        </div>

                        <?php if (!empty($pl['bag_items'])): ?>
                            <div class="u-text-xs u-muted u-mb-xs">Hành trang cơ bản (tối đa 18 món đầu):</div>
                            <div class="u-flex-wrap u-gap-xs">
                                <?php foreach ($pl['bag_items'] as $it): ?>
                                    <span class="badge" title="Item #<?= (int) $it['item_id'] ?>">
                                        <?php if ((int) $it['icon_id'] > 0): ?>
                                            <?= InlineIconSheet::render((int) $it['icon_id'], (string) $it['name'], 18) ?>
                                        <?php endif; ?>
                                        <?= e((string) $it['name']) ?> &times;<?= number_format((int) $it['quantity'], 0, ',', '.') ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="grid grid--2" style="gap: 18px;">
    <div class="card">
        <h2 class="card__title">Lịch sử nạp VNĐ gần đây</h2>
        <?php if (empty($recentTransfers)): ?>
            <p class="text-muted">Chưa có giao dịch nạp nào.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ngân hàng</th>
                            <th>Số tiền</th>
                            <th>Trạng thái</th>
                            <th>Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTransfers as $tx):
                            $st = (int) ($tx['status'] ?? 0);
                            $cls = $st === 1 ? 'badge--green' : ($st === -1 ? 'badge--red' : 'badge--orange');
                            $lbl = $st === 1 ? 'Thành công' : ($st === -1 ? 'Từ chối' : 'Chờ duyệt');
                        ?>
                            <tr>
                                <td class="tabular">#<?= (int) $tx['id'] ?></td>
                                <td><?= e((string) ($tx['bank_name'] ?? '')) ?></td>
                                <td class="tabular"><?= number_format((int) ($tx['amount'] ?? 0), 0, ',', '.') ?> đ</td>
                                <td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td>
                                <td class="tabular u-text-xs"><?= e(date('d/m/Y H:i', strtotime((string) $tx['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 class="card__title">Lịch sử quy đổi Hồng Ngọc gần đây</h2>
        <?php if (empty($recentExchanges)): ?>
            <p class="text-muted">Chưa có lịch sử quy đổi nào.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Gói</th>
                            <th>VNĐ trừ</th>
                            <th>Hồng Ngọc</th>
                            <th>Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentExchanges as $ex): ?>
                            <tr>
                                <td class="tabular">#<?= (int) $ex['id'] ?></td>
                                <td><?= e((string) ($ex['package_name'] ?? '')) ?></td>
                                <td class="tabular"><?= number_format((int) ($ex['vnd_spent'] ?? 0), 0, ',', '.') ?> đ</td>
                                <td class="tabular">+<?= number_format((int) ($ex['hong_ngoc_received'] ?? 0), 0, ',', '.') ?></td>
                                <td class="tabular u-text-xs"><?= e(date('d/m/Y H:i', strtotime((string) $ex['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
