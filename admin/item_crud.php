<?php
require_once __DIR__ . '/auth.php';

// $table, $page_title, $back_url, $default_unit phải được set trước khi require file này

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];

// ── Delete ──
if ($action === 'delete' && $id > 0) {
    $pdo->prepare("DELETE FROM `$table` WHERE id=?")->execute([$id]);
    header("Location: $back_url?success=deleted"); exit;
}

// ── Save ──
if (in_array($action, ['create','edit']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
        $errors[] = 'Dung lượng file tải lên quá lớn.';
    }
    $name      = trim($_POST['name'] ?? '');
    $slug      = trim($_POST['slug'] ?? '');
    $price     = (float)($_POST['price'] ?? 0);
    $desc      = $_POST['description'] ?? '';
    $costPrice = (float)($_POST['cost_price'] ?? 0);
    $salePrice = (isset($_POST['sale_price']) && $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null);
    $stock     = (int)($_POST['stock'] ?? 0);
    $unit      = trim($_POST['unit'] ?? $default_unit);
    $season    = trim($_POST['season'] ?? 'Quanh năm');
    $videoUrl  = trim($_POST['video_url'] ?? '');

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

    if ($name === '' || $price <= 0) $errors[] = 'Vui lòng nhập tên và giá hợp lệ.';
    if ($slug === '') $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));

    $imgName    = null;
    $deleteImage = isset($_POST['delete_image']) && $_POST['delete_image'] === '1';

    if (!empty($_FILES['image']['name'])) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Lỗi upload ảnh (Mã lỗi: ' . $_FILES['image']['error'] . ').';
        } else {
            $dir = __DIR__ . '/../assets/images/products/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp','avif','mp4'])) {
                $errors[] = 'Định dạng ảnh không hợp lệ.';
            } else {
                $imgName = 'prod_' . uniqid() . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $dir . $imgName)) $errors[] = 'Lỗi khi lưu ảnh.';
            }
        }
    }

    if (!$errors) {
        $gallery    = $_POST['current_gallery'] ?? '[]';
        $galleryArr = json_decode($gallery, true) ?: [];
        foreach ($_POST['remove_gallery'] ?? [] as $rmImg) {
            if (($key = array_search($rmImg, $galleryArr)) !== false) unset($galleryArr[$key]);
        }
        if (!empty($_FILES['gallery_images']['name'][0])) {
            $dirG = __DIR__ . '/../assets/images/products/';
            foreach ($_FILES['gallery_images']['name'] as $k => $n) {
                if ($n && $_FILES['gallery_images']['error'][$k] === UPLOAD_ERR_OK) {
                    $ex = strtolower(pathinfo($n, PATHINFO_EXTENSION));
                    if (in_array($ex, ['jpg','jpeg','png','gif','webp','avif','mp4'])) {
                        $nn = 'gallery_' . uniqid() . '.' . $ex;
                        if (move_uploaded_file($_FILES['gallery_images']['tmp_name'][$k], $dirG . $nn)) $galleryArr[] = $nn;
                    }
                }
            }
        }
        $galleryJson = json_encode(array_values($galleryArr));

        if ($action === 'create') {
            if (isset($fixed_cat)) {
                $pdo->prepare("INSERT INTO `$table` (category_id,name,slug,price,cost_price,sale_price,description,image,video_url,gallery,stock,unit,season,months) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$fixed_cat,$name,$slug,$price,$costPrice,$salePrice,$desc,$imgName,$videoUrl,$galleryJson,$stock,$unit,$season,$months]);
            } else {
                $pdo->prepare("INSERT INTO `$table` (name,slug,price,cost_price,sale_price,description,image,video_url,gallery,stock,unit,season,months) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$name,$slug,$price,$costPrice,$salePrice,$desc,$imgName,$videoUrl,$galleryJson,$stock,$unit,$season,$months]);
            }
        } else {
            if ($imgName === null && !$deleteImage) {
                $old = $pdo->prepare("SELECT image FROM `$table` WHERE id=?"); $old->execute([$id]);
                $imgName = $old->fetchColumn();
            }
            if (isset($fixed_cat)) {
                $pdo->prepare("UPDATE `$table` SET category_id=?,name=?,slug=?,price=?,cost_price=?,sale_price=?,description=?,image=?,video_url=?,gallery=?,stock=?,unit=?,season=?,months=? WHERE id=?")
                    ->execute([$fixed_cat,$name,$slug,$price,$costPrice,$salePrice,$desc,$imgName,$videoUrl,$galleryJson,$stock,$unit,$season,$months,$id]);
            } else {
                $pdo->prepare("UPDATE `$table` SET name=?,slug=?,price=?,cost_price=?,sale_price=?,description=?,image=?,video_url=?,gallery=?,stock=?,unit=?,season=?,months=? WHERE id=?")
                    ->execute([$name,$slug,$price,$costPrice,$salePrice,$desc,$imgName,$videoUrl,$galleryJson,$stock,$unit,$season,$months,$id]);
            }
        }
        header("Location: $back_url?success=1"); exit;
    }
}

include __DIR__ . '/header.php';

// ── FORM view ──
if (in_array($action, ['create','edit'])) {
    $p = ['name'=>'','slug'=>'','price'=>'','cost_price'=>'','sale_price'=>'','description'=>'','image'=>'','video_url'=>'','gallery'=>'[]','stock'=>0,'unit'=>$default_unit,'season'=>'Quanh năm','months'=>''];
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id=?"); $stmt->execute([$id]);
        $p = $stmt->fetch() ?: $p;
    }
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0"><?= $action==='create' ? 'Thêm '.strtolower($page_title).' mới' : 'Chỉnh sửa '.strtolower($page_title) ?></h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0"><a href="<?= $back_url ?>" style="color:var(--text-muted)"><?= $page_title ?></a> / <?= $action==='create' ? 'Thêm mới' : 'Sửa #'.$id ?></p>
    </div>
    <a href="<?= $back_url ?>" class="btn-admin btn-admin-outline"><i class="bi bi-arrow-left"></i> Quay lại</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger mb-3"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-panel mb-4">
            <div class="admin-panel-header"><div class="admin-panel-title"><i class="bi bi-info-circle"></i> Thông tin cơ bản</div></div>
            <div class="admin-panel-body">
                <div class="mb-3">
                    <label class="form-label">Tên <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($p['name']) ?>" required id="pName" oninput="pAutoSlug(this.value)">
                </div>
                <div class="mb-3">
                    <label class="form-label">Slug (URL)</label>
                    <input type="text" name="slug" class="form-control" id="pSlug" value="<?= htmlspecialchars($p['slug']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mô tả</label>
                    <textarea name="description" id="prodDesc" class="form-control" rows="6"><?= htmlspecialchars($p['description']) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-panel mb-4">
            <div class="admin-panel-header"><div class="admin-panel-title"><i class="bi bi-tag"></i> Giá & Tồn kho</div></div>
            <div class="admin-panel-body">
                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label">Giá gốc <span class="text-danger">*</span></label>
                        <input type="number" name="price" step="1000" class="form-control" id="pPrice" value="<?= htmlspecialchars($p['price']) ?>" required>

                    </div>
                    <div class="col-6">
                        <label class="form-label">Giá vốn</label>
                        <input type="number" name="cost_price" step="1000" class="form-control" value="<?= htmlspecialchars($p['cost_price'] ?? '') ?>">
                        <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px">Để tính lợi nhuận</div>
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
                            <?php foreach (['Quanh năm','Mùa xuân','Mùa hạ','Mùa thu','Mùa đông'] as $s): ?>
                                <option value="<?= $s ?>" <?= ($p['season'] ?? '') == $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 mt-2">
                        <label class="form-label">Tháng có hàng</label>
                        <?php
                        $cMStart = ''; $cMEnd = '';
                        if (preg_match('/Tháng\s+(\d+)\s*-\s*(\d+)/i', $p['months'] ?? '', $m)) { $cMStart = $m[1]; $cMEnd = $m[2]; }
                        elseif (preg_match('/Tháng\s+(\d+)/i', $p['months'] ?? '', $m)) { $cMStart = $m[1]; $cMEnd = $m[1]; }
                        elseif (preg_match('/Từ tháng\s+(\d+)/i', $p['months'] ?? '', $m)) { $cMStart = $m[1]; }
                        elseif (preg_match('/Đến tháng\s+(\d+)/i', $p['months'] ?? '', $m)) { $cMEnd = $m[1]; }
                        ?>
                        <div class="d-flex align-items-center gap-2">
                            <select name="month_start" class="form-select">
                                <option value="">-- Từ tháng --</option>
                                <?php for($i=1;$i<=12;$i++): ?><option value="<?= $i ?>" <?= $cMStart==$i?'selected':'' ?>>Tháng <?= $i ?></option><?php endfor; ?>
                            </select>
                            <span style="color:var(--text-muted);font-weight:600">-</span>
                            <select name="month_end" class="form-select">
                                <option value="">-- Đến tháng --</option>
                                <?php for($i=1;$i<=12;$i++): ?><option value="<?= $i ?>" <?= $cMEnd==$i?'selected':'' ?>>Tháng <?= $i ?></option><?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-panel mb-4">
            <div class="admin-panel-header"><div class="admin-panel-title"><i class="bi bi-image"></i> Ảnh/Video</div></div>
            <div class="admin-panel-body">
                <?php if (!empty($p['image'])): ?>
                    <div style="position:relative;display:inline-block;width:100%;">
                        <?= getMediaHtml($p['image'], 'img-fluid mb-2', 'border-radius:10px;max-height:150px;width:100%;object-fit:cover') ?>
                        <label style="position:absolute;bottom:10px;left:0;right:0;background:rgba(0,0,0,0.6);text-align:center;color:#fff;font-size:.8rem;padding:4px;cursor:pointer">
                            <input type="checkbox" name="delete_image" value="1"> Xóa ảnh này
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" name="image" class="form-control mt-2" accept="image/*,video/mp4" id="imgInput" onchange="previewImg(this)">
                <img id="imgPreview" src="" alt="" style="display:none;width:100%;border-radius:10px;margin-top:.5rem;max-height:150px;object-fit:cover">
            </div>
        </div>

        <div class="admin-panel mb-4">
            <div class="admin-panel-header"><div class="admin-panel-title"><i class="bi bi-link-45deg"></i> Link ảnh/video/youtube</div></div>
            <div class="admin-panel-body">
                <?php if (!empty($p['video_url'])): ?>
                    <?= getMediaHtml($p['video_url'], 'img-fluid mb-3', 'border-radius:10px;max-height:150px;width:100%;object-fit:cover') ?>
                <?php endif; ?>
                <input type="url" name="video_url" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($p['video_url']) ?>">
            </div>
        </div>

        <div class="admin-panel mb-4">
            <div class="admin-panel-header"><div class="admin-panel-title"><i class="bi bi-images"></i> Album ảnh phụ</div></div>
            <div class="admin-panel-body">
                <?php $galleryImgs = json_decode($p['gallery'] ?? '[]', true) ?: [];
                if (!empty($galleryImgs)): ?>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem">
                        <?php foreach($galleryImgs as $gImg): ?>
                            <div style="position:relative;width:80px;height:80px;border-radius:8px;overflow:hidden;border:1px solid #e2e8f0;">
                                <?php if (strtolower(pathinfo($gImg, PATHINFO_EXTENSION)) === 'mp4'): ?>
                                    <video src="<?= BASE_URL ?>assets/images/products/<?= htmlspecialchars($gImg) ?>" style="width:100%;height:100%;object-fit:cover" muted></video>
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
                <input type="file" name="gallery_images[]" class="form-control" accept="image/*,video/mp4" multiple>
            </div>
        </div>

        <button type="submit" class="btn-admin btn-admin-green w-100" style="justify-content:center;padding:.7rem">
            <i class="bi bi-check-lg"></i> <?= $action==='create' ? 'Thêm '.$page_title : 'Cập nhật '.$page_title ?>
        </button>
    </div>
</div>
</form>

<script>
document.querySelectorAll('select[name="month_start"], select[name="month_end"]').forEach(sel => {
    sel.addEventListener('change', () => {
        let mStart = parseInt(document.querySelector('select[name="month_start"]').value || 0);
        let mEnd   = parseInt(document.querySelector('select[name="month_end"]').value || 0);
        let m = mStart > 0 ? mStart : mEnd;
        let ss = document.querySelector('select[name="season"]');
        if (m > 0) {
            if (m<=3) ss.value='Mùa xuân';
            else if (m<=6) ss.value='Mùa hạ';
            else if (m<=9) ss.value='Mùa thu';
            else ss.value='Mùa đông';
        } else { ss.value='Quanh năm'; }
    });
});

function pAutoSlug(v) {
    if (document.getElementById('pSlug').dataset.manual) return;
    const map={'á':'a','à':'a','ả':'a','ã':'a','ạ':'a','ă':'a','ắ':'a','ặ':'a','ằ':'a','ẳ':'a','ẵ':'a','â':'a','ấ':'a','ầ':'a','ẩ':'a','ẫ':'a','ậ':'a','đ':'d','é':'e','è':'e','ẻ':'e','ẽ':'e','ẹ':'e','ê':'e','ế':'e','ề':'e','ể':'e','ễ':'e','ệ':'e','í':'i','ì':'i','ỉ':'i','ĩ':'i','ị':'i','ó':'o','ò':'o','ỏ':'o','õ':'o','ọ':'o','ô':'o','ố':'o','ồ':'o','ổ':'o','ỗ':'o','ộ':'o','ơ':'o','ớ':'o','ờ':'o','ở':'o','ỡ':'o','ợ':'o','ú':'u','ù':'u','ủ':'u','ũ':'u','ụ':'u','ư':'u','ứ':'u','ừ':'u','ử':'u','ữ':'u','ự':'u','ý':'y','ỳ':'y','ỷ':'y','ỹ':'y','ỵ':'y'};
    let s = v.toLowerCase().split('').map(c=>map[c]||c).join('').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
    document.getElementById('pSlug').value = s;
}
document.getElementById('pSlug').addEventListener('input', function(){ this.dataset.manual='1'; });
function previewImg(input) {
    if (input.files && input.files[0]) {
        let reader = new FileReader();
        reader.onload = e => { let img=document.getElementById('imgPreview'); img.src=e.target.result; img.style.display='block'; };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
<?php
    include __DIR__ . '/footer.php'; exit;
}

// ── List view ──
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where  = 'WHERE 1=1';
$params = [];
if (isset($fixed_cat) && $fixed_cat > 0) {
    $where .= ' AND category_id = ?';
    $params[] = $fixed_cat;
}
if ($search !== '') { $where .= ' AND name LIKE ?'; $params[] = "%$search%"; }

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` $where"); $cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

// Đếm tổng tồn kho
$totalStock = 0;
$stStmt = $pdo->prepare("SELECT COALESCE(SUM(stock),0) FROM `$table` $where");
$stStmt->execute($stockParams ?? $params);
$totalStock = (int)$stStmt->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM `$table` $where ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$items = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0"><?= $page_title ?></h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0">
            Tổng <?= $total ?> <?= strtolower($page_title) ?>
        </p>
    </div>
    <a href="?action=create" class="btn-admin btn-admin-green"><i class="bi bi-plus-lg"></i> Thêm <?= strtolower($page_title) ?></a>
</div>

<?php if (!empty($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show mb-3">Lưu thành công! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="admin-panel mb-4">
    <div class="admin-panel-body" style="padding:.85rem 1.25rem">
        <form method="get" class="d-flex gap-3 align-items-end">
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" name="q" class="form-control" placeholder="Tìm <?= strtolower($page_title) ?>..." value="<?= htmlspecialchars($search) ?>" style="width:240px">
            </div>
            <button type="submit" class="btn-admin btn-admin-green"><i class="bi bi-funnel"></i> Lọc</button>
            <?php if ($search): ?><a href="<?= $back_url ?>" class="btn-admin btn-admin-outline"><i class="bi bi-x"></i> Xóa lọc</a><?php endif; ?>
        </form>
    </div>
</div>

<div class="admin-panel">
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr>
                <th>ID</th><th>Hình</th><th>Tên</th><th>Giá</th><th>Tồn kho</th><th>Ngày tạo</th><th></th>
            </tr></thead>
            <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="7" style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.4"></i>
                    Không có <?= strtolower($page_title) ?> nào
                </td></tr>
            <?php else: ?>
            <?php foreach ($items as $p): ?>
                <tr>
                    <td><span style="font-weight:700;color:var(--text-muted)">#<?= $p['id'] ?></span></td>
                    <td>
                        <?php if ($p['image']): ?>
                            <?= getMediaHtml($p['image'], '', 'border-radius:8px;object-fit:cover;max-height:48px', '48', '48', true) ?>
                        <?php else: ?>
                            <div style="width:48px;height:48px;background:#f1f5f9;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#cbd5e1"><i class="bi bi-image"></i></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
                        <small style="color:var(--text-muted)">Đơn vị: <?= htmlspecialchars($p['unit']) ?></small>
                    </td>
                    <td>
                        <?php if (isset($p['sale_price']) && (float)$p['sale_price'] > 0 && (float)$p['sale_price'] < (float)$p['price']): ?>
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
                            <a href="?action=edit&id=<?= $p['id'] ?>" class="btn-admin btn-admin-blue btn-admin-sm"><i class="bi bi-pencil"></i></a>
                            <a href="?action=delete&id=<?= $p['id'] ?>"
                               class="btn-admin btn-admin-red btn-admin-sm"
                               onclick="return confirm('Xóa «<?= htmlspecialchars(addslashes($p['name'])) ?>»?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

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
