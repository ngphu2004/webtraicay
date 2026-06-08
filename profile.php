<?php
/*
 * ============================================================
 * FILE: profile.php
 * MỤC ĐÍCH: Trang thông tin tài khoản cá nhân của người dùng.
 * LIÊN QUAN:
 *   - Hiển thị form cho user chỉnh sửa: Họ tên, SĐT, Địa chỉ.
 *   - Email cố định, không cho phép thay đổi.
 *   - Yêu cầu đăng nhập (session user_id), nếu không có → redirect login.php.
 *   - Dùng includes/header.php và includes/footer.php để render layout.
 *   - Cột phone/address được tự động ALTER TABLE nếu chưa tồn tại.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Kiểm tra và thêm các cột mới nếu chưa tồn tại
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS address TEXT DEFAULT NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS gender VARCHAR(20) DEFAULT NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS birthday DATE DEFAULT NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS password_changed_at DATETIME DEFAULT NULL");
} catch (Exception $e) {}

// Xử lý cập nhật thông tin và mật khẩu
$success = '';
$error = '';
$pwd_success = '';
$pwd_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';
    
    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $birthday = trim($_POST['birthday'] ?? '');

        if ($birthday === '') {
            $birthday = null;
        }

        if ($name === '') {
            $error = "Tên không được để trống.";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = :n, phone = :p, address = :a, gender = :g, birthday = :b WHERE id = :id");
            if ($stmt->execute([
                ':n' => $name,
                ':p' => $phone,
                ':a' => $address,
                ':g' => $gender,
                ':b' => $birthday,
                ':id' => $user_id
            ])) {
                $success = "Cập nhật thông tin thành công!";
                $_SESSION['user_name'] = $name; // Cập nhật tên trong session
            } else {
                $error = "Có lỗi xảy ra, vui lòng thử lại sau.";
            }
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $pwd_error = "Vui lòng điền đầy đủ tất cả các trường mật khẩu.";
        } elseif (strlen($new_password) < 6) {
            $pwd_error = "Mật khẩu mới phải có tối thiểu 6 ký tự.";
        } elseif ($new_password !== $confirm_password) {
            $pwd_error = "Mật khẩu mới nhập lại không khớp.";
        } else {
            // Lấy hash mật khẩu hiện tại trong database
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
            $stmt->execute([':id' => $user_id]);
            $db_password = $stmt->fetchColumn();
            
            if (!password_verify($current_password, $db_password)) {
                $pwd_error = "Mật khẩu hiện tại không chính xác.";
            } else {
                $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET password = :pw, password_changed_at = NOW() WHERE id = :id");
                if ($stmt->execute([
                    ':pw' => $new_hash,
                    ':id' => $user_id
                ])) {
                    $pwd_success = "Thay đổi mật khẩu thành công!";
                } else {
                    $pwd_error = "Có lỗi xảy ra, không thể đổi mật khẩu.";
                }
            }
        }
    }
}

// Lấy dữ liệu người dùng từ database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

$totalSpent = (float)($user['total_spent'] ?? 0);
$userTier = $user['member_tier'] ?? 'none';

$tierInfo = [
    'kim_cuong'=>['label'=>'Kim Cương','icon'=>'💎','pct'=>10,'color'=>'#06b6d4'],
    'bach_kim' =>['label'=>'Bạch Kim', 'icon'=>'🔮','pct'=>7, 'color'=>'#8b5cf6'],
    'vang'     =>['label'=>'Vàng',     'icon'=>'🥇','pct'=>5, 'color'=>'#f59e0b'],
    'bac'      =>['label'=>'Bạc',      'icon'=>'🥈','pct'=>3, 'color'=>'#94a3b8'],
    'dong'     =>['label'=>'Đồng',     'icon'=>'🥉','pct'=>1, 'color'=>'#b45309'],
    'none'     =>['label'=>'Thành viên','icon'=>'👤','pct'=>0, 'color'=>'#94a3b8'],
];
$tierData = $tierInfo[$userTier] ?? $tierInfo['none'];

$nextTierThreshold = null;
$nextTierLabel = '';
$tiersAsc = [
    ['label'=>'Đồng', 'threshold'=>1000000],
    ['label'=>'Bạc', 'threshold'=>5000000],
    ['label'=>'Vàng', 'threshold'=>10000000],
    ['label'=>'Bạch Kim', 'threshold'=>20000000],
    ['label'=>'Kim Cương', 'threshold'=>50000000]
];

foreach ($tiersAsc as $t) {
    if ($totalSpent < $t['threshold']) {
        $nextTierThreshold = $t['threshold'];
        $nextTierLabel = $t['label'];
        break;
    }
}

if ($nextTierThreshold === null) {
    $progressPct = 100;
    $nextMilestoneText = "Mốc tối đa";
    $milestoneSubtext = "Bạn đã đạt mức hạng thành viên cao nhất!";
} else {
    $progressPct = min(100, ($totalSpent / $nextTierThreshold) * 100);
    $nextMilestoneText = "Mốc tiếp theo: " . number_format($nextTierThreshold, 0, ',', '.') . "đ (" . $nextTierLabel . ")";
    $milestoneSubtext = "Còn " . number_format($nextTierThreshold - $totalSpent, 0, ',', '.') . "đ nữa để thăng hạng " . $nextTierLabel . ".";
}

if (!$user) {
    unset($_SESSION['user_id']);
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center g-4">
    <!-- Cột bên trên: Thông tin tài khoản -->
    <div class="col-md-8 col-lg-7">
        <div class="card shadow-sm" style="border-radius: var(--radius); border: 1px solid var(--border);">
            <div class="card-header" style="background: var(--bg-card); color: var(--text-heading); border-bottom: 1px solid var(--border); padding: 1.2rem 1.5rem;">
                <h4 class="mb-0" style="color: var(--text-heading); font-weight: 700;">
                    <i class="bi bi-person-lines-fill text-primary me-2"></i>Thông tin tài khoản
                </h4>
            </div>
            <div class="card-body" style="padding: 1.5rem;">
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i> <?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-1"></i> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Thông tin hạng & Mốc chi tiêu -->
                <div style="background:var(--bg-body); border:1px solid var(--border); border-radius:12px; padding:1.25rem; margin-bottom:1.5rem;">
                    <div style="display:flex; align-items:center; gap:.75rem; margin-bottom:1rem;">
                        <span style="font-size:2.5rem; line-height:1;"><?= $tierData['icon'] ?></span>
                        <div>
                            <div style="font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--text-muted); margin-bottom:.2rem;">Hạng thành viên</div>
                            <div style="font-size:1.2rem; font-weight:800; color:<?= $tierData['color'] ?>"><?= $tierData['label'] ?></div>
                        </div>
                    </div>
                    
                    <div style="margin-bottom:.5rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; font-size:.85rem; font-weight:600; margin-bottom:.3rem;">
                            <span style="color:var(--text-heading);">Tổng chi tiêu: <span style="color:var(--accent); font-size:1rem; font-weight:800;"><?= number_format($totalSpent,0,',','.') ?>đ</span></span>
                            <span style="color:var(--text-muted);"><?= $nextMilestoneText ?></span>
                        </div>
                        <div style="background:#e2e8f0; border-radius:999px; height:10px; overflow:hidden; width:100%;">
                            <div style="height:100%; border-radius:999px; background:linear-gradient(90deg, #22c55e, #16a34a); width:<?= number_format($progressPct,1) ?>%;"></div>
                        </div>
                        <div style="font-size:.78rem; color:var(--text-muted); margin-top:.4rem; display:flex; align-items:center; gap:.4rem;">
                            <i class="bi bi-info-circle-fill" style="color:var(--primary);"></i> <?= $milestoneSubtext ?> (Mỗi 1.000.000đ chi tiêu bạn vẫn nhận được thêm 1 lượt quay)
                        </div>
                    </div>
                </div>

                <form method="post" action="profile.php">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email (Cố định)</label>
                        <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly style="background-color: var(--bg-body);">
                        <div class="form-text">Bạn không thể thay đổi email đã đăng ký.</div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold">Họ và tên</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold">Số điện thoại</label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Nhập số điện thoại">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Giới tính</label>
                            <div class="d-flex gap-3 mt-2">
                                <?php $gender = $user['gender'] ?? ''; ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="gender" id="gender_nam" value="Nam" <?php echo $gender === 'Nam' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="gender_nam">Nam</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="gender" id="gender_nu" value="Nữ" <?php echo $gender === 'Nữ' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="gender_nu">Nữ</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="gender" id="gender_khac" value="Khác" <?php echo ($gender === 'Khác' || empty($gender)) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="gender_khac">Khác</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="birthday" class="form-label fw-semibold">Ngày sinh</label>
                            <input type="date" class="form-control" id="birthday" name="birthday" value="<?php echo htmlspecialchars($user['birthday'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="address" class="form-label fw-semibold">Địa chỉ giao hàng mặc định</label>
                        <textarea class="form-control" id="address" name="address" rows="3" placeholder="Nhập địa chỉ của bạn"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-green px-4">
                            <i class="bi bi-save me-1"></i> Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Cột bên dưới: Thay đổi mật khẩu -->
    <!-- Cột bên dưới: Thay đổi mật khẩu -->
    <div class="col-md-8 col-lg-7">
        <div class="card shadow-sm" style="border-radius: var(--radius); border: 1px solid var(--border);">
            <div class="card-body" style="padding: 1.5rem;">
                <!-- Tiêu đề & Nút Thay đổi mật khẩu -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0" style="color: var(--text-heading); font-weight: 700;">Mật khẩu</h5>
                    <button type="button" class="btn btn-link p-0 text-decoration-none" id="toggleChangePasswordBtn" style="color: #dc2626; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 4px; border: none; background: transparent; cursor: pointer;">
                        <i class="bi bi-pencil-square"></i> Thay đổi mật khẩu
                    </button>
                </div>

                <!-- Thời gian cập nhật lần cuối -->
                <div class="d-flex justify-content-between align-items-center mb-0" id="lastUpdatedRow" style="font-size: 0.9rem; color: var(--text-body);">
                    <span>Cập nhật lần cuối lúc:</span>
                    <span style="font-weight: 600; color: var(--text-heading);">
                        <?php 
                        if (!empty($user['password_changed_at'])) {
                            echo date('d/m/Y H:i', strtotime($user['password_changed_at']));
                        } elseif (!empty($user['created_at'])) {
                            echo date('d/m/Y H:i', strtotime($user['created_at']));
                        } else {
                            echo 'Chưa thay đổi lần nào';
                        }
                        ?>
                    </span>
                </div>

                <!-- Form thay đổi mật khẩu (Ẩn mặc định, hiện khi nhấn đổi) -->
                <div id="changePasswordCollapse" class="mt-4" style="<?php echo (empty($pwd_success) && empty($pwd_error)) ? 'display: none;' : ''; ?>">
                    <hr style="margin: 1.2rem 0; border-color: var(--border);">
                    
                    <?php if ($pwd_success): ?>
                        <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i> <?php echo htmlspecialchars($pwd_success); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($pwd_error): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-1"></i> <?php echo htmlspecialchars($pwd_error); ?></div>
                    <?php endif; ?>

                    <form method="post" action="profile.php">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold">Mật khẩu hiện tại</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('current_password')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label fw-semibold">Mật khẩu mới</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('new_password')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Mật khẩu phải dài từ 6 ký tự trở lên.</div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label fw-semibold">Nhập lại mật khẩu mới</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('confirm_password')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-light px-4" id="cancelChangePasswordBtn" style="border: 1px solid var(--border);">Hủy</button>
                            <button type="submit" class="btn btn-green px-4">
                                <i class="bi bi-key me-1"></i> Lưu mật khẩu
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePasswordVisibility(fieldId) {
    const input = document.getElementById(fieldId);
    const button = input.nextElementSibling;
    const icon = button.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('toggleChangePasswordBtn');
    const cancelBtn = document.getElementById('cancelChangePasswordBtn');
    const collapseDiv = document.getElementById('changePasswordCollapse');
    
    if (toggleBtn && collapseDiv) {
        toggleBtn.addEventListener('click', () => {
            if (collapseDiv.style.display === 'none') {
                collapseDiv.style.display = 'block';
            } else {
                collapseDiv.style.display = 'none';
            }
        });
    }

    if (cancelBtn && collapseDiv) {
        cancelBtn.addEventListener('click', () => {
            collapseDiv.style.display = 'none';
        });
    }
});
</script>

<?php
include __DIR__ . '/includes/footer.php';
?>
