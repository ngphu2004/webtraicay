<?php
require_once __DIR__ . '/auth.php';

// ── Hàm xác định hạng thành viên theo tổng chi tiêu ─────────────────────────────────────────
function getMemberTierFromSpent(float $spent): string {
    if ($spent >= 50_000_000) return 'kim_cuong';
    if ($spent >= 20_000_000) return 'bach_kim';
    if ($spent >= 10_000_000) return 'vang';
    if ($spent >=  5_000_000) return 'bac';
    if ($spent >=  1_000_000) return 'dong';
    return 'none';
}

// ── Duyệt đơn hàng ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve') {
    $oid = (int)($_POST['order_id'] ?? 0);
    if ($oid > 0) {
        try {
            $pdo->beginTransaction();
            $o = $pdo->prepare("SELECT * FROM orders WHERE id=? FOR UPDATE"); $o->execute([$oid]); $o = $o->fetch();
            if ($o && $o['status'] === 'pending') {
                // Gỡ bỏ việc trừ kho lần 2 vì đã trừ ở checkout.php
                $pdo->prepare("UPDATE orders SET status='approved',approved_at=NOW() WHERE id=?")->execute([$oid]);

                // ── Cập nhật thống kê người dùng sau khi duyệt ─────────────────────────────────────────
                if ($o['user_id']) {
                    // Tính lại tổng chi tiêu từ tất cả đơn hàng đã duyệt
                    $spentStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE user_id=? AND status='approved'");
                    $spentStmt->execute([$o['user_id']]);
                    $newSpent = (float)$spentStmt->fetchColumn();

                    // Xác định hạng thành viên mới
                    $newTier = getMemberTierFromSpent($newSpent);

                    // Cấp lượt quay cho mỗi mốc 1 triệu đồng mới vượt qua
                    $newMilestone = (int)floor($newSpent / 1_000_000);
                    // Tìm mốc cao nhất đã được cấp trước đó
                    $alreadyStmt = $pdo->prepare("SELECT COALESCE(MAX(milestone_million),0) FROM user_spin_milestones WHERE user_id=?");
                    $alreadyStmt->execute([$o['user_id']]);
                    $alreadyMax = (int)$alreadyStmt->fetchColumn();

                    $newSlots = max(0, $newMilestone - $alreadyMax);
                    if ($newSlots > 0) {
                        $insStmt = $pdo->prepare("INSERT IGNORE INTO user_spin_milestones (user_id, milestone_million) VALUES (?,?)");
                        for ($m = $alreadyMax + 1; $m <= $newMilestone; $m++) {
                            $insStmt->execute([$o['user_id'], $m]);
                        }
                        $pdo->prepare("UPDATE users SET spin_slots=spin_slots+?, total_spent=?, member_tier=? WHERE id=?")
                            ->execute([$newSlots, $newSpent, $newTier, $o['user_id']]);
                    } else {
                        $pdo->prepare("UPDATE users SET total_spent=?, member_tier=? WHERE id=?")
                            ->execute([$newSpent, $newTier, $o['user_id']]);
                    }
                }
            }
            $pdo->commit();
            header('Location: orders.php?success=approved'); exit;
        } catch(Exception $e) {
            $pdo->rollBack();
            header('Location: orders.php?error=' . urlencode($e->getMessage())); exit;
        }
    }
}

// ── Hủy đơn hàng ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $oid = (int)($_POST['order_id'] ?? 0);
    if ($oid > 0) {
        $stmt = $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND status='pending'");
        $stmt->execute([$oid]);
        if ($stmt->rowCount() > 0) {
            // Hoàn tồn kho cho sản phẩm thường và phụ kiện
            $dStmt = $pdo->prepare("SELECT product_id, quantity, item_type FROM order_details WHERE order_id=? AND item_type IN ('product','accessory','accessory_item')");
            $dStmt->execute([$oid]);
            foreach ($dStmt->fetchAll() as $d) {
                $type = $d['item_type'] ?? 'product';
                if ($type === 'accessory') {
                    $tbl2 = 'accessories';
                } elseif ($type === 'accessory_item') {
                    $tbl2 = 'accessories_items';
                } else {
                    $tbl2 = 'products';
                }
                $pdo->prepare("UPDATE `$tbl2` SET stock = stock + ? WHERE id=?")->execute([$d['quantity'], $d['product_id']]);
            }
        }
    }
    header('Location: orders.php?success=cancelled'); exit;
}

// ── Bộ lọc và phân trang ────────────────────────────────
$status  = $_GET['status'] ?? '';
$search  = trim($_GET['q'] ?? '');
$page    = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;

$where  = 'WHERE 1=1'; $params = [];
if ($status !== '' && in_array($status,['pending','approved','cancelled'])) {
    $where .= ' AND status=?'; $params[] = $status;
}
if ($search !== '') {
    $where .= ' AND (customer_name LIKE ? OR phone LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%";
}
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM orders $where"); $cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$orders = $pdo->prepare("SELECT * FROM orders $where ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$orders->execute($params); $orders = $orders->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0">Đơn hàng</h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0">Tổng <?= $total ?> đơn hàng</p>
    </div>
</div>

<?php if (!empty($_GET['success'])): ?>
    <?php $msg = $_GET['success']==='approved' ? '✅ Đã duyệt đơn hàng thành công!' : '❌ Đã hủy đơn hàng.'; ?>
    <div class="alert alert-<?= $_GET['success']==='approved'?'success':'warning' ?> alert-dismissible fade show">
        <?= $msg ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (!empty($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($_GET['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Status Tabs -->
<div style="display:flex;gap:.5rem;margin-bottom:1.25rem;flex-wrap:wrap">
    <?php
    $tabs = [''=> 'Tất cả', 'pending'=>'Chờ xử lý', 'approved'=>'Đã duyệt', 'cancelled'=>'Đã hủy'];
    $tabColors = [''=>'btn-admin-outline','pending'=>'btn-admin-outline','approved'=>'btn-admin-outline','cancelled'=>'btn-admin-outline'];
    foreach ($tabs as $k => $v):
        $active = ($status === $k) ? 'btn-admin-green' : 'btn-admin-outline';
        $cnt = $k === '' ? array_sum($counts) : ($counts[$k] ?? 0);
    ?>
        <a href="?status=<?= $k ?>&q=<?= urlencode($search) ?>" class="btn-admin <?= $active ?>">
            <?= $v ?>
            <span style="background:rgba(0,0,0,.1);padding:.1rem .45rem;border-radius:999px;font-size:.73rem;margin-left:.25rem"><?= $cnt ?></span>
        </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<div class="admin-panel mb-3">
    <div class="admin-panel-body" style="padding:.75rem 1.25rem">
        <form method="get" class="d-flex gap-3">
            <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
            <div class="search-wrap flex-grow-1">
                <i class="bi bi-search"></i>
                <input type="text" name="q" class="form-control" placeholder="Tìm đơn hàng (tên, SĐT)..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <button type="submit" class="btn-admin btn-admin-green"><i class="bi bi-search"></i> Tìm</button>
            <?php if ($search): ?>
                <a href="?status=<?= urlencode($status) ?>" class="btn-admin btn-admin-outline"><i class="bi bi-x"></i></a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="admin-panel">
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr>
                <th style="width:90px; padding-left:1.5rem">Mã ĐH</th>
                <th style="width:240px">Khách hàng</th>
                <th>Sản phẩm</th>
                <th style="width:150px">Tổng tiền</th>
                <th style="width:130px; text-align:center">Trạng thái</th>
                <th style="width:150px; text-align:center">Ngày đặt</th>
                <th style="width:200px; padding-right:1.5rem; text-align:center">Thao tác</th>
            </tr></thead>
            <tbody>
            <?php if (empty($orders)): ?>
                <tr><td colspan="7" style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.4"></i>
                    Không có đơn hàng nào
                </td></tr>
            <?php else: ?>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td style="padding-left:1.5rem"><strong style="color:var(--text-muted)">#<?= $o['id'] ?></strong></td>
                    <td>
                        <div style="font-weight:700"><?= htmlspecialchars($o['customer_name']) ?></div>
                        <div style="color:var(--text-muted);font-size:.85rem"><?= htmlspecialchars($o['phone']) ?></div>
                    </td>
                    <td>
                        <?php
                        $itemsStmt = $pdo->prepare("SELECT product_name, quantity FROM order_details WHERE order_id = ? LIMIT 10");
                        $itemsStmt->execute([$o['id']]);
                        $quickItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
                        if ($quickItems):
                            foreach($quickItems as $qi): ?>
                                <div style="font-size:0.75rem; color: #374151; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 320px;" title="<?= htmlspecialchars($qi['product_name']) ?> (x<?= $qi['quantity'] ?>)">
                                    <i class="bi bi-dot"></i> <?= htmlspecialchars($qi['product_name']) ?> <span class="text-muted">(x<?= $qi['quantity'] ?>)</span>
                                </div>
                            <?php endforeach;
                            $totalItems = (int)$pdo->query("SELECT COUNT(*) FROM order_details WHERE order_id = " . $o['id'])->fetchColumn();
                            if ($totalItems > 10): ?>
                                <div style="font-size:0.7rem; color: var(--primary); font-weight: 600;">... và <?= $totalItems - 10 ?> món khác</div>
                            <?php endif;
                        endif; ?>
                    </td>
                    <td style="font-weight:700;color:var(--accent)"><?= number_format($o['total_amount'],0,',','.') ?>đ</td>
                    <td style="text-align:center">
                        <?php
                        if ($o['status']==='approved') echo "<span class='badge-status badge-approved'>Đã duyệt</span>";
                        elseif ($o['status']==='cancelled') echo "<span class='badge-status badge-cancelled'>Đã hủy</span>";
                        else echo "<span class='badge-status badge-pending'>Chờ xử lý</span>";
                        ?>
                    </td>
                    <td style="color:var(--text-muted);font-size:.78rem;text-align:center">
                        <?= date('d/m/Y H:i', strtotime($o['created_at'])) ?>
                    </td>
                    <td style="padding-right:1.5rem">
                        <div class="d-flex gap-2 justify-content-center">
                            <!-- Cột Xem & In -->
                            <div class="d-flex flex-column gap-1" style="min-width: 85px;">
                                <button class="btn-admin btn-admin-outline btn-admin-sm w-100"
                                        data-bs-toggle="modal" data-bs-target="#modal-<?= $o['id'] ?>">
                                    <i class="bi bi-eye"></i> Xem
                                </button>
                                <a href="invoice.php?id=<?= $o['id'] ?>" target="_blank"
                                   class="btn-admin btn-admin-sm w-100"
                                   style="background:#fff7ed;color:#ea580c;border:1px solid #fed7aa;white-space:nowrap">
                                    <i class="bi bi-printer"></i> In HĐ
                                </a>
                            </div>

                            <!-- Cột Duyệt & Hủy -->
                            <?php if ($o['status'] === 'pending'): ?>
                                <div class="d-flex flex-column gap-1" style="min-width: 85px;">
                                    <form method="post">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <button type="submit" class="btn-admin btn-admin-green btn-admin-sm w-100"
                                                onclick="return confirm('Duyệt đơn #<?= $o['id'] ?>?')">
                                            <i class="bi bi-check-lg"></i> Duyệt
                                        </button>
                                    </form>
                                    <form method="post">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <button type="submit" class="btn-admin btn-admin-red btn-admin-sm w-100"
                                                onclick="return confirm('Hủy đơn hàng #<?= $o['id'] ?>?')">
                                            <i class="bi bi-x-lg"></i> Hủy
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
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
        <div class="d-flex gap-1 flex-wrap">
            <?php
            $startPage = max(1, $page - 2);
            $endPage = min($pages, $page + 2);
            
            if ($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET,['page'=>1])) ?>" class="btn-admin btn-admin-sm btn-admin-outline" title="Trang đầu">&laquo;</a>
                <a href="?<?= http_build_query(array_merge($_GET,['page'=>$page-1])) ?>" class="btn-admin btn-admin-sm btn-admin-outline" title="Trang trước">&lsaquo;</a>
            <?php endif;
            
            for ($i = $startPage; $i <= $endPage; $i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"
                   class="btn-admin btn-admin-sm <?= $i==$page?'btn-admin-green':'btn-admin-outline' ?>"><?= $i ?></a>
            <?php endfor;
            
            if ($page < $pages): ?>
                <a href="?<?= http_build_query(array_merge($_GET,['page'=>$page+1])) ?>" class="btn-admin btn-admin-sm btn-admin-outline" title="Trang sau">&rsaquo;</a>
                <a href="?<?= http_build_query(array_merge($_GET,['page'=>$pages])) ?>" class="btn-admin btn-admin-sm btn-admin-outline" title="Trang cuối">&raquo;</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Order Detail Modals -->
<?php foreach ($orders as $o): ?>
<?php
$items = $pdo->prepare("SELECT * FROM order_details WHERE order_id=?"); $items->execute([$o['id']]);
$items = $items->fetchAll();
?>
<div class="modal fade" id="modal-<?= $o['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15)">
            <div class="modal-header" style="border-bottom:1px solid var(--border);padding:1.25rem 1.5rem">
                <div class="d-flex flex-column">
                    <h5 class="modal-title" style="font-weight:800">
                        Chi tiết đơn hàng #<?= $o['id'] ?>
                        <?php
                        if ($o['status']==='approved') echo "<span class='badge-status badge-approved ms-2'>Đã duyệt</span>";
                        elseif ($o['status']==='cancelled') echo "<span class='badge-status badge-cancelled ms-2'>Đã hủy</span>";
                        else echo "<span class='badge-status badge-pending ms-2'>Chờ xử lý</span>";
                        ?>
                    </h5>
                    <div style="font-size:.75rem; color:var(--text-muted); margin-top:4px">
                        <i class="bi bi-clock me-1"></i> Đặt lúc: <?= date('d/m/Y H:i', strtotime($o['created_at'])) ?>
                        <?php if ($o['approved_at']): ?>
                            <span class="ms-3 text-success"><i class="bi bi-check-circle me-1"></i> Duyệt lúc: <?= date('d/m/Y H:i', strtotime($o['approved_at'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:1.5rem">
                <!-- Customer info -->
                <div class="row mb-3">
                    <div class="col-sm-6">
                        <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.4rem">Thông tin khách hàng</div>
                        <div style="font-weight:700"><?= htmlspecialchars($o['customer_name']) ?></div>
                        <div style="color:var(--text-muted);font-size:.85rem"><?= htmlspecialchars($o['phone']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.4rem">Thời gian</div>
                        <div style="font-size:.85rem">Đặt: <strong><?= date('H:i d/m/Y', strtotime($o['created_at'])) ?></strong></div>
                        <?php if ($o['note']): ?><div style="color:var(--text-muted);font-size:.85rem;margin-top:.25rem">Ghi chú: <?= htmlspecialchars($o['note']) ?></div><?php endif; ?>
                    </div>
                </div>
                <!-- Items -->
                <table class="admin-table" style="margin-bottom:0">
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
                        $rawTotal = array_sum(array_column($items, 'subtotal'));
                        $memberPct = (int)($o['member_discount_pct'] ?? 0);
                        $discAmount = (float)($o['discount_amount'] ?? 0);
                        $discCode = $o['discount_code'] ?? '';
                        $shippingFee = (float)($o['shipping_fee'] ?? 30000);
                        $freeShipCode = $o['free_shipping_code'] ?? '';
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
                            <td style="font-weight:800;color:var(--accent);font-size:1.05rem;padding:.75rem 1rem"><?= number_format($o['total_amount'],0,',','.') ?>đ</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>



<?php include __DIR__ . '/footer.php'; ?>
