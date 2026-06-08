<?php
/*
 * ============================================================
 * FILE: history.php
 * MỤC ĐÍCH: Trang lịch sử đơn hàng của người dùng đã đăng nhập.
 * LIÊN QUAN:
 *   - Hiển thị danh sách đơn hàng của user từ bảng `orders` và `order_details`.
 *   - Mỗi đơn hiển thị trạng thái: Chờ xử lý / Đã duyệt / Đã hủy.
 *   - Cho phép user hủy đơn hàng đang ở trạng thái "pending".
 *   - Hiển thị chi tiết: tạm tính, giảm giá thành viên, mã giảm giá, phí ship, tổng cộng.
 *   - Yêu cầu đăng nhập, nếu không có session → redirect login.php.
 *   - Dùng includes/header.php và includes/footer.php.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$orders = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    $oid = (int)($_POST['order_id'] ?? 0);
    if ($oid > 0) {
        $stmt = $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND user_id=? AND status='pending'");
        $stmt->execute([$oid, $_SESSION['user_id']]);
        if ($stmt->rowCount() > 0) {
            // Hoàn lại số lượng cho sản phẩm thường và phụ kiện
            $dStmt = $pdo->prepare("SELECT product_id, quantity, item_type FROM order_details WHERE order_id=? AND item_type IN ('product','accessory','accessory_item')");
            $dStmt->execute([$oid]);
            foreach ($dStmt->fetchAll() as $d) {
                if ($d['item_type'] === 'accessory') {
                    $tbl = 'accessories';
                } elseif ($d['item_type'] === 'accessory_item') {
                    $tbl = 'accessories_items';
                } else {
                    $tbl = 'products';
                }
                $pdo->prepare("UPDATE `$tbl` SET stock = stock + ? WHERE id=?")->execute([$d['quantity'], $d['product_id']]);
            }
        }
    }
    header('Location: history.php?success=cancelled');
    exit;
}

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-4">
    <div style="width:40px;height:40px;background:linear-gradient(135deg,#22c55e,#16a34a);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.1rem;">
        <i class="bi bi-clock-history"></i>
    </div>
    <div>
        <h4 class="mb-0" style="font-weight:800;color:var(--text-heading)">Lịch sử đơn hàng</h4>
        <div style="font-size:.82rem;color:var(--text-muted)">Tất cả đơn hàng của bạn</div>
    </div>
</div>

<?php if (isset($_GET['success']) && $_GET['success'] === 'cancelled'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Đã hủy đơn hàng thành công.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (empty($orders)): ?>
    <div class="alert alert-info">Bạn chưa có đơn hàng nào.</div>
<?php else: ?>
    <div class="accordion" id="orderAccordion">
        <?php foreach ($orders as $index => $order): ?>
            <?php
            $detailStmt = $pdo->prepare("SELECT * FROM order_details WHERE order_id = :order_id");
            $detailStmt->execute([':order_id' => $order['id']]);
            $details = $detailStmt->fetchAll();
            ?>
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading-<?php echo $order['id']; ?>">
                    <button class="accordion-button <?php echo $index > 0 ? 'collapsed' : ''; ?>" type="button"
                            data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo $order['id']; ?>">
                        Đơn #<?php echo $order['id']; ?> - 
                        <?php echo number_format($order['total_amount'], 0, ',', '.'); ?> đ - 
                        <span class="ms-2 badge bg-<?php
                        echo $order['status'] === 'approved' ? 'success' : ($order['status'] === 'cancelled' ? 'danger' : 'warning');
                        ?>">
                            <?php
                            if ($order['status'] === 'approved') {
                                echo 'Đã duyệt';
                            } elseif ($order['status'] === 'cancelled') {
                                echo 'Đã hủy';
                            } else {
                                echo 'Chờ xử lý';
                            }
                            ?>
                        </span>
                    </button>
                </h2>
                <div id="collapse-<?php echo $order['id']; ?>" class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>"
                     data-bs-parent="#orderAccordion">
                    <div class="accordion-body">
                        <p><strong>Ngày đặt:</strong> <?php echo htmlspecialchars($order['created_at']); ?></p>
                        <p><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
                        <?php if ($order['note']): ?>
                            <p><strong>Ghi chú:</strong> <?php echo nl2br(htmlspecialchars($order['note'])); ?></p>
                        <?php endif; ?>

                        <div class="mb-3 d-flex gap-2">
                            <a href="invoice.php?id=<?php echo $order['id']; ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-printer"></i> Xem hóa đơn
                            </a>
                        <?php if ($order['status'] === 'pending'): ?>
                            <form method="post" onsubmit="return confirm('Bạn có chắc chắn muốn hủy đơn hàng này không?');">
                                <input type="hidden" name="action" value="cancel_order">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Hủy đơn hàng</button>
                            </form>
                        <?php endif; ?>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                <tr>
                                    <th style="width:56px"></th>
                                    <th>Sản phẩm</th>
                                    <th>Đơn giá</th>
                                    <th>SL</th>
                                    <th>Thành tiền</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($details as $d): ?>
                                    <tr>
                                        <td>
                                            <?php
                                            $dType = $d['item_type'] ?? 'product';
                                            if ($dType === 'accessory') {
                                                $imgRow = $pdo->prepare("SELECT image FROM accessories WHERE id=? LIMIT 1");
                                            } elseif ($dType === 'accessory_item') {
                                                $imgRow = $pdo->prepare("SELECT image FROM accessories_items WHERE id=? LIMIT 1");
                                            } else {
                                                $imgRow = $pdo->prepare("SELECT image FROM products WHERE id=? LIMIT 1");
                                            }
                                            $imgRow->execute([$d['product_id']]);
                                            $imgData = $imgRow->fetchColumn();
                                            if ($imgData) {
                                                $isUrl = preg_match('/^https?:\/\//i', $imgData);
                                                if ($isUrl) {
                                                    $imgSrc = $imgData;
                                                } else {
                                                    if ($dType === 'accessory_item') {
                                                        $imgSrc = BASE_URL . 'picture/accessories/' . $imgData;
                                                    } else {
                                                        $imgSrc = BASE_URL . 'assets/images/products/' . $imgData;
                                                    }
                                                }
                                            } else {
                                                $imgSrc = BASE_URL . 'assets/images/products/no-image.png';
                                            }
                                            ?>
                                            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($d['product_name']) ?>"
                                                 style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid var(--border);">
                                        </td>
                                        <td>
                                            <div style="font-weight:600;font-size:.9rem"><?= htmlspecialchars($d['product_name']) ?></div>
                                            <div style="font-size:.75rem;color:var(--text-muted)">
                                                #<?= $d['product_id'] ?>
                                                 <?php if ($dType === 'accessory'): ?>
                                                 <span style="background:#f1f5f9;border-radius:4px;padding:1px 6px;margin-left:4px">Quà tặng trái cây</span>
                                                 <?php elseif ($dType === 'accessory_item'): ?>
                                                 <span style="background:#f1f5f9;border-radius:4px;padding:1px 6px;margin-left:4px">Phụ kiện</span>
                                                 <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?= number_format($d['unit_price'], 0, ',', '.') ?>đ</td>
                                        <td><?= $d['quantity'] ?></td>
                                        <td style="font-weight:700;color:var(--accent)"><?= number_format($d['subtotal'], 0, ',', '.') ?>đ</td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                <?php
                                $rawTotal = array_sum(array_column($details, 'subtotal'));
                                $mPct = (int)($order['member_discount_pct'] ?? 0);
                                $dAmt = (float)($order['discount_amount'] ?? 0);
                                $dCode = $order['discount_code'] ?? '';
                                $shippingFee = (float)($order['shipping_fee'] ?? 30000);
                                $freeShipCode = $order['free_shipping_code'] ?? '';
                                ?>
                                <tr><td colspan="4" class="text-end text-muted">Tạm tính:</td><td><?= number_format($rawTotal,0,',','.') ?>đ</td></tr>
                                <?php if ($mPct > 0): ?>
                                <tr><td colspan="4" class="text-end" style="color:#f97316">Hạng thành viên (-<?= $mPct ?>%):</td>
                                    <td style="color:#f97316">-<?= number_format($rawTotal*$mPct/100,0,',','.') ?>đ</td></tr>
                                <?php endif; ?>
                                <?php if ($dCode): ?>
                                <tr><td colspan="4" class="text-end" style="color:#8b5cf6">Mã <?= htmlspecialchars($dCode) ?>:</td>
                                    <td style="color:#8b5cf6">-<?= number_format($dAmt,0,',','.') ?>đ</td></tr>
                                <?php endif; ?>
                                <tr><td colspan="4" class="text-end text-muted">Phí vận chuyển:</td>
                                    <td style="<?= $shippingFee == 0 ? 'color:#22c55e' : 'color:var(--text-muted)' ?>">
                                        <?php if ($shippingFee == 0): ?>
                                            Miễn phí <?= $freeShipCode ? "(Mã ".htmlspecialchars($freeShipCode).")" : "" ?>
                                        <?php else: ?>
                                            <?= number_format($shippingFee,0,',','.') ?>đ
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr class="fw-bold"><td colspan="4" class="text-end">Tổng cộng:</td>
                                    <td style="color:#ef4444;font-size:1.05rem"><?= number_format($order['total_amount'],0,',','.') ?>đ</td></tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
include __DIR__ . '/includes/footer.php';

