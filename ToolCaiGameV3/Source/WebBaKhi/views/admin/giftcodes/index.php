<?php
$optionTemplates = $optionTemplates ?? [];
$itemMetaMap     = $itemMetaMap ?? [];
$defaultExpired  = date('Y-m-d\TH:i', strtotime('+30 days'));
?>
<style>
.gc-builder {
    background: rgba(15, 23, 42, 0.45);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 12px;
}
.gc-search-wrap {
    position: relative;
}
.gc-search-results {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 40;
    background: #131b2e;
    border: 1px solid var(--border);
    border-radius: 8px;
    max-height: 260px;
    overflow-y: auto;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45);
}
.gc-search-item {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 8px 10px;
    background: transparent;
    border: 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    color: inherit;
    text-align: left;
    cursor: pointer;
}
.gc-search-item:last-child {
    border-bottom: 0;
}
.gc-search-item:hover {
    background: rgba(249, 115, 22, 0.14);
}
.gc-icon-box {
    width: 38px;
    height: 38px;
    border-radius: 8px;
    background: rgba(0, 0, 0, 0.35);
    border: 1px solid rgba(255, 255, 255, 0.08);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
}
.gc-icon-box img {
    max-width: 32px;
    max-height: 32px;
    image-rendering: pixelated;
}
.gc-reward-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 10px;
}
.gc-reward-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 10px 12px;
}
.gc-reward-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    justify-content: space-between;
}
.gc-reward-info {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    flex: 1;
}
.gc-reward-opts {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed rgba(255, 255, 255, 0.1);
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.gc-opt-row {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
}
.gc-preview-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.gc-preview-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 5px 10px;
    font-size: 0.82rem;
}
.gc-preview-chip img {
    width: 24px;
    height: 24px;
    object-fit: contain;
    image-rendering: pixelated;
}
.gc-quick-exp {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 6px;
}
.gc-quick-exp button {
    padding: 3px 9px;
    font-size: 0.74rem;
    border-radius: 6px;
    border: 1px solid var(--border);
    background: rgba(255, 255, 255, 0.04);
    color: #cbd5e1;
    cursor: pointer;
}
.gc-quick-exp button:hover {
    border-color: rgba(249, 115, 22, 0.55);
    color: #fff;
}
.gc-edit-panel {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px dashed rgba(255, 255, 255, 0.12);
}
.gc-switch {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 7px 12px;
    border-radius: 9px;
    border: 1px solid var(--border);
    background: rgba(255, 255, 255, 0.03);
    cursor: pointer;
    user-select: none;
    transition: border-color 0.2s, background 0.2s;
    width: fit-content;
}
.gc-switch:hover {
    border-color: rgba(249, 115, 22, 0.45);
    background: rgba(249, 115, 22, 0.06);
}
.gc-switch input {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}
.gc-switch__track {
    position: relative;
    width: 38px;
    height: 22px;
    border-radius: 999px;
    background: rgba(148, 163, 184, 0.28);
    border: 1px solid rgba(255, 255, 255, 0.12);
    transition: background 0.2s, border-color 0.2s;
    flex-shrink: 0;
}
.gc-switch__track::after {
    content: "";
    position: absolute;
    top: 2px;
    left: 2px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
    transition: transform 0.2s;
}
.gc-switch input:checked + .gc-switch__track {
    background: #f97316;
    border-color: #fb923c;
}
.gc-switch input:checked + .gc-switch__track::after {
    transform: translateX(16px);
}
.gc-switch__text {
    font-size: 0.85rem;
    color: #e2e8f0;
}
.gc-pub-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 11px;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 600;
    border: 1px solid var(--border);
    background: rgba(148, 163, 184, 0.1);
    color: #cbd5e1;
    cursor: pointer;
    transition: all 0.2s;
}
.gc-pub-btn::before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #64748b;
}
.gc-pub-btn.is-on {
    background: rgba(34, 197, 94, 0.14);
    border-color: rgba(34, 197, 94, 0.45);
    color: #86efac;
}
.gc-pub-btn.is-on::before {
    background: #22c55e;
    box-shadow: 0 0 8px rgba(34, 197, 94, 0.75);
}
.gc-pub-btn:hover {
    filter: brightness(1.12);
}
</style>

<div class="card" style="margin-bottom: 18px;">
    <h2 class="card__title">Tạo Giftcode mới</h2>
    <form method="POST" action="<?= e(url('/admin/giftcodes')) ?>" class="stack stack--sm js-gc-form">
        <?= \App\Core\Csrf::field() ?>
        <div class="grid grid--3" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="gc-code">Mã Giftcode</label>
                <input id="gc-code" class="form-input" type="text" name="code" required minlength="3" maxlength="50" placeholder="VD: BAKHI2026">
            </div>
            <div class="form-group">
                <label class="form-label" for="gc-count">Số lượt sử dụng</label>
                <input id="gc-count" class="form-input" type="number" name="count_left" min="0" required value="100">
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

        <label class="gc-switch">
            <input type="checkbox" name="is_public" value="1">
            <span class="gc-switch__track"></span>
            <span class="gc-switch__text">Hiển thị công khai trên <code>/giftcode</code></span>
        </label>
        <div>
            <button class="btn btn--primary" type="submit">Tạo Giftcode</button>
        </div>
    </form>
</div>

<div class="card">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px;">
        <h2 class="card__title" style="margin: 0;">Danh sách Giftcode</h2>
        <form method="GET" action="<?= e(url('/admin/giftcodes')) ?>" style="display: flex; gap: 8px;">
            <input class="form-input" type="search" name="q" value="<?= e($keyword ?? '') ?>" placeholder="Tìm theo mã code...">
            <button class="btn btn--ghost" type="submit">Tìm</button>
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
                <div class="js-gc-item" style="border: 1px solid var(--border); border-radius: 10px; padding: 14px;">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <strong>#<?= (int) $gc['id'] ?> &mdash; <code><?= e((string) $gc['code']) ?></code></strong>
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
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <form method="POST" action="<?= e(url('/admin/giftcodes/' . (int) $gc['id'] . '/toggle-public')) ?>">
                                <?= \App\Core\Csrf::field() ?>
                                <button class="gc-pub-btn <?= $isPub ? 'is-on' : '' ?>" type="submit" title="Bấm để đổi trạng thái hiển thị trên /giftcode">
                                    <?= $isPub ? 'Đang công khai' : 'Đang ẩn' ?>
                                </button>
                            </form>
                            <button type="button" class="btn btn--ghost js-toggle-edit" style="padding: 4px 10px; font-size: 0.8rem;">Sửa</button>
                            <form method="POST" action="<?= e(url('/admin/giftcodes/' . (int) $gc['id'] . '/delete')) ?>" data-confirm="Xóa Giftcode <?= e((string) $gc['code']) ?>?">
                                <?= \App\Core\Csrf::field() ?>
                                <button class="btn btn--danger" type="submit" style="padding: 4px 10px; font-size: 0.8rem;">Xóa</button>
                            </form>
                        </div>
                    </div>

                    <?php if (!empty($rewards)): ?>
                        <div class="gc-preview-chips">
                            <?php foreach ($rewards as $rw): ?>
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
        <?= $paginator->render(url('/admin/giftcodes' . ($keyword !== '' ? '?q=' . urlencode($keyword) : ''))) ?>
    <?php endif; ?>
</div>

<template id="gc-opt-template">
    <?php foreach ($optionTemplates as $tpl): ?>
        <option value="<?= (int) $tpl['id'] ?>">#<?= (int) $tpl['id'] ?> &mdash; <?= e((string) $tpl['name']) ?></option>
    <?php endforeach; ?>
</template>

<script>
(function () {
    const searchUrl   = <?= json_encode(url('/admin/items/search'), JSON_UNESCAPED_SLASHES) ?>;
    const iconBase    = <?= json_encode(url('/admin/items/icon/x2/'), JSON_UNESCAPED_SLASHES) ?>;
    const detailBase  = <?= json_encode(url('/admin/items/'), JSON_UNESCAPED_SLASHES) ?>;
    const itemMetaMap = <?= json_encode($itemMetaMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const optHtml     = (document.getElementById('gc-opt-template') || {}).innerHTML || '';

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function iconUrl(iconId) {
        return iconBase + encodeURIComponent(String(iconId || 0));
    }

    function formatLocalDatetime(d) {
        const pad = function (n) { return String(n).padStart(2, '0'); };
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate())
            + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    document.querySelectorAll('.js-gc-item').forEach(function (card) {
        const toggleBtn = card.querySelector('.js-toggle-edit');
        const cancelBtn = card.querySelector('.js-cancel-edit');
        const panel     = card.querySelector('.js-edit-panel');
        if (!toggleBtn || !panel) return;
        const setOpen = function (open) {
            panel.hidden = !open;
            toggleBtn.textContent = open ? 'Đóng' : 'Sửa';
        };
        toggleBtn.addEventListener('click', function () {
            setOpen(panel.hidden);
        });
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                setOpen(false);
            });
        }
    });

    function initGiftcodeForm(form) {
        const jsonEl     = form.querySelector('.js-detail-json');
        const toggleBtn  = form.querySelector('.js-toggle-json');
        const searchEl   = form.querySelector('.js-item-search');
        const resultsEl  = form.querySelector('.js-search-results');
        const listEl     = form.querySelector('.js-reward-list');
        const emptyHint  = form.querySelector('.js-empty-hint');
        const expInput   = form.querySelector('.js-exp-input');

        form.querySelectorAll('.js-exp-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!expInput) return;
                if (btn.getAttribute('data-forever') === '1') {
                    expInput.value = '9999-09-09T23:59';
                    return;
                }
                const days = Number(btn.getAttribute('data-days') || 30);
                const d = new Date();
                d.setDate(d.getDate() + days);
                expInput.value = formatLocalDatetime(d);
            });
        });

        let items = [];
        function parseFromJson() {
            try {
                const parsed = JSON.parse(jsonEl.value || '[]');
                if (Array.isArray(parsed)) {
                    items = parsed.map(function (it) {
                        const id = Number(it.id || 0);
                        const meta = itemMetaMap[id] || null;
                        return {
                            id: id,
                            name: meta ? meta.name : ('Item #' + id),
                            icon_id: meta ? Number(meta.icon_id || 0) : 0,
                            quantity: Math.max(1, Number(it.quantity || 1)),
                            options: Array.isArray(it.options) ? it.options.map(function (o) {
                                return [Number(o[0] || 0), Number(o[1] || 0)];
                            }) : []
                        };
                    });
                }
            } catch (e) {
                items = [];
            }
        }
        parseFromJson();

        function syncJson() {
            const payload = items.map(function (it) {
                return {
                    id: Number(it.id),
                    quantity: Math.max(1, Number(it.quantity || 1)),
                    options: (it.options || []).map(function (o) {
                        return [Number(o[0] || 0), Number(o[1] || 0)];
                    })
                };
            });
            jsonEl.value = JSON.stringify(payload);
        }

        function buildOptSelect(selectedId) {
            const sel = document.createElement('select');
            sel.className = 'form-input js-opt-id';
            sel.style.cssText = 'flex: 1; min-width: 180px; padding: 4px 8px; font-size: 0.8rem;';
            sel.innerHTML = optHtml;
            sel.value = String(selectedId);
            return sel.outerHTML;
        }

        function render() {
            emptyHint.hidden = items.length > 0;
            listEl.innerHTML = items.map(function (it, idx) {
                const imgHtml = it.icon_id > 0
                    ? '<img src="' + esc(iconUrl(it.icon_id)) + '" alt="#' + esc(it.id) + '">'
                    : '<span class="text-muted" style="font-size:0.7rem;">#' + esc(it.id) + '</span>';

                const optsRows = (it.options || []).map(function (opt, oIdx) {
                    return '<div class="gc-opt-row" data-opt-idx="' + oIdx + '">'
                        + buildOptSelect(opt[0])
                        + '<input type="number" class="form-input js-opt-param" value="' + esc(opt[1]) + '" placeholder="Chỉ số" style="width: 90px; padding: 4px 8px; font-size: 0.8rem;">'
                        + '<button type="button" class="btn btn--danger js-del-opt" style="padding: 4px 8px; font-size: 0.76rem;">Xóa</button>'
                        + '</div>';
                }).join('');

                return '<div class="gc-reward-card" data-idx="' + idx + '">'
                    + '<div class="gc-reward-head">'
                    +   '<div class="gc-reward-info">'
                    +     '<div class="gc-icon-box">' + imgHtml + '</div>'
                    +     '<div>'
                    +       '<div><strong>' + esc(it.name) + '</strong> <span class="text-muted tabular">(#' + esc(it.id) + ')</span></div>'
                    +       '<div class="text-muted" style="font-size: 0.76rem;">Icon #' + esc(it.icon_id) + '</div>'
                    +     '</div>'
                    +   '</div>'
                    +   '<div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">'
                    +     '<label class="text-muted" style="font-size: 0.78rem;">SL:</label>'
                    +     '<input type="number" min="1" class="form-input js-qty" value="' + esc(it.quantity) + '" style="width: 78px; padding: 4px 8px; font-size: 0.82rem;">'
                    +     '<button type="button" class="btn btn--ghost js-load-def-opt" style="padding: 4px 8px; font-size: 0.76rem;" title="Nạp option mặc định từ item_template_option">Option mặc định</button>'
                    +     '<button type="button" class="btn btn--ghost js-add-opt" style="padding: 4px 8px; font-size: 0.76rem;">+ Option</button>'
                    +     '<button type="button" class="btn btn--danger js-del-item" style="padding: 4px 8px; font-size: 0.76rem;">Xóa</button>'
                    +   '</div>'
                    + '</div>'
                    + (optsRows ? '<div class="gc-reward-opts">' + optsRows + '</div>' : '')
                    + '</div>';
            }).join('');

            listEl.querySelectorAll('.gc-reward-card').forEach(function (card) {
                const idx = Number(card.getAttribute('data-idx'));
                card.querySelectorAll('.gc-opt-row').forEach(function (row) {
                    const oIdx = Number(row.getAttribute('data-opt-idx'));
                    const sel  = row.querySelector('.js-opt-id');
                    if (sel && items[idx] && items[idx].options[oIdx]) {
                        sel.value = String(items[idx].options[oIdx][0]);
                    }
                });
            });

            syncJson();
        }

        listEl.addEventListener('input', function (e) {
            const card = e.target.closest('.gc-reward-card');
            if (!card) return;
            const idx = Number(card.getAttribute('data-idx'));
            if (e.target.classList.contains('js-qty')) {
                items[idx].quantity = Math.max(1, Number(e.target.value || 1));
                syncJson();
            } else if (e.target.classList.contains('js-opt-param')) {
                const row = e.target.closest('.gc-opt-row');
                const oIdx = Number(row.getAttribute('data-opt-idx'));
                items[idx].options[oIdx][1] = Number(e.target.value || 0);
                syncJson();
            }
        });

        listEl.addEventListener('change', function (e) {
            if (!e.target.classList.contains('js-opt-id')) return;
            const card = e.target.closest('.gc-reward-card');
            const row  = e.target.closest('.gc-opt-row');
            if (!card || !row) return;
            const idx  = Number(card.getAttribute('data-idx'));
            const oIdx = Number(row.getAttribute('data-opt-idx'));
            items[idx].options[oIdx][0] = Number(e.target.value || 0);
            syncJson();
        });

        listEl.addEventListener('click', async function (e) {
            const card = e.target.closest('.gc-reward-card');
            if (!card) return;
            const idx = Number(card.getAttribute('data-idx'));

            if (e.target.classList.contains('js-del-item')) {
                items.splice(idx, 1);
                render();
            } else if (e.target.classList.contains('js-add-opt')) {
                const firstOpt = Number((optHtml.match(/value="(\d+)"/) || [0, 30])[1]);
                items[idx].options.push([firstOpt, 0]);
                render();
            } else if (e.target.classList.contains('js-del-opt')) {
                const row  = e.target.closest('.gc-opt-row');
                const oIdx = Number(row.getAttribute('data-opt-idx'));
                items[idx].options.splice(oIdx, 1);
                render();
            } else if (e.target.classList.contains('js-load-def-opt')) {
                try {
                    const res  = await fetch(detailBase + items[idx].id + '/detail-json', { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (Array.isArray(data.options) && data.options.length > 0) {
                        items[idx].options = data.options.map(function (o) {
                            return [Number(o.option_id || 0), Number(o.param || 0)];
                        });
                        render();
                    } else {
                        alert('Vật phẩm #' + items[idx].id + ' chưa có option mặc định.');
                    }
                } catch (err) {
                    alert('Không tải được option mặc định.');
                }
            }
        });

        let timer = null;
        searchEl.addEventListener('input', function () {
            clearTimeout(timer);
            const q = searchEl.value.trim();
            if (!q) {
                resultsEl.hidden = true;
                resultsEl.innerHTML = '';
                return;
            }
            timer = setTimeout(async function () {
                try {
                    const res  = await fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    const rows = Array.isArray(data.items) ? data.items : [];
                    if (!rows.length) {
                        resultsEl.innerHTML = '<div class="text-muted" style="padding: 10px; font-size: 0.82rem;">Không tìm thấy vật phẩm phù hợp.</div>';
                        resultsEl.hidden = false;
                        return;
                    }
                    resultsEl.innerHTML = rows.map(function (r) {
                        itemMetaMap[Number(r.id)] = r;
                        return '<button type="button" class="gc-search-item" data-id="' + esc(r.id) + '" data-name="' + esc(r.name) + '" data-icon="' + esc(r.icon_id) + '">'
                            + '<div class="gc-icon-box"><img src="' + esc(iconUrl(r.icon_id)) + '" alt="#' + esc(r.id) + '"></div>'
                            + '<div><div><strong>' + esc(r.name) + '</strong> <span class="text-muted tabular">(#' + esc(r.id) + ')</span></div>'
                            + '<div class="text-muted" style="font-size: 0.75rem;">Icon #' + esc(r.icon_id) + '</div></div>'
                            + '</button>';
                    }).join('');
                    resultsEl.hidden = false;
                } catch (err) {
                    resultsEl.hidden = true;
                }
            }, 220);
        });

        resultsEl.addEventListener('click', function (e) {
            const btn = e.target.closest('.gc-search-item');
            if (!btn) return;
            items.push({
                id: Number(btn.getAttribute('data-id')),
                name: btn.getAttribute('data-name') || '',
                icon_id: Number(btn.getAttribute('data-icon') || 0),
                quantity: 1,
                options: []
            });
            searchEl.value = '';
            resultsEl.hidden = true;
            render();
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.gc-search-wrap')) {
                resultsEl.hidden = true;
            }
        });

        toggleBtn.addEventListener('click', function () {
            if (!jsonEl.hidden) {
                parseFromJson();
                render();
            }
            jsonEl.hidden = !jsonEl.hidden;
            toggleBtn.textContent = jsonEl.hidden ? 'Xem / Sửa JSON' : 'Ẩn JSON';
        });

        form.addEventListener('submit', function (e) {
            if (jsonEl.hidden) {
                syncJson();
            }
            if (!items.length && jsonEl.hidden) {
                e.preventDefault();
                alert('Vui lòng thêm ít nhất 1 vật phẩm phần thưởng.');
            }
        });

        render();
    }

    document.querySelectorAll('.js-gc-form').forEach(initGiftcodeForm);
})();
</script>