            <!-- TAB 1: THÔNG TIN & CHỈ SỐ -->
            <div class="admin-card" data-boss-pane="stats" <?= $activeTab !== 'stats' ? 'hidden' : '' ?>>
                <h3 style="margin-top:0;">Thông tin cơ bản &amp; Chỉ số chiến đấu</h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
                    <div>
                        <label class="form-label" for="b-id">ID Boss (số âm)</label>
                        <input id="b-id" class="form-input" type="number" name="id" value="<?= (int) $boss['id'] ?>" <?= $isCreate ? 'required' : 'readonly' ?>>
                    </div>
                    <div>
                        <label class="form-label" for="b-code">Mã code (duy nhất)</label>
                        <input id="b-code" class="form-input" type="text" name="code" value="<?= e($boss['code']) ?>" placeholder="VD: BLACK_GOKU" required>
                    </div>
                    <div>
                        <label class="form-label" for="b-name">Tên hiển thị</label>
                        <input id="b-name" class="form-input" type="text" name="name" value="<?= e($boss['name']) ?>" placeholder="VD: Black Goku" required>
                    </div>
                    <div>
                        <label class="form-label" for="b-group">Nhóm Boss</label>
                        <select id="b-group" class="form-input" name="boss_group">
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= e($g) ?>" <?= (string) $boss['boss_group'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="b-gender">Hành tinh / Tộc</label>
                        <select id="b-gender" class="form-input" name="gender">
                            <?php foreach ($genders as $gid => $glabel): ?>
                                <option value="<?= $gid ?>" <?= (int) $boss['gender'] === $gid ? 'selected' : '' ?>><?= $gid ?> — <?= e($glabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="b-active">Trạng thái</label>
                        <select id="b-active" class="form-input" name="is_active">
                            <option value="1" <?= (int) $boss['is_active'] === 1 ? 'selected' : '' ?>>1 — Bật</option>
                            <option value="0" <?= (int) $boss['is_active'] === 0 ? 'selected' : '' ?>>0 — Tắt</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label" for="b-hp">HP tối đa</label>
                        <input id="b-hp" class="form-input" type="number" name="hp" min="1" value="<?= (int) $boss['hp'] ?>" required>
                    </div>
                    <div>
                        <label class="form-label" for="b-dame">Sát thương</label>
                        <input id="b-dame" class="form-input" type="number" name="damage" min="0" value="<?= (int) $boss['damage'] ?>" required>
                    </div>
                    <div>
                        <label class="form-label" for="b-def">Giáp (defense)</label>
                        <input id="b-def" class="form-input" type="number" name="defense" min="0" value="<?= (int) $boss['defense'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-dodge">Né đòn (%) 0–100</label>
                        <input id="b-dodge" class="form-input" type="number" name="dodge_rate" min="0" max="100" value="<?= (int) $boss['dodge_rate'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-red">Giảm ST (%) 0–100</label>
                        <input id="b-red" class="form-input" type="number" name="damage_reduction_pct" min="0" max="100" value="<?= (int) $boss['damage_reduction_pct'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-dmg-type">Kiểu nhận sát thương</label>
                        <select id="b-dmg-type" class="form-input" name="damage_taken_type">
                            <?php foreach ($damageTakenTypes as $tid => $tlabel): ?>
                                <option value="<?= $tid ?>" <?= (int) $boss['damage_taken_type'] === $tid ? 'selected' : '' ?>><?= $tid ?> — <?= e($tlabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="b-dmg-cap">% HP cap/cố định</label>
                        <input id="b-dmg-cap" class="form-input" type="number" step="0.01" min="0" max="100" name="damage_cap_pct" value="<?= e((string) $boss['damage_cap_pct']) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-rest">Hồi sinh (giây)</label>
                        <input id="b-rest" class="form-input" type="number" min="0" name="seconds_rest" value="<?= (int) $boss['seconds_rest'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-max">Số lượng tồn tại (max_alive)</label>
                        <input id="b-max" class="form-input" type="number" min="1" max="255" name="max_alive" value="<?= (int) $boss['max_alive'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-zone">Chế độ khu xuất hiện</label>
                        <select id="b-zone" class="form-input" name="zone_spawn_mode">
                            <?php foreach ($zoneSpawnModes as $zid => $zlabel): ?>
                                <option value="<?= $zid ?>" <?= (int) $boss['zone_spawn_mode'] === $zid ? 'selected' : '' ?>><?= $zid ?> — <?= e($zlabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="grid-column:span 2;">
                        <label class="form-label" for="b-appear">Kiểu xuất hiện (type_appear)</label>
                        <select id="b-appear" class="form-input" name="type_appear">
                            <?php foreach ($typeAppears as $aid => $alabel): ?>
                                <option value="<?= $aid ?>" <?= (int) $boss['type_appear'] === $aid ? 'selected' : '' ?>><?= e($alabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="margin-top:16px;text-align:right;">
                    <button class="btn btn--primary" type="submit">Lưu thay đổi</button>
                </div>
            </div>
