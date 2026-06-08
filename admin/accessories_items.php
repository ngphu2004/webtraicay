<?php
require_once __DIR__ . '/auth.php';

$msg = '';
$msgType = 'success';
$uploadDir = __DIR__ . '/../picture/accessories/';

// Đảm bảo thư mục upload tồn tại
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// ── Hàm upload ảnh ──────────────────────────────────────────────────────────
function uploadAccessoryImage($file, $uploadDir) {
    if (empty($file['name'])) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp'];
    if (!in_array($ext, $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false;
    $newName = 'acc_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
        return $newName;
    }
    return false;
}

// ── POST handlers ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name     = trim($_POST['name'] ?? '');
        $desc     = trim($_POST['description'] ?? '');
        $price    = max(0, (float)($_POST['price'] ?? 0));
        $cat      = trim($_POST['category'] ?? 'Khác');
        $stock    = max(0, (int)($_POST['stock'] ?? 0));
        $status   = in_array($_POST['status']??'', ['active','inactive']) ? $_POST['status'] : 'active';
        $order    = (int)($pdo->query("SELECT COALESCE(MAX(display_order),0)+1 FROM accessories_items")->fetchColumn());
        $image    = null;

        if (!empty($_FILES['image']['name'])) {
            $uploadResult = uploadAccessoryImage($_FILES['image'], $uploadDir);
            if ($uploadResult === false) {
                $msg = 'File ảnh không hợp lệ (chỉ JPG/PNG/GIF/WEBP, tối đa 5MB).';
                $msgType = 'danger';
                goto endPost;
            }
            $image = $uploadResult;
        } elseif (!empty($_POST['image_url'])) {
            $image = trim($_POST['image_url']);
        }

        if ($name === '') {
            $msg = 'Vui lòng nhập tên sản phẩm.';
            $msgType = 'danger';
        } else {
            $pdo->prepare("INSERT INTO accessories_items (name,description,price,image,category,stock,status,display_order) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$name,$desc,$price,$image,$cat,$stock,$status,$order]);
            $msg = "Đã thêm sản phẩm <strong>" . htmlspecialchars($name) . "</strong>.";
        }
    }

    if ($action === 'edit') {
        $id     = (int)($_POST['id'] ?? 0);
        $name   = trim($_POST['name'] ?? '');
        $desc   = trim($_POST['description'] ?? '');
        $price  = max(0, (float)($_POST['price'] ?? 0));
        $cat    = trim($_POST['category'] ?? 'Khác');
        $stock  = max(0, (int)($_POST['stock'] ?? 0));
        $status = in_array($_POST['status']??'', ['active','inactive']) ? $_POST['status'] : 'active';

        // Lấy ảnh cũ
        $oldItem = $pdo->prepare("SELECT image FROM accessories_items WHERE id=?");
        $oldItem->execute([$id]);
        $oldImage = $oldItem->fetchColumn();
        $image = $oldImage;

        if (!empty($_FILES['image']['name'])) {
            $uploadResult = uploadAccessoryImage($_FILES['image'], $uploadDir);
            if ($uploadResult !== false) {
                // Xóa ảnh cũ nếu là file local
                if ($oldImage && !preg_match('/^https?:\/\//', $oldImage) && file_exists($uploadDir . $oldImage)) {
                    unlink($uploadDir . $oldImage);
                }
                $image = $uploadResult;
            }
        } elseif (isset($_POST['image_url']) && $_POST['image_url'] !== '') {
            $image = trim($_POST['image_url']);
        }

        if ($name !== '') {
            $pdo->prepare("UPDATE accessories_items SET name=?,description=?,price=?,image=?,category=?,stock=?,status=? WHERE id=?")
                ->execute([$name,$desc,$price,$image,$cat,$stock,$status,$id]);
            $msg = 'Đã cập nhật sản phẩm.';
        }
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE accessories_items SET status=IF(status='active','inactive','active') WHERE id=?")->execute([$id]);
        header('Location: accessories_items.php'); exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        // Xóa ảnh nếu có
        $row = $pdo->prepare("SELECT image FROM accessories_items WHERE id=?");
        $row->execute([$id]);
        $img = $row->fetchColumn();
        if ($img && !preg_match('/^https?:\/\//', $img) && file_exists($uploadDir . $img)) {
            unlink($uploadDir . $img);
        }
        $pdo->prepare("DELETE FROM accessories_items WHERE id=?")->execute([$id]);
        header('Location: accessories_items.php'); exit;
    }

    if ($action === 'reorder') {
        $ids = json_decode($_POST['ids'] ?? '[]', true);
        $s = $pdo->prepare("UPDATE accessories_items SET display_order=? WHERE id=?");
        foreach ($ids as $ord => $id) $s->execute([$ord+1, (int)$id]);
        echo json_encode(['ok'=>true]); exit;
    }

    endPost:
}

// ── Fetch items ──────────────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$catFilter = trim($_GET['cat'] ?? '');

$where = 'WHERE 1=1';
$params = [];
if ($search !== '') {
    $where .= ' AND (name LIKE ? OR description LIKE ? OR category LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($catFilter !== '') {
    $where .= ' AND category = ?';
    $params[] = $catFilter;
}

$items = $pdo->prepare("SELECT * FROM accessories_items $where ORDER BY display_order ASC, id ASC");
$items->execute($params);
$items = $items->fetchAll();

// Danh sách danh mục
$categories = $pdo->query("SELECT DISTINCT category FROM accessories_items ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$totalItems = count($items);
$activeItems = count(array_filter($items, fn($i) => $i['status'] === 'active'));

include __DIR__ . '/header.php';
?>

<style>
.item-img {
    width: 52px; height: 52px; object-fit: cover;
    border-radius: 10px; border: 1.5px solid var(--border);
}
.item-img-placeholder {
    width: 52px; height: 52px; border-radius: 10px;
    background: #f1f5f9; border: 1.5px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem; color: var(--text-muted);
}
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9000; align-items:center; justify-content:center; }
.modal-overlay.open { display:flex; }
.modal-box { background:#fff; border-radius:16px; padding:1.75rem; width:100%; max-width:560px; max-height:90vh; overflow-y:auto; box-shadow:0 20px 60px rgba(0,0,0,.2); }
.img-preview { width:80px; height:80px; object-fit:cover; border-radius:10px; border:2px solid var(--border); margin-top:.5rem; display:none; }
.item-row { cursor:grab; }
.item-row:active { cursor:grabbing; }
.stats-bar { display:flex; gap:1rem; margin-bottom:1.5rem; flex-wrap:wrap; }
.stat-mini { background:#fff; border:1px solid var(--border); border-radius:12px; padding:.75rem 1.25rem; display:flex; align-items:center; gap:.6rem; font-size:.85rem; }
.stat-mini strong { font-size:1.2rem; font-weight:800; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0">🛍️ Quản lý Phụ kiện</h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0">Quản lý sản phẩm phụ kiện hiển thị ở trang Phụ kiện</p>
    </div>
    <button onclick="document.getElementById('createModal').classList.add('open')" class="btn-admin btn-admin-green">
        <i class="bi bi-plus-lg"></i> Thêm sản phẩm
    </button>
</div>

<!-- Stats -->
<div class="stats-bar">
    <div class="stat-mini">
        <i class="bi bi-box-seam" style="color:#22c55e;font-size:1.1rem"></i>
        <span>Tổng: <strong><?= $totalItems ?></strong> sản phẩm</span>
    </div>
    <div class="stat-mini">
        <i class="bi bi-check-circle-fill" style="color:#22c55e;font-size:1.1rem"></i>
        <span>Đang bán: <strong style="color:#22c55e"><?= $activeItems ?></strong></span>
    </div>
    <div class="stat-mini">
        <i class="bi bi-pause-circle" style="color:#ef4444;font-size:1.1rem"></i>
        <span>Ẩn: <strong style="color:#ef4444"><?= $totalItems - $activeItems ?></strong></span>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?> alert-dismissible fade show"><?= $msg ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Filter bar -->
<div class="admin-panel mb-3" style="padding:1rem 1.25rem">
    <form method="get" class="d-flex gap-2 flex-wrap align-items-end">
        <div class="search-wrap flex-grow-1" style="min-width:200px">
            <i class="bi bi-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Tìm tên, mô tả…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <div style="min-width:160px">
            <select name="cat" class="form-select">
                <option value="">— Tất cả danh mục —</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= $catFilter===$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn-admin btn-admin-green"><i class="bi bi-funnel"></i> Lọc</button>
        <?php if ($search || $catFilter): ?>
            <a href="accessories_items.php" class="btn-admin btn-admin-outline"><i class="bi bi-x"></i> Xóa lọc</a>
        <?php endif; ?>
    </form>
</div>

<!-- Item table -->
<div class="admin-panel">
    <div class="admin-panel-header">
        <div class="admin-panel-title"><i class="bi bi-list-ul"></i> Danh sách phụ kiện</div>
        <small style="color:var(--text-muted);font-size:.75rem"><i class="bi bi-grip-vertical"></i> Kéo thả để đổi thứ tự hiển thị</small>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr>
                <th style="width:30px"></th>
                <th style="width:60px">Ảnh</th>
                <th>Tên sản phẩm</th>
                <th>Danh mục</th>
                <th>Giá</th>
                <th>Kho</th>
                <th>Trạng thái</th>
                <th style="width:120px"></th>
            </tr></thead>
            <tbody id="itemTableBody">
            <?php foreach ($items as $item): ?>
            <tr class="item-row" data-id="<?= $item['id'] ?>">
                <td style="color:var(--text-muted);cursor:grab"><i class="bi bi-grip-vertical"></i></td>
                <td>
                    <?php
                    $imgSrc = '';
                    if (!empty($item['image'])) {
                        if (preg_match('/^https?:\/\//', $item['image'])) {
                            $imgSrc = $item['image'];
                        } else {
                            $imgSrc = BASE_URL . 'picture/accessories/' . $item['image'];
                        }
                    }
                    ?>
                    <?php if ($imgSrc): ?>
                        <img src="<?= htmlspecialchars($imgSrc) ?>" class="item-img" alt="<?= htmlspecialchars($item['name']) ?>">
                    <?php else: ?>
                        <div class="item-img-placeholder">🍽️</div>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="font-weight:700;color:var(--text-main)"><?= htmlspecialchars($item['name']) ?></div>
                    <?php if (!empty($item['description'])): ?>
                        <div style="font-size:.75rem;color:var(--text-muted);margin-top:.15rem"><?= mb_strimwidth(htmlspecialchars($item['description']), 0, 60, '…') ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <span style="background:#f1f5f9;border-radius:999px;padding:.2rem .65rem;font-size:.75rem;font-weight:600;color:var(--text-muted)">
                        <?= htmlspecialchars($item['category']) ?>
                    </span>
                </td>
                <td style="font-weight:700;color:#16a34a"><?= number_format($item['price'],0,',','.') ?>đ</td>
                <td>
                    <?php if ($item['stock'] <= 0): ?>
                        <span style="color:#ef4444;font-weight:700">Hết hàng</span>
                    <?php elseif ($item['stock'] <= 5): ?>
                        <span style="color:#f59e0b;font-weight:700"><?= $item['stock'] ?> còn</span>
                    <?php else: ?>
                        <span style="color:#22c55e;font-weight:700"><?= $item['stock'] ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?= $item['status']==='active'
                        ? '<span class="badge-status badge-approved">Đang bán</span>'
                        : '<span class="badge-status badge-cancelled">Ẩn</span>' ?>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <button onclick="openEdit(<?= htmlspecialchars(json_encode($item)) ?>)" class="btn-admin btn-admin-blue btn-admin-sm"><i class="bi bi-pencil"></i></button>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn-admin btn-admin-outline btn-admin-sm" title="<?= $item['status']==='active'?'Ẩn':'Hiện' ?>">
                                <i class="bi bi-<?= $item['status']==='active'?'eye-slash':'eye' ?>"></i>
                            </button>
                        </form>
                        <form method="post" class="d-inline" onsubmit="return confirm('Xóa sản phẩm này?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn-admin btn-admin-red btn-admin-sm"><i class="bi bi-trash3"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?>
            <tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--text-muted)">
                <div style="font-size:2rem;margin-bottom:.5rem">🍽️</div>
                Chưa có sản phẩm nào. <a href="#" onclick="document.getElementById('createModal').classList.add('open');return false">Thêm ngay</a>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div style="padding:.75rem 1.25rem;font-size:.78rem;color:var(--text-muted);border-top:1px solid var(--border)">
        <i class="bi bi-info-circle"></i>
        Hiển thị <strong><?= count($items) ?></strong> sản phẩm — <strong><?= $activeItems ?></strong> đang bán.
        Chỉ sản phẩm <strong>Đang bán</strong> mới hiển thị ở trang Phụ kiện.
    </div>
</div>

<!-- ══ Create Modal ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="createModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-box">
        <h5 style="font-weight:800;margin-bottom:1.25rem">➕ Thêm phụ kiện</h5>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">
            <div class="row g-3 mb-3">
                <div class="col-8">
                    <label class="form-label">Tên sản phẩm <span style="color:#ef4444">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Vd: Bát sứ trắng cao cấp" required>
                </div>
                <div class="col-4">
                    <label class="form-label">Danh mục</label>
                    <input type="text" name="category" class="form-control" placeholder="Bát, Đĩa, Ly…" list="catList">
                    <datalist id="catList">
                        <option value="Bát"><option value="Đĩa"><option value="Ly"><option value="Chén">
                        <option value="Dĩa"><option value="Tô"><option value="Khác">
                    </datalist>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Giá bán (đồng)</label>
                    <input type="number" name="price" class="form-control" placeholder="50000" min="0" step="1000">
                </div>
                <div class="col-6">
                    <label class="form-label">Số lượng kho</label>
                    <input type="number" name="stock" class="form-control" placeholder="100" min="0">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Mô tả</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Mô tả ngắn về sản phẩm…"></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Ảnh sản phẩm</label>
                <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImg(this,'createPreview')">
                <div style="font-size:.73rem;color:var(--text-muted);margin-top:.2rem">Hoặc nhập URL ảnh bên dưới</div>
                <input type="text" name="image_url" class="form-control mt-1" placeholder="https://…" oninput="previewUrl(this,'createPreview')">
                <img id="createPreview" class="img-preview" src="" alt="preview">
            </div>
            <div class="mb-3">
                <label class="form-label">Trạng thái</label>
                <select name="status" class="form-select">
                    <option value="active">Đang bán</option>
                    <option value="inactive">Ẩn</option>
                </select>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-admin btn-admin-green flex-grow-1"><i class="bi bi-plus-lg"></i> Thêm sản phẩm</button>
                <button type="button" onclick="document.getElementById('createModal').classList.remove('open')" class="btn-admin btn-admin-outline">Hủy</button>
            </div>
        </form>
    </div>
</div>

<!-- ══ Edit Modal ════════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="editModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-box">
        <h5 style="font-weight:800;margin-bottom:1.25rem">✏️ Sửa sản phẩm</h5>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="row g-3 mb-3">
                <div class="col-8">
                    <label class="form-label">Tên sản phẩm</label>
                    <input type="text" name="name" id="editName" class="form-control" required>
                </div>
                <div class="col-4">
                    <label class="form-label">Danh mục</label>
                    <input type="text" name="category" id="editCategory" class="form-control" list="catList">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Giá bán (đồng)</label>
                    <input type="number" name="price" id="editPrice" class="form-control" min="0" step="1000">
                </div>
                <div class="col-6">
                    <label class="form-label">Số lượng kho</label>
                    <input type="number" name="stock" id="editStock" class="form-control" min="0">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Mô tả</label>
                <textarea name="description" id="editDescription" class="form-control" rows="3"></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Ảnh mới (bỏ trống để giữ ảnh cũ)</label>
                <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImg(this,'editPreview')">
                <input type="text" name="image_url" id="editImageUrl" class="form-control mt-1" placeholder="URL ảnh mới (tùy chọn)" oninput="previewUrl(this,'editPreview')">
                <img id="editPreview" class="img-preview" src="" alt="preview">
                <div id="editCurrentImg" style="margin-top:.4rem;font-size:.75rem;color:var(--text-muted)"></div>
            </div>
            <div class="mb-3">
                <label class="form-label">Trạng thái</label>
                <select name="status" id="editStatus" class="form-select">
                    <option value="active">Đang bán</option>
                    <option value="inactive">Ẩn</option>
                </select>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-admin btn-admin-green flex-grow-1"><i class="bi bi-check-lg"></i> Lưu thay đổi</button>
                <button type="button" onclick="document.getElementById('editModal').classList.remove('open')" class="btn-admin btn-admin-outline">Hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
// ── Image preview ────────────────────────────────────────────────────────────
function previewImg(input, previewId) {
    const el = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { el.src = e.target.result; el.style.display = 'block'; };
        reader.readAsDataURL(input.files[0]);
    }
}
function previewUrl(input, previewId) {
    const el = document.getElementById(previewId);
    if (input.value) { el.src = input.value; el.style.display = 'block'; }
    else el.style.display = 'none';
}

// ── Edit modal ──────────────────────────────────────────────────────────────
function openEdit(item) {
    document.getElementById('editId').value = item.id;
    document.getElementById('editName').value = item.name;
    document.getElementById('editCategory').value = item.category;
    document.getElementById('editPrice').value = item.price;
    document.getElementById('editStock').value = item.stock;
    document.getElementById('editDescription').value = item.description || '';
    document.getElementById('editStatus').value = item.status;
    document.getElementById('editImageUrl').value = '';

    const prev = document.getElementById('editPreview');
    const curImg = document.getElementById('editCurrentImg');
    if (item.image) {
        const src = item.image.match(/^https?:\/\//)
            ? item.image
            : '<?= BASE_URL ?>picture/accessories/' + item.image;
        prev.src = src;
        prev.style.display = 'block';
        curImg.textContent = 'Ảnh hiện tại: ' + item.image;
    } else {
        prev.style.display = 'none';
        curImg.textContent = 'Chưa có ảnh';
    }

    document.getElementById('editModal').classList.add('open');
}

// ── Drag-to-reorder ─────────────────────────────────────────────────────────
let dragging = null;
document.querySelectorAll('.item-row').forEach(row => {
    row.draggable = true;
    row.addEventListener('dragstart', () => dragging = row);
    row.addEventListener('dragover', e => { e.preventDefault(); row.style.background = '#f0fdf4'; });
    row.addEventListener('dragleave', () => row.style.background = '');
    row.addEventListener('drop', e => {
        e.preventDefault(); row.style.background = '';
        if (dragging && dragging !== row) {
            const tbody = document.getElementById('itemTableBody');
            const rows = [...tbody.querySelectorAll('tr')];
            const fromIdx = rows.indexOf(dragging), toIdx = rows.indexOf(row);
            if (fromIdx < toIdx) tbody.insertBefore(dragging, row.nextSibling);
            else tbody.insertBefore(dragging, row);
            saveOrder();
        }
    });
});
function saveOrder() {
    const ids = [...document.querySelectorAll('#itemTableBody tr[data-id]')].map(r => r.dataset.id);
    const fd = new FormData();
    fd.append('action', 'reorder'); fd.append('ids', JSON.stringify(ids));
    fetch('accessories_items.php', { method: 'POST', body: fd });
}
</script>

<?php include __DIR__ . '/footer.php'; ?>
