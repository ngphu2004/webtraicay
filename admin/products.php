<?php
require_once __DIR__ . '/auth.php';

$catStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$allCategories = $catStmt->fetchAll();
// Loại danh mục 6 (Phụ kiện) khỏi sản phẩm – chúng có bảng riêng
$exclude_cats = [6];
$categories = array_filter($allCategories, fn($c) => !in_array($c['id'], $exclude_cats));

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];

// ── Delete (Soft Delete) ────────────────────────────────
if ($action === 'delete' && $id > 0) {
    $pdo->prepare("UPDATE products SET is_deleted=1 WHERE id=?")->execute([$id]);
    header('Location: products.php?success=deleted'); exit;
}

// ── Restore ─────────────────────────────────────────────
if ($action === 'restore' && $id > 0) {
    $pdo->prepare("UPDATE products SET is_deleted=0 WHERE id=?")->execute([$id]);
    header('Location: products.php?success=restored'); exit;
}

// ── Force Delete (Xóa vĩnh viễn) ────────────────────────
if ($action === 'force_delete' && $id > 0) {
    $pdo->prepare("DELETE FROM products WHERE id=?")->execute([$id]);
    header('Location: products.php?filter=deleted&success=forced_deleted'); exit;
}

// ── Save ────────────────────────────────────────────────
if (in_array($action, ['create','edit']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
        $errors[] = 'Dung lượng file tải lên quá lớn, vượt cấu hình server (POST_MAX_SIZE).';
    }
    $catId      = (int)($_POST['category_id'] ?? 0);
    $name       = trim($_POST['name'] ?? '');
    $slug       = trim($_POST['slug'] ?? '');
    $price      = (float)($_POST['price'] ?? 0);
    $costPrice  = (float)($_POST['cost_price'] ?? 0);
    $salePrice  = isset($_POST['sale_price']) && $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null;
    $desc       = $_POST['description'] ?? '';
    $stock      = (int)($_POST['stock'] ?? 0);
    $unit       = trim($_POST['unit'] ?? 'kg');
    $season     = trim($_POST['season'] ?? 'Quanh năm');
    
    // Phân tích danh sách tháng từ dropdown thay vì nhập trực tiếp
    $mStart = (int)($_POST['month_start'] ?? 0);
    $mEnd   = (int)($_POST['month_end'] ?? 0);
    $months = '';
    if ($mStart > 0 && $mEnd > 0) {
        $months = ($mStart === $mEnd) ? "Tháng $mStart" : "Tháng $mStart - $mEnd";
    } elseif ($mStart > 0) {
        $months = "Từ tháng $mStart";
    } elseif ($mEnd > 0) {
        $months = "Đến tháng $mEnd";
    }

    if ($name === '' || $catId <= 0 || $price <= 0) $errors[] = 'Vui lòng nhập tên, chọn danh mục và giá hợp lệ.';
    if ($slug === '') $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));

    $videoUrl = trim($_POST['video_url'] ?? '');

    $imgName = null;
    $deleteImage = isset($_POST['delete_image']) && $_POST['delete_image'] === '1';

    if (!empty($_FILES['image']['name'])) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Lỗi upload ảnh/video (Mã lỗi: ' . $_FILES['image']['error'] . '). File có thể quá lớn.';
        } else {
            $dir = __DIR__ . '/../assets/images/products/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp','avif','mp4'])) {
                $errors[] = 'Định dạng ảnh/video không hợp lệ.';
            } else {
                $imgName = 'prod_' . uniqid() . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $dir . $imgName)) $errors[] = 'Lỗi khi lưu ảnh/video.';
            }
        }
    }

    if (!$errors) {
        $gallery = $_POST['current_gallery'] ?? '[]';
        $galleryArr = json_decode($gallery, true) ?: [];
        foreach ($_POST['remove_gallery'] ?? [] as $rmImg) {
            if (($key = array_search($rmImg, $galleryArr)) !== false) unset($galleryArr[$key]);
        }
        if (!empty($_FILES['gallery_images']['name'][0])) {
            $dirGallery = __DIR__ . '/../assets/images/products/';
            foreach ($_FILES['gallery_images']['name'] as $k => $n) {
                if ($n) {
                    if ($_FILES['gallery_images']['error'][$k] !== UPLOAD_ERR_OK) {
                        $errors[] = "Lỗi upload '$n' (Mã lỗi: " . $_FILES['gallery_images']['error'][$k] . "). File quá lớn.";
                        continue;
                    }
                    $ex = strtolower(pathinfo($n, PATHINFO_EXTENSION));
                    if (in_array($ex, ['jpg','jpeg','png','gif','webp','avif','mp4'])) {
                        $nn = 'gallery_' . uniqid() . '.' . $ex;
                        if (move_uploaded_file($_FILES['gallery_images']['tmp_name'][$k], $dirGallery . $nn)) {
                            $galleryArr[] = $nn;
                        } else {
                            $errors[] = "Lỗi khi lưu file '$n'.";
                        }
                    } else {
                        $errors[] = "Định dạng file không hợp lệ '$n'.";
                    }
                }
            }
        }
        $galleryJson = json_encode(array_values($galleryArr));

        if ($action === 'create') {
            $pdo->prepare("INSERT INTO products (category_id,name,slug,price,cost_price,sale_price,description,image,video_url,gallery,stock,unit,season,months)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$catId,$name,$slug,$price,$costPrice,$salePrice,$desc,$imgName,$videoUrl,$galleryJson,$stock,$unit,$season,$months]);
        } else {
            if ($imgName === null && !$deleteImage) {
                $old = $pdo->prepare("SELECT image FROM products WHERE id=?"); $old->execute([$id]);
                $imgName = $old->fetchColumn();
            }
            $pdo->prepare("UPDATE products SET category_id=?,name=?,slug=?,price=?,cost_price=?,sale_price=?,description=?,image=?,video_url=?,gallery=?,stock=?,unit=?,season=?,months=? WHERE id=?")
                ->execute([$catId,$name,$slug,$price,$costPrice,$salePrice,$desc,$imgName,$videoUrl,$galleryJson,$stock,$unit,$season,$months,$id]);
        }
        header('Location: products.php?success=1'); exit;
    }
}

include __DIR__ . '/header.php';

// ── FORM view ───────────────────────────────────────────
if (in_array($action, ['create','edit'])) {
    $p = ['category_id'=>'','name'=>'','slug'=>'','price'=>'','cost_price'=>'','sale_price'=>'','description'=>'','image'=>'','video_url'=>'','gallery'=>'[]','stock'=>0,'unit'=>'kg','season'=>'Quanh năm','months'=>''];
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id=?"); $stmt->execute([$id]);
        $p = $stmt->fetch() ?: $p;
    }
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0"><?= $action==='create' ? 'Thêm ' . strtolower($page_title ?? 'sản phẩm') . ' mới' : 'Chỉnh sửa ' . strtolower($page_title ?? 'sản phẩm') ?></h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0"><a href="<?= basename($_SERVER['PHP_SELF']) ?>" style="color:var(--text-muted)"><?= $page_title ?? 'Sản phẩm' ?></a> / <?= $action==='create' ? 'Thêm mới' : 'Sửa #'.$id ?></p>
    </div>
    <a href="<?= basename($_SERVER['PHP_SELF']) ?>" class="btn-admin btn-admin-outline"><i class="bi bi-arrow-left"></i> Quay lại</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger mb-3"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
<div class="row g-4">
    <!-- Left: main info -->
    <div class="col-lg-8">
        <div class="admin-panel mb-4">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-info-circle"></i> Thông tin cơ bản</div>
            </div>
            <div class="admin-panel-body">
                <div class="mb-3">
                    <label class="form-label">Tên sản phẩm <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($p['name']) ?>" required id="pName" oninput="pAutoSlug(this.value)">
                </div>
                <div class="mb-3">
                    <label class="form-label">Slug (URL)</label>
                    <input type="text" name="slug" class="form-control" id="pSlug" value="<?= htmlspecialchars($p['slug']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mô tả sản phẩm</label>
                    <textarea name="description" id="prodDesc" class="form-control" rows="6"><?= htmlspecialchars($p['description']) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: meta -->
    <div class="col-lg-4">
        <!-- Pricing -->
        <div class="admin-panel mb-4">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-tag"></i> Giá & Tồn kho</div>
            </div>
            <div class="admin-panel-body">
                <div class="mb-3">
                    <label class="form-label">Danh mục <span class="text-danger">*</span></label>
                    <?php if (isset($fixed_cat) && $fixed_cat > 0): ?>
                        <input type="hidden" name="category_id" value="<?= $fixed_cat ?>">
                        <select class="form-select" disabled>
                            <?php foreach ($categories as $c): ?>
                                <?php if ($c['id'] == $fixed_cat): ?>
                                    <option selected><?= htmlspecialchars($c['name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Chọn --</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $p['category_id']==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Giá gốc <span class="text-danger">*</span></label>
                        <input type="number" name="price" step="1000" class="form-control" value="<?= htmlspecialchars($p['price']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Giá vốn</label>
                        <input type="number" name="cost_price" step="1000" class="form-control" value="<?= htmlspecialchars($p['cost_price'] ?? '') ?>">
                        <div style="font-size:0.75rem; color:var(--text-muted); margin-top:2px;">Để tính lợi nhuận</div>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Giá KM</label>
                        <input type="number" name="sale_price" step="1000" class="form-control" value="<?= htmlspecialchars($p['sale_price'] ?? '') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Tồn kho</label>
                        <input type="number" name="stock" class="form-control" value="<?= htmlspecialchars($p['stock']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Đơn vị</label>
                        <input type="text" name="unit" class="form-control" value="<?= htmlspecialchars($p['unit']) ?>" required>
                    </div>
                    <div class="col-12 mt-2">
                        <label class="form-label">Mùa vụ</label>
                        <select name="season" class="form-select">
                            <option value="Quanh năm" <?= ($p['season'] ?? '') == 'Quanh năm' ? 'selected' : '' ?>>Quanh năm</option>
                            <option value="Mùa xuân" <?= ($p['season'] ?? '') == 'Mùa xuân' ? 'selected' : '' ?>>Mùa xuân</option>
                            <option value="Mùa hạ" <?= ($p['season'] ?? '') == 'Mùa hạ' ? 'selected' : '' ?>>Mùa hạ</option>
                            <option value="Mùa thu" <?= ($p['season'] ?? '') == 'Mùa thu' ? 'selected' : '' ?>>Mùa thu</option>
                            <option value="Mùa đông" <?= ($p['season'] ?? '') == 'Mùa đông' ? 'selected' : '' ?>>Mùa đông</option>
                        </select>
                    </div>
                    <div class="col-12 mt-2">
                        <label class="form-label">Tháng có hàng</label>
                        <?php
                            $cMStart = ''; $cMEnd = '';
                            if (preg_match('/Tháng\s+(\d+)\s*-\s*(\d+)/i', $p['months'] ?? '', $m)) {
                                $cMStart = $m[1]; $cMEnd = $m[2];
                            } elseif (preg_match('/Tháng\s+(\d+)/i', $p['months'] ?? '', $m)) {
                                $cMStart = $m[1]; $cMEnd = $m[1];
                            } elseif (preg_match('/Từ tháng\s+(\d+)/i', $p['months'] ?? '', $m)) {
                                $cMStart = $m[1];
                            } elseif (preg_match('/Đến tháng\s+(\d+)/i', $p['months'] ?? '', $m)) {
                                $cMEnd = $m[1];
                            }
                        ?>
                        <div class="d-flex align-items-center gap-2">
                            <select name="month_start" class="form-select">
                                <option value="">-- Từ tháng --</option>
                                <?php for($i=1; $i<=12; $i++): ?>
                                    <option value="<?= $i ?>" <?= $cMStart == $i ? 'selected' : '' ?>>Tháng <?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                            <span style="color:var(--text-muted);font-weight:600">-</span>
                            <select name="month_end" class="form-select">
                                <option value="">-- Đến tháng --</option>
                                <?php for($i=1; $i<=12; $i++): ?>
                                    <option value="<?= $i ?>" <?= $cMEnd == $i ? 'selected' : '' ?>>Tháng <?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Image -->
        <div class="admin-panel mb-4">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-image"></i> Ảnh/Video sản phẩm</div>
            </div>
            <div class="admin-panel-body">
                <?php if (!empty($p['image'])): ?>
                    <div style="position:relative;display:inline-block;width:100%;">
                        <?= getMediaHtml($p['image'], 'img-fluid mb-2', 'border-radius:10px;max-height:150px;width:100%;object-fit:cover') ?>
                        <label style="position:absolute;bottom:10px;left:0;right:0;background:rgba(0,0,0,0.6);text-align:center;color:#fff;font-size:.8rem;padding:4px;cursor:pointer">
                            <input type="checkbox" name="delete_image" value="1"> Xóa ảnh này
                        </label>
                    </div>
                <?php endif; ?>
                <div class="mt-2">
                    <label class="form-label" style="font-size:0.85rem;">Tải lên từ máy của bạn</label>
                    <input type="file" name="image" class="form-control" accept="image/*,video/mp4" id="imgInput" onchange="previewImg(this)">
                    <img id="imgPreview" src="" alt="" style="display:none;width:100%;border-radius:10px;margin-top:.5rem;max-height:150px;object-fit:cover">
                </div>
            </div>
        </div>

        <!-- Image URL -->
        <div class="admin-panel mb-4">
            <div class="admin-panel-header">
                <div class="admin-panel-title">
                    <i class="bi bi-link-45deg" style="font-size:1.2rem;margin-right:.2rem;"></i> Link ảnh/video/youtube
                </div>
            </div>
            <div class="admin-panel-body">
                <?php if (!empty($p['video_url'])): ?>
                    <?= getMediaHtml($p['video_url'], 'img-fluid mb-3', 'border-radius:10px;max-height:150px;width:100%;object-fit:cover') ?>
                <?php endif; ?>
                <div>
                    <label class="form-label" style="font-size:0.85rem;">Nhập đường link (URL) ảnh/video/youtube</label>
                    <input type="url" name="video_url" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($p['video_url']) ?>">
                </div>
            </div>
        </div>


        <!-- Gallery Images -->
        <div class="admin-panel mb-4">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-images"></i> Album ảnh phụ</div>
            </div>
            <div class="admin-panel-body">
                <?php
                $galleryImgs = json_decode($p['gallery'] ?? '[]', true) ?: [];
                if (!empty($galleryImgs)): ?>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem">
                        <?php foreach($galleryImgs as $gImg): ?>
                            <div style="position:relative;width:80px;height:80px;border-radius:8px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 1px 3px rgba(0,0,0,.1);background:#000;">
                                <?php if (strtolower(pathinfo($gImg, PATHINFO_EXTENSION)) === 'mp4'): ?>
                                    <video src="<?= BASE_URL ?>assets/images/products/<?= htmlspecialchars($gImg) ?>" style="width:100%;height:100%;object-fit:cover" muted></video>
                                    <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);color:#fff;opacity:0.8;font-size:1.2rem;"><i class="bi bi-play-circle-fill"></i></div>
                                <?php else: ?>
                                    <img src="<?= BASE_URL ?>assets/images/products/<?= htmlspecialchars($gImg) ?>" style="width:100%;height:100%;object-fit:cover">
                                <?php endif; ?>
                                <label style="position:absolute;bottom:0;left:0;right:0;background:rgba(0,0,0,0.6);text-align:center;color:#fff;font-size:.7rem;padding:2px;cursor:pointer">
                                    <input type="checkbox" name="remove_gallery[]" value="<?= htmlspecialchars($gImg) ?>"> Xóa
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <input type="hidden" name="current_gallery" value="<?= htmlspecialchars($p['gallery'] ?? '[]') ?>">
                <label class="form-label" style="font-size:.8rem;color:var(--text-muted)">Tải lên nhiều ảnh/video (Bôi đen hoặc giữ Ctrl để chọn nhiều)</label>
                <input type="file" name="gallery_images[]" class="form-control" accept="image/*,video/mp4" multiple>
            </div>
        </div>

        <button type="submit" class="btn-admin btn-admin-green w-100" style="justify-content:center;padding:.7rem">
            <i class="bi bi-check-lg"></i>
            <?= $action==='create' ? 'Thêm sản phẩm' : 'Cập nhật sản phẩm' ?>
        </button>
    </div>
</div>
</form>

<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<script>
CKEDITOR.replace('prodDesc');

document.querySelectorAll('select[name="month_start"], select[name="month_end"]').forEach(sel => {
    sel.addEventListener('change', () => {
        let mStart = parseInt(document.querySelector('select[name="month_start"]').value || 0);
        let mEnd = parseInt(document.querySelector('select[name="month_end"]').value || 0);
        let m = mStart > 0 ? mStart : mEnd;
        let seasonSelect = document.querySelector('select[name="season"]');
        if (m > 0) {
            if (m >= 1 && m <= 3) seasonSelect.value = 'Mùa xuân';
            else if (m >= 4 && m <= 6) seasonSelect.value = 'Mùa hạ';
            else if (m >= 7 && m <= 9) seasonSelect.value = 'Mùa thu';
            else if (m >= 10 && m <= 12) seasonSelect.value = 'Mùa đông';
        } else {
            seasonSelect.value = 'Quanh năm';
        }
    });
});

function pAutoSlug(v) {
    if (document.getElementById('pSlug').dataset.manual) return;
    const map = {'á':'a','à':'a','ả':'a','ã':'a','ạ':'a','ă':'a','ắ':'a','ặ':'a','ằ':'a','ẳ':'a','ẵ':'a','â':'a','ấ':'a','ầ':'a','ẩ':'a','ẫ':'a','ậ':'a','đ':'d','é':'e','è':'e','ẻ':'e','ẽ':'e','ẹ':'e','ê':'e','ế':'e','ề':'e','ể':'e','ễ':'e','ệ':'e','í':'i','ì':'i','ỉ':'i','ĩ':'i','ị':'i','ó':'o','ò':'o','ỏ':'o','õ':'o','ọ':'o','ô':'o','ố':'o','ồ':'o','ổ':'o','ỗ':'o','ộ':'o','ơ':'o','ớ':'o','ờ':'o','ở':'o','ỡ':'o','ợ':'o','ú':'u','ù':'u','ủ':'u','ũ':'u','ụ':'u','ư':'u','ứ':'u','ừ':'u','ử':'u','ữ':'u','ự':'u','ý':'y','ỳ':'y','ỷ':'y','ỹ':'y','ỵ':'y'};
    let s = v.toLowerCase().split('').map(c => map[c]||c).join('').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
    document.getElementById('pSlug').value = s;
}
document.getElementById('pSlug').addEventListener('input', function(){ this.dataset.manual='1'; });
function previewImg(input) {
    if (input.files && input.files[0]) {
        let reader = new FileReader();
        reader.onload = e => { let img = document.getElementById('imgPreview'); img.src = e.target.result; img.style.display='block'; };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php
    include __DIR__ . '/footer.php'; exit;
}

// ── List view ────────────────────────────────────────────
// Bộ lọc tìm kiếm
$search  = trim($_GET['q'] ?? '');
$catFilter = (int)($_GET['cat'] ?? 0);
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$filter  = $_GET['filter'] ?? '';

$where = 'WHERE 1=1';
$params = [];
if ($search !== '') { $where .= ' AND p.name LIKE ?'; $params[] = "%$search%"; }

if ($catFilter > 0) {
    $where .= ' AND p.category_id = ?';
    $params[] = $catFilter;
}
// Luôn loại trừ cat 6 (Phụ kiện) vì chúng có bảng riêng
$where .= ' AND p.category_id NOT IN (6)';

if ($filter === 'deleted') {
    $where .= ' AND p.is_deleted = 1';
} else {
    $where .= ' AND p.is_deleted = 0';
}

$cntTrash = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_deleted=1 AND category_id NOT IN (6)")->fetchColumn();

// Đếm riêng để phân trang
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where"); $cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT p.*,c.name AS cat_name FROM products p JOIN categories c ON p.category_id=c.id $where ORDER BY p.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0"><?= $filter === 'deleted' ? 'Thùng rác sản phẩm' : ($page_title ?? 'Sản phẩm') ?></h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0"><?= $filter === 'deleted' ? "Có $total sản phẩm đã xóa" : "Tổng $total sản phẩm đang hoạt động" ?></p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($filter === 'deleted'): ?>
            <a href="products.php" class="btn-admin btn-admin-outline">
                <i class="bi bi-arrow-left"></i> Quay lại danh sách
            </a>
        <?php else: ?>
            <a href="?filter=deleted" class="btn-admin <?= $cntTrash > 0 ? 'btn-admin-red' : 'btn-admin-outline' ?>">
                <i class="bi bi-trash"></i> Thùng rác (<?= $cntTrash ?>)
            </a>
            <a href="?action=create" class="btn-admin btn-admin-green">
                <i class="bi bi-plus-lg"></i> Thêm <?= strtolower($page_title ?? 'sản phẩm') ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show mb-3">
        <?php 
            if ($_GET['success'] === 'deleted') echo 'Đã chuyển sản phẩm vào thùng rác!';
            elseif ($_GET['success'] === 'restored') echo 'Đã khôi phục sản phẩm thành công!';
            elseif ($_GET['success'] === 'forced_deleted') echo 'Đã xóa vĩnh viễn sản phẩm khỏi hệ thống!';
            else echo 'Lưu thành công!';
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filter bar -->
<div class="admin-panel mb-4">
    <div class="admin-panel-body" style="padding:.85rem 1.25rem">
        <form method="get" class="d-flex gap-3 flex-wrap align-items-end">
            <?php if ($filter === 'deleted'): ?>
                <input type="hidden" name="filter" value="deleted">
            <?php endif; ?>
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" name="q" class="form-control" placeholder="Tìm sản phẩm..." value="<?= htmlspecialchars($search) ?>" style="width:240px">
            </div>
            <?php if (!isset($fixed_cat)): ?>
            <div>
                <select name="cat" class="form-select" style="width:200px">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $catFilter==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <button type="submit" class="btn-admin btn-admin-green"><i class="bi bi-funnel"></i> Lọc</button>
            <?php if ($search || $catFilter): ?>
                <a href="<?= basename($_SERVER['PHP_SELF']) ?><?= $filter === 'deleted' ? '?filter=deleted' : '' ?>" class="btn-admin btn-admin-outline"><i class="bi bi-x"></i> Xóa lọc</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="admin-panel">
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr>
                <th>ID</th><th>Hình</th><th>Tên sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Tồn kho</th><th>Ngày tạo</th><th></th>
            </tr></thead>
            <tbody>
            <?php if (empty($products)): ?>
                <tr><td colspan="8" style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.4"></i>
                    Không có sản phẩm nào
                </td></tr>
            <?php else: ?>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><span style="font-weight:700;color:var(--text-muted)">#<?= $p['id'] ?></span></td>
                    <td>
                        <?php if ($p['image']): ?>
                            <?= getMediaHtml($p['image'], '', 'border-radius:8px;object-fit:cover;max-height:48px', '48', '48', true) ?>
                        <?php else: ?>
                            <div style="width:48px;height:48px;background:#f1f5f9;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#cbd5e1">
                                <i class="bi bi-image"></i>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
                        <small style="color:var(--text-muted)">Đơn vị: <?= htmlspecialchars($p['unit']) ?> | Mùa: <?= htmlspecialchars($p['season'] ?? 'Quanh năm') ?></small>
                    </td>
                    <td><span style="background:#f0fdf4;color:#16a34a;font-size:.73rem;padding:.2rem .6rem;border-radius:999px;font-weight:600"><?= htmlspecialchars($p['cat_name']) ?></span></td>
                    <td>
                        <?php if ($p['sale_price'] > 0): ?>
                            <span style="font-weight:700;color:#ef4444"><?= number_format($p['sale_price'],0,',','.') ?>đ</span><br>
                            <span style="text-decoration:line-through;color:var(--text-muted);font-size:.78rem"><?= number_format($p['price'],0,',','.') ?>đ</span>
                        <?php else: ?>
                            <span style="font-weight:700"><?= number_format($p['price'],0,',','.') ?>đ</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($p['stock'] > 0): ?>
                            <span class="badge-status badge-in-stock"><?= $p['stock'] ?></span>
                        <?php else: ?>
                            <span class="badge-status badge-out-stock">Hết hàng</span>
                        <?php endif; ?>
                    </td>
                    <td style="color:var(--text-muted);font-size:.78rem"><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <?php if ($filter === 'deleted'): ?>
                                <a href="?action=restore&id=<?= $p['id'] ?>" class="btn-admin btn-admin-green btn-admin-sm" title="Khôi phục sản phẩm">
                                    <i class="bi bi-arrow-counterclockwise"></i> Khôi phục
                                </a>
                                <a href="?action=force_delete&id=<?= $p['id'] ?>"
                                   class="btn-admin btn-admin-red btn-admin-sm" title="Xóa vĩnh viễn"
                                   onclick="return confirm('Bạn có chắc chắn muốn xóa VĨNH VIỄN sản phẩm «<?= htmlspecialchars(addslashes($p['name'])) ?>»? Hành động này không thể hoàn tác!')">
                                    <i class="bi bi-trash"></i> Xóa vĩnh viễn
                                </a>
                            <?php else: ?>
                                <a href="?action=edit&id=<?= $p['id'] ?>" class="btn-admin btn-admin-blue btn-admin-sm" title="Chỉnh sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="?action=delete&id=<?= $p['id'] ?>"
                                   class="btn-admin btn-admin-red btn-admin-sm" title="Xóa"
                                   onclick="return confirm('Xóa <?= strtolower($page_title ?? 'sản phẩm') ?> «<?= htmlspecialchars(addslashes($p['name'])) ?>»?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div style="padding:1rem 1.5rem;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
        <span style="color:var(--text-muted);font-size:.82rem">Trang <?= $page ?> / <?= $pages ?></span>
        <div class="d-flex gap-1">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
                   class="btn-admin btn-admin-sm <?= $i==$page ? 'btn-admin-green' : 'btn-admin-outline' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>

