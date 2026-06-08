<?php
require_once __DIR__ . '/auth.php';

$msg = '';
$msgType = 'success';

// ── Helper: compute member tier & spin slots ----------------------------------
function getMemberTier(float $spent): array {
    $tiers = [
        ['name'=>'kim_cuong','label'=>'Kim Cương','min'=>50_000_000,'pct'=>10,'icon'=>'💎'],
        ['name'=>'bach_kim', 'label'=>'Bạch Kim', 'min'=>20_000_000,'pct'=>7, 'icon'=>'🔮'],
        ['name'=>'vang',     'label'=>'Vàng',      'min'=>10_000_000,'pct'=>5, 'icon'=>'🥇'],
        ['name'=>'bac',      'label'=>'Bạc',        'min'=>5_000_000, 'pct'=>3, 'icon'=>'🥈'],
        ['name'=>'dong',     'label'=>'Đồng',       'min'=>1_000_000, 'pct'=>1, 'icon'=>'🥉'],
        ['name'=>'none',     'label'=>'Thành viên', 'min'=>0,         'pct'=>0, 'icon'=>'👤'],
    ];
    foreach ($tiers as $t) {
        if ($spent >= $t['min']) return $t;
    }
    return end($tiers);
}

// ── POST handlers ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Create new code
    if ($action === 'create') {
        $code  = strtoupper(trim($_POST['code'] ?? ''));
        $type  = in_array($_POST['type']??'', ['percent','fixed','free_shipping']) ? $_POST['type'] : 'percent';
        $value = max(0, (float)($_POST['value'] ?? 0));
        $minO  = max(0, (float)($_POST['min_order'] ?? 0));
        $maxO  = max(0, (float)($_POST['max_order'] ?? 0));
        $maxU  = max(0, (int)($_POST['max_uses'] ?? 0));
        $until = trim($_POST['valid_until'] ?? '');
        $until = $until ? $until.':00' : null;

        if ($code === '') { $msg = 'Vui lòng nhập code.'; $msgType='danger'; }
        elseif ($type !== 'free_shipping' && $value <= 0) { $msg = 'Giá trị giảm phải lớn hơn 0.'; $msgType='danger'; }
        else {
            try {
                if ($type === 'free_shipping') $value = 0;
                $pdo->prepare("INSERT INTO discount_codes (code,discount_type,discount_value,min_order,max_order,max_uses,valid_until,is_spin_prize,status) VALUES (?,?,?,?,?,?,?,0,'active')")
                    ->execute([$code,$type,$value,$minO,$maxO,$maxU,$until]);
                $msg = "Đã tạo code <strong>$code</strong> thành công.";
            } catch (Exception $e) {
                $msg = 'Code đã tồn tại hoặc có lỗi: ' . htmlspecialchars($e->getMessage());
                $msgType = 'danger';
            }
        }
    }

    // Toggle status
    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE discount_codes SET status = IF(status='active','inactive','active') WHERE id=?")->execute([$id]);
        header('Location: discount_codes.php'); exit;
    }

    // Delete
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM discount_codes WHERE id=? AND is_spin_prize=0")->execute([$id]);
        header('Location: discount_codes.php'); exit;
    }

    // Edit
    if ($action === 'edit') {
        $id    = (int)($_POST['id'] ?? 0);
        $type  = in_array($_POST['type']??'', ['percent','fixed','free_shipping']) ? $_POST['type'] : 'percent';
        $value = max(0, (float)($_POST['value'] ?? 0));
        $minO  = max(0, (float)($_POST['min_order'] ?? 0));
        $maxO  = max(0, (float)($_POST['max_order'] ?? 0));
        $maxU  = max(0, (int)($_POST['max_uses'] ?? 0));
        $until = trim($_POST['valid_until'] ?? '');
        $until = $until ? $until.':00' : null;
        if ($type === 'free_shipping') $value = 0;
        $pdo->prepare("UPDATE discount_codes SET discount_type=?,discount_value=?,min_order=?,max_order=?,max_uses=?,valid_until=? WHERE id=?")
            ->execute([$type,$value,$minO,$maxO,$maxU,$until,$id]);
        $msg = 'Đã cập nhật code.';
    }
}

// ── Fetch all codes with Tab Categorization ──────────────────────────────────
$tab = $_GET['tab'] ?? 'active';
if (!in_array($tab, ['active', 'history'])) {
    $tab = 'active';
}

$filter  = $_GET['filter'] ?? 'all';
if (!in_array($filter, ['all', 'manual', 'spin'])) {
    $filter = 'all';
}

// Counts for tabs
$sqlActiveCount = "SELECT COUNT(*) FROM discount_codes WHERE status='active' AND (valid_until IS NULL OR valid_until > NOW()) AND (max_uses=0 OR used_count < max_uses)";
$cntActive = (int)$pdo->query($sqlActiveCount)->fetchColumn();

$sqlHistoryCount = "SELECT COUNT(*) FROM discount_codes WHERE status='inactive' OR (valid_until IS NOT NULL AND valid_until <= NOW()) OR (max_uses > 0 AND used_count >= max_uses)";
$cntHistory = (int)$pdo->query($sqlHistoryCount)->fetchColumn();

// Build WHERE clauses
$whereClauses = [];
if ($filter === 'spin') {
    $whereClauses[] = "is_spin_prize=1";
} elseif ($filter === 'manual') {
    $whereClauses[] = "is_spin_prize=0";
}

if ($tab === 'active') {
    $whereClauses[] = "(status='active' AND (valid_until IS NULL OR valid_until > NOW()) AND (max_uses=0 OR used_count < max_uses))";
} else {
    $whereClauses[] = "(status='inactive' OR (valid_until IS NOT NULL AND valid_until <= NOW()) OR (max_uses > 0 AND used_count >= max_uses))";
}

$whereEx = "";
if (count($whereClauses) > 0) {
    $whereEx = " WHERE " . implode(" AND ", $whereClauses);
}

$codes = $pdo->query("SELECT * FROM discount_codes$whereEx ORDER BY created_at DESC")->fetchAll();

// ── Detailed Voucher Usage History ───────────────────────────────────────────
$historyPage = max(1, (int)($_GET['hpage'] ?? 1));
$historyPerPage = 10;

// Query to count total usage records
$usageCountStmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE (discount_code IS NOT NULL AND discount_code != '') OR (free_shipping_code IS NOT NULL AND free_shipping_code != '')");
$totalUsages = (int)$usageCountStmt->fetchColumn();
$historyPages = max(1, ceil($totalUsages / $historyPerPage));
$historyOffset = ($historyPage - 1) * $historyPerPage;

// Query usage history details
$usagesStmt = $pdo->prepare("
    SELECT o.id AS order_id, o.customer_name, o.phone, o.created_at, o.discount_code, o.discount_amount, o.free_shipping_code, o.status AS order_status, o.total_amount
    FROM orders o
    WHERE (o.discount_code IS NOT NULL AND o.discount_code != '')
       OR (o.free_shipping_code IS NOT NULL AND o.free_shipping_code != '')
    ORDER BY o.created_at DESC
    LIMIT :limit OFFSET :offset
");
$usagesStmt->bindValue(':limit', $historyPerPage, PDO::PARAM_INT);
$usagesStmt->bindValue(':offset', $historyOffset, PDO::PARAM_INT);
$usagesStmt->execute();
$usageHistory = $usagesStmt->fetchAll();

include __DIR__ . '/header.php';
?>

<style>
.code-badge { display:inline-block; font-family:monospace; font-weight:700; font-size:.9rem;
    letter-spacing:.05em; background:#f1f5f9; border-radius:6px; padding:.15rem .6rem; }
.tier-badge { display:inline-flex; align-items:center; gap:.3rem; padding:.22rem .65rem;
    border-radius:999px; font-size:.72rem; font-weight:700; }
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45);
    z-index:9000; align-items:center; justify-content:center; }
.modal-overlay.open { display:flex; }
.modal-box { background:#fff; border-radius:16px; padding:1.75rem; width:100%; max-width:480px;
    box-shadow:0 20px 60px rgba(0,0,0,.2); }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0">Mã giảm giá</h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0">Quản lý code khuyến mãi & voucher vòng quay</p>
    </div>
    <button onclick="document.getElementById('createModal').classList.add('open')"
            class="btn-admin btn-admin-green">
        <i class="bi bi-plus-lg"></i> Tạo mã mới
    </button>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?> alert-dismissible fade show">
        <?= $msg ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Tabs phân chia Trạng thái hoạt động -->
<div style="display:flex;gap:.5rem;margin-bottom:1rem;border-bottom:1px solid var(--border);padding-bottom:1rem">
    <a href="?tab=active&filter=<?= $filter ?>" class="btn-admin <?= $tab==='active'?'btn-admin-green':'btn-admin-outline' ?>">
        <i class="bi bi-play-circle-fill"></i> Đang hoạt động
        <span style="background:rgba(0,0,0,.1);padding:.1rem .45rem;border-radius:999px;font-size:.73rem;margin-left:.25rem"><?= $cntActive ?></span>
    </a>
    <a href="?tab=history&filter=<?= $filter ?>" class="btn-admin <?= $tab==='history'?'btn-admin-green':'btn-admin-outline' ?>">
        <i class="bi bi-archive-fill"></i> Lịch sử & Lưu trữ
        <span style="background:rgba(0,0,0,.1);padding:.1rem .45rem;border-radius:999px;font-size:.73rem;margin-left:.25rem"><?= $cntHistory ?></span>
    </a>
</div>

<!-- Filter tabs nguồn gốc mã -->
<div style="display:flex;gap:.5rem;margin-bottom:1.25rem">
    <?php foreach(['all'=>'Tất cả','manual'=>'Admin tạo','spin'=>'Vòng quay'] as $k=>$v): ?>
        <a href="?tab=<?= $tab ?>&filter=<?= $k ?>" class="btn-admin <?= $filter===$k?'btn-admin-green':'btn-admin-outline' ?>"><?= $v ?></a>
    <?php endforeach; ?>
</div>

<!-- Table -->
<div class="admin-panel">
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr>
                <th>Code</th><th>Loại</th><th>Giá trị</th><th>Đơn tối thiểu</th><th>Đơn tối đa</th>
                <th>Đã dùng / Giới hạn</th><th>Hết hạn</th><th>Nguồn</th><th>Trạng thái / Lý do</th><th></th>
            </tr></thead>
            <tbody>
            <?php if (empty($codes)): ?>
                <tr><td colspan="10" style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <i class="bi bi-tag" style="font-size:2rem;display:block;opacity:.4"></i> Chưa có mã nào trong danh sách này
                </td></tr>
            <?php else: ?>
            <?php foreach ($codes as $c): ?>
            <tr>
                <td><span class="code-badge"><?= htmlspecialchars($c['code']) ?></span></td>
                <td>
                    <?php if ($c['discount_type']==='percent'): ?>
                        <span style="color:#f97316;font-weight:700">%</span> Phần trăm
                    <?php elseif ($c['discount_type']==='fixed'): ?>
                        <span style="color:#3b82f6;font-weight:700">đ</span> Số tiền
                    <?php else: ?>
                        <span style="color:#22c55e;font-weight:700">🎁</span> Miễn phí VC
                    <?php endif; ?>
                </td>
                <td style="font-weight:700;color:var(--accent)">
                    <?php if ($c['discount_type']==='percent'): ?>
                        <?= $c['discount_value'] ?>%
                    <?php elseif ($c['discount_type']==='fixed'): ?>
                        <?= number_format($c['discount_value'],0,',','.') ?>đ
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
                <td style="color:var(--text-muted)"><?= $c['min_order']>0 ? number_format($c['min_order'],0,',','.').'đ' : '—' ?></td>
                <td style="color:var(--text-muted)"><?= $c['max_order']>0 ? '≤ '.number_format($c['max_order'],0,',','.').'đ' : '—' ?></td>
                <td>
                    <span style="font-weight:700"><?= $c['used_count'] ?></span>
                    <span style="color:var(--text-muted)"> / <?= $c['max_uses']>0 ? $c['max_uses'] : '∞' ?></span>
                </td>
                <td style="color:var(--text-muted);font-size:.8rem">
                    <?= $c['valid_until'] ? date('d/m/Y H:i', strtotime($c['valid_until'])) : '—' ?>
                </td>
                <td><?= $c['is_spin_prize'] ? '🎡 Vòng quay' : '👤 Admin' ?></td>
                <td>
                    <?php
                    $is_expired = $c['valid_until'] && strtotime($c['valid_until']) < time();
                    $is_exhausted = $c['max_uses'] > 0 && $c['used_count'] >= $c['max_uses'];
                    
                    if ($c['status'] === 'inactive') {
                        echo '<span class="badge-status badge-cancelled">Đã tắt</span>';
                    } elseif ($is_expired) {
                        echo '<span class="badge-status badge-pending" style="background:#ffedd5;color:#ea580c;border-color:#fed7aa">Hết hạn</span>';
                    } elseif ($is_exhausted) {
                        echo '<span class="badge-status badge-pending" style="background:#fee2e2;color:#ef4444;border-color:#fca5a5">Hết lượt</span>';
                    } else {
                        echo '<span class="badge-status badge-approved">Đang dùng</span>';
                    }
                    ?>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <?php if (!$c['is_spin_prize']): ?>
                        <button onclick="openEdit(<?= htmlspecialchars(json_encode($c)) ?>)"
                                class="btn-admin btn-admin-blue btn-admin-sm"><i class="bi bi-pencil"></i></button>
                        <?php endif; ?>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn-admin btn-admin-outline btn-admin-sm"
                                    title="<?= $c['status']==='active'?'Dừng':'Kích hoạt' ?>">
                                <i class="bi bi-<?= $c['status']==='active'?'pause':'play' ?>"></i>
                            </button>
                        </form>
                        <?php if (!$c['is_spin_prize']): ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Xóa code này?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn-admin btn-admin-red btn-admin-sm"><i class="bi bi-trash3"></i></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Member Tier Info Panel -->
<div class="admin-panel mt-4">
    <div class="admin-panel-header">
        <div class="admin-panel-title"><i class="bi bi-award-fill"></i> Hạng thành viên & quyền lợi</div>
    </div>
    <div class="admin-panel-body">
        <div class="table-responsive">
            <table class="admin-table">
                <thead><tr><th>Hạng</th><th>Mốc chi tiêu</th><th>Giảm giá / đơn</th><th>Số lần quay</th></tr></thead>
                <tbody>
                <?php
                $tiers = [
                    ['icon'=>'💎','label'=>'Kim Cương','min'=>50_000_000,'pct'=>10],
                    ['icon'=>'🔮','label'=>'Bạch Kim', 'min'=>20_000_000,'pct'=>7],
                    ['icon'=>'🥇','label'=>'Vàng',     'min'=>10_000_000,'pct'=>5],
                    ['icon'=>'🥈','label'=>'Bạc',      'min'=>5_000_000, 'pct'=>3],
                    ['icon'=>'🥉','label'=>'Đồng',     'min'=>1_000_000, 'pct'=>1],
                ];
                foreach ($tiers as $t): ?>
                <tr>
                    <td><strong><?= $t['icon'].' '.$t['label'] ?></strong></td>
                    <td>≥ <?= number_format($t['min'],0,',','.') ?>đ</td>
                    <td style="color:var(--accent);font-weight:700"><?= $t['pct'] ?>% mỗi đơn</td>
                    <td style="color:var(--text-muted)">1 lần/mỗi mốc 1 triệu đạt được</td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p style="font-size:.8rem;color:var(--text-muted);margin-top:.75rem">
            <i class="bi bi-info-circle"></i> Lượt quay được cấp khi đơn hàng <strong>được duyệt</strong>. Mỗi 1 triệu đồng chi tiêu tích lũy = 1 lần quay.
        </p>
    </div>
</div>

<!-- Lịch sử chi tiết lượt sử dụng mã (Đơn hàng) -->
<div class="admin-panel mt-4">
    <div class="admin-panel-header">
        <div class="admin-panel-title"><i class="bi bi-clock-history"></i> Lịch sử chi tiết lượt sử dụng mã (Đơn hàng)</div>
    </div>
    <div class="admin-panel-body">
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:100px; padding-left:1.5rem">Đơn hàng</th>
                        <th>Khách hàng</th>
                        <th>Mã đã dùng</th>
                        <th>Số tiền giảm</th>
                        <th>Tổng tiền đơn</th>
                        <th style="text-align:center">Trạng thái ĐH</th>
                        <th style="text-align:center">Ngày đặt</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($usageHistory)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:3rem;color:var(--text-muted)">
                            <i class="bi bi-inbox" style="font-size:2rem;display:block;opacity:.4;margin-bottom:.5rem"></i> Chưa có lượt sử dụng nào
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($usageHistory as $u): ?>
                    <tr>
                        <td style="padding-left:1.5rem">
                            <button class="btn-admin btn-admin-outline btn-admin-sm" data-bs-toggle="modal" data-bs-target="#modal-<?= $u['order_id'] ?>">
                                #<?= $u['order_id'] ?>
                            </button>
                        </td>
                        <td>
                            <div style="font-weight:700"><?= htmlspecialchars($u['customer_name']) ?></div>
                            <div style="color:var(--text-muted);font-size:.85rem"><?= htmlspecialchars($u['phone']) ?></div>
                        </td>
                        <td>
                            <?php if ($u['discount_code']): ?>
                                <span class="code-badge" style="color:#7c3aed;background:#ede9fe"><i class="bi bi-tag-fill"></i> <?= htmlspecialchars($u['discount_code']) ?></span>
                            <?php endif; ?>
                            <?php if ($u['free_shipping_code']): ?>
                                <span class="code-badge" style="color:#16a34a;background:#dcfce7;margin-left:.25rem"><i class="bi bi-truck"></i> <?= htmlspecialchars($u['free_shipping_code']) ?> (Ship)</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight:700;color:var(--accent)">
                            <?= number_format($u['discount_amount'], 0, ',', '.') ?>đ
                        </td>
                        <td style="font-weight:600">
                            <?= number_format($u['total_amount'], 0, ',', '.') ?>đ
                        </td>
                        <td style="text-align:center">
                            <?php
                            if ($u['order_status']==='approved') echo "<span class='badge-status badge-approved'>Đã duyệt</span>";
                            elseif ($u['order_status']==='cancelled') echo "<span class='badge-status badge-cancelled'>Đã hủy</span>";
                            else echo "<span class='badge-status badge-pending'>Chờ xử lý</span>";
                            ?>
                        </td>
                        <td style="color:var(--text-muted);font-size:.78rem;text-align:center">
                            <?= date('d/m/Y H:i', strtotime($u['created_at'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination for history -->
        <?php if ($historyPages > 1): ?>
        <div style="padding:1rem 1.5rem;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
            <span style="color:var(--text-muted);font-size:.82rem">Trang <?= $historyPage ?> / <?= $historyPages ?></span>
            <div class="d-flex gap-1 flex-wrap">
                <?php
                $startPage = max(1, $historyPage - 2);
                $endPage = min($historyPages, $historyPage + 2);
                
                // Construct URL helper that preserves other query params
                $urlHelper = function($p) use ($tab, $filter) {
                    return "?tab=$tab&filter=$filter&hpage=$p";
                };
                
                if ($historyPage > 1): ?>
                    <a href="<?= $urlHelper(1) ?>" class="btn-admin btn-admin-sm btn-admin-outline" title="Trang đầu">&laquo;</a>
                    <a href="<?= $urlHelper($historyPage-1) ?>" class="btn-admin btn-admin-sm btn-admin-outline" title="Trang trước">&lsaquo;</a>
                <?php endif;
                
                for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <a href="<?= $urlHelper($i) ?>"
                       class="btn-admin btn-admin-sm <?= $i==$historyPage?'btn-admin-green':'btn-admin-outline' ?>"><?= $i ?></a>
                <?php endfor;
                
                if ($historyPage < $historyPages): ?>
                    <a href="<?= $urlHelper($historyPage+1) ?>" class="btn-admin btn-admin-sm btn-admin-outline" title="Trang sau">&rsaquo;</a>
                    <a href="<?= $urlHelper($historyPages) ?>" class="btn-admin btn-admin-sm btn-admin-outline" title="Trang cuối">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Create Modal -->
<div class="modal-overlay" id="createModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-box">
        <h5 style="font-weight:800;margin-bottom:1.25rem"><i class="bi bi-tag-fill" style="color:var(--accent)"></i> Tạo mã giảm giá</h5>
        <form method="post">
            <input type="hidden" name="action" value="create">
            <div class="mb-3">
                <label class="form-label">Code <span style="color:#ef4444">*</span></label>
                <input type="text" name="code" class="form-control" placeholder="VD: SUMMER20" required style="text-transform:uppercase">
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Loại giảm giá</label>
                    <select name="type" class="form-select">
                        <option value="percent">Phần trăm (%)</option>
                        <option value="fixed">Số tiền cố định (đ)</option>
                        <option value="free_shipping">Miễn phí vận chuyển</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label">Giá trị</label>
                    <input type="number" name="value" class="form-control" placeholder="10" min="0" step="0.01" required>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Đơn tối thiểu (đ)</label>
                    <input type="number" name="min_order" class="form-control" placeholder="0 = không giới hạn" min="0">
                </div>
                <div class="col-6">
                    <label class="form-label">Đơn tối đa (đ)</label>
                    <input type="number" name="max_order" class="form-control" placeholder="0 = không giới hạn" min="0">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Số lần dùng tối đa</label>
                    <input type="number" name="max_uses" class="form-control" placeholder="0 = vô hạn" min="0">
                </div>
                <div class="col-6">
                    <label class="form-label">Hết hạn (tuỳ chọn)</label>
                    <input type="datetime-local" name="valid_until" class="form-control">
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-admin btn-admin-green flex-grow-1"><i class="bi bi-plus-lg"></i> Tạo code</button>
                <button type="button" onclick="document.getElementById('createModal').classList.remove('open')"
                        class="btn-admin btn-admin-outline">Hủy</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-box">
        <h5 style="font-weight:800;margin-bottom:1.25rem"><i class="bi bi-pencil" style="color:var(--accent)"></i> Sửa mã giảm giá</h5>
        <form method="post">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="mb-2"><strong style="font-family:monospace;font-size:1.1rem" id="editCodeLabel"></strong></div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Loại</label>
                    <select name="type" id="editType" class="form-select">
                        <option value="percent">Phần trăm</option>
                        <option value="fixed">Số tiền</option>
                        <option value="free_shipping">Miễn phí vận chuyển</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label">Giá trị</label>
                    <input type="number" name="value" id="editValue" class="form-control" min="0" step="0.01">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Đơn tối thiểu</label>
                    <input type="number" name="min_order" id="editMinOrder" class="form-control" min="0">
                </div>
                <div class="col-6">
                    <label class="form-label">Đơn tối đa (đ)</label>
                    <input type="number" name="max_order" id="editMaxOrder" class="form-control" min="0" placeholder="0 = không giới hạn">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Số lần dùng tối đa</label>
                    <input type="number" name="max_uses" id="editMaxUses" class="form-control" min="0">
                </div>
                <div class="col-6">
                    <label class="form-label">Hết hạn</label>
                    <input type="datetime-local" name="valid_until" id="editUntil" class="form-control">
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-admin btn-admin-green flex-grow-1"><i class="bi bi-check-lg"></i> Lưu</button>
                <button type="button" onclick="document.getElementById('editModal').classList.remove('open')"
                        class="btn-admin btn-admin-outline">Hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(c) {
    document.getElementById('editId').value = c.id;
    document.getElementById('editCodeLabel').textContent = c.code;
    document.getElementById('editType').value = c.discount_type;
    document.getElementById('editValue').value = c.discount_value;
    document.getElementById('editMinOrder').value = c.min_order;
    document.getElementById('editMaxOrder').value = c.max_order || 0;
    document.getElementById('editMaxUses').value = c.max_uses;
    document.getElementById('editUntil').value = c.valid_until ? c.valid_until.slice(0,16) : '';
    document.getElementById('editModal').classList.add('open');
}
</script>

<!-- Order Detail Modals for Voucher Usage History -->
<?php foreach ($usageHistory as $u): ?>
<?php
$itemsStmt = $pdo->prepare("SELECT * FROM order_details WHERE order_id=?");
$itemsStmt->execute([$u['order_id']]);
$items = $itemsStmt->fetchAll();
?>
<div class="modal fade" id="modal-<?= $u['order_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);background:#fff;color:#000;">
            <div class="modal-header" style="border-bottom:1px solid var(--border);padding:1.25rem 1.5rem">
                <div class="d-flex flex-column">
                    <h5 class="modal-title" style="font-weight:800;margin:0">
                        Chi tiết đơn hàng #<?= $u['order_id'] ?>
                        <?php
                        if ($u['order_status']==='approved') echo "<span class='badge-status badge-approved ms-2'>Đã duyệt</span>";
                        elseif ($u['order_status']==='cancelled') echo "<span class='badge-status badge-cancelled ms-2'>Đã hủy</span>";
                        else echo "<span class='badge-status badge-pending ms-2'>Chờ xử lý</span>";
                        ?>
                    </h5>
                    <div style="font-size:.75rem; color:var(--text-muted); margin-top:4px">
                        <i class="bi bi-clock me-1"></i> Đặt lúc: <?= date('d/m/Y H:i', strtotime($u['created_at'])) ?>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="padding:1.5rem">
                <!-- Customer info -->
                <div class="row mb-3">
                    <div class="col-sm-6">
                        <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.4rem">Thông tin khách hàng</div>
                        <div style="font-weight:700"><?= htmlspecialchars($u['customer_name']) ?></div>
                        <div style="color:var(--text-muted);font-size:.85rem"><?= htmlspecialchars($u['phone']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.4rem">Thời gian & Trạng thái</div>
                        <div style="font-size:.85rem">Đặt lúc: <strong><?= date('H:i d/m/Y', strtotime($u['created_at'])) ?></strong></div>
                    </div>
                </div>
                <!-- Items -->
                <table class="admin-table" style="margin-bottom:0;width:100%">
                    <thead><tr>
                        <th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($items as $d): ?>
                        <tr>
                            <td style="font-weight:600">
                                #<?= $d['product_id'] ?> - <?= htmlspecialchars($d['product_name']) ?>
                            </td>
                            <td><?= number_format($d['unit_price'],0,',','.') ?>đ</td>
                            <td><?= $d['quantity'] ?></td>
                            <td style="font-weight:700;color:var(--accent)"><?= number_format($d['subtotal'],0,',','.') ?>đ</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <?php
                        $orderDetailStmt = $pdo->prepare("SELECT * FROM orders WHERE id=?");
                        $orderDetailStmt->execute([$u['order_id']]);
                        $orderDetail = $orderDetailStmt->fetch();
                        
                        $rawTotal = array_sum(array_column($items, 'subtotal'));
                        $memberPct = (int)($orderDetail['member_discount_pct'] ?? 0);
                        $discAmount = (float)($orderDetail['discount_amount'] ?? 0);
                        $discCode = $orderDetail['discount_code'] ?? '';
                        $shippingFee = (float)($orderDetail['shipping_fee'] ?? 30000);
                        $freeShipCode = $orderDetail['free_shipping_code'] ?? '';
                        ?>
                        <tr><td colspan="3" style="text-align:right;padding:.5rem 1rem;color:var(--text-muted)">Tạm tính:</td>
                            <td style="padding:.5rem 1rem"><?= number_format($rawTotal,0,',','.') ?>đ</td></tr>
                        <?php if ($memberPct > 0): ?>
                        <tr><td colspan="3" style="text-align:right;padding:.3rem 1rem;color:#f97316">
                            Giảm hạng thành viên (<?= $memberPct ?>%):</td>
                            <td style="padding:.3rem 1rem;color:#f97316">-<?= number_format($rawTotal * $memberPct / 100,0,',','.') ?>đ</td></tr>
                        <?php endif; ?>
                        <?php if ($discCode): ?>
                        <tr><td colspan="3" style="text-align:right;padding:.3rem 1rem;color:#8b5cf6">
                            Mã <strong><?= htmlspecialchars($discCode) ?></strong>:</td>
                            <td style="padding:.3rem 1rem;color:#8b5cf6">-<?= number_format($discAmount,0,',','.') ?>đ</td></tr>
                        <?php endif; ?>
                        <tr><td colspan="3" style="text-align:right;padding:.3rem 1rem;color:var(--text-muted)">Phí vận chuyển:</td>
                            <td style="padding:.3rem 1rem;color:<?= $shippingFee == 0 ? '#22c55e' : 'var(--text-muted)' ?>">
                                <?php
                                if ($shippingFee == 0) {
                                    echo "Miễn phí" . ($freeShipCode ? " (Mã " . htmlspecialchars($freeShipCode) . ")" : "");
                                } else {
                                    echo number_format($shippingFee,0,',','.') . "đ";
                                }
                                ?>
                            </td></tr>
                        <tr><td colspan="3" style="text-align:right;font-weight:700;padding:.75rem 1rem">Tổng cộng:</td>
                            <td style="font-weight:800;color:var(--accent);font-size:1.05rem;padding:.75rem 1rem"><?= number_format($orderDetail['total_amount'],0,',','.') ?>đ</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include __DIR__ . '/footer.php'; ?>
