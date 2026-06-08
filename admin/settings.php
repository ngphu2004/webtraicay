<?php
require_once __DIR__ . '/auth.php';

$errors  = [];
$success = '';

// Tải thông tin admin hiện tại
$admin = $pdo->prepare("SELECT * FROM admin WHERE id=?"); $admin->execute([$_SESSION['admin_id']]); $admin = $admin->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tab = $_POST['tab'] ?? 'profile';

    if ($tab === 'profile') {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($name === '' || $email === '') $errors[] = 'Vui lòng nhập đầy đủ thông tin.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
        if (!$errors) {
            $pdo->prepare("UPDATE admin SET name=?,email=? WHERE id=?")->execute([$name,$email,$_SESSION['admin_id']]);
            $_SESSION['admin_name'] = $name;
            $success = 'Đã cập nhật thông tin tài khoản.';
            $admin['name'] = $name; $admin['email'] = $email;
        }
    }

    if ($tab === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        // Admin dùng MD5 theo code cũ
        if ($admin['password'] !== md5($current)) $errors[] = 'Mật khẩu hiện tại không đúng.';
        elseif (strlen($new) < 6) $errors[] = 'Mật khẩu mới phải ít nhất 6 ký tự.';
        elseif ($new !== $confirm) $errors[] = 'Mật khẩu nhập lại không khớp.';
        if (!$errors) {
            $pdo->prepare("UPDATE admin SET password=? WHERE id=?")->execute([md5($new),$_SESSION['admin_id']]);
            $success = 'Đã đổi mật khẩu thành công.';
        }
    }
}

$activeTab = $_GET['tab'] ?? 'profile';

include __DIR__ . '/header.php';
?>

<div class="mb-4">
    <h4 style="font-weight:800;margin:0">Cài đặt hệ thống</h4>
    <p style="color:var(--text-muted);font-size:.83rem;margin:0">Quản lý tài khoản và thông tin hệ thống</p>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left: navigation -->
    <div class="col-lg-3">
        <div class="admin-panel">
            <div style="padding:.5rem">
                <?php
                $settingsTabs = ['profile' => ['bi-person','Thông tin tài khoản'], 'password' => ['bi-lock','Đổi mật khẩu'], 'info' => ['bi-info-circle','Thông tin hệ thống']];
                foreach ($settingsTabs as $k => [$icon, $label]):
                ?>
                <a href="?tab=<?= $k ?>" style="display:flex;align-items:center;gap:.6rem;padding:.6rem .85rem;border-radius:9px;text-decoration:none;font-size:.875rem;font-weight:<?= $activeTab===$k?'700':'500' ?>;color:<?= $activeTab===$k?'var(--accent)':'var(--text-muted)' ?>;background:<?= $activeTab===$k?'rgba(34,197,94,.08)':'transparent' ?>;transition:all .2s">
                    <i class="bi <?= $icon ?>"></i> <?= $label ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Right: content -->
    <div class="col-lg-9">
        <?php if ($activeTab === 'profile'): ?>
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-person-circle"></i> Thông tin tài khoản</div>
            </div>
            <div class="admin-panel-body">
                <!-- Avatar -->
                <div style="display:flex;align-items:center;gap:1.25rem;margin-bottom:1.75rem;padding-bottom:1.25rem;border-bottom:1px solid var(--border)">
                    <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#22c55e,#16a34a);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.75rem;font-weight:800">
                        <?= strtoupper(mb_substr($admin['name'],0,1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:700;font-size:1.05rem"><?= htmlspecialchars($admin['name']) ?></div>
                        <div style="color:var(--text-muted);font-size:.85rem"><?= htmlspecialchars($admin['email']) ?></div>
                        <div style="margin-top:.25rem"><span class="badge-status badge-approved">Super Admin</span></div>
                    </div>
                </div>
                <form method="post">
                    <input type="hidden" name="tab" value="profile">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label">Tên hiển thị</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($admin['name']) ?>" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Email đăng nhập</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn-admin btn-admin-green"><i class="bi bi-check-lg"></i> Lưu thay đổi</button>
                    </div>
                </form>
            </div>
        </div>

        <?php elseif ($activeTab === 'password'): ?>
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-lock"></i> Đổi mật khẩu</div>
            </div>
            <div class="admin-panel-body" style="max-width:480px">
                <form method="post">
                    <input type="hidden" name="tab" value="password">
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu hiện tại</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu mới</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                        <div class="form-text">Tối thiểu 6 ký tự</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Xác nhận mật khẩu mới</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn-admin btn-admin-green"><i class="bi bi-lock-fill"></i> Đổi mật khẩu</button>
                </form>
            </div>
        </div>

        <?php elseif ($activeTab === 'info'): ?>
        <?php
        $pCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_deleted = 0")->fetchColumn();
        $oCount = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
        $uCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $cCount = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        ?>
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-info-circle"></i> Thông tin hệ thống</div>
            </div>
            <div class="admin-panel-body">
                <div class="row g-3">
                    <?php
                    $sysInfo = [
                        ['PHP Version', phpversion(), 'bi-code-slash', 'blue'],
                        ['MySQL', 'InnoDB / UTF-8mb4', 'bi-database', 'green'],
                        ['Bootstrap', '5.3.3', 'bi-bootstrap', 'purple'],
                        ['Chart.js', '4.4.1', 'bi-bar-chart', 'orange'],
                        ['Sản phẩm', $pCount . ' mục', 'bi-box-seam', 'blue'],
                        ['Đơn hàng', $oCount . ' đơn', 'bi-receipt', 'orange'],
                        ['Khách hàng', $uCount . ' người', 'bi-people', 'green'],
                        ['Danh mục', $cCount . ' mục', 'bi-grid', 'purple'],
                    ];
                    foreach ($sysInfo as [$label, $val, $icon, $color]):
                    ?>
                    <div class="col-sm-6 col-lg-4">
                        <div style="background:#f8fafc;border-radius:12px;padding:1rem;display:flex;align-items:center;gap:.75rem;border:1px solid var(--border)">
                            <div class="stat-icon <?= $color ?>" style="width:40px;height:40px;font-size:1rem">
                                <i class="bi <?= $icon ?>"></i>
                            </div>
                            <div>
                                <div style="font-size:.72rem;color:var(--text-muted);font-weight:600"><?= $label ?></div>
                                <div style="font-weight:700;font-size:.9rem"><?= $val ?></div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="margin-top:1.5rem;padding:1rem;background:#f0fdf4;border-radius:10px;border:1px solid #bbf7d0;font-size:.85rem;color:#166534">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Hệ thống hoạt động bình thường. Ngày kiểm tra: <strong><?= date('d/m/Y H:i') ?></strong>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
