<?php
require_once __DIR__ . '/auth.php';

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];
$success = '';

// ── Delete ─────────────────────────────────────────────
if ($action === 'delete' && $id > 0) {
    try {
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        $success = 'Đã xóa danh mục.';
    } catch (Exception $e) {
        $success = 'Không thể xóa (có sản phẩm liên kết).';
    }
    $action = 'list';
}

// ── Save (create/edit) ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if ($name === '') $errors[] = 'Vui lòng nhập tên danh mục.';
    if ($slug === '') $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));

    if (!$errors) {
        if ($id > 0) {
            $pdo->prepare("UPDATE categories SET name=?,slug=?,description=? WHERE id=?")
                ->execute([$name, $slug, $desc, $id]);
        } else {
            $pdo->prepare("INSERT INTO categories (name,slug,description) VALUES (?,?,?)")
                ->execute([$name, $slug, $desc]);
        }
        header('Location: categories.php?success=1'); exit;
    }
    $action = ($id > 0) ? 'edit' : 'create';
}

if ($action === 'edit' && $id > 0) {
    $cat = $pdo->prepare("SELECT * FROM categories WHERE id=?");
    $cat->execute([$id]); $cat = $cat->fetch();
    if (!$cat) { header('Location: categories.php'); exit; }
}

$cats = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id ORDER BY c.id DESC
")->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0">Danh mục sản phẩm</h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0">Quản lý các danh mục hoa quả</p>
    </div>
    <a href="categories.php?action=create" class="btn-admin btn-admin-green">
        <i class="bi bi-plus-lg"></i> Thêm danh mục
    </a>
</div>

<?php if (!empty($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Lưu thành công! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if (in_array($action, ['create','edit'])): ?>
    <!-- FORM -->
    <div class="admin-panel mb-4" style="max-width:600px">
        <div class="admin-panel-header">
            <div class="admin-panel-title">
                <i class="bi bi-<?= $action==='create' ? 'plus-circle' : 'pencil' ?>"></i>
                <?= $action==='create' ? 'Thêm danh mục mới' : 'Chỉnh sửa danh mục' ?>
            </div>
        </div>
        <div class="admin-panel-body">
            <?php if ($errors): ?>
                <div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="mb-3">
                    <label class="form-label">Tên danh mục <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control"
                           value="<?= htmlspecialchars($cat['name'] ?? '') ?>" required
                           oninput="autoSlug(this.value)" id="catName">
                </div>
                <div class="mb-3">
                    <label class="form-label">Slug (URL)</label>
                    <input type="text" name="slug" class="form-control" id="catSlug"
                           value="<?= htmlspecialchars($cat['slug'] ?? '') ?>">
                    <div class="form-text">Tự động tạo từ tên. Chỉ gồm chữ thường, số và dấu gạch ngang.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mô tả</label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($cat['description'] ?? '') ?></textarea>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn-admin btn-admin-green">
                        <i class="bi bi-check-lg"></i> <?= $action==='create' ? 'Thêm mới' : 'Cập nhật' ?>
                    </button>
                    <a href="categories.php" class="btn-admin btn-admin-outline">Hủy</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- LIST TABLE -->
<div class="admin-panel">
    <div class="admin-panel-header">
        <div class="admin-panel-title"><i class="bi bi-grid-3x3-gap"></i> Danh sách danh mục (<?= count($cats) ?>)</div>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr>
                <th>ID</th><th>Tên danh mục</th><th>Slug</th><th>Mô tả</th><th>Sản phẩm</th><th>Ngày tạo</th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($cats as $c): ?>
                <tr>
                    <td><span style="font-weight:700;color:var(--text-muted)">#<?= $c['id'] ?></span></td>
                    <td style="font-weight:600"><?= htmlspecialchars($c['name']) ?></td>
                    <td><code style="font-size:.78rem;color:#6366f1"><?= htmlspecialchars($c['slug']) ?></code></td>
                    <td style="color:var(--text-muted);max-width:200px;font-size:.82rem"><?= htmlspecialchars(mb_strimwidth($c['description'] ?? '', 0, 60, '…')) ?></td>
                    <td>
                        <span class="badge-status badge-<?= $c['product_count']>0?'approved':'out-stock' ?>"><?= $c['product_count'] ?> sản phẩm</span>
                    </td>
                    <td style="color:var(--text-muted);font-size:.78rem"><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="categories.php?action=edit&id=<?= $c['id'] ?>" class="btn-admin btn-admin-blue btn-admin-sm">
                                <i class="bi bi-pencil"></i> Sửa
                            </a>
                            <a href="categories.php?action=delete&id=<?= $c['id'] ?>"
                               class="btn-admin btn-admin-red btn-admin-sm"
                               onclick="return confirm('Xóa danh mục «<?= htmlspecialchars($c['name']) ?>»?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function autoSlug(v) {
    if (document.getElementById('catSlug').dataset.manual) return;
    // Basic Vietnamese romanization
    const map = {'á':'a','à':'a','ả':'a','ã':'a','ạ':'a','ă':'a','ắ':'a','ặ':'a','ằ':'a','ẳ':'a','ẵ':'a','â':'a','ấ':'a','ầ':'a','ẩ':'a','ẫ':'a','ậ':'a','đ':'d','é':'e','è':'e','ẻ':'e','ẽ':'e','ẹ':'e','ê':'e','ế':'e','ề':'e','ể':'e','ễ':'e','ệ':'e','í':'i','ì':'i','ỉ':'i','ĩ':'i','ị':'i','ó':'o','ò':'o','ỏ':'o','õ':'o','ọ':'o','ô':'o','ố':'o','ồ':'o','ổ':'o','ỗ':'o','ộ':'o','ơ':'o','ớ':'o','ờ':'o','ở':'o','ỡ':'o','ợ':'o','ú':'u','ù':'u','ủ':'u','ũ':'u','ụ':'u','ư':'u','ứ':'u','ừ':'u','ử':'u','ữ':'u','ự':'u','ý':'y','ỳ':'y','ỷ':'y','ỹ':'y','ỵ':'y'};
    let s = v.toLowerCase().split('').map(c => map[c]||c).join('').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
    document.getElementById('catSlug').value = s;
}
document.getElementById('catSlug').addEventListener('input', function(){ this.dataset.manual = '1'; });
</script>

<?php include __DIR__ . '/footer.php'; ?>
