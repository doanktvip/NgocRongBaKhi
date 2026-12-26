            <!-- TAB 2: PART / MAP / SKILL / THOẠI -->
            <div class="admin-card" data-boss-pane="visual" <?= $activeTab !== 'visual' ? 'hidden' : '' ?>>
                <h3 style="margin-top:0;">Part ngoại hình (`outfit_json` — 6 số)</h3>
                <p style="margin-top:-6px;font-size:.88em;opacity:.75;">Sửa 3 ô <strong>Head / Body / Leg</strong> là khung hình bên phải tự cập nhật ngay.</p>
                <div style="display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:18px;">
                    <div>
                        <label class="form-label" for="p-head">Head</label>
                        <input id="p-head" class="form-input" type="number" name="outfit_head" value="<?= (int) ($outfit[0] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-body">Body</label>
                        <input id="p-body" class="form-input" type="number" name="outfit_body" value="<?= (int) ($outfit[1] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-leg">Leg</label>
                        <input id="p-leg" class="form-input" type="number" name="outfit_leg" value="<?= (int) ($outfit[2] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-flag">Flag</label>
                        <input id="p-flag" class="form-input" type="number" name="outfit_flag" value="<?= (int) ($outfit[3] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-aura">Aura</label>
                        <input id="p-aura" class="form-input" type="number" name="outfit_aura" value="<?= (int) ($outfit[4] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-eff">Eff</label>
                        <input id="p-eff" class="form-input" type="number" name="outfit_eff" value="<?= (int) ($outfit[5] ?? -1) ?>">
                    </div>
                </div>

                <h3>Bản đồ xuất hiện (`map_join_json`)</h3>
                <div style="display:flex;gap:8px;align-items:end;margin-bottom:8px;flex-wrap:wrap;">
                    <div style="flex:1;min-width:220px;">
                        <label class="form-label" for="b-map-csv">Danh sách Map ID (ngăn cách dấu phẩy)</label>
                        <input id="b-map-csv" class="form-input" type="text" name="map_join_csv" value="<?= e(implode(', ', $maps)) ?>" placeholder="VD: 68, 69, 70">
                    </div>
                    <?php if (!empty($mapTemplates)): ?>
                    <div style="min-width:220px;">
                        <label class="form-label" for="b-map-picker">Thêm nhanh Map</label>
                        <select id="b-map-picker" class="form-input">
                            <option value="">-- Chọn map để thêm --</option>
                            <?php foreach ($mapTemplates as $mt): ?>
                                <option value="<?= (int) $mt['id'] ?>">#<?= (int) $mt['id'] ?> — <?= e($mt['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>

                <h3 style="margin-top:20px;">Kỹ năng (`skill_temp_json`)</h3>
                <div id="skill-rows-wrap" style="display:flex;flex-direction:column;gap:8px;margin-bottom:8px;">
                    <?php if (empty($skills)): $skills = [[0, 7]]; endif; ?>
                    <?php foreach ($skills as $sk): ?>
                        <div class="skill-row" style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:8px;">
                            <select class="form-input" name="skill_id[]" required>
                                <?php $skId = (int) ($sk[0] ?? 0); ?>
                                <?php foreach ($skillTemplates ?? [] as $st): ?>
                                    <option value="<?= (int) $st['id'] ?>" <?= $skId === (int) $st['id'] ? 'selected' : '' ?>>
                                        #<?= (int) $st['id'] ?> — <?= e($st['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input class="form-input" type="number" name="skill_level[]" value="<?= (int) ($sk[1] ?? 1) ?>" placeholder="Level">
                            <input class="form-input" type="number" name="skill_cd[]" value="<?= isset($sk[2]) ? (int) $sk[2] : '' ?>" placeholder="Cooldown ms (bỏ trống = mặc định)">
                            <button type="button" class="btn btn--danger js-remove-row">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn--ghost" id="btn-add-skill">+ Thêm kỹ năng</button>

                <h3 style="margin-top:20px;">Lời thoại (mỗi dòng 1 câu)</h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label class="form-label" for="t-start">Lúc xuất hiện</label>
                        <textarea id="t-start" class="form-input" rows="4" name="text_start_lines"><?= e(implode("\n", $textS)) ?></textarea>
                    </div>
                    <div>
                        <label class="form-label" for="t-mid">Trong lúc đánh</label>
                        <textarea id="t-mid" class="form-input" rows="4" name="text_mid_lines"><?= e(implode("\n", $textM)) ?></textarea>
                    </div>
                    <div>
                        <label class="form-label" for="t-end">Lúc bị hạ</label>
                        <textarea id="t-end" class="form-input" rows="4" name="text_end_lines"><?= e(implode("\n", $textE)) ?></textarea>
                    </div>
                </div>

                <h3 style="margin-top:20px;">Xuất hiện cùng (`appear_together_json`)</h3>
                <select class="form-input" name="appear_together[]" multiple size="6">
                    <?php foreach ($allBosses as $ob): if ((int) $ob['id'] === (int) $boss['id']) continue; ?>
                        <option value="<?= (int) $ob['id'] ?>" <?= in_array((int) $ob['id'], $together, true) ? 'selected' : '' ?>>
                            #<?= (int) $ob['id'] ?> — <?= e($ob['name']) ?> (<?= e($ob['code']) ?> · <?= e($ob['boss_group']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div style="font-size:.82em;opacity:.7;margin-top:4px;">Giữ Ctrl/Cmd để chọn hoặc bỏ chọn nhiều boss đi kèm.</div>

                <div style="margin-top:16px;text-align:right;">
                    <button class="btn btn--primary" type="submit">Lưu thay đổi</button>
                </div>
            </div>
