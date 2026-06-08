<?php
require_once __DIR__ . '/header.php';

$errors = [];
$success = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM banners WHERE id=?")->execute([$id]);
    header('Location: banners.php?success=1');
    exit;
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $style_type = $_POST['style_type'] ?? 'green';
    $tag_text = trim($_POST['tag_text'] ?? '');
    $title_main = trim($_POST['title_main'] ?? '');
    $title_highlight = trim($_POST['title_highlight'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $btn_text = trim($_POST['btn_text'] ?? '');
    $btn_link = trim($_POST['btn_link'] ?? '');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Image Handling
    $image = $_POST['current_image'] ?? '';
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg','jpeg','png','webp','gif','avif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $newName = uniqid('banner_') . '.' . $ext;
            $uploadPath = __DIR__ . '/../assets/images/products/';
            if(!is_dir($uploadPath)) mkdir($uploadPath, 0777, true);
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath . $newName);
            $image = BASE_URL . "assets/images/products/" . $newName; 
        }
    } else {
        if (!empty($_POST['image_url'])) {
            $image = trim($_POST['image_url']);
        }
    }

    if (empty($title_main)) $errors[] = "Tiêu đề chính không được để trống.";
    
    if (empty($errors)) {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE banners SET style_type=?, tag_text=?, title_main=?, title_highlight=?, description=?, btn_text=?, btn_link=?, image=?, sort_order=?, is_active=? WHERE id=?");
            $stmt->execute([$style_type, $tag_text, $title_main, $title_highlight, $description, $btn_text, $btn_link, $image, $sort_order, $is_active, $id]);
            header('Location: banners.php?success=2');
            exit;
        } else {
            $stmt = $pdo->prepare("INSERT INTO banners (style_type, tag_text, title_main, title_highlight, description, btn_text, btn_link, image, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$style_type, $tag_text, $title_main, $title_highlight, $description, $btn_text, $btn_link, $image, $sort_order, $is_active]);
            header('Location: banners.php?success=3');
            exit;
        }
    }
}

if (($_GET['success'] ?? 0) == 1) $success = "Đã xóa banner thành công.";
elseif (($_GET['success'] ?? 0) == 2) $success = "Đã cập nhật banner thành công.";
elseif (($_GET['success'] ?? 0) == 3) $success = "Đã thêm banner mới thành công.";

$banners = $pdo->query("SELECT * FROM banners ORDER BY sort_order ASC, id DESC")->fetchAll();
$editBanner = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM banners WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editBanner = $stmt->fetch();
}
?>

<div class="row g-4">
    <div class="col-lg-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0" style="font-weight:800;color:var(--text-main)"><i class="bi bi-images" style="color:var(--accent)"></i> Quản lý Banner Trang chủ</h5>
            <?php if ($editBanner): ?>
            <a href="banners.php" class="btn-admin btn-admin-outline"><i class="bi bi-plus-lg"></i> Thêm mới</a>
            <?php endif; ?>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success d-flex align-items-center gap-2" style="border-radius:12px;border:none;background:#f0fdf4;color:#16a34a;font-size:.85rem;font-weight:600">
                <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger" style="border-radius:12px;border:none;background:#fef2f2;color:#dc2626;font-size:.85rem;font-weight:600">
                <?php foreach($errors as $e) echo "<div><i class='bi bi-exclamation-triangle-fill'></i> ".htmlspecialchars($e)."</div>"; ?>
            </div>
        <?php endif; ?>

        <div class="admin-panel mb-4">
            <div class="admin-panel-header">
                <div class="admin-panel-title">
                    <i class="bi <?= $editBanner ? 'bi-pencil-square' : 'bi-plus-circle' ?>" style="margin-right:5px"></i>
                    <?= $editBanner ? 'Sửa Banner #'.$editBanner['id'] : 'Thêm Banner Dạng Mới' ?>
                </div>
            </div>
            <div class="admin-panel-body">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $editBanner['id'] ?? '' ?>">
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($editBanner['image'] ?? '') ?>">
                    
                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label">Phong cách màu</label>
                            <select name="style_type" class="form-select">
                                <option value="green" <?= ($editBanner['style_type'] ?? '') === 'green' ? 'selected' : '' ?>>Màu Xanh (Green)</option>
                                <option value="orange" <?= ($editBanner['style_type'] ?? '') === 'orange' ? 'selected' : '' ?>>Màu Cam (Orange)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tab nhỏ (VD: Ưu đãi mùa hè)</label>
                            <input type="text" name="tag_text" class="form-control" value="<?= htmlspecialchars($editBanner['tag_text'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tiêu đề chính <span style="color:red">*</span></label>
                            <input type="text" name="title_main" class="form-control" required value="<?= htmlspecialchars($editBanner['title_main'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Đoạn nổi bật (VD: giảm 30%)</label>
                            <input type="text" name="title_highlight" class="form-control" value="<?= htmlspecialchars($editBanner['title_highlight'] ?? '') ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Mô tả ngắn</label>
                            <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($editBanner['description'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label">Chữ trên nút (Nút 1)</label>
                                    <input type="text" name="btn_text" class="form-control" value="<?= htmlspecialchars($editBanner['btn_text'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Link tải trang (Nút 1)</label>
                                    <input type="text" name="btn_link" class="form-control" value="<?= htmlspecialchars($editBanner['btn_link'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tải lên Ảnh Banner (Hoặc điền URL)</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <input type="url" name="image_url" class="form-control mt-2" placeholder="Hoặc HTTP URL của ảnh..." value="<?= htmlspecialchars($editBanner['image'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Thứ tự ưu tiên</label>
                            <input type="number" name="sort_order" class="form-control" value="<?= htmlspecialchars($editBanner['sort_order'] ?? '0') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Trạng thái (Bật/Tắt)</label><br>
                            <label style="margin-top:.4rem;font-weight:600;display:flex;align-items:center;gap:.5rem">
                                <input type="checkbox" name="is_active" value="1" <?= (!isset($editBanner) || $editBanner['is_active']) ? 'checked' : '' ?> style="width:20px;height:20px;accent-color:var(--accent)"> Hiển thị
                            </label>
                        </div>
                        <div class="col-md-6" style="display:flex;align-items:flex-end">
                            <button class="btn-admin btn-admin-green w-100" type="submit" style="padding:.75rem">
                                <i class="bi bi-save"></i> <?= $editBanner ? 'Lưu cập nhật' : 'Tạo mới Banner' ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-list-ul"></i> Danh sách Banner Trang Chủ</div>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Ảnh</th>
                            <th>Nội dung</th>
                            <th>Màu & Vị trí</th>
                            <th>Trạng thái</th>
                            <th style="text-align:right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($banners)): ?>
                            <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:2rem">Chưa có banner nào</td></tr>
                        <?php endif; ?>
                        <?php foreach($banners as $b): ?>
                        <tr style="<?= $b['id'] == ($editBanner['id']??0) ? 'background:#f0fdf4;' : '' ?>">
                            <td>
                                <img src="<?= htmlspecialchars($b['image']) ?>" style="width:120px;height:60px;object-fit:cover;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,.1);" alt="img">
                            </td>
                            <td>
                                <div style="font-weight:700"><?= htmlspecialchars($b['title_main']) ?> <span style="color:var(--accent)"><?= htmlspecialchars($b['title_highlight']) ?></span></div>
                                <div style="font-size:.78rem;color:var(--text-muted);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;max-width:300px;"><?= htmlspecialchars($b['description']) ?></div>
                            </td>
                            <td>
                                <div><strong style="color:<?= $b['style_type']==='orange'?'#f97316':'#22c55e' ?>"><?= strtoupper($b['style_type']) ?></strong></div>
                                <div style="font-size:.8rem;color:var(--text-muted)">Thứ tự: <strong><?= $b['sort_order'] ?></strong></div>
                            </td>
                            <td>
                                <?= $b['is_active'] ? '<span class="badge-status badge-approved">Đang hiển thị</span>' : '<span class="badge-status badge-cancelled">Bị ẩn</span>' ?>
                            </td>
                            <td style="text-align:right">
                                <a href="banners.php?edit=<?= $b['id'] ?>" class="btn-admin btn-admin-sm btn-admin-outline" title="Sửa"><i class="bi bi-pencil"></i></a>
                                <a href="banners.php?delete=<?= $b['id'] ?>" class="btn-admin btn-admin-sm btn-admin-red" onclick="return confirm('Xóa banner này?')" title="Xóa"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
