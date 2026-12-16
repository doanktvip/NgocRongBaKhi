<?php
$optionTemplates = $optionTemplates ?? [];
$itemMetaMap     = $itemMetaMap ?? [];
$batchCodes      = $batchCodes ?? [];
$visibility      = $visibility ?? 'all';
$defaultExpired  = date('Y-m-d\TH:i', strtotime('+30 days'));
?>
<?php if (!empty($batchCodes)): ?>
<div class="card gc-batch-result" style="margin-bottom: 18px;">
    <div class="gc-batch-result__head">
        <div>
            <h2 class="card__title" style="margin: 0;">Đã tạo <?= count($batchCodes) ?> Giftcode riêng (dùng 1 lần)</h2>
            <p class="text-muted" style="margin: 4px 0 0; font-size: 0.84rem;">Sao chép hoặc tải file ngay — danh sách này chỉ hiển thị một lần sau khi tạo.</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" class="btn btn--primary js-copy-batch">Sao chép tất cả</button>
            <button type="button" class="btn btn--ghost js-download-batch">Tải file .txt</button>
        </div>
    </div>
    <textarea id="gc-batch-output" class="form-input gc-batch-result__box" rows="6" readonly><?= e(implode("\n", $batchCodes)) ?></textarea>
</div>
<?php endif; ?>

<div class="card" style="margin-bottom: 18px;">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px;">
        <h2 class="card__title" style="margin: 0;">Tạo Giftcode mới</h2>
        <div class="gc-mode-tabs" role="tablist">
            <button type="button" class="gc-mode-tab is-active js-gc-mode-btn" data-mode="single">Tạo 1 mã</button>
            <button type="button" class="gc-mode-tab js-gc-mode-btn" data-mode="batch">Tạo lô riêng (1 lần)</button>
        </div>
    </div>
    <form method="POST"
          action="<?= e(url('/admin/giftcodes')) ?>"
          data-single-action="<?= e(url('/admin/giftcodes')) ?>"
          data-batch-action="<?= e(url('/admin/giftcodes/batch')) ?>"
          class="stack stack--sm js-gc-form js-gc-create-form">
        <?= \App\Core\Csrf::field() ?>
        <div class="grid grid--3" style="gap: 12px;">
            <div class="form-group js-single-only">
                <label class="form-label" for="gc-code">Mã Giftcode</label>
                <input id="gc-code" class="form-input" type="text" name="code" required minlength="3" maxlength="50" pattern="[a-z0-9]{3,50}" title="Chỉ gồm chữ thường (a-z) và số (0-9)" placeholder="vd: bakhi2026">
            </div>
            <div class="form-group js-single-only">
                <label class="form-label" for="gc-count">Số lượt sử dụng</label>
                <input id="gc-count" class="form-input" type="number" name="count_left" min="0" required value="100">
            </div>

            <div class="form-group js-batch-only" hidden>
                <label class="form-label" for="gc-prefix">Tiền tố (Prefix)</label>
                <input id="gc-prefix" class="form-input" type="text" name="prefix" maxlength="20" pattern="[a-z0-9]{0,20}" title="Chỉ gồm chữ thường (a-z) và số (0-9)" placeholder="vd: vip2026" disabled>
            </div>
            <div class="form-group js-batch-only" hidden>
                <label class="form-label" for="gc-qty">Số lượng mã (1–200) &amp; độ dài</label>
                <div style="display: flex; gap: 8px;">
                    <input id="gc-qty" class="form-input" type="number" name="quantity" min="1" max="200" value="20" disabled title="Số lượng mã cần tạo">
                    <select id="gc-rand-len" class="form-input" name="random_length" disabled style="max-width: 110px;" title="Độ dài phần ngẫu nhiên">
                        <option value="6">6 ký tự</option>
                        <option value="8" selected>8 ký tự</option>
                        <option value="10">10 ký tự</option>
                        <option value="12">12 ký tự</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="gc-expired">Hết hạn lúc</label>
                <input id="gc-expired" class="form-input js-exp-input" type="datetime-local" name="expired" required value="<?= e($defaultExpired) ?>">
                <div class="gc-quick-exp">
                    <button type="button" class="js-exp-preset" data-days="7">+7 ngày</button>
                    <button type="button" class="js-exp-preset" data-days="30">+30 ngày</button>
                    <button type="button" class="js-exp-preset" data-forever="1">Vĩnh viễn</button>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <label class="form-label" style="margin: 0;">Phần thưởng Giftcode</label>
                <button type="button" class="btn btn--ghost js-toggle-json" style="padding: 3px 10px; font-size: 0.78rem;">Xem / Sửa JSON</button>
            </div>
            <div class="gc-builder js-gc-builder">
                <div class="gc-search-wrap">
                    <input type="search" class="form-input js-item-search" placeholder="Tìm vật phẩm theo ID hoặc tên (vd: 457, Thỏi vàng, Đậu thần)...">
                    <div class="gc-search-results js-search-results" hidden></div>
                </div>
                <div class="gc-reward-list js-reward-list"></div>
                <div class="text-muted js-empty-hint" style="font-size: 0.82rem; margin-top: 8px;">Chưa có vật phẩm nào. Tìm ở ô trên để thêm vào Giftcode.</div>
            </div>
            <textarea id="gc-detail" class="form-input js-detail-json" name="detail" rows="2" required hidden style="margin-top: 8px; font-family: monospace; font-size: 0.82rem;" placeholder='[{"id":457,"quantity":10,"options":[[30,0]]}]'></textarea>
        </div>

        <label class="gc-switch js-single-only">
            <input type="checkbox" name="is_public" value="1">
            <span class="gc-switch__track"></span>
            <span class="gc-switch__text">Hiển thị công khai trên <code>/giftcode</code></span>
        </label>
        <p class="text-muted js-batch-only" hidden style="margin: 0; font-size: 0.84rem;">
            Mỗi mã được sinh ra sẽ tự động đặt <strong>1 lượt sử dụng</strong> và ở chế độ <strong>Riêng tư</strong> (không hiện trên <code>/giftcode</code>).
        </p>
        <div>
            <button class="btn btn--primary js-gc-submit-btn" type="submit">Tạo Giftcode</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="gc-list-header">
        <div>
            <h2 class="card__title" style="margin: 0;">Danh sách Giftcode</h2>
            <?php
            $totalGc  = count($giftcodes ?? []);
            $publicGc = 0;
            $activeGc = 0;
            $nowCheck = time();
            foreach (($giftcodes ?? []) as $gItem) {
                if ((int) ($gItem['is_public'] ?? 0) === 1) {
                    $publicGc++;
                }
                $eTs = strtotime((string) ($gItem['expired'] ?? '')) ?: 0;
                $eYr = $eTs > 0 ? (int) date('Y', $eTs) : 0;
                $okTime = ($eYr >= 2099 || $eTs <= 0 || $eTs > $nowCheck);
                if ($okTime && (int) ($gItem['count_left'] ?? 0) > 0) {
                    $activeGc++;
                }
            }
            ?>
            <div class="gc-stats-inline">
                <span>Đang hiển thị: <strong><?= $totalGc ?></strong></span>
                <span>Công khai: <strong><?= $publicGc ?></strong></span>
                <span>Còn hiệu lực: <strong><?= $activeGc ?></strong></span>
            </div>
        </div>

        <form method="GET" action="<?= e(url('/admin/giftcodes')) ?>" class="gc-filter-bar">
            <select class="form-input js-auto-submit" name="visibility">
                <option value="all" <?= $visibility === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <option value="public" <?= $visibility === 'public' ? 'selected' : '' ?>>Công khai</option>
                <option value="private" <?= $visibility === 'private' ? 'selected' : '' ?>>Riêng tư</option>
                <option value="active" <?= $visibility === 'active' ? 'selected' : '' ?>>Còn lượt &amp; hạn</option>
            </select>
            <input class="form-input gc-filter-bar__search" type="search" name="q" value="<?= e($keyword ?? '') ?>" placeholder="Tìm theo mã code...">
            <button class="btn btn--primary" type="submit">Tìm</button>
        </form>
    </div>

    <?php if (empty($giftcodes)): ?>
        <p class="text-muted">Không có Giftcode nào.</p>
    <?php else: ?>
        <div class="stack stack--md">
            <?php $now = time(); ?>
            <?php foreach ($giftcodes as $gc): ?>
                <?php
                $expTs       = strtotime((string) ($gc['expired'] ?? '')) ?: 0;
                $expYear     = $expTs > 0 ? (int) date('Y', $expTs) : 0;
                $isPermanent = $expYear >= 2099;
                $isExpired   = !$isPermanent && $expTs > 0 && $expTs <= $now;
                $isOut       = (int) ($gc['count_left'] ?? 0) <= 0;
                $expLocal    = $expTs > 0 ? date('Y-m-d\TH:i', $expTs) : '';
                $rewards     = json_decode((string) ($gc['detail'] ?? ''), true);
                $rewards     = is_array($rewards) ? $rewards : [];
                $isPub       = (int) ($gc['is_public'] ?? 0) === 1;
                ?>
                <div class="js-gc-item">
                    <div class="gc-item-top">
                        <div class="gc-item-meta">
                            <span class="gc-id-tag">#<?= (int) $gc['id'] ?></span>
                            <code class="gc-code-pill"><?= e((string) $gc['code']) ?></code>
                            <button type="button" class="gc-mini-copy js-copy-single" data-code="<?= e((string) $gc['code']) ?>" title="Copy mã">Copy</button>
                            <?php if ($isExpired): ?>
                                <span class="badge badge--orange">Hết hạn</span>
                            <?php elseif ($isOut): ?>
                                <span class="badge badge--orange">Hết lượt</span>
                            <?php else: ?>
                                <span class="badge badge--gold">Còn <?= number_format((int) $gc['count_left']) ?> lượt</span>
                            <?php endif; ?>
                            <?php if ($isPermanent): ?>
                                <span class="badge">Vĩnh viễn</span>
                            <?php elseif ($expTs > 0): ?>
                                <span class="badge">HSD: <?= e(date('d/m/Y H:i', $expTs)) ?></span>
                            <?php endif; ?>
                            <span class="text-muted" style="font-size: 0.8rem;">Tạo: <?= e((string) $gc['datecreate']) ?></span>
                        </div>
                        <div class="gc-item-actions">
                            <form method="POST" action="<?= e(url('/admin/giftcodes/' . (int) $gc['id'] . '/toggle-public')) ?>">
                                <?= \App\Core\Csrf::field() ?>
                                <button class="gc-pub-btn <?= $isPub ? 'is-on' : '' ?>" type="submit" title="Bấm để đổi trạng thái hiển thị trên /giftcode">
                                    <?= $isPub ? 'Đang công khai' : 'Đang ẩn' ?>
                                </button>
                            </form>
                            <button type="button" class="btn btn--ghost js-toggle-edit" style="padding: 4px 10px; font-size: 0.8rem; height: 32px;">Sửa</button>
                            <form method="POST" action="<?= e(url('/admin/giftcodes/' . (int) $gc['id'] . '/delete')) ?>" data-confirm="Xóa Giftcode <?= e((string) $gc['code']) ?>?">
                                <?= \App\Core\Csrf::field() ?>
                                <button class="btn btn--danger" type="submit" style="padding: 4px 10px; font-size: 0.8rem; height: 32px;">Xóa</button>
                            </form>
                        </div>
                    </div>

                    <?php if (!empty($rewards)): ?>
                        <div class="gc-preview-chips">
                            <?php foreach (array_slice($rewards, 0, 5) as $rw): ?>
                                <?php
                                $rid   = (int) ($rw['id'] ?? -1);
                                $qty   = (int) ($rw['quantity'] ?? 1);
                                $opts  = is_array($rw['options'] ?? null) ? $rw['options'] : [];
                                $meta  = $itemMetaMap[$rid] ?? null;
                                $rName = $meta ? $meta['name'] : ('Item #' . $rid);
                                $rIcon = $meta ? (int) $meta['icon_id'] : 0;
                                ?>
                                <div class="gc-preview-chip">
                                    <?php if ($rIcon > 0): ?>
                                        <img src="<?= e(url("/admin/items/icon/x2/{$rIcon}")) ?>" alt="#<?= $rid ?>">
                                    <?php endif; ?>
                                    <span><strong><?= e($rName) ?></strong> <span class="text-muted">(#<?= $rid ?>)</span> &times;<?= number_format($qty) ?></span>
                                    <?php if (!empty($opts)): ?>
                                        <span class="badge" style="font-size: 0.72rem;"><?= count($opts) ?> opt</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if (count($rewards) > 5): ?>
                                <span class="gc-chip-more">+<?= count($rewards) - 5 ?> vật phẩm khác</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="gc-edit-panel js-edit-panel" hidden>
                        <form method="POST" action="<?= e(url('/admin/giftcodes/' . (int) $gc['id'] . '/update')) ?>" class="stack stack--sm js-gc-form">
                            <?= \App\Core\Csrf::field() ?>
                            <div class="grid grid--2" style="gap: 10px;">
                                <div class="form-group">
                                    <label class="form-label">Số lượt còn lại</label>
                                    <input class="form-input" type="number" name="count_left" min="0" required value="<?= (int) $gc['count_left'] ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Hết hạn lúc</label>
                                    <input class="form-input js-exp-input" type="datetime-local" name="expired" required value="<?= e($expLocal) ?>">
                                    <div class="gc-quick-exp">
                                        <button type="button" class="js-exp-preset" data-days="7">+7 ngày</button>
                                        <button type="button" class="js-exp-preset" data-days="30">+30 ngày</button>
                                        <button type="button" class="js-exp-preset" data-forever="1">Vĩnh viễn</button>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                                    <label class="form-label" style="margin: 0;">Phần thưởng</label>
                                    <button type="button" class="btn btn--ghost js-toggle-json" style="padding: 3px 10px; font-size: 0.78rem;">Xem / Sửa JSON</button>
                                </div>
                                <div class="gc-builder js-gc-builder">
                                    <div class="gc-search-wrap">
                                        <input type="search" class="form-input js-item-search" placeholder="Tìm vật phẩm theo ID hoặc tên để thêm...">
                                        <div class="gc-search-results js-search-results" hidden></div>
                                    </div>
                                    <div class="gc-reward-list js-reward-list"></div>
                                    <div class="text-muted js-empty-hint" style="font-size: 0.82rem; margin-top: 8px;">Chưa có vật phẩm nào.</div>
                                </div>
                                <textarea class="form-input js-detail-json" name="detail" rows="2" required hidden style="margin-top: 8px; font-family: monospace; font-size: 0.82rem;"><?= e((string) $gc['detail']) ?></textarea>
                            </div>
                            <label class="gc-switch">
                                <input type="checkbox" name="is_public" value="1" <?= $isPub ? 'checked' : '' ?>>
                                <span class="gc-switch__track"></span>
                                <span class="gc-switch__text">Hiển thị công khai trên <code>/giftcode</code></span>
                            </label>
                            <div style="display: flex; gap: 8px;">
                                <button class="btn btn--primary" type="submit" style="padding: 6px 14px; font-size: 0.85rem;">Lưu thay đổi</button>
                                <button class="btn btn--ghost js-cancel-edit" type="button" style="padding: 6px 14px; font-size: 0.85rem;">Thu gọn</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        $pagParams = array_filter([
            'q'          => ($keyword ?? '') !== '' ? $keyword : null,
            'visibility' => ($visibility ?? 'all') !== 'all' ? $visibility : null,
        ], static fn($v) => $v !== null);
        $pagBase = url('/admin/giftcodes' . (!empty($pagParams) ? '?' . http_build_query($pagParams) : ''));
        ?>
        <?= $paginator->render($pagBase) ?>
    <?php endif; ?>
</div>

<template id="gc-opt-template">
    <?php foreach ($optionTemplates as $tpl): ?>
        <option value="<?= (int) $tpl['id'] ?>">#<?= (int) $tpl['id'] ?> &mdash; <?= e((string) $tpl['name']) ?></option>
    <?php endforeach; ?>
</template>

<script type="application/json" id="giftcodes-page-config"><?= json_encode([
    'searchUrl'   => url('/admin/items/search'),
    'iconBase'    => url('/admin/items/icon/x2/'),
    'detailBase'  => url('/admin/items/'),
    'itemMetaMap' => $itemMetaMap ?? [],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>