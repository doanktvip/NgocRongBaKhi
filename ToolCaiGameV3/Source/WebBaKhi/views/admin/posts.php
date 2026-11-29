<div class="grid-2">
    <!-- Form Tạo Bài Viết Mới -->
    <div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">✍️ Đăng Bài Viết & Thông Báo Mới</h3>
            </div>

            <form action="<?= url('/admin/posts') ?>" method="POST">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label">Tiêu Đề Bài Viết</label>
                    <input type="text" name="title" id="post-title-input" class="form-control" placeholder="Nhập tiêu đề..." required oninput="updateLivePreview()">
                </div>

                <div class="grid-2" style="gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Chuyên Mục</label>
                        <select name="category" id="post-cat-input" class="form-control" onchange="updateLivePreview()">
                            <option value="notice">Thông Báo</option>
                            <option value="event">Sự Kiện</option>
                            <option value="guide">Hướng Dẫn</option>
                            <option value="chat">Thảo Luận</option>
                        </select>
                    </div>

                    <div class="form-group" style="display: flex; align-items: center; margin-top: 24px;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #FFFFFF;">
                            <input type="checkbox" name="is_pinned" value="1" style="width: 18px; height: 18px; accent-color: #EA580C;">
                            <span>Ghim Lên Đầu Trang</span>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Nội Dung Bài Viết</label>
                    <textarea name="content" id="post-content-input" class="form-control" rows="8" placeholder="Nhập nội dung bài viết..." required oninput="updateLivePreview()"></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Xuất Bản Bài Viết</button>
            </form>
        </div>
    </div>

    <!-- Live Preview Cột Phải -->
    <div>
        <div class="card" style="border-color: #EA580C;">
            <div class="card-header">
                <h3 class="card-title" style="color: #EA580C;">👁️ Xem Trước Trực Tiếp (Live Preview)</h3>
            </div>
            <div>
                <span id="preview-badge" class="badge badge-notice">THÔNG BÁO</span>
                <h2 id="preview-title" style="font-size: 20px; margin-top: 8px; color: #FFFFFF;">Tiêu đề bài viết xem trước...</h2>
                <div style="font-size: 12px; color: #9CA3AF; margin-top: 4px; margin-bottom: 14px;">
                    <span>📅 <?= date('d/m/Y') ?></span> | <span>👤 <?= e(auth()['username'] ?? 'Admin') ?></span>
                </div>
                <div id="preview-body" style="font-size: 14px; line-height: 1.6; color: #D1D5DB; white-space: pre-line; min-height: 120px;">
                    Nội dung bài viết sẽ hiển thị theo thời gian thực tại đây...
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Danh Sách Bài Viết Đã Đăng -->
<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3 class="card-title">📋 Danh Sách Bài Viết Đã Đăng (<?= count($posts) ?>)</h3>
    </div>

    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tiêu Đề</th>
                    <th>Chuyên Mục</th>
                    <th>Ghim</th>
                    <th>Lượt Xem</th>
                    <th>Ngày Đăng</th>
                    <th>Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($posts)): ?>
                    <?php foreach ($posts as $p): ?>
                        <tr>
                            <td>#<?= $p['id'] ?></td>
                            <td>
                                <a href="<?= url('/forum/' . $p['id']) ?>" target="_blank" style="color: #FFFFFF; font-weight: 600;">
                                    <?= e($p['title']) ?>
                                </a>
                            </td>
                            <td><span class="badge badge-guide"><?= strtoupper($p['category']) ?></span></td>
                            <td>
                                <?php if (!empty($p['is_pinned'])): ?>
                                    <span class="badge badge-notice">ĐÃ GHIM</span>
                                <?php else: ?>
                                    <span style="color: #6B7280; font-size: 12px;">Không</span>
                                <?php endif; ?>
                            </td>
                            <td style="color: #9CA3AF;">👁️ <?= number_format($p['views']) ?></td>
                            <td style="color: #6B7280; font-size: 12px;"><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                            <td>
                                <div style="display: flex; gap: 6px;">
                                    <form action="<?= url('/admin/posts/pin/' . $p['id']) ?>" method="POST" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-dark btn-sm" style="padding: 4px 8px; font-size: 11px;">
                                            <?= !empty($p['is_pinned']) ? 'Bỏ Ghim' : 'Ghim' ?>
                                        </button>
                                    </form>
                                    <form action="<?= url('/admin/posts/delete/' . $p['id']) ?>" method="POST" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm" style="background: #DC2626; color: #FFF; padding: 4px 8px; font-size: 11px;" onclick="return confirm('Xác nhận xóa bài viết này?')">
                                            Xóa
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align: center; color: #6B7280;">Chưa có bài viết nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function updateLivePreview() {
    const title = document.getElementById('post-title-input').value || 'Tiêu đề bài viết xem trước...';
    const content = document.getElementById('post-content-input').value || 'Nội dung bài viết sẽ hiển thị theo thời gian thực tại đây...';
    const cat = document.getElementById('post-cat-input').value.toUpperCase();

    document.getElementById('preview-title').innerText = title;
    document.getElementById('preview-body').innerText = content;
    document.getElementById('preview-badge').innerText = cat;
}
</script>
