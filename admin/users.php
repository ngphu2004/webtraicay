<?php
require_once __DIR__ . '/auth.php';

$search = trim($_GET['q'] ?? '');
$page   = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;

$where = 'WHERE 1=1'; $params = [];
if ($search !== '') {
    $where .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM users u $where"); $cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pages = max(1, ceil($total / $perPage));
$offset = ($page-1)*$perPage;

$users = $pdo->prepare("
    SELECT u.*, 
           COUNT(o.id) AS order_count,
           COALESCE(SUM(CASE WHEN o.status='approved' THEN o.total_amount ELSE 0 END),0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id
    $where
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$users->execute($params); $users = $users->fetchAll();

// Xem lịch sử đơn hàng của người dùng
$viewId = (int)($_GET['view'] ?? 0);
$viewUser = null; $viewOrders = [];
if ($viewId > 0) {
    $viewUser = $pdo->prepare("SELECT * FROM users WHERE id=?"); $viewUser->execute([$viewId]); $viewUser = $viewUser->fetch();
    if ($viewUser) {
        $viewOrders = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 20")->execute([$viewId]) ? [] : [];
        $oStmt = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
        $oStmt->execute([$viewId]); $viewOrders = $oStmt->fetchAll();
    }
}

include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0">Khách hàng</h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0">Tổng <?= $total ?> khách hàng đã đăng ký</p>
    </div>
</div>

<!-- Search -->
<div class="admin-panel mb-3">
    <div class="admin-panel-body" style="padding:.75rem 1.25rem">
        <form method="get" class="d-flex gap-3">
            <div class="search-wrap flex-grow-1">
                <i class="bi bi-search"></i>
                <input type="text" name="q" class="form-control" placeholder="Tìm theo tên, email, số điện thoại..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <button type="submit" class="btn-admin btn-admin-green"><i class="bi bi-search"></i> Tìm</button>
            <?php if ($search): ?>
                <a href="users.php" class="btn-admin btn-admin-outline"><i class="bi bi-x"></i></a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="admin-panel">
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr>
                <th>ID</th><th>Khách hàng</th><th>Email</th><th>Điện thoại</th><th>Số đơn</th><th>Tổng chi tiêu</th><th>Ngày đăng ký</th><th></th>
            </tr></thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="8" style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <i class="bi bi-people" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.4"></i>
                    Không tìm thấy khách hàng
                </td></tr>
            <?php else: ?>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><span style="font-weight:700;color:var(--text-muted)">#<?= $u['id'] ?></span></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.6rem">
                            <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#22c55e,#16a34a);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.85rem;flex-shrink:0">
                                <?= strtoupper(mb_substr($u['name'],0,1)) ?>
                            </div>
                            <span style="font-weight:600"><?= htmlspecialchars($u['name']) ?></span>
                        </div>
                    </td>
                    <td style="color:var(--text-muted)"><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['phone'] ?: '—') ?></td>
                    <td>
                        <span style="background:#eff6ff;color:#3b82f6;font-size:.73rem;padding:.2rem .6rem;border-radius:999px;font-weight:700"><?= $u['order_count'] ?> đơn</span>
                    </td>
                    <td style="font-weight:700;color:var(--accent)"><?= number_format($u['total_spent'],0,',','.') ?>đ</td>
                    <td style="color:var(--text-muted);font-size:.78rem"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <button class="btn-admin btn-admin-blue btn-admin-sm"
                                data-bs-toggle="modal" data-bs-target="#umodal-<?= $u['id'] ?>">
                            <i class="bi bi-eye"></i> Xem
                        </button>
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
            <?php for ($i=1;$i<= min($pages,10);$i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"
                   class="btn-admin btn-admin-sm <?= $i==$page?'btn-admin-green':'btn-admin-outline' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- User Detail Modals -->
<?php foreach ($users as $u): ?>
<?php
$uOrders = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$uOrders->execute([$u['id']]); $uOrders = $uOrders->fetchAll();
?>
<div class="modal fade" id="umodal-<?= $u['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header" style="border-bottom:1px solid var(--border);padding:1.25rem 1.5rem">
                <h5 class="modal-title" style="font-weight:800">
                    <div style="display:flex;align-items:center;gap:.75rem">
                        <div style="width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#22c55e,#16a34a);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700">
                            <?= strtoupper(mb_substr($u['name'],0,1)) ?>
                        </div>
                        <?= htmlspecialchars($u['name']) ?>
                    </div>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:1.5rem">
                <!-- Info -->
                <div class="row mb-4">
                    <div class="col-sm-4">
                        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:.3rem">Email</div>
                        <div><?= htmlspecialchars($u['email']) ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:.3rem">Điện thoại</div>
                        <div><?= htmlspecialchars($u['phone'] ?: '—') ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:.3rem">Tổng chi tiêu</div>
                        <div style="font-weight:700;color:var(--accent)"><?= number_format($u['total_spent'],0,',','.') ?>đ</div>
                    </div>
                </div>
                <!-- Recent orders -->
                <div style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:.75rem">Lịch sử đơn hàng</div>
                <?php if (empty($uOrders)): ?>
                    <p style="color:var(--text-muted)">Chưa có đơn hàng nào.</p>
                <?php else: ?>
                <table class="admin-table">
                    <thead><tr><th>#</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày đặt</th></tr></thead>
                    <tbody>
                    <?php foreach ($uOrders as $uo): ?>
                        <tr>
                            <td>#<?= $uo['id'] ?></td>
                            <td style="font-weight:700"><?= number_format($uo['total_amount'],0,',','.') ?>đ</td>
                            <td><?php
                                if ($uo['status']==='approved') echo "<span class='badge-status badge-approved'>Đã duyệt</span>";
                                elseif ($uo['status']==='cancelled') echo "<span class='badge-status badge-cancelled'>Đã hủy</span>";
                                else echo "<span class='badge-status badge-pending'>Chờ xử lý</span>";
                            ?></td>
                            <td style="color:var(--text-muted);font-size:.78rem"><?= date('d/m/Y', strtotime($uo['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include __DIR__ . '/footer.php'; ?>
