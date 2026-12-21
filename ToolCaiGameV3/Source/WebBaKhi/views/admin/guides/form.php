<?php
$meta = json_decode((string) ($guide['meta_json'] ?? '{}'), true);
$meta = is_array($meta) ? $meta : [];
$formAction = $isCreate ? url('/admin/guides') : url('/admin/guides/' . (int) $guide['id'] . '/update');
?>

<div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mb-md">
    <a href="<?= e(url('/admin/guides')) ?>" class="btn btn--ghost">&larr; Danh sách Cẩm nang</a>
    <?php if (!$isCreate): ?>
        <a href="<?= e(url('/guide/' . rawurlencode((string) $guide['slug']))) ?>" target="_blank" rel="noopener" class="btn btn--ghost">Xem ngoài trang &rarr;</a>
    <?php endif; ?>
</div>

<form id="guide-editor-form" method="POST" action="<?= e($formAction) ?>" class="card">
    <?= \App\Core\Csrf::field() ?>

    <div class="grid grid--2" style="gap: 12px;">
        <div class="form-group">
            <label class="form-label" for="g-title">Tiêu đề</label>
            <input id="g-title" class="form-input" type="text" name="title" maxlength="180" required value="<?= e((string) $guide['title']) ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="g-slug">Slug (tự sinh nếu bỏ trống)</label>
            <input id="g-slug" class="form-input" type="text" name="slug" maxlength="140" value="<?= e((string) $guide['slug']) ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="g-cat">Danh mục</label>
            <select id="g-cat" class="form-input" name="category_id" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $guide['category_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e((string) $c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="g-keywords">Từ khóa tìm kiếm (phân cách dấu phẩy)</label>
            <input id="g-keywords" class="form-input" type="text" name="keywords" value="<?= e((string) ($guide['keywords'] ?? '')) ?>" placeholder="bong tai, porata, ba hat mit">
        </div>
    </div>

    <div class="form-group">
        <label class="form-label" for="g-summary">Tóm tắt ngắn</label>
        <textarea id="g-summary" class="form-input" name="summary" rows="2" maxlength="300"><?= e((string) $guide['summary']) ?></textarea>
    </div>

    <div class="grid grid--3" style="gap: 10px;">
        <div class="form-group">
            <label class="form-label" for="g-npc">Meta NPC</label>
            <input id="g-npc" class="form-input" type="text" name="meta_npc" value="<?= e((string) ($meta['npc'] ?? '')) ?>" placeholder="Bà Hạt Mít">
        </div>
        <div class="form-group">
            <label class="form-label" for="g-map">Meta Map</label>
            <input id="g-map" class="form-input" type="text" name="meta_map" value="<?= e((string) ($meta['map'] ?? '')) ?>" placeholder="Đảo Kame (Map 5)">
        </div>
        <div class="form-group">
            <label class="form-label" for="g-req">Meta Yêu cầu</label>
            <input id="g-req" class="form-input" type="text" name="meta_requirement" value="<?= e((string) ($meta['requirement'] ?? '')) ?>" placeholder="Bông tai C1">
        </div>
    </div>

    <div class="grid grid--3 u-mb-md" style="gap: 10px;">
        <div class="form-group">
            <label class="form-label" for="g-sort">Thứ tự</label>
            <input id="g-sort" class="form-input" type="number" name="sort_order" value="<?= (int) $guide['sort_order'] ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="g-pin">Ghim bài</label>
            <select id="g-pin" class="form-input" name="is_pinned">
                <option value="0" <?= (int) $guide['is_pinned'] === 0 ? 'selected' : '' ?>>Không</option>
                <option value="1" <?= (int) $guide['is_pinned'] === 1 ? 'selected' : '' ?>>Ghim lên đầu</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="g-status">Trạng thái</label>
            <select id="g-status" class="form-input" name="status">
                <?php $curStatus = (string) ($guide['status'] ?? 'draft'); ?>
                <option value="published" <?= $curStatus === 'published' ? 'selected' : '' ?>>Đã xuất bản</option>
                <option value="draft" <?= $curStatus === 'draft' ? 'selected' : '' ?>>Bản nháp</option>
                <option value="archived" <?= $curStatus === 'archived' ? 'selected' : '' ?>>Lưu trữ</option>
            </select>
        </div>
    </div>

    <hr style="border:0;border-top:1px solid var(--border);margin: 18px 0;">

    <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mb-sm">
        <h3 style="margin: 0;">Nội dung bài (Visual Block Builder)</h3>
        <div class="u-flex u-flex-wrap u-gap-xs">
            <button type="button" class="btn btn--primary btn--xs js-add-block" data-type="recipe_ref">+ Công thức (recipe_ref)</button>
            <button type="button" class="btn btn--ghost btn--xs js-add-block" data-type="steps">+ Các bước</button>
            <button type="button" class="btn btn--ghost btn--xs js-add-block" data-type="callout">+ Lưu ý</button>
            <button type="button" class="btn btn--ghost btn--xs js-add-block" data-type="materials">+ Nguyên liệu</button>
            <button type="button" class="btn btn--ghost btn--xs js-add-block" data-type="costs">+ Chi phí</button>
            <button type="button" class="btn btn--ghost btn--xs js-add-block" data-type="table">+ Bảng</button>
            <button type="button" class="btn btn--ghost btn--xs js-add-block" data-type="boss_ref">+ Boss</button>
            <button type="button" class="btn btn--ghost btn--xs js-add-block" data-type="map_drop_ref">+ Drop Map</button>
            <button type="button" class="btn btn--ghost btn--xs js-add-block" data-type="shop_ref">+ Shop</button>
            <button type="button" class="btn btn--ghost btn--xs js-add-block" data-type="richtext">+ Văn bản</button>
        </div>
    </div>

    <div id="guide-blocks-wrap" class="u-flex" style="flex-direction: column; gap: 10px;"></div>
    <textarea id="guide-sections-json" name="sections_json" hidden><?= e((string) ($guide['sections_json'] ?? '[]')) ?></textarea>

    <div class="u-mt-md u-text-right">
        <button type="submit" class="btn btn--primary">Lưu bài hướng dẫn</button>
    </div>
</form>

<script type="application/json" id="guide-builder-config"><?= json_encode([
    'recipes'  => array_map(static fn (array $r): array => ['code' => (string) $r['code'], 'name' => (string) $r['name']], $recipes),
    'sections' => json_decode((string) ($guide['sections_json'] ?? '[]'), true) ?: [],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
