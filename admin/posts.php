<?php
require_once __DIR__ . '/auth.php';

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];
$msg = '';

// ── Delete ─────────────────────────────────────────────────────────
if ($action === 'delete' && $id > 0) {
    $pdo->prepare("DELETE FROM posts WHERE id=?")->execute([$id]);
    header('Location: posts.php?success=deleted'); exit;
}

// ── Save ───────────────────────────────────────────────────────────
if (in_array($action, ['create','edit']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $slug    = trim($_POST['slug'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $status  = in_array($_POST['status'] ?? '', ['draft','published']) ? $_POST['status'] : 'published';
    
    if ($title === '' || $content === '') $errors[] = 'Vui lòng nhập tiêu đề và nội dung bài viết.';
    if ($slug === '') {
        // Simple slug generation
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title));
    }

    $imgName = null;
    $deleteImage = isset($_POST['delete_image']) && $_POST['delete_image'] === '1';

    if (!empty($_FILES['image']['name'])) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Lỗi upload ảnh đại diện.';
        } else {
            $dir = __DIR__ . '/../assets/images/posts/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $errors[] = 'Định dạng ảnh không hợp lệ.';
            } else {
                $imgName = 'post_' . uniqid() . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $dir . $imgName)) $errors[] = 'Lỗi khi lưu ảnh.';
            }
        }
    }

    if (!$errors) {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO posts (title, slug, content, image, status) VALUES (?,?,?,?,?)")
                ->execute([$title, $slug, $content, $imgName, $status]);
        } else {
            if ($imgName === null && !$deleteImage) {
                $old = $pdo->prepare("SELECT image FROM posts WHERE id=?"); $old->execute([$id]);
                $imgName = $old->fetchColumn();
            }
            $pdo->prepare("UPDATE posts SET title=?, slug=?, content=?, image=?, status=? WHERE id=?")
                ->execute([$title, $slug, $content, $imgName, $status, $id]);
        }
        header('Location: posts.php?success=saved'); exit;
    }
}

include __DIR__ . '/header.php';

// ── FORM VIEW ──────────────────────────────────────────────────────
if (in_array($action, ['create','edit'])) {
    $p = ['title'=>'','slug'=>'','content'=>'','image'=>'','status'=>'published'];
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM posts WHERE id=?"); $stmt->execute([$id]);
        $p = $stmt->fetch() ?: $p;
    }
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0"><?= $action==='create' ? 'Thêm bài viết mới' : 'Sửa bài viết' ?></h4>
    </div>
    <a href="posts.php" class="btn-admin btn-admin-outline"><i class="bi bi-arrow-left"></i> Quay lại</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger mb-3"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
<div class="row g-4">
    <!-- Left: main content -->
    <div class="col-lg-8">
        <div class="admin-panel mb-4">
            <div class="admin-panel-body">
                <div class="mb-3">
                    <label class="form-label">Tiêu đề bài viết <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($p['title']) ?>" required id="pTitle">
                </div>
                <div class="mb-3">
                    <label class="form-label">Đường dẫn (Slug)</label>
                    <input type="text" name="slug" class="form-control" id="pSlug" value="<?= htmlspecialchars($p['slug']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Nội dung bài viết <span class="text-danger">*</span></label>
                    <!-- Hidden textarea — receives HTML from Quill before submit -->
                    <textarea name="content" id="postContent" style="display:none"><?= htmlspecialchars($p['content']) ?></textarea>
                    <!-- Quill editor container -->
                    <div id="quillEditor" style="min-height:420px;border-radius:0 0 10px 10px;font-size:1rem;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Meta -->
    <div class="col-lg-4">
        <div class="admin-panel mb-4">
            <div class="admin-panel-header"><div class="admin-panel-title"><i class="bi bi-gear"></i> Cấu hình</div></div>
            <div class="admin-panel-body">
                <div class="mb-3">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-select">
                        <option value="published" <?= $p['status']==='published'?'selected':'' ?>>Đã xuất bản</option>
                        <option value="draft" <?= $p['status']==='draft'?'selected':'' ?>>Bản nháp</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="admin-panel mb-4">
            <div class="admin-panel-header"><div class="admin-panel-title"><i class="bi bi-image"></i> Ảnh đại diện</div></div>
            <div class="admin-panel-body">
                <?php if (!empty($p['image'])): ?>
                    <div style="position:relative;display:inline-block;width:100%;">
                        <img src="<?= BASE_URL ?>assets/images/posts/<?= htmlspecialchars($p['image']) ?>" class="img-fluid mb-2" style="border-radius:10px;width:100%;object-fit:cover">
                        <label style="position:absolute;bottom:10px;left:0;right:0;background:rgba(0,0,0,0.6);text-align:center;color:#fff;font-size:.8rem;padding:4px;cursor:pointer">
                            <input type="checkbox" name="delete_image" value="1"> Xóa ảnh này
                        </label>
                    </div>
                <?php endif; ?>
                <div class="mt-2">
                    <input type="file" name="image" class="form-control" accept="image/*" id="imgInput" onchange="previewImg(this)">
                    <img id="imgPreview" src="" alt="" style="display:none;width:100%;border-radius:10px;margin-top:.5rem;max-height:150px;object-fit:cover">
                </div>
            </div>
        </div>

        <button type="submit" class="btn-admin btn-admin-green w-100" style="justify-content:center;padding:.7rem">
            <i class="bi bi-check-lg"></i> Lưu bài viết
        </button>
    </div>
</div>
</form>

<!-- Quill CSS -->
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
<style>
    /* Quill toolbar & editor dark-mode friendly */
    .ql-toolbar.ql-snow { border-radius: 10px 10px 0 0; border-color: var(--border,#dee2e6); background: var(--bg-card,#fff); }
    .ql-container.ql-snow { border-radius: 0 0 10px 10px; border-color: var(--border,#dee2e6); background: var(--bg-card,#fff); }
    .ql-editor { min-height: 400px; font-size: 1rem; font-family: 'Outfit', sans-serif; color: var(--text-body,#374151); }
    .ql-snow .ql-stroke { stroke: var(--text-body,#374151); }
    .ql-snow .ql-fill  { fill:   var(--text-body,#374151); }
    .ql-snow .ql-picker { color: var(--text-body,#374151); }
    .ql-snow .ql-picker-options { background: var(--bg-card,#fff); border-color: var(--border,#dee2e6); }
    /* Image selected highlight */
    .ql-editor img { cursor: pointer; max-width: 100%; }
    .ql-editor img.ql-img-active { outline: 2.5px solid #22c55e; outline-offset: 2px; }
    /* Image resizer overlay */
    #ql-img-overlay {
        position: fixed; z-index: 9998; pointer-events: none;
        border: 2.5px solid #22c55e; box-sizing: border-box;
    }
    #ql-img-overlay .ql-resize-handle {
        position: absolute; bottom: -7px; right: -7px;
        width: 14px; height: 14px;
        background: #22c55e; border: 2px solid #fff;
        border-radius: 3px; cursor: se-resize;
        pointer-events: all;
        box-shadow: 0 2px 6px rgba(0,0,0,.3);
    }
    #ql-img-overlay .ql-resize-handle-sw {
        position: absolute; bottom: -7px; left: -7px;
        width: 14px; height: 14px;
        background: #22c55e; border: 2px solid #fff;
        border-radius: 3px; cursor: sw-resize;
        pointer-events: all;
        box-shadow: 0 2px 6px rgba(0,0,0,.3);
    }
    /* Image toolbar */
    #ql-img-toolbar {
        position: fixed; z-index: 9999;
        background: #1e293b; color: #f1f5f9;
        border-radius: 10px; padding: 5px 10px;
        display: flex; gap: 3px; align-items: center;
        font-family: 'Outfit', sans-serif; font-size: 13px;
        box-shadow: 0 6px 24px rgba(0,0,0,.4);
        white-space: nowrap; pointer-events: all;
        transform: translateX(-50%);
    }
    #ql-img-toolbar button {
        background: none; border: none; color: #f1f5f9;
        font-size: 15px; cursor: pointer; padding: 3px 6px;
        border-radius: 5px; line-height: 1;
        transition: background .15s;
    }
    #ql-img-toolbar button:hover { background: #334155; }
    #ql-img-toolbar .tb-sep {
        width: 1px; height: 16px; background: #475569; margin: 0 3px; flex-shrink: 0;
    }
    #ql-img-toolbar .tb-size {
        min-width: 56px; text-align: center; font-size: 12px;
        color: #94a3b8; font-weight: 600;
    }
</style>
<!-- Quill JS -->
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<script>
// ── Quill rich-text editor ──────────────────────────────────────────

// Custom image upload handler — uploads file, inserts URL (not base64!)
function quillImageUploadHandler() {
    const input = document.createElement('input');
    input.setAttribute('type', 'file');
    input.setAttribute('accept', 'image/*');
    input.click();
    input.onchange = function () {
        const file = input.files[0];
        if (!file) return;
        const formData = new FormData();
        formData.append('file', file);
        fetch('upload_image.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.location) {
                    const range = quill.getSelection(true);
                    quill.insertEmbed(range.index, 'image', data.location);
                    quill.setSelection(range.index + 1);
                } else {
                    alert('Upload ảnh thất bại!');
                }
            })
            .catch(() => alert('Lỗi kết nối khi upload ảnh.'));
    };
}

const quill = new Quill('#quillEditor', {
    theme: 'snow',
    modules: {
        toolbar: {
            container: [
                [{ header: [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ color: [] }, { background: [] }],
                [{ list: 'ordered' }, { list: 'bullet' }],
                [{ align: [] }],
                ['link', 'image'],
                ['blockquote', 'code-block'],
                ['clean']
            ],
            handlers: {
                // Override image button → upload via AJAX, not base64
                image: quillImageUploadHandler
            }
        }
    },
    placeholder: 'Nhập nội dung bài viết...'
});

// Pre-fill existing content (for edit mode)
const existingContent = document.getElementById('postContent').value;
if (existingContent.trim() !== '') {
    quill.clipboard.dangerouslyPasteHTML(existingContent);
}

// Strip base64 images on paste (prevents accidental huge payloads)
quill.clipboard.addMatcher('IMG', function (node, delta) {
    if (node.src && node.src.startsWith('data:')) {
        // Replace base64 with nothing — user must use the image button to upload
        alert('Vui lòng dùng nút 🖼️ trên toolbar để chèn ảnh thay vì dán trực tiếp.');
        return new Delta(); // empty delta — skip the image
    }
    return delta;
});

// Sync Quill HTML → hidden textarea before form submit
document.querySelector('form').addEventListener('submit', function () {
    const html = quill.root.innerHTML;
    document.getElementById('postContent').value = (html === '<p><br></p>') ? '' : html;
});

// ── Slug auto-generate from title ──────────────────────────────────
document.getElementById('pTitle').addEventListener('input', function() {
    if (document.getElementById('pSlug').dataset.manual) return;
    const map = {'á':'a','à':'a','ả':'a','ã':'a','ạ':'a','ă':'a','ắ':'a','ặ':'a','ằ':'a','ẳ':'a','ẵ':'a','â':'a','ấ':'a','ầ':'a','ẩ':'a','ẫ':'a','ậ':'a','đ':'d','é':'e','è':'e','ẻ':'e','ẽ':'e','ẹ':'e','ê':'e','ế':'e','ề':'e','ể':'e','ễ':'e','ệ':'e','í':'i','ì':'i','ỉ':'i','ĩ':'i','ị':'i','ó':'o','ò':'o','ỏ':'o','õ':'o','ọ':'o','ô':'o','ố':'o','ồ':'o','ổ':'o','ỗ':'o','ộ':'o','ơ':'o','ớ':'o','ờ':'o','ở':'o','ỡ':'o','ợ':'o','ú':'u','ù':'u','ủ':'u','ũ':'u','ụ':'u','ư':'u','ứ':'u','ừ':'u','ử':'u','ữ':'u','ự':'u','ý':'y','ỳ':'y','ỷ':'y','ỹ':'y','ỵ':'y'};
    let s = this.value.toLowerCase().split('').map(c => map[c]||c).join('').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
    document.getElementById('pSlug').value = s;
});
document.getElementById('pSlug').addEventListener('input', function(){ this.dataset.manual = '1'; });

// ── Image preview (thumbnail upload) ──────────────────────────────
function previewImg(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            const img = document.getElementById('imgPreview');
            img.src = e.target.result;
            img.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ── Word-like image resize & controls ─────────────────────────────
(function () {
    let selImg    = null;   // currently selected <img>
    let overlay   = null;   // border overlay div
    let toolbar   = null;   // floating toolbar div
    let sizeSpan  = null;   // width label inside toolbar
    let rafId     = null;   // requestAnimationFrame id
    let dragState = null;   // { startX, startW, swCorner }

    /* Keep overlay & toolbar in sync with image position (handles scroll/zoom) */
    function syncPos() {
        if (!selImg || !overlay) return;
        const r = selImg.getBoundingClientRect();
        overlay.style.left   = r.left   + 'px';
        overlay.style.top    = r.top    + 'px';
        overlay.style.width  = r.width  + 'px';
        overlay.style.height = r.height + 'px';
        if (sizeSpan && document.activeElement !== sizeSpan) {
            sizeSpan.value = Math.round(r.width) + 'px';
        }

        if (toolbar) {
            const TOOLBAR_H = 44;
            const spaceBelow = window.innerHeight - r.bottom;
            const top = spaceBelow > TOOLBAR_H + 12
                ? r.bottom + 8              // below image
                : r.top - TOOLBAR_H - 8;    // above image
            toolbar.style.top  = top + 'px';
            toolbar.style.left = (r.left + r.width / 2) + 'px';
        }
        rafId = requestAnimationFrame(syncPos);
    }

    /* Create a toolbar button */
    function mkBtn(html, title, onClick) {
        const b = document.createElement('button');
        b.innerHTML = html;
        b.title     = title;
        b.addEventListener('click', function (e) { e.stopPropagation(); onClick(); });
        return b;
    }

    /* Separator */
    function sep() {
        const s = document.createElement('div');
        s.className = 'tb-sep';
        return s;
    }

    /* Show resize overlay + toolbar for img */
    function showControls(img) {
        hideControls();
        selImg = img;
        img.classList.add('ql-img-active');

        // ── Overlay (green border + handles) ───────────────────────
        overlay = document.createElement('div');
        overlay.id = 'ql-img-overlay';

        // SE corner drag handle (enlarge from bottom-right)
        const seHandle = document.createElement('div');
        seHandle.className = 'ql-resize-handle';
        seHandle.title = 'Kéo để thay đổi kích thước';
        seHandle.addEventListener('mousedown', function (e) {
            e.preventDefault(); e.stopPropagation();
            dragState = { startX: e.clientX, startW: img.getBoundingClientRect().width, sw: false };
        });

        // SW corner drag handle (enlarge from bottom-left)
        const swHandle = document.createElement('div');
        swHandle.className = 'ql-resize-handle-sw';
        swHandle.title = 'Kéo để thay đổi kích thước';
        swHandle.addEventListener('mousedown', function (e) {
            e.preventDefault(); e.stopPropagation();
            dragState = { startX: e.clientX, startW: img.getBoundingClientRect().width, sw: true };
        });

        overlay.appendChild(seHandle);
        overlay.appendChild(swHandle);
        document.body.appendChild(overlay);

        // ── Floating toolbar ───────────────────────────────────────
        toolbar = document.createElement('div');
        toolbar.id = 'ql-img-toolbar';

        const editorEl = document.querySelector('.ql-editor');

        // − 50px
        const btnMinus = mkBtn('−', 'Thu nhỏ 50px', function () {
            const w = Math.max(40, Math.round(img.getBoundingClientRect().width) - 50);
            img.style.width = w + 'px'; img.removeAttribute('width');
        });

        // Size label/input - cho phép chỉnh sửa thủ công bằng cách nhập trực tiếp
        sizeSpan = document.createElement('input');
        sizeSpan.type = 'text';
        sizeSpan.className = 'tb-size-input';
        sizeSpan.title = 'Nhập kích thước (ví dụ: 500, 100%, 80px) rồi nhấn Enter';
        sizeSpan.style.width = '62px';
        sizeSpan.style.background = '#0f172a';
        sizeSpan.style.border = '1px solid #475569';
        sizeSpan.style.borderRadius = '6px';
        sizeSpan.style.color = '#cbd5e1';
        sizeSpan.style.textAlign = 'center';
        sizeSpan.style.fontSize = '11px';
        sizeSpan.style.fontWeight = '600';
        sizeSpan.style.padding = '2px 0';
        sizeSpan.style.margin = '0 2px';

        sizeSpan.addEventListener('focus', function () {
            this.select();
        });

        function applyCustomWidth() {
            let val = sizeSpan.value.trim();
            if (!val) return;
            let match = val.match(/^(\d+)(px|%)?$/i);
            if (match) {
                let num = match[1];
                let unit = match[2] || 'px';
                img.style.width = num + unit;
                img.removeAttribute('width');
                syncPos();
            } else {
                sizeSpan.value = Math.round(img.getBoundingClientRect().width) + 'px';
            }
        }

        sizeSpan.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyCustomWidth();
                this.blur();
            }
        });

        sizeSpan.addEventListener('blur', function () {
            applyCustomWidth();
        });

        // + 50px
        const btnPlus = mkBtn('+', 'Phóng to 50px', function () {
            const maxW = editorEl.offsetWidth;
            const w = Math.min(maxW, Math.round(img.getBoundingClientRect().width) + 50);
            img.style.width = w + 'px'; img.removeAttribute('width');
        });

        // Full width
        const btnFull = mkBtn('↔', 'Full width', function () {
            img.style.width = '100%'; img.removeAttribute('width');
        });

        // Align left
        const btnL = mkBtn('&#8676;', 'Căn trái', function () {
            img.style.cssText += ';display:block;float:none;margin-left:0;margin-right:auto;';
        });

        // Align center
        const btnC = mkBtn('&#8691;', 'Căn giữa', function () {
            img.style.cssText += ';display:block;float:none;margin-left:auto;margin-right:auto;';
        });

        // Align right
        const btnR = mkBtn('&#8677;', 'Căn phải', function () {
            img.style.cssText += ';display:block;float:none;margin-left:auto;margin-right:0;';
        });

        // Delete
        const btnDel = mkBtn('🗑', 'Xóa ảnh', function () {
            selImg.remove(); hideControls();
        });
        btnDel.style.color = '#f87171';

        toolbar.append(btnMinus, sizeSpan, btnPlus, sep(), btnFull, sep(), btnL, btnC, btnR, sep(), btnDel);
        document.body.appendChild(toolbar);

        // Start sync loop
        rafId = requestAnimationFrame(syncPos);
    }

    /* Hide & clean up controls */
    function hideControls() {
        if (rafId)   { cancelAnimationFrame(rafId); rafId = null; }
        if (selImg)  { selImg.classList.remove('ql-img-active'); selImg = null; }
        if (overlay) { overlay.remove(); overlay = null; }
        if (toolbar) { toolbar.remove(); toolbar = null; }
        sizeSpan = null;
    }

    /* Global mousemove — handle drag resize */
    document.addEventListener('mousemove', function (e) {
        if (!dragState || !selImg) return;
        const delta = dragState.sw
            ? -(e.clientX - dragState.startX)    // SW: moving left = bigger
            :  (e.clientX - dragState.startX);   // SE: moving right = bigger
        const newW = Math.max(40, dragState.startW + delta);
        selImg.style.width = Math.round(newW) + 'px';
        selImg.removeAttribute('width');
    });

    document.addEventListener('mouseup', function () {
        dragState = null;
    });

    /* Click on image in editor → show controls */
    document.getElementById('quillEditor').addEventListener('click', function (e) {
        if (e.target.tagName === 'IMG') {
            showControls(e.target);
        } else {
            hideControls();
        }
    });

    /* Click outside editor → hide controls */
    document.addEventListener('click', function (e) {
        if (!overlay && !toolbar) return;
        const inOverlay = overlay && overlay.contains(e.target);
        const inToolbar = toolbar && toolbar.contains(e.target);
        const inEditor  = document.getElementById('quillEditor').contains(e.target);
        if (!inOverlay && !inToolbar && !inEditor) hideControls();
    });

    /* Hide before form submit to avoid stale overlays */
    document.querySelector('form').addEventListener('submit', hideControls, true);
})();
</script>

<?php
    include __DIR__ . '/footer.php'; exit;
}


// ── LIST VIEW ──────────────────────────────────────────────────────
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset  = ($page - 1) * $perPage;

$total = (int)$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$pages = max(1, ceil($total / $perPage));

$posts = $pdo->query("SELECT * FROM posts ORDER BY created_at DESC LIMIT $perPage OFFSET $offset")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0">Quản lý Tin Tức / Blog</h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0">Tổng <?= $total ?> bài viết</p>
    </div>
    <a href="posts.php?action=create" class="btn-admin btn-admin-green">
        <i class="bi bi-plus-lg"></i> Thêm bài viết
    </a>
</div>

<?php if (!empty($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show mb-3">Thao tác thành công! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="admin-panel">
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr>
                <th style="width:50px">ID</th>
                <th style="width:80px">Ảnh</th>
                <th>Tiêu đề</th>
                <th>Trạng thái</th>
                <th>Ngày đăng</th>
                <th style="width:100px"></th>
            </tr></thead>
            <tbody>
            <?php if (empty($posts)): ?>
                <tr><td colspan="6" style="text-align:center;padding:3rem;color:var(--text-muted)">Chưa có bài viết nào.</td></tr>
            <?php else: foreach ($posts as $p): ?>
                <tr>
                    <td>#<?= $p['id'] ?></td>
                    <td>
                        <?php if ($p['image']): ?>
                            <img src="<?= BASE_URL ?>assets/images/posts/<?= htmlspecialchars($p['image']) ?>" style="width:60px;height:40px;object-fit:cover;border-radius:4px">
                        <?php else: ?>
                            <div style="width:60px;height:40px;background:#f1f5f9;border-radius:4px"></div>
                        <?php endif; ?>
                    </td>
                    <td><div style="font-weight:600"><?= htmlspecialchars($p['title']) ?></div></td>
                    <td>
                        <?php if ($p['status'] === 'published'): ?>
                            <span class="badge-status badge-approved">Đã xuất bản</span>
                        <?php else: ?>
                            <span class="badge-status badge-pending">Bản nháp</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="posts.php?action=edit&id=<?= $p['id'] ?>" class="btn-admin btn-admin-blue btn-admin-sm"><i class="bi bi-pencil"></i></a>
                            <a href="posts.php?action=delete&id=<?= $p['id'] ?>" class="btn-admin btn-admin-red btn-admin-sm" onclick="return confirm('Xóa bài viết này?')"><i class="bi bi-trash"></i></a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
